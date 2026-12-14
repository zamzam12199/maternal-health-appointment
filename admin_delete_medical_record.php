
<?php
session_start();

require_once __DIR__ . '/includes/config.php';

// Only administrators can delete medical records.
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] !== 'admin'
) {
    header('Location: login.php');
    exit;
}

// Only POST requests are allowed.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: admin_medical_records.php');
    exit;
}

// Verify the CSRF token.
if (
    !isset($_POST['csrf_token']) ||
    !isset($_SESSION['csrf_token']) ||
    !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
) {
    die('Invalid request. Please go back and try again.');
}

// Validate the record ID.
$recordId = filter_input(INPUT_POST, 'record_id', FILTER_VALIDATE_INT);

if (!$recordId || $recordId < 1) {
    header('Location: admin_medical_records.php');
    exit;
}

// Delete the selected medical record.
$stmt = $conn->prepare(
    "DELETE FROM medical_records WHERE record_id = ?"
);

$stmt->bind_param("i", $recordId);
$stmt->execute();

if ($stmt->affected_rows === 1) {
    $stmt->close();
    header('Location: admin_medical_records.php?deleted=1');
    exit;
}

$stmt->close();
header('Location: admin_medical_records.php?deleted=0');
exit;
?>
