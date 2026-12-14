
<?php
session_start();
// Generate a CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/includes/config.php';

// Administrator access only.
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header('Location: login.php');
    exit;
}

// Retrieve all medical records.
$stmt = $conn->prepare(
    "SELECT mr.record_id,
            mr.record_date,
            mr.notes,
            p.patient_id,
            u.full_name AS patient_name,
            hp.full_name AS provider_name,
            hp.specialization
     FROM medical_records mr
     JOIN patients p ON mr.patient_id = p.patient_id
     JOIN users u ON p.user_id = u.user_id
     LEFT JOIN healthcare_providers hp
        ON mr.provider_id = hp.provider_id
     ORDER BY mr.record_date DESC"
);

if (!$stmt) {
    die('Unable to retrieve medical records.');
}

$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Medical Records</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <h1>♡ Manage Medical Records</h1>

    <p>View medical records entered into MaternalCare.</p>

    <p>
        <a href="admin_add_medical_record.php">Add New Medical Record</a>
    </p>

    <?php if ($result->num_rows > 0): ?>

        <table>
            <thead>
                <tr>
                    <th>Record ID</th>
                    <th>Patient</th>
                    <th>Provider</th>
                    <th>Specialization</th>
                    <th>Record Date</th>
                    <th>Medical Notes</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

                <?php while ($record = $result->fetch_assoc()): ?>

                    <tr>
                        <td>
                            <?= (int) $record['record_id'] ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($record['patient_name'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($record['provider_name'] ?? 'Not specified', ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($record['specialization'] ?? 'Not specified', ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($record['record_date'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= nl2br(htmlspecialchars($record['notes'], ENT_QUOTES, 'UTF-8')) ?>
                        </td>
                       <td>
    <a href="admin_edit_medical_record.php?id=<?= (int) $record['record_id'] ?>">
        Edit
    </a>

    <form action="admin_delete_medical_record.php" method="POST"
          onsubmit="return confirm('Are you sure you want to delete this medical record?');">

        <input type="hidden" name="record_id"
               value="<?= (int) $record['record_id'] ?>">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <button type="submit">Delete</button>
    </form>
</td>
                    </tr>

                <?php endwhile; ?>

            </tbody>
        </table>

    <?php else: ?>

        <p>No medical records have been added yet.</p>

    <?php endif; ?>

    <p>
        <a href="admin_dashboard.php">Back to Admin Dashboard</a>
    </p>

</body>
</html>

<?php
$stmt->close();
?>
