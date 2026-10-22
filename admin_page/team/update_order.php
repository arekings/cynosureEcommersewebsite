<?php
$is_admin_page = true;
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('team/');
validateAdminRole();

header('Content-Type: application/json');

require_csrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

if (!hasWriteAccess('settings')) {
    echo json_encode(['success' => false, 'message' => 'Permission denied']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!isset($input['order']) || !is_array($input['order'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid order data']);
    exit;
}

$database = new Database();
$conn = $database->getConnection();

try {
    $conn->beginTransaction();

    foreach ($input['order'] as $index => $member_id) {
        $query = "UPDATE team_members SET sort_order = :sort_order WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->bindParam(':sort_order', $index);
        $stmt->bindParam(':id', $member_id);
        $stmt->execute();
    }

    $conn->commit();

    logAdminAction($conn, 'team_reorder', 'Reordered team members');

    echo json_encode(['success' => true, 'message' => 'Order updated successfully']);
} catch (Exception $e) {
    $conn->rollBack();
    echo json_encode(['success' => false, 'message' => 'Error updating order: ' . $e->getMessage()]);
}
