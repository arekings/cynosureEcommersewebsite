<?php
// admin-security.php
function validateAdminAccess($required_role = ROLE_ADMIN)
{
    if (!isset($_SESSION['admin'])) {
        header('Location: login.php');
        exit;
    }

    $admin_role = $_SESSION['admin']['role'];
    $role_hierarchy = [ROLE_MODERATOR, ROLE_ADMIN, ROLE_SUPER_ADMIN];

    if (array_search($admin_role, $role_hierarchy) < array_search($required_role, $role_hierarchy)) {
        $_SESSION['error'] = 'Insufficient permissions.';
        header('Location: index.php');
        exit;
    }
}

function logAdminAction($conn, $action, $description = null)
{
    $query = "INSERT INTO admin_logs (admin_id, action, description, ip_address, user_agent) 
              VALUES (:admin_id, :action, :description, :ip_address, :user_agent)";

    $stmt = $conn->prepare($query);
    $stmt->bindParam(':admin_id', $_SESSION['admin']['id']);
    $stmt->bindParam(':action', $action);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':ip_address', $_SERVER['REMOTE_ADDR']);
    $stmt->bindParam(':user_agent', $_SERVER['HTTP_USER_AGENT']);

    return $stmt->execute();
}
