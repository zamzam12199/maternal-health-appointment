
<?php
session_start();

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/includes/config.php';

// Check login.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$message = '';
$userId = (int) $_SESSION['user_id'];
$patientId = 0;
$hasPatient = false;

// Find patient profile.
$stmt = $conn->prepare(
    'SELECT patient_id FROM patients WHERE user_id = ? LIMIT 1'
);

if (!$stmt) {
    die('Unable to check patient details. Please try again later.');
}

$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->bind_result($patientId);
$hasPatient = $stmt->fetch();
$stmt->close();

// Load healthcare providers.
$providers = [];

$providerResult = $conn->query(
    'SELECT provider_id, full_name, specialization
     FROM healthcare_providers
     ORDER BY full_name'
);

if ($providerResult) {
    while ($provider = $providerResult->fetch_assoc()) {
        $providers[] = $provider;
    }
}

// Process booking form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate CSRF token.
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        $message = 'Security check failed. Please refresh and try again.';

    } else {

        $appointmentDate = $_POST['appointment_date'] ?? '';
        $appointmentTime = $_POST['appointment_time'] ?? '';
        $reason = trim($_POST['reason'] ?? '');

        $providerId = filter_input(
            INPUT_POST,
            'provider_id',
            FILTER_VALIDATE_INT
        );

        if (!$hasPatient) {

            $message = 'No patient profile was found for your account. Please contact the administrator.';

        } elseif (empty($providers)) {

            $message = 'No healthcare providers are available at the moment.';

        } elseif (
            $appointmentDate === '' ||
            $appointmentTime === '' ||
            $reason === '' ||
            !$providerId
        ) {

            $message = 'Please complete all fields and select a healthcare provider.';

        } elseif ($appointmentDate < date('Y-m-d')) {

            $message = 'Please choose today or a future date.';

        } else {

            // Verify selected provider.
            $check = $conn->prepare(
                'SELECT provider_id
                 FROM healthcare_providers
                 WHERE provider_id = ?
                 LIMIT 1'
            );

            if (!$check) {

                $message = 'Unable to verify the healthcare provider.';

            } else {

                $check->bind_param('i', $providerId);
                $check->execute();
                $check->store_result();

                $providerExists = $check->num_rows > 0;

                $check->close();

                if (!$providerExists) {

                    $message = 'Please select a valid healthcare provider.';

                } else {

                    // Save appointment.
                    $stmt = $conn->prepare(
                        "INSERT INTO appointments
                        (patient_id, provider_id, appointment_date,
                         appointment_time, reason, status)
                        VALUES (?, ?, ?, ?, ?, 'Pending')"
                    );

                    if (!$stmt) {

                        $message = 'Unable to prepare your appointment. Please try again.';

                    } else {

                        $stmt->bind_param(
                            'iisss',
                            $patientId,
                            $providerId,
                            $appointmentDate,
                            $appointmentTime,
                            $reason
                        );

                        if ($stmt->execute()) {

                            $stmt->close();

                            // Create booking notification.
                            $notificationMessage =
                                'Your appointment has been booked successfully. It is awaiting confirmation.';

                            $notificationStatus = 'Unread';

                            $notificationStmt = $conn->prepare(
                                "INSERT INTO notifications
                                (user_id, message, status)
                                VALUES (?, ?, ?)"
                            );

                            if ($notificationStmt) {

                                $notificationStmt->bind_param(
                                    'iss',
                                    $userId,
                                    $notificationMessage,
                                    $notificationStatus
                                );

                                $notificationStmt->execute();
                                $notificationStmt->close();
                            }

                            header(
                                'Location: my_appointments.php?booked=1'
                            );
                            exit;

                        } else {

                            $message = 'The appointment could not be saved. Please try again.';
                            $stmt->close();
                        }
                    }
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

    <title>Book an Appointment</title>

    <link rel="stylesheet" href="css/style.css">
</head>

<body>

    <h1>Book an Appointment</h1>

    <?php if ($message !== ''): ?>
        <p role="alert">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="POST" action="">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <label for="provider_id">Healthcare Provider</label><br>

        <select id="provider_id" name="provider_id" required>
            <option value="">-- Select a provider --</option>

            <?php foreach ($providers as $provider): ?>

                <option
                    value="<?= (int) $provider['provider_id'] ?>"
                    <?= (isset($providerId) && (string) $providerId === (string) $provider['provider_id']) ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars(
                        $provider['full_name'] . ' — ' . $provider['specialization'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </option>

            <?php endforeach; ?>

        </select>

        <br><br>

        <label for="appointment_date">Appointment Date</label><br>

        <input
            type="date"
            id="appointment_date"
            name="appointment_date"
            min="<?= date('Y-m-d') ?>"
            required
        >

        <br><br>

        <label for="appointment_time">Appointment Time</label><br>

        <input
            type="time"
            id="appointment_time"
            name="appointment_time"
            required
        >

        <br><br>

        <label for="reason">Reason for Appointment</label><br>

        <textarea
            id="reason"
            name="reason"
            rows="4"
            required
        ></textarea>

        <br><br>

        <button type="submit">Book Appointment</button>

    </form>

    <p>
        <a href="dashboard.php">Back to Dashboard</a>
    </p>

</body>
</html>
