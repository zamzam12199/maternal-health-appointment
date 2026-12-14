
<?php
session_start();

require_once __DIR__ . '/includes/config.php';

// Make sure the patient is logged in.
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['user_id'];
$message = '';
$appointments = [];

// Create a security token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// Find the patient ID linked to this user.
$stmt = $conn->prepare(
    'SELECT patient_id FROM patients WHERE user_id = ? LIMIT 1'
);

if (!$stmt) {
    die('Unable to retrieve patient details. Please try again later.');
}

$stmt->bind_param('i', $userId);
$stmt->execute();
$stmt->bind_result($patientId);
$hasPatient = $stmt->fetch();
$stmt->close();

if (!$hasPatient) {
    $message = 'No patient profile was found for your account.';
} else {

    // Process cancellation BEFORE retrieving appointments.
    if (
        $_SERVER['REQUEST_METHOD'] === 'POST'
        && isset($_POST['cancel_appointment'])
    ) {
        $submittedToken = $_POST['csrf_token'] ?? '';
        $cancelAppointmentId = filter_var(
            $_POST['appointment_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            !is_string($submittedToken)
            || !hash_equals($csrfToken, $submittedToken)
        ) {
            $message = 'Security check failed. Please refresh and try again.';
        } elseif (
            $cancelAppointmentId === false
            || $cancelAppointmentId === null
            || $cancelAppointmentId < 1
        ) {
            $message = 'Invalid appointment selected.';
        } else {
            $cancelStmt = $conn->prepare(
                "UPDATE appointments
                 SET status = 'Cancelled'
                 WHERE appointment_id = ?
                   AND patient_id = ?
                   AND status = 'Pending'"
            );

            if (!$cancelStmt) {
                $message = 'Unable to process cancellation. Please try again.';
            } else {
                $cancelStmt->bind_param(
                    'ii',
                    $cancelAppointmentId,
                    $patientId
                );

                if ($cancelStmt->execute()) {
                    if ($cancelStmt->affected_rows === 1) {
                        $message = 'Your appointment was cancelled successfully.';
                    } else {
                        $message = 'The appointment could not be cancelled. It may no longer be pending.';
                    }
                } else {
                    $message = 'Unable to cancel the appointment. Please try again.';
                }

                $cancelStmt->close();
            }
        }
    }

    // Retrieve this patient's appointments and provider details.
    $stmt = $conn->prepare(
        'SELECT a.appointment_id, a.appointment_date,
                a.appointment_time, a.reason, a.status,
                h.full_name, h.specialization
         FROM appointments a
         LEFT JOIN healthcare_providers h
            ON a.provider_id = h.provider_id
         WHERE a.patient_id = ?
         ORDER BY a.appointment_date DESC, a.appointment_time DESC'
    );

    if (!$stmt) {
        die('Unable to retrieve appointments. Please try again later.');
    }

    $stmt->bind_param('i', $patientId);
    $stmt->execute();

    $stmt->bind_result(
        $appointmentId,
        $appointmentDate,
        $appointmentTime,
        $reason,
        $status,
        $providerName,
        $providerSpecialization
    );

    while ($stmt->fetch()) {
        $appointments[] = [
            'id' => $appointmentId,
            'date' => $appointmentDate,
            'time' => $appointmentTime,
            'reason' => $reason,
            'status' => $status,
            'provider_name' => $providerName,
            'provider_specialization' => $providerSpecialization
        ];
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="appointments-page">
    <div class="appointments-container">

        <div class="appointments-header">
            <h1>My Appointments</h1>
            <p>View your maternal healthcare appointments and provider details.</p>
        </div>

        <?php if (isset($_GET['booked']) && $_GET['booked'] === '1'): ?>
            <p role="status">
                Your appointment was booked successfully.
            </p>
        <?php endif; ?>
        <?php if (isset($_GET['updated']) && $_GET['updated'] === '1'): ?>
    <p role="status">
        Your appointment was updated successfully.
    </p>
<?php endif; ?>

        <?php if ($message !== ''): ?>
            <p role="status">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <?php if (count($appointments) === 0): ?>

            <p>You have no appointments yet.</p>

        <?php else: ?>

            <div class="appointments-table-wrapper">
                <table class="appointments-table">
                    <thead>
                        <tr>
                            <th>Appointment ID</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Reason</th>
                            <th>Healthcare Provider</th>
                            <th>Specialization</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
     </thead>

         <tbody>
            <?php foreach ($appointments as $appointment): ?>
                <tr>
                 <td>
                  <?= htmlspecialchars((string) $appointment['id'], ENT_QUOTES, 'UTF-8') ?>
                </td>
            <td>
              <?= htmlspecialchars($appointment['date'], ENT_QUOTES, 'UTF-8') ?>
            </td>
        <td>
          <?= htmlspecialchars($appointment['time'], ENT_QUOTES, 'UTF-8') ?>
            </td>
            <td>
        <?= htmlspecialchars($appointment['reason'], ENT_QUOTES, 'UTF-8') ?>
        </td>
        <td>
          <?= htmlspecialchars($appointment['provider_name'] ?? 'Not assigned', ENT_QUOTES, 'UTF-8') ?>
        </td>
        <td>
          <?= htmlspecialchars($appointment['provider_specialization'] ?? 'Not assigned', ENT_QUOTES, 'UTF-8') ?>
        </td>
        <td>
    <span class="status-badge status-<?= strtolower(htmlspecialchars($appointment['status'], ENT_QUOTES, 'UTF-8')) ?>">
        <?= htmlspecialchars($appointment['status'], ENT_QUOTES, 'UTF-8') ?>
    </span>
</td>
        <td>
            <?php if ($appointment['status'] === 'Pending'): ?>
                <a
    class="appointments-link"
    href="edit_appointment.php?id=<?= (int) $appointment['id'] ?>"
>
    Edit
</a>
            <form method="POST" action="my_appointments.php">
            <input
         type="hidden"
        name="csrf_token"
         value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
     >

     <input
         type="hidden"
         name="appointment_id"
         value="<?= (int) $appointment['id'] ?>"
        >

        <button
        type="submit"
        name="cancel_appointment"
        value="1"
        onclick="return confirm('Are you sure you want to cancel this appointment?');"
         >
         Cancel Appointment
         </button>
        </form>
            <?php else: ?>
        —
            <?php endif; ?>
        </td>
             </tr>
         <?php endforeach; ?>
        </tbody>
     </table>
    </div>

        <?php endif; ?>

        <p>
            <a class="appointments-link" href="book_appointment.php">
                Book Another Appointment
            </a>
        </p>

        <p>
            <a class="appointments-link" href="dashboard.php">
                Back to Dashboard
            </a>
        </p>

    </div>
</body>
</html>
