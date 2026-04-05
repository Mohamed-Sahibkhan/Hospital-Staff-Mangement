<?php
require_once '../config/database.php';

$conn = getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        if ($action === 'list') {
            $search = $_GET['search'] ?? '';
            $department = $_GET['department'] ?? '';
            $status = $_GET['status'] ?? '';
            $page = max(1, intval($_GET['page'] ?? 1));
            $limit = intval($_GET['limit'] ?? 10);
            $offset = ($page - 1) * $limit;

            $where = ['1=1'];
            $params = [];
            $types = '';

            if (!empty($search)) {
                $where[] = "(s.full_name LIKE ? OR s.staff_id LIKE ? OR s.phone LIKE ? OR s.email LIKE ? OR s.designation LIKE ?)";
                $searchTerm = "%$search%";
                $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
                $types .= 'sssss';
            }
            if (!empty($department)) {
                $where[] = "s.department_id = ?";
                $params[] = $department;
                $types .= 'i';
            }
            if (!empty($status)) {
                $where[] = "s.status = ?";
                $params[] = $status;
                $types .= 's';
            }

            $whereClause = implode(' AND ', $where);
            $countQuery = "SELECT COUNT(*) as total FROM staff s WHERE $whereClause";
            $dataQuery = "SELECT s.*, d.name as department_name FROM staff s LEFT JOIN departments d ON s.department_id = d.id WHERE $whereClause ORDER BY s.created_at DESC LIMIT ? OFFSET ?";

            if (!empty($params)) {
                $countStmt = $conn->prepare($countQuery);
                $countStmt->bind_param($types, ...$params);
                $countStmt->execute();
                $countResult = $countStmt->get_result()->fetch_assoc();
                $total = $countResult['total'];

                $dataStmt = $conn->prepare($dataQuery);
                $params[] = $limit;
                $params[] = $offset;
                $types .= 'ii';
                $dataStmt->bind_param($types, ...$params);
                $dataStmt->execute();
                $result = $dataStmt->get_result();
            } else {
                $countResult = $conn->query($countQuery)->fetch_assoc();
                $total = $countResult['total'];
                $result = $conn->query("SELECT s.*, d.name as department_name FROM staff s LEFT JOIN departments d ON s.department_id = d.id WHERE $whereClause ORDER BY s.created_at DESC LIMIT $limit OFFSET $offset");
            }

            $staff = [];
            while ($row = $result->fetch_assoc()) {
                $staff[] = $row;
            }

            // ---- Added CSV Export Logic ----
            if (isset($_GET['format']) && $_GET['format'] === 'csv') {
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename=staff_export_' . date('Y-m-d') . '.csv');
                $output = fopen('php://output', 'w');
                
                // Add UTF-8 BOM for Excel compatibility
                fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
                
                // Header row
                fputcsv($output, ['Staff ID', 'Full Name', 'Gender', 'Phone', 'Email', 'Department', 'Designation', 'Joining Date', 'Status', 'Salary', 'Qualification']);
                
                foreach ($staff as $s) {
                    fputcsv($output, [
                        $s['staff_id'], $s['full_name'], $s['gender'], 
                        $s['phone'], $s['email'], $s['department_name'], 
                        $s['designation'], $s['joining_date'], $s['status'],
                        $s['salary'], $s['qualification']
                    ]);
                }
                fclose($output);
                exit();
            }

            echo json_encode([
                'success' => true,
                'data' => $staff,
                'total' => intval($total),
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit)
            ]);

        } elseif ($action === 'get' && isset($_GET['id'])) {
            $id = intval($_GET['id']);
            $stmt = $conn->prepare("SELECT s.*, d.name as department_name FROM staff s LEFT JOIN departments d ON s.department_id = d.id WHERE s.id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();

            if ($result) {
                echo json_encode(['success' => true, 'data' => $result]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Staff not found']);
            }

        } elseif ($action === 'stats') {
            $totalStaff = $conn->query("SELECT COUNT(*) as cnt FROM staff WHERE status = 'Active'")->fetch_assoc()['cnt'];
            $totalDepts = $conn->query("SELECT COUNT(DISTINCT department_id) as cnt FROM staff WHERE status = 'Active'")->fetch_assoc()['cnt'];
            $newThisMonth = $conn->query("SELECT COUNT(*) as cnt FROM staff WHERE MONTH(joining_date) = MONTH(CURDATE()) AND YEAR(joining_date) = YEAR(CURDATE())")->fetch_assoc()['cnt'];
            $transferred = $conn->query("SELECT COUNT(*) as cnt FROM staff WHERE status = 'Transferred'")->fetch_assoc()['cnt'];
            $pendingTransfers = $conn->query("SELECT COUNT(*) as cnt FROM transfers WHERE status = 'Pending'")->fetch_assoc()['cnt'];
            $pendingLeaves = $conn->query("SELECT COUNT(*) as cnt FROM leave_requests WHERE status = 'Pending'")->fetch_assoc()['cnt'];
            $deptStats = $conn->query("SELECT d.name, COUNT(s.id) as count FROM departments d LEFT JOIN staff s ON d.id = s.department_id AND s.status='Active' GROUP BY d.id, d.name ORDER BY count DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
            $recentStaff = $conn->query("SELECT s.staff_id, s.full_name, s.designation, d.name as dept, s.joining_date FROM staff s LEFT JOIN departments d ON s.department_id = d.id ORDER BY s.created_at DESC LIMIT 5")->fetch_all(MYSQLI_ASSOC);
            $statusStats = $conn->query("SELECT status, COUNT(*) as cnt FROM staff GROUP BY status")->fetch_all(MYSQLI_ASSOC);

            echo json_encode([
                'success' => true,
                'data' => [
                    'total_staff' => intval($totalStaff),
                    'total_departments' => intval($totalDepts),
                    'new_this_month' => intval($newThisMonth),
                    'transferred' => intval($transferred),
                    'pending_transfers' => intval($pendingTransfers),
                    'pending_leaves' => intval($pendingLeaves),
                    'dept_stats' => $deptStats,
                    'recent_staff' => $recentStaff,
                    'status_stats' => $statusStats
                ]
            ]);
        }
        break;

    case 'POST':
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        if (!$data) $data = $_POST;

        // Validate required fields
        $required = ['full_name', 'gender', 'date_of_birth', 'phone', 'address', 'designation', 'joining_date', 'department_id'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                echo json_encode(['success' => false, 'message' => "Field '$field' is required"]);
                exit();
            }
        }

        $staff_id = generateStaffId($conn);
        $sql = "INSERT INTO staff (staff_id, full_name, gender, date_of_birth, phone, email, address, department_id, designation, qualification, joining_date, employment_type, status, blood_group, salary, emergency_contact_name, emergency_contact_phone) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
            exit();
        }

        $dept_id = intval($data['department_id']);
        $salary = !empty($data['salary']) ? $data['salary'] : null;

        $stmt->bind_param('sssssssisssssssss',
            $staff_id, $data['full_name'], $data['gender'], $data['date_of_birth'],
            $data['phone'], $data['email'], $data['address'], $dept_id,
            $data['designation'], $data['qualification'], $data['joining_date'],
            $data['employment_type'], $data['status'], $data['blood_group'],
            $salary, $data['emergency_contact_name'], $data['emergency_contact_phone']
        );

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Staff added successfully', 'staff_id' => $staff_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Execute failed: ' . $stmt->error]);
        }
        break;

    case 'PUT':
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        $id = intval($_GET['id'] ?? 0);

        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid staff ID']);
            exit();
        }

        $sql = "UPDATE staff SET full_name=?, gender=?, date_of_birth=?, phone=?, email=?, address=?, department_id=?, designation=?, qualification=?, employment_type=?, status=?, blood_group=?, salary=?, emergency_contact_name=?, emergency_contact_phone=? WHERE id=?";
        
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
            exit();
        }

        $dept_id = intval($data['department_id']);
        $salary = !empty($data['salary']) ? $data['salary'] : null;

        $stmt->bind_param('sssssssisssssssi',
            $data['full_name'], $data['gender'], $data['date_of_birth'],
            $data['phone'], $data['email'], $data['address'], $dept_id,
            $data['designation'], $data['qualification'], $data['employment_type'],
            $data['status'], $data['blood_group'], $salary,
            $data['emergency_contact_name'], $data['emergency_contact_phone'], $id
        );

        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Staff updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Execute failed: ' . $stmt->error]);
        }
        break;

    case 'DELETE':
        $id = intval($_GET['id'] ?? 0);
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            exit();
        }

        $stmt = $conn->prepare("DELETE FROM staff WHERE id = ?");
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Staff deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete: ' . $conn->error]);
        }
        break;
}

$conn->close();
?>
