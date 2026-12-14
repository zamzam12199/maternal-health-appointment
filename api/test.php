<?php

require_once __DIR__ . '/config.php';

http_response_code(200);

echo json_encode([
    'success' => true,
    'message' => 'Maternal Health Appointment API is working!',
    'database' => 'Connected'
]);