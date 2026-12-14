<?php

require_once __DIR__ . '/config.php';

session_start();

// Only administrators can view all appointments.
if (
    !isset($_SESSION['user_id'])
    || !isset($_SESSION['role'])
    || $_SESSION['role'] !== 'admin'
) {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'Administrator access required.'
    ]);

    exit;
}

// Retrieve appointment records.
$sql = "SELECT
            a.appointment_id,
            u.full_name AS patient_name,
            a.appointment_date,
            a.appointment_time,
            a.reason,
            a.status,
            hp.full_name AS provider_name,
            hp.specialization
        FROM appointments a
        INNER JOIN patients p
            ON a.patient_id = p.patient_id
        INNER JOIN users u
            ON p.user_id = u.user_id
        LEFT JOIN healthcare_providers hp
            ON a.provider_id = hp.provider_id
        ORDER BY a.appointment_date DESC";

$result = $conn->query($sql);

if (!$result) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to retrieve appointments.'
    ]);

    exit;
}

$appointments = [];

while ($row = $result->fetch_assoc()) {
    $appointments[] = $row;
}

echo json_encode([
    'success' => true,
    'count' => count($appointments),
    'appointments' => $appointments
]);

$result->free();