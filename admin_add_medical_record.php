
<?php
session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/includes/config.php';

// Only administrators can add medical records.
if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    header('Location: login.php');
    exit;
}

$message = '';

// Load registered patients.
$patients = $conn->query(
    "SELECT p.patient_id, u.full_name
     FROM patients p
     JOIN users u ON p.user_id = u.user_id
     WHERE u.role = 'patient'
     ORDER BY u.full_name"
);

// Load healthcare providers.
$providers = $conn->query(
    "SELECT provider_id, full_name, specialization
     FROM healthcare_providers
     ORDER BY full_name"
);

// Process submitted form.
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

        if (!$patientId || !$providerId || !$validDate || $notes === '') {

            $message = 'Please complete all fields correctly.';

        } else {

            // Confirm that the patient exists.
            $patientCheck = $conn->prepare(
                "SELECT patient_id
                 FROM patients p
                 JOIN users u ON p.user_id = u.user_id
                 WHERE p.patient_id = ? AND u.role = 'patient'"
            );

            $patientCheck->bind_param('i', $patientId);
            $patientCheck->execute();
            $patientCheck->store_result();

            $patientExists = $patientCheck->num_rows > 0;
            $patientCheck->close();

            // Confirm that the provider exists.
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

                // Save the medical record.
                $stmt = $conn->prepare(
                    "INSERT INTO medical_records
                    (patient_id, provider_id, record_date, notes)
                    VALUES (?, ?, ?, ?)"
                );

                if ($stmt) {

                    $stmt->bind_param(
                        'iiss',
                        $patientId,
                        $providerId,
                        $recordDate,
                        $notes
                    );

                    if ($stmt->execute()) {
                        $message = 'Medical record added successfully.';
                    } else {
                        $message = 'Unable to save the medical record.';
                    }

                    $stmt->close();

                } else {
                    $message = 'Unable to prepare the medical record.';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Medical Record</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <h1>Add Medical Record</h1>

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

        <label for="patient_id">Select Patient</label><br>

        <select name="patient_id" id="patient_id" required>
            <option value="">-- Select Patient --</option>

            <?php if ($patients): ?>
                <?php while ($patient = $patients->fetch_assoc()): ?>
                    <option value="<?= (int) $patient['patient_id'] ?>">
                        <?= htmlspecialchars($patient['full_name'], ENT_QUOTES, 'UTF-8') ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>

        <br><br>

        <label for="provider_id">Healthcare Provider</label><br>

        <select name="provider_id" id="provider_id" required>
            <option value="">-- Select Provider --</option>

            <?php if ($providers): ?>
                <?php while ($provider = $providers->fetch_assoc()): ?>
                    <option value="<?= (int) $provider['provider_id'] ?>">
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
            required
        >

        <br><br>

        <label for="notes">Medical Notes</label><br>

        <textarea
            name="notes"
            id="notes"
            rows="5"
            required
        ></textarea>

        <br><br>

        <button type="submit">Save Medical Record</button>

    </form>

    <p>
        <a href="admin_dashboard.php">Back to Admin Dashboard</a>
    </p>

</body>
</html>
