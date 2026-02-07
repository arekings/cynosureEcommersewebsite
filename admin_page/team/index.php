<?php
$is_admin_page = true;
$page_title = "Team Management";
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('team/');
validateAdminRole();

$database = new Database();
$conn = $database->getConnection();

// Handle delete action
if (isset($_GET['delete']) && hasAdminPermission('manage_settings')) {
    $id = intval($_GET['delete']);
    try {
        // Get team member info for logging
        $stmt = $conn->prepare("SELECT name FROM team_members WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        $member = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Delete team member
        $stmt = $conn->prepare("DELETE FROM team_members WHERE id = :id");
        $stmt->bindParam(':id', $id);
        $stmt->execute();
        
        $_SESSION['success'] = 'Team member deleted successfully!';
        logAdminAction($conn, 'team_delete', "Deleted team member: " . ($member['name'] ?? 'Unknown'));
    } catch (Exception $e) {
        $_SESSION['error'] = 'Error deleting team member: ' . $e->getMessage();
    }
    header('Location: index.php');
    exit;
}

// Get all team members
$query = "SELECT * FROM team_members ORDER BY sort_order ASC, created_at ASC";
$stmt = $conn->prepare($query);
$stmt->execute();
$team_members = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.14.0/Sortable.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Sortable/1.14.0/Sortable.min.js"></script>
</head>

<body class="bg-gray-100">
    <?php include '../header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-6xl mx-auto">
            <div class="flex flex-col md:flex-row md:items-center justify-between mb-6">
                <div class="flex items-center mb-4 md:mb-0">
                    <a href="../index.php" class="text-blue-600 hover:text-blue-800 mr-4">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <h1 class="text-3xl font-bold text-gray-800">Leadership Team</h1>
                </div>
                <?php if (hasWriteAccess('settings')): ?>
                    <a href="add.php" class="bg-gradient-to-r from-purple-600 to-pink-600 text-white px-6 py-2 rounded-lg hover:from-purple-700 hover:to-pink-700 transition-all shadow-lg">
                        <i class="fas fa-plus mr-2"></i>Add Team Member
                    </a>
                <?php endif; ?>
            </div>

            <!-- Messages -->
            <?php if (isset($_SESSION['success'])): ?>
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center">
                    <i class="fas fa-check-circle mr-2"></i>
                    <?php echo $_SESSION['success'];
                    unset($_SESSION['success']); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6 flex items-center">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <?php echo $_SESSION['error'];
                    unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <!-- Team Members Grid -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="bg-gradient-to-r from-purple-600 to-pink-600 p-5">
                    <h2 class="text-lg font-semibold text-white flex items-center">
                        <i class="fas fa-users mr-2"></i>Team Members
                    </h2>
                    <p class="text-purple-100 text-sm mt-1">Manage your leadership team members</p>
                </div>
                
                <div class="p-6">
                    <?php if (!empty($team_members)): ?>
                        <div id="team-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <?php foreach ($team_members as $member): ?>
                                <div class="team-card bg-white rounded-xl shadow-md border border-gray-200 overflow-hidden hover:shadow-xl transition-all duration-300" data-id="<?php echo $member['id']; ?>">
                                    <div class="relative h-48 bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center">
                                        <?php if ($member['image_url']): ?>
                                            <img src="../../<?php echo $member['image_url']; ?>" 
                                                 alt="<?php echo htmlspecialchars($member['name']); ?>"
                                                 class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <div class="w-24 h-24 bg-white/20 backdrop-blur-sm rounded-full flex items-center justify-center">
                                                <span class="text-white text-3xl font-bold">
                                                    <?php echo strtoupper(substr($member['name'], 0, 1)); ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!$member['is_active']): ?>
                                            <div class="absolute top-2 right-2 bg-gray-800 text-white text-xs px-2 py-1 rounded">
                                                Inactive
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="p-5">
                                        <h3 class="text-xl font-bold text-gray-900 mb-1"><?php echo htmlspecialchars($member['name']); ?></h3>
                                        <p class="text-purple-600 font-medium text-sm mb-2"><?php echo htmlspecialchars($member['position']); ?></p>
                                        <?php if ($member['title']): ?>
                                            <p class="text-gray-500 text-xs mb-3"><?php echo htmlspecialchars($member['title']); ?></p>
                                        <?php endif; ?>
                                        <?php if ($member['description']): ?>
                                            <p class="text-gray-600 text-sm line-clamp-2"><?php echo htmlspecialchars($member['description']); ?></p>
                                        <?php endif; ?>
                                        
                                        <div class="flex justify-between items-center mt-4 pt-4 border-t border-gray-100">
                                            <span class="text-xs text-gray-500">
                                                <i class="fas fa-sort mr-1"></i>Order: <?php echo $member['sort_order']; ?>
                                            </span>
                                            <div class="flex space-x-2">
                                                <?php if (hasWriteAccess('settings')): ?>
                                                    <a href="edit.php?id=<?php echo $member['id']; ?>" 
                                                       class="text-blue-600 hover:text-blue-800 text-sm">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="index.php?delete=<?php echo $member['id']; ?>" 
                                                       onclick="return confirm('Are you sure you want to delete this team member?')"
                                                       class="text-red-600 hover:text-red-800 text-sm">
                                                        <i class="fas fa-trash"></i>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <?php if (hasWriteAccess('settings')): ?>
                            <div class="mt-6 p-4 bg-blue-50 rounded-lg">
                                <p class="text-sm text-blue-800">
                                    <i class="fas fa-info-circle mr-2"></i>
                                    Drag and drop cards to reorder team members. Changes will be saved automatically.
                                </p>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="text-center py-12">
                            <div class="w-20 h-20 mx-auto bg-gray-100 rounded-full flex items-center justify-center mb-4">
                                <i class="fas fa-users text-gray-400 text-3xl"></i>
                            </div>
                            <h3 class="text-xl font-semibold text-gray-800 mb-2">No Team Members Yet</h3>
                            <p class="text-gray-600 mb-6">Add your first team member to get started.</p>
                            <?php if (hasWriteAccess('settings')): ?>
                                <a href="add.php" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-purple-600 to-pink-600 text-white rounded-lg hover:from-purple-700 hover:to-pink-700 transition-all shadow-lg">
                                    <i class="fas fa-plus mr-2"></i>Add Team Member
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (hasWriteAccess('settings')): ?>
    <script>
        // Initialize Sortable for team member reordering
        const teamGrid = document.getElementById('team-grid');
        if (teamGrid) {
            new Sortable(teamGrid, {
                animation: 150,
                ghostClass: 'bg-blue-50',
                handle: '.team-card',
                onEnd: function() {
                    updateTeamOrder();
                }
            });
        }

        function updateTeamOrder() {
            const teamCards = document.querySelectorAll('.team-card');
            const order = Array.from(teamCards).map(card => card.getAttribute('data-id'));
            
            // Send order to server
            fetch('update_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ order: order })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update order numbers on cards
                    teamCards.forEach((card, index) => {
                        const orderSpan = card.querySelector('.text-xs.text-gray-500');
                        if (orderSpan) {
                            orderSpan.innerHTML = '<i class="fas fa-sort mr-1"></i>Order: ' + (index + 1);
                        }
                    });
                }
            })
            .catch(error => console.error('Error updating order:', error));
        }
    </script>
    <?php endif; ?>
</body>

</html>
