
<?php
session_start();

require_once __DIR__ . '/includes/config.php';

// Make sure the patient is logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// Find the patient's ID.
$stmt = $conn->prepare(
    'SELECT patient_id FROM patients WHERE user_id = ? LIMIT 1'
);

if (!$stmt) {
    die('Unable to retrieve patient details.');
}

$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->bind_result($patientId);
$hasPatient = $stmt->fetch();
$stmt->close();

if (!$hasPatient) {
    die('Patient profile not found.');
}

// Get the appointment ID from the URL.
$appointmentId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$appointmentId || $appointmentId < 1) {
    die('Invalid appointment ID.');
}

// Only allow editing this patient's pending appointment.
$stmt = $conn->prepare(
    "SELECT appointment_date, appointment_time, reason
     FROM appointments
     WHERE appointment_id = ?
       AND patient_id = ?
       AND status = 'Pending'
     LIMIT 1"
);

if (!$stmt) {
    die('Unable to retrieve appointment.');
}

$stmt->bind_param('ii', $appointmentId, $patientId);
$stmt->execute();
$stmt->bind_result($appointmentDate, $appointmentTime, $reason);
$hasAppointment = $stmt->fetch();
$stmt->close();

if (!$hasAppointment) {
    die('Appointment not found or it is no longer pending.');
}


$message = '';

if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['update_appointment'])
) {
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken)
        || !hash_equals($csrfToken, $submittedToken)
    ) {
        $message = 'Security check failed. Please refresh and try again.';
    } else {
        $newDate = trim($_POST['appointment_date'] ?? '');
        $newTime = trim($_POST['appointment_time'] ?? '');
        $newReason = trim($_POST['reason'] ?? '');

        $dateObject = DateTime::createFromFormat('!Y-m-d', $newDate);
        $validDate = $dateObject
            && $dateObject->format('Y-m-d') === $newDate;

        if (
            !$validDate
            || $newDate < date('Y-m-d')
            || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $newTime)
            || strlen($newReason) < 3
            || strlen($newReason) > 500
        ) {
            $message = 'Please enter a valid date, time, and reason (3–500 characters).';
        } else {
            $updateStmt = $conn->prepare(
                "UPDATE appointments
                 SET appointment_date = ?,
                     appointment_time = ?,
                     reason = ?
                 WHERE appointment_id = ?
                   AND patient_id = ?
                   AND status = 'Pending'"
            );

            if (!$updateStmt) {
                $message = 'Unable to prepare your changes. Please try again.';
            } else {
                $updateStmt->bind_param(
                    'sssii',
                    $newDate,
                    $newTime,
                    $newReason,
                    $appointmentId,
                    $patientId
                );

                if ($updateStmt->execute()) {
                    $updateStmt->close();
                    header('Location: my_appointments.php?updated=1');
                    exit;
                } else {
                    $message = 'Unable to save your changes. Please try again.';
                    $updateStmt->close();
                }
            }
        }

        // Keep submitted values visible when validation or saving fails.
        $appointmentDate = $newDate;
        $appointmentTime = $newTime;
        $reason = $newReason;
    }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Appointment</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <h1>Edit Appointment</h1>
    <?php if ($message !== ''): ?>
    <p role="alert">
        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </p>
<?php endif; ?>
    <p>Update your appointment details below.</p>

    <form action="" method="POST">
        <input
    type="hidden"
    name="csrf_token"
    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
>
        <label for="appointment_date">Appointment Date:</label>
        <input
            type="date"
            id="appointment_date"
            name="appointment_date"
            value="<?= htmlspecialchars($appointmentDate, ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="appointment_time">Appointment Time:</label>
        <input
            type="time"
            id="appointment_time"
            name="appointment_time"
            value="<?= htmlspecialchars(substr((string) $appointmentTime, 0, 5), ENT_QUOTES, 'UTF-8') ?>"
            required
        >

        <label for="reason">Reason for Appointment:</label>
        <textarea
            id="reason"
            name="reason"
            required
        ><?= htmlspecialchars($reason ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>

        <button type="submit" name="update_appointment">
            Save Changes
        </button>
    </form>

    <p>
        <a href="my_appointments.php">Back to My Appointments</a>
    </p>

</body>
</html>
