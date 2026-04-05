<?php
require_once '../config/database.php';
session_start();

$conn = getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents('php://input'), true);

// Debug logging helper (writes to ../logs/auth_debug.log)
function auth_log($msg) {
    $logfile = __DIR__ . '/../logs/auth_debug.log';
    $entry = date('Y-m-d H:i:s') . ' - ' . $msg . PHP_EOL;
    @file_put_contents($logfile, $entry, FILE_APPEND);
}

// Ensure admin_users table and default admin exist (helps local dev)
try {
    $check = $conn->query("SELECT id FROM admin_users LIMIT 1");
    if ($check === false) {
        auth_log('admin_users table missing or inaccessible: ' . $conn->error . ' - creating table and default admin');
        $createSql = "CREATE TABLE IF NOT EXISTS admin_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            full_name VARCHAR(100) NOT NULL,
            role ENUM('Super Admin','Admin','HR Manager','Viewer') DEFAULT 'Admin',
            email VARCHAR(100),
            last_login TIMESTAMP NULL,
            status ENUM('Active','Inactive') DEFAULT 'Active',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
        $conn->query($createSql);
        $pwd = password_hash('password', PASSWORD_DEFAULT);
        $pwdEsc = $conn->real_escape_string($pwd);
        $conn->query("INSERT IGNORE INTO admin_users (username,password,full_name,role,email,status) VALUES ('admin','$pwdEsc','System Administrator','Super Admin','admin@hospital.com','Active')");
        auth_log('Created admin_users table and default admin (admin/password)');
    } else {
        if ($check->num_rows === 0) {
            auth_log('admin_users table present but empty - inserting default admin');
            $pwd = password_hash('password', PASSWORD_DEFAULT);
            $pwdEsc = $conn->real_escape_string($pwd);
            $conn->query("INSERT IGNORE INTO admin_users (username,password,full_name,role,email,status) VALUES ('admin','$pwdEsc','System Administrator','Super Admin','admin@hospital.com','Active')");
            auth_log('Inserted default admin (admin/password) into admin_users');
        }
    }
} catch (Throwable $e) {
    auth_log('Exception while ensuring admin user: ' . $e->getMessage());
}

if ($method === 'POST') {
    $username = $conn->real_escape_string($data['username'] ?? '');
    $password = $data['password'] ?? '';

    auth_log('Login attempt: username=' . $username . ' | payload_password=' . ($password !== '' ? 'present' : 'empty'));

    $result = $conn->query("SELECT * FROM admin_users WHERE username = '$username' AND status = 'Active'");
    
    if (!$result) {
        auth_log('Database query error: ' . $conn->error);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $conn->error]);
        exit();
    }
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $verified = password_verify($password, $user['password']);
        auth_log('User found id=' . $user['id'] . ' full_name=' . ($user['full_name'] ?? '') . ' verified=' . ($verified ? 'yes' : 'no'));
        if ($verified) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            
            echo json_encode([
                'success' => true, 
                'message' => 'Login successful',
                'user' => [
                    'name' => $user['full_name'],
                    'role' => $user['role']
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
        }
    } else {
        auth_log('No user found for username=' . $username);
        echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
    }
} elseif ($method === 'GET' && isset($_GET['logout'])) {
    session_destroy();
    echo json_encode(['success' => true, 'message' => 'Logged out']);
}

$conn->close();
?>
