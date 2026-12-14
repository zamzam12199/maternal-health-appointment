<?php
session_start();

require_once __DIR__ . '/includes/config.php';

// Check login.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check administrator role.
if (
    !isset($_SESSION['role'])
    || $_SESSION['role'] !== 'admin'
) {
    header('Location: dashboard.php');
    exit;
}

// Validate provider ID.
$providerId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$providerId || $providerId < 1) {
    die('Invalid healthcare provider ID.');
}

$message = '';

// Create CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Retrieve existing provider.
$stmt = $conn->prepare(
    "SELECT full_name, specialization, phone, email
     FROM healthcare_providers
     WHERE provider_id = ?"
);

$stmt->bind_param('i', $providerId);
$stmt->execute();

$stmt->bind_result(
    $fullName,
    $specialization,
    $phone,
    $email
);

if (!$stmt->fetch()) {
    $stmt->close();
    die('Healthcare provider not found.');
}

$stmt->close();

// Process submitted form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    $fullName = trim($_POST['full_name'] ?? '');
    $specialization = trim($_POST['specialization'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if (
        !is_string($token)
        || !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        $message = 'Security check failed. Please try again.';

    } elseif ($fullName === '' || $specialization === '') {
        $message = 'Name and specialization are required.';

    } elseif (
        $email !== ''
        && !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $message = 'Please enter a valid email address.';

    } else {

        $updateStmt = $conn->prepare(
            "UPDATE healthcare_providers
             SET full_name = ?,
                 specialization = ?,
                 phone = ?,
                 email = ?
             WHERE provider_id = ?"
        );

        if (!$updateStmt) {
            $message = 'Unable to prepare the update.';
        } else {

            $updateStmt->bind_param(
                'ssssi',
                $fullName,
                $specialization,
                $phone,
                $email,
                $providerId
            );

            if ($updateStmt->execute()) {
                header('Location: providers.php?updated=1');
                exit;
            } else {
                $message = 'Unable to update provider details.';
            }

            $updateStmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Healthcare Provider</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="appointments-page">

<div class="appointments-container">

    <div class="appointments-header">
        <h1>Edit Healthcare Provider</h1>
        <p>Update the provider's information below.</p>
    </div>

    <?php if ($message !== ''): ?>
        <p role="alert">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <p>
            <label>Full Name</label><br>
            <input type="text" name="full_name"
                value="<?= htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8') ?>"
                required>
        </p>

        <p>
            <label>Specialization</label><br>
            <input type="text" name="specialization"
                value="<?= htmlspecialchars($specialization, ENT_QUOTES, 'UTF-8') ?>"
                required>
        </p>

        <p>
            <label>Phone</label><br>
            <input type="tel" name="phone"
                value="<?= htmlspecialchars($phone ?? '', ENT_QUOTES, 'UTF-8') ?>">
        </p>

        <p>
            <label>Email</label><br>
            <input type="email" name="email"
                value="<?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?>">
        </p>

        <button type="submit">Update Provider</button>

    </form>

    <p>
        <a class="appointments-link" href="providers.php">
            Back to Healthcare Providers
        </a>
    </p>

</div>

</body>
</html>