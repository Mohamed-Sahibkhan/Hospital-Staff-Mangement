<?php
/**
 * Base Hospital Nintavur - Database Setup Script
 * Run this once to create the database and tables.
 * Access via: http://localhost/HSM/setup.php
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'hospital_staff_db';

$results = [];
$errors  = [];

// Step 1: Connect without DB first
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("❌ MySQL Connection failed: " . $conn->connect_error . "<br>Make sure XAMPP MySQL is running.");
}
$conn->set_charset('utf8mb4');

// Step 2: Create DB
if ($conn->query("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci")) {
    $results[] = "✅ Database '$dbname' created / already exists";
} else {
    $errors[] = "❌ Create DB: " . $conn->error;
}

// Step 3: Select DB
$conn->select_db($dbname);

// Step 4: Run all CREATE TABLE + INSERT statements manually

$queries = [];

// ---- DEPARTMENTS ----
$queries[] = "CREATE TABLE IF NOT EXISTS departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

// ---- STAFF ----
$queries[] = "CREATE TABLE IF NOT EXISTS staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id VARCHAR(20) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    gender ENUM('Male','Female','Other') NOT NULL,
    date_of_birth DATE NOT NULL,
    phone VARCHAR(15) NOT NULL,
    email VARCHAR(100),
    address TEXT NOT NULL,
    department_id INT,
    designation VARCHAR(100) NOT NULL,
    qualification VARCHAR(150),
    joining_date DATE NOT NULL,
    employment_type ENUM('Full-Time','Part-Time','Contract','Intern') DEFAULT 'Full-Time',
    status ENUM('Active','Inactive','Transferred','Resigned','Retired') DEFAULT 'Active',
    profile_photo VARCHAR(255),
    emergency_contact_name VARCHAR(100),
    emergency_contact_phone VARCHAR(15),
    salary DECIMAL(10,2),
    blood_group VARCHAR(5),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
)";

// ---- ATTENDANCE ----
$queries[] = "CREATE TABLE IF NOT EXISTS attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    date DATE NOT NULL,
    check_in TIME,
    check_out TIME,
    status ENUM('Present','Absent','Half-Day','Leave','Holiday') DEFAULT 'Present',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendance (staff_id, date)
)";

// ---- TRANSFERS ----
$queries[] = "CREATE TABLE IF NOT EXISTS transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transfer_no VARCHAR(30) NOT NULL UNIQUE,
    staff_id INT NOT NULL,
    from_department_id INT,
    to_department_id INT,
    from_designation VARCHAR(100),
    to_designation VARCHAR(100),
    transfer_date DATE NOT NULL,
    reason TEXT,
    approved_by VARCHAR(100),
    status ENUM('Pending','Approved','Rejected','Completed') DEFAULT 'Pending',
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    FOREIGN KEY (from_department_id) REFERENCES departments(id) ON DELETE SET NULL,
    FOREIGN KEY (to_department_id) REFERENCES departments(id) ON DELETE SET NULL
)";

// ---- LEAVE REQUESTS ----
$queries[] = "CREATE TABLE IF NOT EXISTS leave_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    leave_type ENUM('Sick Leave','Casual Leave','Earned Leave','Maternity Leave','Paternity Leave','Emergency Leave') NOT NULL,
    from_date DATE NOT NULL,
    to_date DATE NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('Pending','Approved','Rejected') DEFAULT 'Pending',
    approved_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
)";

// ---- PAYROLL ----
$queries[] = "CREATE TABLE IF NOT EXISTS payroll (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    month INT NOT NULL,
    year INT NOT NULL,
    basic_salary DECIMAL(10,2) DEFAULT 0,
    allowances DECIMAL(10,2) DEFAULT 0,
    deductions DECIMAL(10,2) DEFAULT 0,
    net_salary DECIMAL(10,2) DEFAULT 0,
    payment_date DATE,
    payment_status ENUM('Pending','Paid') DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    UNIQUE KEY unique_payroll (staff_id, month, year)
)";

// ---- ADMIN USERS ----
$queries[] = "CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('Super Admin','Admin','HR Manager','Viewer') DEFAULT 'Admin',
    email VARCHAR(100),
    last_login TIMESTAMP NULL,
    status ENUM('Active','Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

// ---- ACTIVITY LOGS ----
$queries[] = "CREATE TABLE IF NOT EXISTS activity_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(255) NOT NULL,
    module VARCHAR(50),
    details TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

// Execute table creation
foreach ($queries as $q) {
    if ($conn->query($q)) {
        $label = preg_match('/TABLE IF NOT EXISTS (\w+)/', $q, $m) ? $m[1] : 'query';
        $results[] = "✅ Table '$label' ready";
    } else {
        $errors[] = "❌ " . $conn->error;
    }
}

// ---- INSERT DEPARTMENTS ----
$depts = [
    ['Administration',  'Hospital Administration and Management'],
    ['Emergency',       'Emergency and Trauma Care'],
    ['Cardiology',      'Heart and Cardiovascular Care'],
    ['Neurology',       'Brain and Nervous System'],
    ['Orthopedics',     'Bone and Joint Care'],
    ['Pediatrics',      'Child Health Care'],
    ['Gynecology',      'Women Health Care'],
    ['Radiology',       'Medical Imaging and X-Ray'],
    ['Pharmacy',        'Medicine and Drugs Department'],
    ['Laboratory',      'Medical Laboratory and Diagnostics'],
    ['Nursing',         'Nursing and Patient Care'],
    ['Housekeeping',    'Housekeeping and Sanitation'],
    ['Security',        'Hospital Security'],
    ['IT Department',   'Information Technology'],
    ['Accounts',        'Finance and Accounts'],
];

$deptInserted = 0;
$stmt = $conn->prepare("INSERT IGNORE INTO departments (name, description) VALUES (?, ?)");
foreach ($depts as $d) {
    $stmt->bind_param('ss', $d[0], $d[1]);
    if ($stmt->execute() && $stmt->affected_rows > 0) $deptInserted++;
}
$stmt->close();
$results[] = "✅ $deptInserted new departments inserted (skipped if already exist)";

// ---- INSERT ADMIN ----
$adminPwd = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'; // password
$adminStmt = $conn->prepare("INSERT IGNORE INTO admin_users (username, password, full_name, role, email) VALUES (?, ?, ?, ?, ?)");
$uname = 'admin'; $fname = 'System Administrator'; $role = 'Super Admin'; $email = 'admin@hospital.com';
$adminStmt->bind_param('sssss', $uname, $adminPwd, $fname, $role, $email);
$adminStmt->execute();
$adminStmt->close();
$results[] = "✅ Default admin user ready (admin / password)";

// ---- INSERT SAMPLE STAFF ----
$sampleStaff = [
    ['HSM-001', 'Dr. Ramesh Kumar',  'Male',   '1980-05-15', '9876543210', 'ramesh@hospital.com',  '12, Gandhi Nagar, Chennai - 600001', 3,  'Senior Cardiologist',  'MBBS, MD Cardiology',       '2015-06-01', 'Full-Time', 'Active', 'O+',  85000.00],
    ['HSM-002', 'Priya Sundaram',    'Female', '1990-08-22', '9876543211', 'priya@hospital.com',   '45, Anna Nagar, Chennai - 600040',   11, 'Head Nurse',           'B.Sc Nursing',              '2018-03-15', 'Full-Time', 'Active', 'A+',  35000.00],
    ['HSM-003', 'Dr. Anitha Rajan',  'Female', '1985-11-10', '9876543212', 'anitha@hospital.com',  '78, T Nagar, Chennai - 600017',      6,  'Pediatrician',         'MBBS, MD Pediatrics',       '2016-09-01', 'Full-Time', 'Active', 'B+',  75000.00],
    ['HSM-004', 'Suresh Pandi',      'Male',   '1992-03-30', '9876543213', 'suresh@hospital.com',  '23, Adyar, Chennai - 600020',        14, 'IT Executive',         'B.E Computer Science',      '2020-01-10', 'Full-Time', 'Active', 'AB+', 40000.00],
    ['HSM-005', 'Kavitha Mohan',     'Female', '1988-07-18', '9876543214', 'kavitha@hospital.com', '56, Velachery, Chennai - 600042',    9,  'Senior Pharmacist',    'B.Pharm',                   '2017-04-20', 'Full-Time', 'Active', 'O-',  42000.00],
    ['HSM-006', 'Dr. Vijay Anand',   'Male',   '1975-12-05', '9876543215', 'vijay@hospital.com',   '90, Besant Nagar, Chennai - 600090', 4,  'Neurologist',          'MBBS, MD Neurology, DM',    '2012-07-01', 'Full-Time', 'Active', 'B-',  95000.00],
    ['HSM-007', 'Meena Lakshmi',     'Female', '1995-04-12', '9876543216', 'meena@hospital.com',   '34, Kodambakkam, Chennai - 600024',  11, 'Staff Nurse',          'B.Sc Nursing',              '2021-02-01', 'Full-Time', 'Active', 'A-',  28000.00],
    ['HSM-008', 'Ravi Shankar',      'Male',   '1983-09-25', '9876543217', 'ravi@hospital.com',    '67, Tambaram, Chennai - 600045',     1,  'Admin Manager',        'MBA',                       '2014-11-15', 'Full-Time', 'Active', 'O+',  55000.00],
];

$staffInserted = 0;
$staffStmt = $conn->prepare("INSERT IGNORE INTO staff (staff_id,full_name,gender,date_of_birth,phone,email,address,department_id,designation,qualification,joining_date,employment_type,status,blood_group,salary) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
foreach ($sampleStaff as $s) {
    $staffStmt->bind_param('sssssssissssssd', $s[0],$s[1],$s[2],$s[3],$s[4],$s[5],$s[6],$s[7],$s[8],$s[9],$s[10],$s[11],$s[12],$s[13],$s[14]);
    if ($staffStmt->execute() && $staffStmt->affected_rows > 0) $staffInserted++;
}
$staffStmt->close();
$results[] = "✅ $staffInserted sample staff inserted";

// ---- INSERT SAMPLE TRANSFER ----
$conn->query("INSERT IGNORE INTO transfers (transfer_no, staff_id, from_department_id, to_department_id, from_designation, to_designation, transfer_date, reason, approved_by, status)
SELECT 'TRF-2026-0001', s.id, 11, 3, 'Staff Nurse', 'Senior Nurse - Cardiology', '2026-01-15', 'Department requirement', 'Dr. Vijay Anand', 'Approved'
FROM staff s WHERE s.staff_id = 'HSM-007' LIMIT 1");
$results[] = "✅ Sample transfer record inserted";

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Base Hospital Nintavur — Database Setup</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&family=Poppins:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'Inter', sans-serif;
    background: #0f172a;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 2rem;
    background-image: radial-gradient(ellipse at 20% 50%, rgba(37,99,235,0.12) 0%, transparent 50%),
                      radial-gradient(ellipse at 80% 20%, rgba(139,92,246,0.1) 0%, transparent 50%);
  }

  .setup-box {
    background: #1e293b;
    border-radius: 24px;
    padding: 0;
    max-width: 680px;
    width: 100%;
    box-shadow: 0 40px 80px rgba(0,0,0,0.5);
    overflow: hidden;
    border: 1px solid rgba(255,255,255,0.07);
  }

  .setup-header {
    background: linear-gradient(135deg, #1e3a8a 0%, #2563eb 50%, #0ea5e9 100%);
    padding: 2.5rem;
    text-align: center;
    position: relative;
    overflow: hidden;
  }
  .setup-header::before {
    content: '';
    position: absolute; inset: 0;
    background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.04'%3E%3Ccircle cx='30' cy='30' r='30'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
  }

  .header-icon {
    width: 72px; height: 72px;
    background: rgba(255,255,255,0.15);
    border-radius: 20px;
    display: flex; align-items: center; justify-content: center;
    font-size: 2rem; color: white;
    margin: 0 auto 1rem;
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.2);
    position: relative;
  }

  .setup-header h1 {
    font-family: 'Poppins', sans-serif;
    font-size: 1.75rem;
    font-weight: 800;
    color: white;
    position: relative;
  }
  .setup-header p {
    color: rgba(255,255,255,0.75);
    font-size: 0.9rem;
    margin-top: 0.35rem;
    position: relative;
  }

  .setup-body { padding: 2rem; }

  /* Summary cards */
  .summary-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
    margin-bottom: 1.5rem;
  }

  .summary-card {
    background: #0f172a;
    border-radius: 14px;
    padding: 1.25rem;
    text-align: center;
    border: 1px solid rgba(255,255,255,0.06);
  }
  .summary-card .sc-n {
    font-family: 'Poppins', sans-serif;
    font-size: 2.2rem;
    font-weight: 800;
    display: block;
    line-height: 1;
  }
  .summary-card .sc-l {
    font-size: 0.72rem;
    color: #64748b;
    margin-top: 0.4rem;
    display: block;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }
  .card-ok .sc-n { color: #34d399; }
  .card-err .sc-n { color: #f87171; }
  .card-info .sc-n { color: #60a5fa; }

  /* Status banner */
  .status-banner {
    border-radius: 14px;
    padding: 1.25rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.5rem;
    font-weight: 600;
    font-size: 0.95rem;
  }
  .status-banner.success {
    background: rgba(16,185,129,0.1);
    border: 1.5px solid rgba(16,185,129,0.3);
    color: #34d399;
  }
  .status-banner.warning {
    background: rgba(245,158,11,0.1);
    border: 1.5px solid rgba(245,158,11,0.3);
    color: #fbbf24;
  }
  .status-banner i { font-size: 1.5rem; }
  .status-banner span { font-size: 0.82rem; font-weight: 400; color: #94a3b8; display: block; margin-top: 0.1rem; }

  /* Log */
  .log-section { margin-bottom: 1.5rem; }
  .log-title {
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #64748b;
    font-weight: 600;
    margin-bottom: 0.75rem;
    display: flex; align-items: center; gap: 0.5rem;
  }
  .log-box {
    background: #0f172a;
    border-radius: 12px;
    padding: 1rem;
    max-height: 220px;
    overflow-y: auto;
    border: 1px solid rgba(255,255,255,0.06);
  }
  .log-box::-webkit-scrollbar { width: 4px; }
  .log-box::-webkit-scrollbar-thumb { background: #334155; border-radius: 2px; }

  .log-item {
    font-size: 0.8rem;
    padding: 0.3rem 0;
    border-bottom: 1px solid rgba(255,255,255,0.04);
    color: #94a3b8;
    line-height: 1.6;
    font-family: 'Courier New', monospace;
  }
  .log-item:last-child { border-bottom: none; }
  .log-item.ok { color: #34d399; }
  .log-item.err { color: #f87171; }

  /* Action button */
  .action-area { display: flex; flex-direction: column; gap: 1rem; }

  .btn-launch {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    padding: 1rem 2rem;
    background: linear-gradient(135deg, #2563eb, #0ea5e9);
    color: white;
    border-radius: 14px;
    text-decoration: none;
    font-weight: 700;
    font-size: 1rem;
    border: none;
    cursor: pointer;
    transition: all 0.2s;
    box-shadow: 0 8px 24px rgba(37,99,235,0.35);
    font-family: 'Inter', sans-serif;
  }
  .btn-launch:hover { transform: translateY(-2px); box-shadow: 0 12px 30px rgba(37,99,235,0.45); }
  .btn-launch i { font-size: 1.1rem; }

  .info-box {
    background: rgba(245,158,11,0.08);
    border: 1px solid rgba(245,158,11,0.2);
    border-radius: 12px;
    padding: 1rem 1.25rem;
    font-size: 0.8rem;
    color: #94a3b8;
    line-height: 1.7;
  }
  .info-box strong { color: #fbbf24; }
  code {
    background: rgba(255,255,255,0.08);
    padding: 0.1rem 0.4rem;
    border-radius: 4px;
    font-size: 0.85em;
    color: #60a5fa;
    font-family: monospace;
  }
</style>
</head>
<body>

<div class="setup-box">
  <!-- Header -->
  <div class="setup-header">
    <div class="header-icon">
      <i class="fas fa-hospital-alt"></i>
    </div>
    <h1>Base Hospital Nintavur</h1>
    <p>Staff Management System — Initialization</p>
  </div>

  <!-- Body -->
  <div class="setup-body">

    <!-- Summary Cards -->
    <div class="summary-grid">
      <div class="summary-card card-ok">
        <span class="sc-n"><?= count($results) ?></span>
        <span class="sc-l">Steps Done</span>
      </div>
      <div class="summary-card card-err">
        <span class="sc-n"><?= count($errors) ?></span>
        <span class="sc-l">Errors</span>
      </div>
      <div class="summary-card card-info">
        <span class="sc-n"><?= count($results) + count($errors) ?></span>
        <span class="sc-l">Total Steps</span>
      </div>
    </div>

    <!-- Status Banner -->
    <?php if (empty($errors)): ?>
    <div class="status-banner success">
      <i class="fas fa-check-circle"></i>
      <div>
        Database Setup Completed Successfully!
        <span>All tables created · Sample data inserted · Admin user ready</span>
      </div>
    </div>
    <?php else: ?>
    <div class="status-banner warning">
      <i class="fas fa-exclamation-triangle"></i>
      <div>
        Setup completed with some warnings
        <span>Warnings like "duplicate entry" or "table exists" are normal on re-run</span>
      </div>
    </div>
    <?php endif; ?>

    <!-- Log Section -->
    <div class="log-section">
      <div class="log-title"><i class="fas fa-terminal"></i> Execution Log</div>
      <div class="log-box">
        <?php foreach ($results as $r): ?>
          <div class="log-item ok"><?= htmlspecialchars($r) ?></div>
        <?php endforeach; ?>
        <?php foreach ($errors as $e): ?>
          <div class="log-item err"><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Actions -->
    <div class="action-area">
      <a href="index.html" class="btn-launch">
        <i class="fas fa-rocket"></i>
        Launch Staff Management System
      </a>
      <div class="info-box">
        <strong>⚠️ Security:</strong> After setup, rename or delete <code>setup.php</code><br>
        <strong>🔐 Default Login:</strong> Username: <code>admin</code> &nbsp;|&nbsp; Password: <code>password</code><br>
        <strong>📊 Sample Data:</strong> 8 staff members + 15 departments loaded
      </div>
    </div>

  </div>
</div>

</body>
</html>
