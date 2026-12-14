
<?php
session_start();

require_once __DIR__ . '/includes/config.php';

// Check whether the user is logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Only administrators can access this page.
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

// Retrieve administrator details.
$adminName = $_SESSION['full_name'] ?? 'Administrator';

// Count all appointments.
$stmt = $conn->prepare(
    'SELECT COUNT(*) FROM appointments'
);

if (!$stmt) {
    die('Unable to retrieve appointment statistics.');
}

$stmt->execute();
$stmt->bind_result($totalAppointments);
$stmt->fetch();
$stmt->close();

// Count pending appointments.
$stmt = $conn->prepare(
    "SELECT COUNT(*) FROM appointments WHERE status = 'Pending'"
);

if (!$stmt) {
    die('Unable to retrieve pending appointments.');
}

$stmt->execute();
$stmt->bind_result($pendingAppointments);
$stmt->fetch();
$stmt->close();

// Count registered patients.
$stmt = $conn->prepare(
    'SELECT COUNT(*) FROM patients'
);

if (!$stmt) {
    die('Unable to retrieve patient statistics.');
}

$stmt->execute();
$stmt->bind_result($totalPatients);
$stmt->fetch();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<div class="admin-container">

    <header class="admin-header">
        <div>
            <h1>Administrator Dashboard</h1>
            <p>Welcome, <?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?></p>
        </div>

        <a href="logout.php" class="appointments-link">
            Logout
        </a>
    </header>
    <nav class="admin-navigation">
    <a href="admin_dashboard.php">Admin Home</a>
    <a href="admin_appointments.php">Appointments</a>
    <a href="providers.php">Healthcare Providers</a>
    <a href="dashboard.php">Patient Dashboard</a>
    <a href="logout.php">Logout</a>
</nav>

    <section class="admin-stats">

        <div class="admin-card">
            <h3>Total Appointments</h3>
            <p><?= (int) $totalAppointments ?></p>
        </div>

        <div class="admin-card">
            <h3>Pending Appointments</h3>
            <p><?= (int) $pendingAppointments ?></p>
        </div>

        <div class="admin-card">
            <h3>Registered Patients</h3>
            <p><?= (int) $totalPatients ?></p>
        </div>

    </section>

    <section class="admin-actions">
        <h2>Management</h2>

        <a href="admin_appointments.php">
            Manage Appointments
        </a>

        <a href="providers.php">
            View Healthcare Providers
        </a>
        <a href="admin_patients.php">
            Manage Patients</a>

        <a href="dashboard.php">
            Patient Dashboard
        </a>
        <a href="admin_add_medical_record.php">
            Add Medical Record</a>
            <a href="admin_medical_records.php">Manage Medical Records</a>
    </section>

</div>

</body>
</html>
