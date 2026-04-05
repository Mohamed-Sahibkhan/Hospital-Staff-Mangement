<?php
require_once '../config/database.php';

$conn = getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        if ($action === 'list') {
            $search = $_GET['search'] ?? '';
            $status = $_GET['status'] ?? '';
            $from_dept = $_GET['from_dept'] ?? '';
            $page = max(1, intval($_GET['page'] ?? 1));
            $limit = intval($_GET['limit'] ?? 10);
            $offset = ($page - 1) * $limit;

            $where = ['1=1'];
            $params = [];
            $types = '';

            if (!empty($search)) {
                $where[] = "(s.full_name LIKE ? OR t.transfer_no LIKE ? OR s.staff_id LIKE ?)";
                $st = "%$search%";
                $params = array_merge($params, [$st, $st, $st]);
                $types .= 'sss';
            }
            if (!empty($status)) {
                $where[] = "t.status = ?";
                $params[] = $status;
                $types .= 's';
            }
            if (!empty($from_dept)) {
                $where[] = "t.from_department_id = ?";
                $params[] = $from_dept;
                $types .= 'i';
            }

            $whereClause = implode(' AND ', $where);
            $countQuery = "SELECT COUNT(*) as total FROM transfers t JOIN staff s ON t.staff_id = s.id WHERE $whereClause";
            $dataQuery = "SELECT t.*, s.full_name, s.staff_id as sid, s.designation,
                            fd.name as from_dept_name, td.name as to_dept_name
                          FROM transfers t
                          JOIN staff s ON t.staff_id = s.id
                          LEFT JOIN departments fd ON t.from_department_id = fd.id
                          LEFT JOIN departments td ON t.to_department_id = td.id
                          WHERE $whereClause ORDER BY t.created_at DESC LIMIT ? OFFSET ?";

            if (!empty($params)) {
                $countStmt = $conn->prepare($countQuery);
                $countStmt->bind_param($types, ...$params);
                $countStmt->execute();
                $total = $countStmt->get_result()->fetch_assoc()['total'];

                $params[] = $limit;
                $params[] = $offset;
                $types .= 'ii';
                $dataStmt = $conn->prepare($dataQuery);
                $dataStmt->bind_param($types, ...$params);
                $dataStmt->execute();
                $result = $dataStmt->get_result();
            } else {
                $total = $conn->query($countQuery)->fetch_assoc()['total'];
                $result = $conn->query(str_replace('LIMIT ? OFFSET ?', "LIMIT $limit OFFSET $offset", $dataQuery));
            }

            $transfers = [];
            while ($row = $result->fetch_assoc()) {
                $transfers[] = $row;
            }

            echo json_encode([
                'success' => true,
                'data' => $transfers,
                'total' => intval($total),
                'page' => $page,
                'limit' => $limit,
                'pages' => ceil($total / $limit)
            ]);

        } elseif ($action === 'get' && isset($_GET['id'])) {
            $id = intval($_GET['id']);
            $stmt = $conn->prepare("SELECT t.*, s.full_name, s.staff_id as sid, s.designation,
                fd.name as from_dept_name, td.name as to_dept_name
                FROM transfers t
                JOIN staff s ON t.staff_id = s.id
                LEFT JOIN departments fd ON t.from_department_id = fd.id
                LEFT JOIN departments td ON t.to_department_id = td.id
                WHERE t.id = ?");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            echo json_encode($result ? ['success' => true, 'data' => $result] : ['success' => false, 'message' => 'Not found']);
        }
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) $data = $_POST;

        $required = ['staff_id', 'to_department_id', 'transfer_date'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                echo json_encode(['success' => false, 'message' => "Field '$field' is required"]);
                exit();
            }
        }

        // Get current staff department
        $res = $conn->query("SELECT department_id, designation FROM staff WHERE id = " . intval($data['staff_id']));
        $staffRow = $res ? $res->fetch_assoc() : null;
        
        if (!$staffRow) {
            echo json_encode(['success' => false, 'message' => "Staff member not found"]);
            exit();
        }

        $from_dept = $staffRow['department_id'];
        $from_desig = $staffRow['designation'] ?? '';

        $transfer_no = generateTransferNo($conn);

        $stmt = $conn->prepare("INSERT INTO transfers (transfer_no, staff_id, from_department_id, to_department_id, from_designation, to_designation, transfer_date, reason, approved_by, status, remarks) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        
        $staff_id = intval($data['staff_id']);
        $to_dept = intval($data['to_department_id']);
        $transfer_status = $data['status'] ?? 'Pending';
        $to_desig = $data['to_designation'] ?? $from_desig;
        $transfer_date = $data['transfer_date'];
        $reason = $data['reason'] ?? '';
        $approved_by = $data['approved_by'] ?? '';
        $remarks = $data['remarks'] ?? '';

        $stmt = $conn->prepare("INSERT INTO transfers (transfer_no, staff_id, from_department_id, to_department_id, from_designation, to_designation, transfer_date, reason, approved_by, status, remarks) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
            exit();
        }

        $stmt->bind_param('siiisssssss',
            $transfer_no, $staff_id, $from_dept, $to_dept,
            $from_desig, $to_desig, $transfer_date, $reason,
            $approved_by, $transfer_status, $remarks
        );

        if ($stmt->execute()) {
            // If approved, update staff department
            if ($transfer_status === 'Approved' || $transfer_status === 'Completed') {
                $safe_to_desig = $conn->real_escape_string($to_desig);
                $conn->query("UPDATE staff SET department_id = $to_dept, designation = '$safe_to_desig', status = 'Active' WHERE id = $staff_id");
            }
            echo json_encode(['success' => true, 'message' => 'Transfer created successfully', 'transfer_no' => $transfer_no]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Execute failed: ' . $stmt->error]);
        }
        break;

    case 'PUT':
        $data = json_decode(file_get_contents('php://input'), true);
        $id = intval($_GET['id'] ?? 0);

        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'Invalid ID']);
            exit();
        }

        $status = $data['status'] ?? 'Pending';
        $approved_by = $data['approved_by'] ?? '';
        $remarks = $data['remarks'] ?? '';
        $to_designation = $data['to_designation'] ?? '';

        $stmt = $conn->prepare("UPDATE transfers SET status=?, approved_by=?, remarks=?, to_designation=? WHERE id=?");
        
        if (!$stmt) {
            echo json_encode(['success' => false, 'message' => 'Prepare failed: ' . $conn->error]);
            exit();
        }

        $stmt->bind_param('ssssi', $status, $approved_by, $remarks, $to_designation, $id);

        if ($stmt->execute()) {
            // If approved, update staff record
            if ($status === 'Approved' || $status === 'Completed') {
                $transfer = $conn->query("SELECT * FROM transfers WHERE id = $id")->fetch_assoc();
                if ($transfer) {
                    $staff_id = intval($transfer['staff_id']);
                    $to_dept = intval($transfer['to_department_id']);
                    $new_desig = $to_destination ?: $transfer['to_designation'];
                    $safe_desig = $conn->real_escape_string($new_desig);
                    $conn->query("UPDATE staff SET department_id = $to_dept, designation = '$safe_desig', status = 'Active' WHERE id = $staff_id");
                }
            }
            echo json_encode(['success' => true, 'message' => 'Transfer updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Execute failed: ' . $stmt->error]);
        }
        break;

    case 'DELETE':
        $id = intval($_GET['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM transfers WHERE id = ?");
        $stmt->bind_param('i', $id);
        echo json_encode($stmt->execute() ? ['success' => true, 'message' => 'Deleted'] : ['success' => false, 'message' => $conn->error]);
        break;
}

$conn->close();
?>
