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

// Allow POST requests only.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: providers.php');
    exit;
}

// Verify CSRF token.
$token = $_POST['csrf_token'] ?? '';

if (
    !is_string($token)
    || empty($_SESSION['csrf_token'])
    || !hash_equals($_SESSION['csrf_token'], $token)
) {
    die('Security check failed. Please go back and try again.');
}

// Validate provider ID.
$providerId = filter_var(
    $_POST['provider_id'] ?? null,
    FILTER_VALIDATE_INT
);

if (!$providerId || $providerId < 1) {
    die('Invalid provider ID.');
}

// Check whether the provider has appointments.
$checkStmt = $conn->prepare(
    "SELECT COUNT(*)
     FROM appointments
     WHERE provider_id = ?"
);

$checkStmt->bind_param('i', $providerId);
$checkStmt->execute();
$checkStmt->bind_result($appointmentCount);
$checkStmt->fetch();
$checkStmt->close();

// Do not delete providers linked to appointments.
if ($appointmentCount > 0) {
    header('Location: providers.php?delete_blocked=1');
    exit;
}

// Delete provider.
$deleteStmt = $conn->prepare(
    "DELETE FROM healthcare_providers
     WHERE provider_id = ?"
);

$deleteStmt->bind_param('i', $providerId);

if ($deleteStmt->execute() && $deleteStmt->affected_rows === 1) {
    $deleteStmt->close();
    header('Location: providers.php?deleted=1');
    exit;
}

$deleteStmt->close();

header('Location: providers.php?delete_error=1');
exit;