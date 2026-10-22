<?php
$is_admin_page = true;
$page_title = "Add Team Member";
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('team/');
validateAdminRole();

$database = new Database();
$conn = $database->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $name = trim($_POST['name']);
    $position = trim($_POST['position']);
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $sort_order = intval($_POST['sort_order']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    try {
        // Start transaction
        $conn->beginTransaction();

        // Insert team member
        $query = "INSERT INTO team_members (name, position, title, description, sort_order, is_active) 
                  VALUES (:name, :position, :title, :description, :sort_order, :is_active)";

        $stmt = $conn->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':position', $position);
        $stmt->bindParam(':title', $title);
        $stmt->bindParam(':description', $description);
        $stmt->bindParam(':sort_order', $sort_order);
        $stmt->bindParam(':is_active', $is_active);

        if (!$stmt->execute()) {
            throw new Exception('Failed to add team member');
        }

        $team_member_id = $conn->lastInsertId();

        // Handle image upload
        if (!empty($_FILES['member_image']['name'])) {
            createAssetsDirectory();

            $upload_dir = '../../assets/images/team/';
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $max_size = 5 * 1024 * 1024; // 5MB

            $image = $_FILES['member_image'];

            if ($image['error'] === UPLOAD_ERR_OK) {
                // Check file type
                $file_type = mime_content_type($image['tmp_name']);
                if (!in_array($file_type, $allowed_types)) {
                    throw new Exception('Invalid file type. Only JPG, PNG, GIF, and WebP are allowed.');
                }

                // Check file size
                if ($image['size'] > $max_size) {
                    throw new Exception('File size exceeds 5MB limit.');
                }

                // Generate unique filename
                $file_extension = pathinfo($image['name'], PATHINFO_EXTENSION);
                $filename = 'team-' . $team_member_id . '-' . uniqid() . '.' . $file_extension;
                $file_path = $upload_dir . $filename;

                // Move uploaded file
                if (move_uploaded_file($image['tmp_name'], $file_path)) {
                    $image_url = 'assets/images/team/' . $filename;

                    // Update team member with image URL
                    $query = "UPDATE team_members SET image_url = :image_url WHERE id = :id";
                    $stmt = $conn->prepare($query);
                    $stmt->bindParam(':image_url', $image_url);
                    $stmt->bindParam(':id', $team_member_id);
                    $stmt->execute();
                }
            }
        }

        // Commit transaction
        $conn->commit();

        $_SESSION['success'] = 'Team member added successfully!';
        logAdminAction($conn, 'team_add', "Added new team member: $name (ID: $team_member_id)");
        header('Location: index.php');
        exit;
    } catch (Exception $e) {
        $conn->rollBack();
        $_SESSION['error'] = 'Error: ' . $e->getMessage();
    }
}

// Function to create assets directory structure
function createAssetsDirectory()
{
    $assets_dirs = [
        '../../assets',
        '../../assets/images',
        '../../assets/images/team',
        '../../assets/uploads'
    ];

    foreach ($assets_dirs as $dir) {
        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
        }
    }

    // Create .htaccess for security
    $htaccess_content = "Order deny,allow\nDeny from all\n<Files ~ \"\\.(jpe?g|png|gif|webp)$\">\nAllow from all\n</Files>";
    $htaccess_path = '../../assets/images/team/.htaccess';
    if (!file_exists($htaccess_path)) {
        file_put_contents($htaccess_path, $htaccess_content);
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - <?php echo SITE_NAME; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>

<body class="bg-gray-100">
    <?php include '../header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-2xl mx-auto">
            <div class="flex items-center mb-6">
                <a href="index.php" class="text-blue-600 hover:text-blue-800 mr-4">
                    <i class="fas fa-arrow-left"></i>
                </a>
                <h1 class="text-3xl font-bold text-gray-800">Add Team Member</h1>
            </div>

            <!-- Messages -->
            <?php if (isset($_SESSION['error'])): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                    <?php echo $_SESSION['error'];
                    unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="bg-gradient-to-r from-blue-700 to-blue-600 p-5">
                    <h2 class="text-lg font-semibold text-white flex items-center">
                        <i class="fas fa-user-plus mr-2"></i>New Team Member
                    </h2>
                    <p class="text-blue-100 text-sm mt-1">Add a new member to your leadership team</p>
                </div>

                <form method="POST" enctype="multipart/form-data" class="p-6 space-y-6">
                <?php echo csrf_field(); ?>
                    <!-- Basic Information -->
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Basic Information</h3>
                        
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Name *</label>
                            <input type="text" name="name" required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                placeholder="Enter full name"
                                value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Position *</label>
                            <input type="text" name="position" required
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                placeholder="e.g., Chief Executive Officer"
                                value="<?php echo isset($_POST['position']) ? htmlspecialchars($_POST['position']) : ''; ?>">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Title (Optional)</label>
                            <input type="text" name="title"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                placeholder="e.g., CEO, CTO, COO"
                                value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                        </div>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Description</label>
                            <textarea name="description" rows="4"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                placeholder="Brief description about the team member"><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                        </div>
                    </div>

                    <!-- Profile Image -->
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Profile Image</h3>
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-6">
                            <div class="text-center mb-4">
                                <i class="fas fa-user-circle text-4xl text-gray-400 mb-2"></i>
                                <p class="text-sm text-gray-600">Upload profile image</p>
                                <p class="text-xs text-gray-500 mt-1">JPG, PNG, GIF, or WebP. Max 5MB.</p>
                            </div>

                            <input type="file" name="member_image" accept="image/*"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                onchange="previewImage(this)">

                            <div id="image-preview" class="mt-4 hidden">
                                <img id="preview-img" src="" alt="Preview" class="w-32 h-32 object-cover rounded-lg mx-auto shadow-md">
                            </div>
                        </div>
                    </div>

                    <!-- Settings -->
                    <div>
                        <h3 class="text-lg font-semibold text-gray-800 mb-4">Settings</h3>
                        
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Display Order</label>
                            <input type="number" name="sort_order" min="0" value="0"
                                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                placeholder="Lower numbers appear first">
                            <p class="text-xs text-gray-500 mt-1">Team members are displayed in ascending order</p>
                        </div>

                        <div class="flex items-center">
                            <input type="checkbox" name="is_active" value="1" id="is_active" checked
                                class="w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                            <label for="is_active" class="ml-3 text-sm text-gray-700">Active (visible on website)</label>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                        <a href="index.php" class="px-6 py-3 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                            Cancel
                        </a>
                        <button type="submit" class="px-6 py-3 bg-gradient-to-r from-blue-700 to-blue-600 text-white rounded-lg hover:from-blue-800 hover:to-blue-700 transition-all shadow-lg">
                            <i class="fas fa-plus mr-2"></i>Add Team Member
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function previewImage(input) {
            const previewContainer = document.getElementById('image-preview');
            const previewImg = document.getElementById('preview-img');

            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    previewImg.src = e.target.result;
                    previewContainer.classList.remove('hidden');
                }
                reader.readAsDataURL(input.files[0]);
            } else {
                previewContainer.classList.add('hidden');
            }
        }
    </script>
</body>

</html>
