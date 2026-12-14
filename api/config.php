<?php

header('Content-Type: application/json; charset=utf-8');

// Connect to the existing project database.
require_once __DIR__ . '/../includes/config.php';

// Check the database connection.
if (!isset($conn) || !($conn instanceof mysqli)) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Database connection failed.'
    ]);

    exit;
}

// Set the character encoding.
$conn->set_charset('utf8mb4');