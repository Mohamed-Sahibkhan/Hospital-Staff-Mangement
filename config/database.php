<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'hospital_staff_db');
define('DB_CHARSET', 'utf8mb4');

// Create connection
function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database connection failed: ' . $conn->connect_error
        ]);
        exit();
    }
    
    $conn->set_charset(DB_CHARSET);
    return $conn;
}

// CORS Headers for local development
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Generate unique staff ID
function generateStaffId($conn) {
    $res = $conn->query("SELECT MAX(CAST(SUBSTRING(staff_id, 5) AS UNSIGNED)) as max_id FROM staff WHERE staff_id LIKE 'HSM-%'");
    $max_id = 0;
    if ($res) {
        $row = $res->fetch_assoc();
        $max_id = $row['max_id'] ?? 0;
    }
    $next_id = $max_id + 1;
    return 'HSM-' . str_pad($next_id, 3, '0', STR_PAD_LEFT);
}

// Generate transfer number
function generateTransferNo($conn) {
    $year = date('Y');
    $prefix = "TRF-$year-";
    $res = $conn->query("SELECT MAX(CAST(SUBSTRING(transfer_no, 10) AS UNSIGNED)) as max_id FROM transfers WHERE transfer_no LIKE '$prefix%'");
    $max_id = 0;
    if ($res) {
        $row = $res->fetch_assoc();
        $max_id = $row['max_id'] ?? 0;
    }
    $next_id = $max_id + 1;
    return $prefix . str_pad($next_id, 4, '0', STR_PAD_LEFT);
}
?>
