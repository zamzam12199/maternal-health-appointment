<?php

require_once __DIR__ . '/config.php';

session_start();

// Only logged-in patients can book appointments.
if (
    !isset($_SESSION['user_id'])
    || !isset($_SESSION['role'])
    || $_SESSION['role'] !== 'patient'
) {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'Patient login required.'
    ]);

    exit;
}

// Only POST requests are accepted.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Only POST requests are allowed.'
    ]);

    exit;
}

// Read JSON input.
$data = json_decode(file_get_contents('php://input'), true);

if (!is_array($data)) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid JSON data.'
    ]);

    exit;
}

// Validate CSRF token.
$csrfToken = $data['csrf_token'] ?? '';

if (
    empty($_SESSION['csrf_token'])
    || !is_string($csrfToken)
    || !hash_equals($_SESSION['csrf_token'], $csrfToken)
) {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'Invalid security token. Please refresh your booking page.'
    ]);

    exit;
}

// Get appointment details.
$providerId = filter_var(
    $data['provider_id'] ?? null,
    FILTER_VALIDATE_INT
);

$appointmentDate = $data['appointment_date'] ?? '';
$appointmentTime = $data['appointment_time'] ?? '';
$reason = trim($data['reason'] ?? '');

// Validate required fields.
if (
    !$providerId
    || !is_string($appointmentDate)
    || !is_string($appointmentTime)
    || !is_string($reason)
    || $reason === ''
) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Please provide all appointment details.'
    ]);

    exit;
}

// Validate date.
$date = DateTime::createFromFormat('!Y-m-d', $appointmentDate);

if (
    !$date
    || $date->format('Y-m-d') !== $appointmentDate
    || $appointmentDate < date('Y-m-d')
) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Please provide a valid future appointment date.'
    ]);

    exit;
}

// Validate time.
$time = DateTime::createFromFormat('!H:i', $appointmentTime);

if (
    !$time
    || $time->format('H:i') !== $appointmentTime
) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Please provide a valid appointment time.'
    ]);

    exit;
}

if (strlen($reason) > 1000) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'The reason must not exceed 1000 characters.'
    ]);

    exit;
}

// Find the patient's profile.
$stmt = $conn->prepare(
    "SELECT patient_id
     FROM patients
     WHERE user_id = ?"
);

$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$stmt->bind_result($patientId);

if (!$stmt->fetch()) {
    $stmt->close();

    http_response_code(404);

    echo json_encode([
        'success' => false,
        'message' => 'Patient profile not found.'
    ]);

    exit;
}

$stmt->close();

// Check that the selected provider exists.
$stmt = $conn->prepare(
    "SELECT provider_id
     FROM healthcare_providers
     WHERE provider_id = ?"
);

$stmt->bind_param("i", $providerId);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    $stmt->close();

    http_response_code(404);

    echo json_encode([
        'success' => false,
        'message' => 'Healthcare provider not found.'
    ]);

    exit;
}

$stmt->close();

// Save the appointment.
$stmt = $conn->prepare(
    "INSERT INTO appointments
        (patient_id, appointment_date, appointment_time, reason, status, provider_id)
     VALUES (?, ?, ?, ?, 'Pending', ?)"
);

$stmt->bind_param(
    "isssi",
    $patientId,
    $appointmentDate,
    $appointmentTime,
    $reason,
    $providerId
);

if (!$stmt->execute()) {
    $stmt->close();

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to book the appointment.'
    ]);

    exit;
}

$newAppointmentId = $stmt->insert_id;
$stmt->close();

http_response_code(201);

echo json_encode([
    'success' => true,
    'message' => 'Appointment booked successfully.',
    'appointment_id' => $newAppointmentId,
    'status' => 'Pending'
]);