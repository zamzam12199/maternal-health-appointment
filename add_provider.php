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

$message = '';
$fullName = '';
$specialization = '';
$phone = '';
$email = '';

// Create CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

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

    } elseif (
        $fullName === ''
        || $specialization === ''
    ) {
        $message = 'Please enter the provider name and specialization.';

    } elseif (
        $email !== ''
        && !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $message = 'Please enter a valid email address.';

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO healthcare_providers
             (full_name, specialization, phone, email)
             VALUES (?, ?, ?, ?)"
        );

        if (!$stmt) {
            $message = 'Unable to prepare the request.';
        } else {

            $stmt->bind_param(
                'ssss',
                $fullName,
                $specialization,
                $phone,
                $email
            );

            if ($stmt->execute()) {
                header('Location: providers.php?added=1');
                exit;
            } else {
                $message = 'Unable to add the healthcare provider.';
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Healthcare Provider</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="appointments-page">

<div class="appointments-container">

    <div class="appointments-header">
        <h1>Add Healthcare Provider</h1>
        <p>Enter the healthcare provider's details below.</p>
    </div>

    <?php if ($message !== ''): ?>
        <p role="alert">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="add_provider.php">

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
                value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>">
        </p>

        <p>
            <label>Email</label><br>
            <input type="email" name="email"
                value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
        </p>

        <button type="submit">Save Provider</button>

    </form>

    <p>
        <a class="appointments-link" href="providers.php">
            Back to Healthcare Providers
        </a>
    </p>

</div>

</body>
</html>