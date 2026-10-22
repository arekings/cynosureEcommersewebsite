<?php
/**
 * XML Sitemap Generator
 * Dynamically generates the XML sitemap for Cynosure Ventures.
 *
 * The site is published with the corporate landing pages at the root, the
 * marketplace under /shop/ and the staff panel under /admin (which is
 * excluded from indexing).
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

header('Content-Type: application/xml; charset=utf-8');

$base_url = rtrim(SITE_URL, '/');
$shop_url = rtrim(SHOP_URL, '/');

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

/**
 * Emit a single <url> entry.
 */
function sitemap_entry($loc, $lastmod, $changefreq, $priority)
{
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($loc, ENT_XML1, 'UTF-8') . "</loc>\n";
    echo '    <lastmod>' . htmlspecialchars($lastmod, ENT_XML1, 'UTF-8') . "</lastmod>\n";
    echo '    <changefreq>' . $changefreq . "</changefreq>\n";
    echo '    <priority>' . $priority . "</priority>\n";
    echo "  </url>\n";
}

// Corporate pages published at the site root.
$static_pages = [
    ['', '1.0', 'weekly'],
    ['about.php', '0.8', 'monthly'],
    ['services.php', '0.8', 'monthly'],
    ['contact.php', '0.7', 'monthly'],
    ['logistics.php', '0.8', 'monthly'],
    ['agriculture.php', '0.8', 'monthly'],
    ['technology.php', '0.8', 'monthly'],
];

foreach ($static_pages as $page) {
    sitemap_entry($base_url . '/' . $page[0], date('Y-m-d'), $page[2], $page[1]);
}

// Marketplace pages.
$shop_pages = [
    ['index.php', '0.9', 'daily'],
    ['products.php', '0.9', 'daily'],
    ['track-order.php', '0.5', 'monthly'],
    ['login.php', '0.4', 'monthly'],
    ['register.php', '0.4', 'monthly'],
];

foreach ($shop_pages as $page) {
    sitemap_entry($shop_url . '/' . $page[0], date('Y-m-d'), $page[2], $page[1]);
}

try {
    $db = new Database();
    $conn = $db->getConnection();

    // Product pages. The catalogue has no status flag, so every product is listed.
    $query = "SELECT id, updated_at FROM products ORDER BY id DESC";
    foreach ($conn->query($query) as $row) {
        $lastmod = !empty($row['updated_at']) ? date('Y-m-d', strtotime($row['updated_at'])) : date('Y-m-d');
        sitemap_entry($shop_url . '/product-detail.php?id=' . (int) $row['id'], $lastmod, 'weekly', '0.8');
    }

    // Active category listings.
    $check_table = $conn->query("SHOW TABLES LIKE 'categories'");
    if ($check_table && $check_table->rowCount() > 0) {
        $query = "SELECT id, updated_at FROM categories WHERE status = 'active' ORDER BY id";
        foreach ($conn->query($query) as $row) {
            $lastmod = !empty($row['updated_at']) ? date('Y-m-d', strtotime($row['updated_at'])) : date('Y-m-d');
            sitemap_entry($shop_url . '/products.php?category=' . (int) $row['id'], $lastmod, 'weekly', '0.7');
        }
    }
} catch (Exception $e) {
    error_log('Sitemap generation error: ' . $e->getMessage());
}

echo "</urlset>\n";
