<?php

require_once __DIR__ . '/config.php';

session_start();

// Only logged-in administrators can access patient records.
if (
    !isset($_SESSION['user_id'])
    || !isset($_SESSION['role'])
    || $_SESSION['role'] !== 'admin'
) {
    http_response_code(403);

    echo json_encode([
        'success' => false,
        'message' => 'Access denied. Administrator access required.'
    ]);

    exit;
}

// Retrieve patient records.
$sql = "SELECT
            p.patient_id,
            u.full_name,
            u.email,
            p.phone,
            p.date_of_birth,
            p.address
        FROM patients p
        INNER JOIN users u
            ON p.user_id = u.user_id
        WHERE u.role = 'patient'
        ORDER BY p.patient_id DESC";

$result = $conn->query($sql);

if (!$result) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to retrieve patients.'
    ]);

    exit;
}

$patients = [];

while ($row = $result->fetch_assoc()) {
    $patients[] = $row;
}

echo json_encode([
    'success' => true,
    'count' => count($patients),
    'patients' => $patients
]);

$result->free();