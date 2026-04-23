<?php
// db.php - Database Connection (AWS RDS MySQL)
// Replace these values with your actual RDS endpoint and credentials

define('DB_HOST', getenv('DB_HOST') ?: 'your-rds-endpoint.rds.amazonaws.com');
define('DB_USER', getenv('DB_USER') ?: 'admin');
define('DB_PASS', getenv('DB_PASS') ?: 'your_password');
define('DB_NAME', getenv('DB_NAME') ?: 'bloodbank');
define('DB_PORT', getenv('DB_PORT') ?: '3306');

function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

    if ($conn->connect_error) {
        http_response_code(500);
        die(json_encode([
            'success' => false,
            'message' => 'Database connection failed: ' . $conn->connect_error
        ]));
    }

    $conn->set_charset('utf8mb4');
    return $conn;
}
?>
