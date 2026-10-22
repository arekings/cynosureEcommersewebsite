<?php
$is_admin_page = true;
$page_title = "System Settings";
include '../../config.php';
include '../../auth-config.php';
include '../../database.php';

requireAdminLogin('settings/');
validateAdminRole('manage_settings');

$database = new Database();
$conn = $database->getConnection();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    if (isset($_POST['update_settings'])) {
        foreach ($_POST['settings'] as $key => $value) {
            updateSetting($key, $value);
        }

        $_SESSION['success'] = 'Settings updated successfully!';
        logAdminAction($conn, 'settings_update', 'Updated system settings');
        header('Location: index.php');
        exit;
    }

    if (isset($_POST['update_email_template'])) {
        $template_id = intval($_POST['template_id']);
        $subject = trim($_POST['subject']);
        $content = trim($_POST['content']);
        $is_active = isset($_POST['is_active']) ? 1 : 0;

        try {
            $query = "UPDATE email_templates SET subject = :subject, content = :content,
                      is_active = :is_active, updated_at = NOW() WHERE id = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':subject', $subject);
            $stmt->bindParam(':content', $content);
            $stmt->bindParam(':is_active', $is_active);
            $stmt->bindParam(':id', $template_id);

            if ($stmt->execute()) {
                $_SESSION['success'] = 'Email template updated successfully!';
                logAdminAction($conn, 'email_template_update', "Updated email template ID: $template_id");
            } else {
                $_SESSION['error'] = 'Failed to update email template.';
            }
        } catch (PDOException $e) {
            $_SESSION['error'] = 'Email templates table does not exist. Please create the table first.';
        }

        header('Location: index.php#email-templates');
        exit;
    }
}

// Get all settings
$query = "SELECT * FROM settings ORDER BY `key`";
$stmt = $conn->prepare($query);
$stmt->execute();
$settings = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get email templates
$email_templates = [];
try {
    $query = "SELECT * FROM email_templates ORDER BY name";
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $email_templates = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table doesn't exist, use empty array
    $email_templates = [];
}

// Organize settings by category
$setting_categories = [
    'general' => [],
    'email' => [],
    'shipping' => [],
    'inventory' => []
];

foreach ($settings as $setting) {
    if (strpos($setting['key'], 'email') === 0) {
        $setting_categories['email'][] = $setting;
    } elseif (strpos($setting['key'], 'shipping') === 0) {
        $setting_categories['shipping'][] = $setting;
    } elseif (in_array($setting['key'], ['low_stock_threshold', 'auto_update_stock'])) {
        $setting_categories['inventory'][] = $setting;
    } else {
        $setting_categories['general'][] = $setting;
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
        <div class="flex justify-between items-center mb-6">
            <h1 class="text-3xl font-bold text-gray-800">System Settings</h1>
        </div>

        <!-- Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6">
                <?php echo $_SESSION['success'];
                unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6">
                <?php echo $_SESSION['error'];
                unset($_SESSION['error']); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
            <!-- Settings Navigation -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 sticky top-24">
                    <div class="p-4 border-b border-gray-200">
                        <h3 class="font-semibold text-gray-800">Settings</h3>
                    </div>
                    <nav class="p-2">
                        <a href="#general" class="block px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded-lg mb-1">
                            <i class="fas fa-cog mr-2"></i>General
                        </a>
                        <a href="#email" class="block px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded-lg mb-1">
                            <i class="fas fa-envelope mr-2"></i>Email
                        </a>
                        <a href="#shipping" class="block px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded-lg mb-1">
                            <i class="fas fa-shipping-fast mr-2"></i>Shipping
                        </a>
                        <a href="#inventory" class="block px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded-lg mb-1">
                            <i class="fas fa-boxes mr-2"></i>Inventory
                        </a>
                        <a href="#email-templates" class="block px-3 py-2 text-sm text-gray-700 hover:bg-gray-100 rounded-lg">
                            <i class="fas fa-file-alt mr-2"></i>Email Templates
                        </a>
                    </nav>
                </div>
            </div>

            <!-- Settings Content -->
            <div class="lg:col-span-3 space-y-8">
                <!-- General Settings -->
                <div id="general" class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-cog mr-2 text-blue-600"></i>General Settings
                        </h2>
                    </div>
                    <form method="POST" class="p-6">
                <?php echo csrf_field(); ?>
                        <div class="space-y-4">
                            <?php foreach ($setting_categories['general'] as $setting): ?>
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">
                                            <?php echo ucwords(str_replace('_', ' ', $setting['key'])); ?>
                                        </label>
                                        <p class="text-xs text-gray-500"><?php echo $setting['description']; ?></p>
                                    </div>
                                    <div class="w-48">
                                        <?php if ($setting['type'] === 'boolean'): ?>
                                            <input type="checkbox" name="settings[<?php echo $setting['key']; ?>]" value="1"
                                                <?php echo $setting['value'] ? 'checked' : ''; ?>
                                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                        <?php else: ?>
                                            <input type="text" name="settings[<?php echo $setting['key']; ?>]"
                                                value="<?php echo htmlspecialchars($setting['value']); ?>"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-6 pt-6 border-t border-gray-200">
                            <button type="submit" name="update_settings"
                                class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                                Save General Settings
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Email Settings -->
                <div id="email" class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-envelope mr-2 text-green-600"></i>Email Settings
                        </h2>
                    </div>
                    <form method="POST" class="p-6">
                <?php echo csrf_field(); ?>
                        <div class="space-y-4">
                            <?php foreach ($setting_categories['email'] as $setting): ?>
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">
                                            <?php echo ucwords(str_replace('_', ' ', $setting['key'])); ?>
                                        </label>
                                        <p class="text-xs text-gray-500"><?php echo $setting['description']; ?></p>
                                    </div>
                                    <div class="w-48">
                                        <?php if ($setting['type'] === 'boolean'): ?>
                                            <input type="checkbox" name="settings[<?php echo $setting['key']; ?>]" value="1"
                                                <?php echo $setting['value'] ? 'checked' : ''; ?>
                                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                        <?php else: ?>
                                            <input type="text" name="settings[<?php echo $setting['key']; ?>]"
                                                value="<?php echo htmlspecialchars($setting['value']); ?>"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-6 pt-6 border-t border-gray-200">
                            <button type="submit" name="update_settings"
                                class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                                Save Email Settings
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Shipping Settings -->
                <div id="shipping" class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-shipping-fast mr-2 text-blue-600"></i>Shipping Settings
                        </h2>
                    </div>
                    <form method="POST" class="p-6">
                <?php echo csrf_field(); ?>
                        <div class="space-y-4">
                            <?php foreach ($setting_categories['shipping'] as $setting): ?>
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">
                                            <?php echo ucwords(str_replace('_', ' ', $setting['key'])); ?>
                                        </label>
                                        <p class="text-xs text-gray-500"><?php echo $setting['description']; ?></p>
                                    </div>
                                    <div class="w-48">
                                        <input type="number" step="0.01" name="settings[<?php echo $setting['key']; ?>]"
                                            value="<?php echo htmlspecialchars($setting['value']); ?>"
                                            class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-6 pt-6 border-t border-gray-200">
                            <button type="submit" name="update_settings"
                                class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                                Save Shipping Settings
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Inventory Settings -->
                <div id="inventory" class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-boxes mr-2 text-orange-600"></i>Inventory Settings
                        </h2>
                    </div>
                    <form method="POST" class="p-6">
                <?php echo csrf_field(); ?>
                        <div class="space-y-4">
                            <?php foreach ($setting_categories['inventory'] as $setting): ?>
                                <div class="flex items-center justify-between">
                                    <div class="flex-1">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">
                                            <?php echo ucwords(str_replace('_', ' ', $setting['key'])); ?>
                                        </label>
                                        <p class="text-xs text-gray-500"><?php echo $setting['description']; ?></p>
                                    </div>
                                    <div class="w-48">
                                        <?php if ($setting['type'] === 'boolean'): ?>
                                            <input type="checkbox" name="settings[<?php echo $setting['key']; ?>]" value="1"
                                                <?php echo $setting['value'] ? 'checked' : ''; ?>
                                                class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                        <?php else: ?>
                                            <input type="number" name="settings[<?php echo $setting['key']; ?>]"
                                                value="<?php echo htmlspecialchars($setting['value']); ?>"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-6 pt-6 border-t border-gray-200">
                            <button type="submit" name="update_settings"
                                class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                                Save Inventory Settings
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Email Templates -->
                <div id="email-templates" class="bg-white rounded-lg shadow-sm border border-gray-200">
                    <div class="p-6 border-b border-gray-200">
                        <h2 class="text-xl font-semibold text-gray-800 flex items-center">
                            <i class="fas fa-file-alt mr-2 text-red-600"></i>Email Templates
                        </h2>
                    </div>
                    <div class="p-6">
                        <div class="space-y-6">
                            <?php foreach ($email_templates as $template): ?>
                                <div class="border border-gray-200 rounded-lg p-4">
                                    <form method="POST">
                <?php echo csrf_field(); ?>
                                        <input type="hidden" name="template_id" value="<?php echo $template['id']; ?>">
                                        <div class="flex items-center justify-between mb-4">
                                            <h3 class="font-semibold text-gray-800"><?php echo ucwords(str_replace('_', ' ', $template['name'])); ?></h3>
                                            <label class="flex items-center">
                                                <input type="checkbox" name="is_active" value="1"
                                                    <?php echo $template['is_active'] ? 'checked' : ''; ?>
                                                    class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                                <span class="ml-2 text-sm text-gray-700">Active</span>
                                            </label>
                                        </div>
                                        <div class="mb-4">
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Subject</label>
                                            <input type="text" name="subject" value="<?php echo htmlspecialchars($template['subject']); ?>"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        </div>
                                        <div class="mb-4">
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Content</label>
                                            <textarea name="content" rows="8"
                                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"><?php echo htmlspecialchars($template['content']); ?></textarea>
                                            <?php if ($template['variables']): ?>
                                                <p class="text-xs text-gray-500 mt-2">
                                                    Available variables: <?php echo implode(', ', json_decode($template['variables'], true)); ?>
                                                </p>
                                            <?php endif; ?>
                                        </div>
                                        <button type="submit" name="update_email_template"
                                            class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                                            Update Template
                                        </button>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>