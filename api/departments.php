<?php
require_once '../config/database.php';

$conn = getConnection();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

if ($method === 'GET' && $action === 'list') {
    $result = $conn->query("SELECT * FROM departments ORDER BY name ASC");
    $departments = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success' => true, 'data' => $departments]);

} elseif ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    if (empty($data['name'])) {
        echo json_encode(['success' => false, 'message' => 'Department name is required']);
        exit();
    }

    $stmt = $conn->prepare("INSERT INTO departments (name, description) VALUES (?, ?)");
    $stmt->bind_param('ss', $data['name'], $data['description'] ?? '');
    echo json_encode($stmt->execute()
        ? ['success' => true, 'message' => 'Department added', 'id' => $conn->insert_id]
        : ['success' => false, 'message' => $conn->error]);

} elseif ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = intval($_GET['id'] ?? 0);
    $stmt = $conn->prepare("UPDATE departments SET name=?, description=? WHERE id=?");
    $stmt->bind_param('ssi', $data['name'], $data['description'] ?? '', $id);
    echo json_encode($stmt->execute() ? ['success' => true, 'message' => 'Updated'] : ['success' => false, 'message' => $conn->error]);

} elseif ($method === 'DELETE') {
    $id = intval($_GET['id'] ?? 0);
    $check = $conn->query("SELECT COUNT(*) as cnt FROM staff WHERE department_id = $id")->fetch_assoc();
    if ($check['cnt'] > 0) {
        echo json_encode(['success' => false, 'message' => 'Cannot delete: Department has staff assigned']);
    } else {
        $stmt = $conn->prepare("DELETE FROM departments WHERE id = ?");
        $stmt->bind_param('i', $id);
        echo json_encode($stmt->execute() ? ['success' => true, 'message' => 'Deleted'] : ['success' => false, 'message' => $conn->error]);
    }
}

$conn->close();
?>
