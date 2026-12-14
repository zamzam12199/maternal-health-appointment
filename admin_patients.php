<?php
session_start();

require_once __DIR__ . '/includes/config.php';

// Check whether the user is logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Only administrators can access this page.
if (
    !isset($_SESSION['role'])
    || $_SESSION['role'] !== 'admin'
) {
    header('Location: dashboard.php');
    exit;
}

$adminName = $_SESSION['full_name'] ?? 'Administrator';
echo 'Current role: ' . htmlspecialchars($_SESSION['role']);
$patients = [];
$search = trim($_GET['search'] ?? '');

// Retrieve registered patients.
$stmt = $conn->prepare(
    "SELECT
        p.patient_id,
        u.full_name,
        u.email,
        p.phone,
        p.date_of_birth,
        p.address,
        p.created_at
     FROM patients p
     INNER JOIN users u
        ON p.user_id = u.user_id
WHERE u.role = 'patient'
    AND (
        u.full_name LIKE ?
        OR u.email LIKE ?
        OR p.phone LIKE ?
    )
     ORDER BY p.patient_id DESC"
);

if (!$stmt) {
    die('Unable to retrieve patient records.');
}
$searchTerm = '%' . $search . '%';

$stmt->bind_param(
    "sss",
    $searchTerm,
    $searchTerm,
    $searchTerm
);
$stmt->execute();

$stmt->bind_result(
    $patientId,
    $patientName,
    $email,
    $phone,
    $dateOfBirth,
    $address,
    $createdAt
);

while ($stmt->fetch()) {
    $patients[] = [
        'id' => $patientId,
        'name' => $patientName,
        'email' => $email,
        'phone' => $phone,
        'dob' => $dateOfBirth,
        'address' => $address,
        'created' => $createdAt
    ];
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Patients</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body class="appointments-page">

<div class="appointments-container">

    <div class="appointments-header">
        <h1>Registered Patients</h1>
        <p>
            Welcome, <?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?>
        </p>
        <p>View registered patient information.</p>
    </div>

   <form method="GET" action="admin_patients.php" class="patient-search-form">

    <input
        type="text"
        name="search"
        placeholder="Search by name, email or phone..."
        value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
    >

    <button type="submit">Search</button>

    <a href="admin_patients.php">Clear</a>

</form>
    <div class="appointments-table-wrapper">

        <table class="appointments-table">

            <thead>
                <tr>
                    <th>ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Date of Birth</th>
                    <th>Address</th>
                    <th>Registration Date</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($patients)): ?>

                    <?php foreach ($patients as $patient): ?>

                        <tr>
                            <td>
                                <?= (int) $patient['id'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($patient['name'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($patient['email'], ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($patient['phone'] ?? 'Not provided', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($patient['dob'] ?? 'Not provided', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($patient['address'] ?? 'Not provided', ENT_QUOTES, 'UTF-8') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($patient['created'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">No registered patients found.</td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </div>

    <p>
        <a class="appointments-link" href="admin_dashboard.php">
            Back to Admin Dashboard
        </a>
    </p>

</div>

</body>
</html>