
<?php
session_start();

require_once __DIR__ . '/includes/config.php';

// Only logged-in patients can view medical records.
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'patient'
) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];

// Retrieve only records belonging to this patient.
$stmt = $conn->prepare(
    "SELECT mr.record_id, mr.record_date, mr.notes,
            hp.full_name, hp.specialization
     FROM medical_records mr
     JOIN patients p ON mr.patient_id = p.patient_id
     LEFT JOIN healthcare_providers hp
        ON mr.provider_id = hp.provider_id
     WHERE p.user_id = ?
     ORDER BY mr.record_date DESC"
);

if (!$stmt) {
    die('Unable to retrieve medical records.');
}

$stmt->bind_param('i', $userId);
$stmt->execute();

$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Medical Records</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <h1>♡ My Medical Records</h1>

    <p>View your available medical records below.</p>

    <?php if ($result->num_rows > 0): ?>

        <?php while ($record = $result->fetch_assoc()): ?>

            <div class="notification-card">

                <h3>Medical Record</h3>

                <p>
                    <strong>Record Date:</strong>
                    <?= htmlspecialchars($record['record_date'], ENT_QUOTES, 'UTF-8') ?>
                </p>

                <p>
                    <strong>Healthcare Provider:</strong>
                    <?= htmlspecialchars($record['full_name'] ?? 'Not specified', ENT_QUOTES, 'UTF-8') ?>
                </p>

                <p>
                    <strong>Specialization:</strong>
                    <?= htmlspecialchars($record['specialization'] ?? 'Not specified', ENT_QUOTES, 'UTF-8') ?>
                </p>

                <p>
                    <strong>Medical Notes:</strong>
                </p>

                <p>
                    <?= nl2br(htmlspecialchars($record['notes'] ?? '', ENT_QUOTES, 'UTF-8')) ?>
                </p>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <p>You do not have any medical records yet.</p>

    <?php endif; ?>

    <p>
        <a href="dashboard.php">Back to Dashboard</a>
    </p>

</body>
</html>

<?php
$stmt->close();
?>
