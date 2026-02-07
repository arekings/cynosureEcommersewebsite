<?php
/**
 * XML Sitemap Generator
 * Dynamically generates XML sitemap for Cynosure Market
 */

// Include configuration
require_once 'config.php';
require_once 'database.php';

// Set content type to XML
header('Content-Type: application/xml; charset=utf-8');

// Get base URL
$base_url = 'https://cynosureventures.co.ke'; // Update with your actual domain

// Start XML output
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

// Static pages
$static_pages = [
    ['url' => '', 'priority' => '1.0', 'changefreq' => 'daily'],
    ['url' => 'products.php', 'priority' => '0.9', 'changefreq' => 'daily'],
    ['url' => 'about.php', 'priority' => '0.6', 'changefreq' => 'monthly'],
    ['url' => 'contact.php', 'priority' => '0.6', 'changefreq' => 'monthly'],
    ['url' => 'services.php', 'priority' => '0.6', 'changefreq' => 'monthly'],
];

foreach ($static_pages as $page) {
    echo '  <url>' . "\n";
    echo '    <loc>' . $base_url . '/' . $page['url'] . '</loc>' . "\n";
    echo '    <lastmod>' . date('Y-m-d') . '</lastmod>' . "\n";
    echo '    <changefreq>' . $page['changefreq'] . '</changefreq>' . "\n";
    echo '    <priority>' . $page['priority'] . '</priority>' . "\n";
    echo '  </url>' . "\n";
}

// Dynamic product pages
try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // Get all active products
    $query = "SELECT id, name, updated_at FROM products WHERE status = 'active' ORDER BY id DESC";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $product_url = $base_url . '/product-detail.php?id=' . $row['id'];
            $lastmod = !empty($row['updated_at']) ? date('Y-m-d', strtotime($row['updated_at'])) : date('Y-m-d');
            
            echo '  <url>' . "\n";
            echo '    <loc>' . $product_url . '</loc>' . "\n";
            echo '    <lastmod>' . $lastmod . '</lastmod>' . "\n";
            echo '    <changefreq>weekly</changefreq>' . "\n";
            echo '    <priority>0.8</priority>' . "\n";
            echo '  </url>' . "\n";
        }
    }
} catch (Exception $e) {
    // Log error but continue
    error_log('Sitemap generation error: ' . $e->getMessage());
}

// Category pages (if you have categories)
try {
    $db = Database::getInstance();
    $conn = $db->getConnection();
    
    // Check if categories table exists
    $check_table = $conn->query("SHOW TABLES LIKE 'categories'");
    if ($check_table && $check_table->num_rows > 0) {
        $query = "SELECT id, name, updated_at FROM categories WHERE status = 'active' ORDER BY id";
        $result = $conn->query($query);
        
        if ($result && $result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $category_url = $base_url . '/products.php?category=' . $row['id'];
                $lastmod = !empty($row['updated_at']) ? date('Y-m-d', strtotime($row['updated_at'])) : date('Y-m-d');
                
                echo '  <url>' . "\n";
                echo '    <loc>' . $category_url . '</loc>' . "\n";
                echo '    <lastmod>' . $lastmod . '</lastmod>' . "\n";
                echo '    <changefreq>weekly</changefreq>' . "\n";
                echo '    <priority>0.7</priority>' . "\n";
                echo '  </url>' . "\n";
            }
        }
    }
} catch (Exception $e) {
    // Log error but continue
    error_log('Sitemap categories error: ' . $e->getMessage());
}

echo '</urlset>';
?>
