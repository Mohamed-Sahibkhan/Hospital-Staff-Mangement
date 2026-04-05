<?php
require_once '../config/database.php';

$conn = getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// ---- GET: List attendance ----
if ($method === 'GET' && $action === 'list') {
    $staff_id = intval($_GET['staff_id'] ?? 0);
    $month    = intval($_GET['month'] ?? date('n'));
    $year     = intval($_GET['year'] ?? date('Y'));

    if ($staff_id) {
        $result = $conn->query("SELECT a.*, s.full_name, s.staff_id as sid
            FROM attendance a JOIN staff s ON a.staff_id = s.id
            WHERE a.staff_id = $staff_id AND MONTH(a.date)=$month AND YEAR(a.date)=$year
            ORDER BY a.date DESC");
    } else {
        $result = $conn->query("SELECT a.*, s.full_name, s.staff_id as sid, d.name as dept_name
            FROM attendance a
            JOIN staff s ON a.staff_id = s.id
            LEFT JOIN departments d ON s.department_id = d.id
            WHERE MONTH(a.date)=$month AND YEAR(a.date)=$year
            ORDER BY a.date DESC, s.full_name ASC");
    }
    echo json_encode(['success' => true, 'data' => $result->fetch_all(MYSQLI_ASSOC)]);

// ---- GET: Today's attendance sheet (all active staff) ----
} elseif ($method === 'GET' && $action === 'today_sheet') {
    $date = $conn->real_escape_string($_GET['date'] ?? date('Y-m-d'));
    $dept = intval($_GET['dept'] ?? 0);

    $deptFilter = $dept ? "AND s.department_id = $dept" : "";

    $result = $conn->query("
        SELECT s.id as staff_db_id, s.staff_id as sid, s.full_name, s.designation,
               d.name as dept_name,
               a.id as att_id, a.check_in, a.check_out, a.status, a.remarks
        FROM staff s
        LEFT JOIN departments d ON s.department_id = d.id
        LEFT JOIN attendance a ON a.staff_id = s.id AND a.date = '$date'
        WHERE s.status = 'Active' $deptFilter
        ORDER BY s.full_name ASC
    ");
    echo json_encode(['success' => true, 'data' => $result->fetch_all(MYSQLI_ASSOC)]);

// ---- GET: Summary stats for a month ----
} elseif ($method === 'GET' && $action === 'summary') {
    $month = intval($_GET['month'] ?? date('n'));
    $year  = intval($_GET['year'] ?? date('Y'));

    $total   = $conn->query("SELECT COUNT(*) as c FROM staff WHERE status='Active'")->fetch_assoc()['c'];
    $present = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE status='Present' AND MONTH(date)=$month AND YEAR(date)=$year")->fetch_assoc()['c'];
    $absent  = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE status='Absent' AND MONTH(date)=$month AND YEAR(date)=$year")->fetch_assoc()['c'];
    $leave   = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE status='Leave' AND MONTH(date)=$month AND YEAR(date)=$year")->fetch_assoc()['c'];
    $halfday = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE status='Half-Day' AND MONTH(date)=$month AND YEAR(date)=$year")->fetch_assoc()['c'];

    // Today's stats
    $today = date('Y-m-d');
    $today_present = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE status='Present' AND date='$today'")->fetch_assoc()['c'];
    $today_absent  = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE status='Absent'  AND date='$today'")->fetch_assoc()['c'];
    $today_marked  = $conn->query("SELECT COUNT(*) as c FROM attendance WHERE date='$today'")->fetch_assoc()['c'];

    echo json_encode([
        'success' => true,
        'data' => [
            'total_staff'   => intval($total),
            'present'       => intval($present),
            'absent'        => intval($absent),
            'leave'         => intval($leave),
            'halfday'       => intval($halfday),
            'today_present' => intval($today_present),
            'today_absent'  => intval($today_absent),
            'today_marked'  => intval($today_marked),
        ]
    ]);

// ---- POST: Save / Update attendance for one staff ----
} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (empty($data['staff_id']) || empty($data['date'])) {
        echo json_encode(['success' => false, 'message' => 'staff_id and date required']);
        exit();
    }

    $sid     = intval($data['staff_id']);
    $date    = $conn->real_escape_string($data['date']);
    $status  = $conn->real_escape_string($data['status'] ?? 'Present');
    $cin     = !empty($data['check_in'])  ? "'" . $conn->real_escape_string($data['check_in'])  . "'" : 'NULL';
    $cout    = !empty($data['check_out']) ? "'" . $conn->real_escape_string($data['check_out']) . "'" : 'NULL';
    $remarks = $conn->real_escape_string($data['remarks'] ?? '');

    $sql = "INSERT INTO attendance (staff_id, date, check_in, check_out, status, remarks)
            VALUES ($sid, '$date', $cin, $cout, '$status', '$remarks')
            ON DUPLICATE KEY UPDATE
              check_in  = $cin,
              check_out = $cout,
              status    = '$status',
              remarks   = '$remarks'";

    if ($conn->query($sql)) {
        echo json_encode(['success' => true, 'message' => 'Attendance saved']);
    } else {
        echo json_encode(['success' => false, 'message' => $conn->error]);
    }

// ---- POST bulk: Save attendance for ALL staff at once ----
} elseif ($method === 'PUT' && $action === 'bulk') {
    $data = json_decode(file_get_contents('php://input'), true);
    $records = $data['records'] ?? [];
    $date = $conn->real_escape_string($data['date'] ?? date('Y-m-d'));
    $saved = 0;

    foreach ($records as $rec) {
        $sid    = intval($rec['staff_id']);
        $status = $conn->real_escape_string($rec['status'] ?? 'Present');
        $cin    = !empty($rec['check_in'])  ? "'" . $conn->real_escape_string($rec['check_in'])  . "'" : 'NULL';
        $cout   = !empty($rec['check_out']) ? "'" . $conn->real_escape_string($rec['check_out']) . "'" : 'NULL';
        $rem    = $conn->real_escape_string($rec['remarks'] ?? '');

        $sql = "INSERT INTO attendance (staff_id, date, check_in, check_out, status, remarks)
                VALUES ($sid, '$date', $cin, $cout, '$status', '$rem')
                ON DUPLICATE KEY UPDATE
                  check_in  = $cin,
                  check_out = $cout,
                  status    = '$status',
                  remarks   = '$rem'";
        if ($conn->query($sql)) $saved++;
    }
    echo json_encode(['success' => true, 'message' => "$saved records saved"]);
}

$conn->close();
?>
