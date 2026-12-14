
<?php
session_start();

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

$message = '';

$recordId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $recordId = filter_input(INPUT_POST, 'record_id', FILTER_VALIDATE_INT);
}

// Validate record ID.
if (!$recordId || $recordId < 1) {
    die('Invalid medical record ID.');
}

// Load patients.
$patients = $conn->query(
    "SELECT p.patient_id, u.full_name
     FROM patients p
     JOIN users u ON p.user_id = u.user_id
     WHERE u.role = 'patient'
     ORDER BY u.full_name"
);

// Load providers.
$providers = $conn->query(
    "SELECT provider_id, full_name, specialization
     FROM healthcare_providers
     ORDER BY full_name"
);

// Process the edit form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        $message = 'Security check failed. Please refresh the page.';

    } else {

        $patientId = filter_input(
            INPUT_POST,
            'patient_id',
            FILTER_VALIDATE_INT
        );

        $providerId = filter_input(
            INPUT_POST,
            'provider_id',
            FILTER_VALIDATE_INT
        );

        $recordDate = $_POST['record_date'] ?? '';
        $notes = trim($_POST['notes'] ?? '');

        $dateObject = DateTime::createFromFormat('!Y-m-d', $recordDate);

        $validDate = $dateObject &&
            $dateObject->format('Y-m-d') === $recordDate;

        if (
            !$patientId ||
            !$providerId ||
            !$validDate ||
            $recordDate > date('Y-m-d') ||
            $notes === ''
        ) {
            $message = 'Please complete all fields correctly.';

        } else {

            // Verify patient.
            $patientCheck = $conn->prepare(
                "SELECT p.patient_id
                 FROM patients p
                 JOIN users u ON p.user_id = u.user_id
                 WHERE p.patient_id = ? AND u.role = 'patient'"
            );

            $patientCheck->bind_param('i', $patientId);
            $patientCheck->execute();
            $patientCheck->store_result();

            $patientExists = $patientCheck->num_rows > 0;
            $patientCheck->close();

            // Verify provider.
            $providerCheck = $conn->prepare(
                "SELECT provider_id
                 FROM healthcare_providers
                 WHERE provider_id = ?"
            );

            $providerCheck->bind_param('i', $providerId);
            $providerCheck->execute();
            $providerCheck->store_result();

            $providerExists = $providerCheck->num_rows > 0;
            $providerCheck->close();

            if (!$patientExists || !$providerExists) {

                $message = 'Please select a valid patient and provider.';

            } else {

                // Update the existing record.
                $updateStmt = $conn->prepare(
                    "UPDATE medical_records
                     SET patient_id = ?,
                         provider_id = ?,
                         record_date = ?,
                         notes = ?
                     WHERE record_id = ?"
                );

                if ($updateStmt) {

                    $updateStmt->bind_param(
                        'iissi',
                        $patientId,
                        $providerId,
                        $recordDate,
                        $notes,
                        $recordId
                    );

                    if ($updateStmt->execute()) {
                        $message = 'Medical record updated successfully.';
                    } else {
                        $message = 'Unable to update the medical record.';
                    }

                    $updateStmt->close();

                } else {
                    $message = 'Unable to prepare the update.';
                }
            }
        }
    }
}

// Retrieve the record for display.
$recordStmt = $conn->prepare(
    "SELECT record_id, patient_id, provider_id, record_date, notes
     FROM medical_records
     WHERE record_id = ?
     LIMIT 1"
);

$recordStmt->bind_param('i', $recordId);
$recordStmt->execute();

$recordResult = $recordStmt->get_result();
$record = $recordResult->fetch_assoc();

$recordStmt->close();

if (!$record) {
    die('Medical record not found.');
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Medical Record</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <h1>Edit Medical Record</h1>

    <?php if ($message !== ''): ?>
        <p role="alert">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <input type="hidden" name="record_id"
               value="<?= (int) $record['record_id'] ?>">

        <input type="hidden" name="csrf_token"
               value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

        <label for="patient_id">Select Patient</label><br>

        <select name="patient_id" id="patient_id" required>

            <?php if ($patients): ?>
                <?php while ($patient = $patients->fetch_assoc()): ?>
                    <option
                        value="<?= (int) $patient['patient_id'] ?>"
                        <?= (int) $record['patient_id'] === (int) $patient['patient_id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars($patient['full_name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>

        </select>

        <br><br>

        <label for="provider_id">Healthcare Provider</label><br>

        <select name="provider_id" id="provider_id" required>

            <?php if ($providers): ?>
                <?php while ($provider = $providers->fetch_assoc()): ?>
                    <option
                        value="<?= (int) $provider['provider_id'] ?>"
                        <?= (int) $record['provider_id'] === (int) $provider['provider_id'] ? 'selected' : '' ?>
                    >
                        <?= htmlspecialchars(
                            $provider['full_name'] . ' - ' . $provider['specialization'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>

        </select>

        <br><br>

        <label for="record_date">Record Date</label><br>

        <input
            type="date"
            name="record_date"
            id="record_date"
            max="<?= date('Y-m-d') ?>"
            value="<?= htmlspecialchars($record['record_date'], ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <br><br>

        <label for="notes">Medical Notes</label><br>

        <textarea
            name="notes"
            id="notes"
            rows="5"
            required
        ><?= htmlspecialchars($record['notes'], ENT_QUOTES, 'UTF-8') ?></textarea>

        <br><br>

        <button type="submit">Update Medical Record</button>

    </form>

    <p>
        <a href="admin_medical_records.php">Back to Medical Records</a>
    </p>

</body>
</html>
