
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


$adminName = $_SESSION['full_name'] ?? 'Administrator';
$message = '';
$appointments = [];

// Create a CSRF security token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['csrf_token'];

// Process administrator actions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';
    $appointmentId = filter_var(
        $_POST['appointment_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $action = $_POST['action'] ?? '';

    if (
        !is_string($submittedToken)
        || !hash_equals($csrfToken, $submittedToken)
    ) {
        $message = 'Security check failed. Please refresh and try again.';
    } elseif (
        !$appointmentId
        || $appointmentId < 1
        || !in_array($action, ['confirm', 'reject'], true)
    ) {
        $message = 'Invalid appointment action.';
    } else {

        $newStatus = ($action === 'confirm')
            ? 'Confirmed'
            : 'Rejected';

        $updateStmt = $conn->prepare(
            "UPDATE appointments
             SET status = ?
             WHERE appointment_id = ?
               AND status = 'Pending'"
        );

        if (!$updateStmt) {
            $message = 'Unable to process the request.';
        } else {

            $updateStmt->bind_param(
                'si',
                $newStatus,
                $appointmentId
            );

            if ($updateStmt->execute()) {
              if ($updateStmt->affected_rows === 1) {

    $message = 'Appointment status updated successfully.';

    // Find the user who owns this appointment.
    $patientStmt = $conn->prepare(
        "SELECT p.user_id
         FROM appointments a
         JOIN patients p ON a.patient_id = p.patient_id
         WHERE a.appointment_id = ?"
    );

    if ($patientStmt) {

        $patientStmt->bind_param('i', $appointmentId);
        $patientStmt->execute();
        $patientStmt->bind_result($patientUserId);

        if ($patientStmt->fetch()) {

            $patientStmt->close();

            // Create notification for the patient.
            $notificationMessage = ($newStatus === 'Confirmed')
                ? 'Your appointment has been confirmed.'
                : 'Your appointment has been rejected. Please contact the healthcare facility for assistance.';

            $notificationStatus = 'Unread';

            $notificationStmt = $conn->prepare(
                "INSERT INTO notifications
                 (user_id, message, status)
                 VALUES (?, ?, ?)"
            );

            if ($notificationStmt) {
                $notificationStmt->bind_param(
                    'iss',
                    $patientUserId,
                    $notificationMessage,
                    $notificationStatus
                );

                $notificationStmt->execute();
                $notificationStmt->close();
            }

        } else {
            $patientStmt->close();
        }
    }

} else {
                    $message = 'This appointment is no longer pending.';
                }
            } else {
                $message = 'Unable to update appointment status.';
            }

            $updateStmt->close();
        }
    }
}

// Retrieve all appointments with patient and provider details.
$stmt = $conn->prepare(
    "SELECT
        a.appointment_id,
        u.full_name,
        a.appointment_date,
        a.appointment_time,
        a.reason,
        h.full_name,
        a.status
     FROM appointments a
     INNER JOIN patients p
        ON a.patient_id = p.patient_id
     INNER JOIN users u
        ON p.user_id = u.user_id
     LEFT JOIN healthcare_providers h
        ON a.provider_id = h.provider_id
     ORDER BY a.appointment_date DESC,
              a.appointment_time DESC"
);

if (!$stmt) {
    die('Unable to retrieve appointments.');
}

$stmt->execute();

$stmt->bind_result(
    $appointmentId,
    $patientName,
    $appointmentDate,
    $appointmentTime,
    $reason,
    $providerName,
    $status
);

while ($stmt->fetch()) {
    $appointments[] = [
        'id' => $appointmentId,
        'patient' => $patientName,
        'date' => $appointmentDate,
        'time' => $appointmentTime,
        'reason' => $reason,
        'provider' => $providerName,
        'status' => $status
    ];
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Appointments</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="appointments-page">

<div class="appointments-container">

    <div class="appointments-header">
        <h1>Manage Appointments</h1>
        <p>
            Welcome, <?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?>
        </p>
    </div>

    <div class="appointments-table-wrapper">
        <?php if ($message !== ''): ?>
    <p role="status">
        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </p>
<?php endif; ?>

        <table class="appointments-table">

     <thead>
    <tr>
        <th>ID</th>
        <th>Patient</th>
          <th>Date</th>
        <th>Time</th>
         <th>Reason</th>
        <th>Healthcare Provider</th>
         <th>Status</th>
         <th>Action</th>
    </tr>
    </thead>

         <tbody>

     <?php if (count($appointments) > 0): ?>

         <?php foreach ($appointments as $appointment): ?>

         <tr>
             <td>
        <?= (int) $appointment['id'] ?>
         </td>

         <td>
            <?= htmlspecialchars($appointment['patient'], ENT_QUOTES, 'UTF-8') ?>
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
    <?= htmlspecialchars($appointment['provider'] ?? 'Not assigned', ENT_QUOTES, 'UTF-8') ?>
    </td>

    <td>
     <span class="status-badge status-<?= strtolower(htmlspecialchars($appointment['status'], ENT_QUOTES, 'UTF-8')) ?>">
        <?= htmlspecialchars($appointment['status'], ENT_QUOTES, 'UTF-8') ?>
        </span>
          </td>

<td>
    <?php if ($appointment['status'] === 'Pending'): ?>

        <form method="POST" action="admin_appointments.php">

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
                name="action"
                value="confirm"
            >
                Confirm
            </button>

            <button
                type="submit"
                name="action"
                value="reject"
            >
                Reject
            </button>

        </form>

    <?php else: ?>

        —

    <?php endif; ?>
</td>

        </tr>

        <?php endforeach; ?>

         <?php else: ?>

        <tr>
         <td colspan="8">
              No appointments found.
        </td>
     </tr>

    <?php endif; ?>

    </tbody>

  </table>

    </div>

    <p>
        <a class="appointments-link" href="admin_dashboard.php">
            Back to Administrator Dashboard
        </a>
    </p>

</div>

</body>
</html>
