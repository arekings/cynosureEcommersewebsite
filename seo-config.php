<?php
/**
 * SEO Configuration File
 * Contains all SEO-related settings and functions for Cynosure Market
 */

// Include config to get SITE_URL and SITE_NAME
if (file_exists('config.php')) {
    include_once 'config.php';
}

// SEO-specific constants (only define if not already defined)
if (!defined('SITE_URL')) {
    define('SITE_URL', 'https://cynosureventures.co.ke');
}

if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'Cynosure Market');
}

if (!defined('SITE_DESCRIPTION')) {
    define('SITE_DESCRIPTION', 'Cynosure Ventures - Logistics, agriculture and technology in Kenya. We provide freight forwarding and warehousing, farm inputs and produce aggregation, custom software and cloud systems, and the Cynosure Market online marketplace with M-Pesa delivery.');
}

if (!defined('SITE_KEYWORDS')) {
    define('SITE_KEYWORDS', 'cynosure ventures, logistics kenya, freight forwarding, warehousing, last mile delivery, agriculture kenya, farm inputs, produce aggregation, agtech, custom software, cloud solutions, systems integration, online marketplace, e-commerce kenya, m-pesa, fast delivery');
}

if (!defined('SITE_AUTHOR')) {
    define('SITE_AUTHOR', 'Cynosure Ventures');
}

if (!defined('SITE_LOGO')) {
    define('SITE_LOGO', SITE_URL . '/assets/images/logo.png');
}

// Social Media Links
define('FACEBOOK_URL', 'https://facebook.com/cynosureventures');
define('TWITTER_URL', 'https://twitter.com/cynosureventures');
define('INSTAGRAM_URL', 'https://instagram.com/cynosureventures');

// Default Images
define('DEFAULT_OG_IMAGE', SITE_URL . '/assets/images/og-default.jpg');
define('DEFAULT_TWITTER_IMAGE', SITE_URL . '/assets/images/twitter-default.jpg');

// SEO Settings
define('ENABLE_SITEMAP', true);
define('SITEMAP_URL', SITE_URL . '/sitemap.xml');
define('ROBOTS_TXT_URL', SITE_URL . '/robots.txt');

/**
 * Get page-specific SEO meta tags
 * @param string $page - Current page name
 * @param array $data - Additional data (product info, etc.)
 * @return array - SEO meta tags
 */
function get_seo_meta($page, $data = []) {
    $meta = [
        'title' => SITE_NAME,
        'description' => SITE_DESCRIPTION,
        'keywords' => SITE_KEYWORDS,
        'canonical' => SITE_URL . $_SERVER['REQUEST_URI'],
        'og_type' => 'website',
        'og_image' => DEFAULT_OG_IMAGE,
        'twitter_card' => 'summary_large_image',
        'twitter_image' => DEFAULT_TWITTER_IMAGE,
        'noindex' => false,
        'nofollow' => false
    ];

    switch ($page) {
        case 'home':
            $meta['title'] = 'Home - ' . SITE_NAME;
            $meta['description'] = 'Welcome to ' . SITE_NAME . '. Shop the best products online with fast delivery and secure payments.';
            $meta['keywords'] = 'online shopping, home, ' . SITE_KEYWORDS;
            break;

        case 'products':
            $meta['title'] = 'Products - ' . SITE_NAME;
            $meta['description'] = 'Browse our wide range of quality products including groceries, sweets, chocolates, and more.';
            $meta['keywords'] = 'products, shop, browse, ' . SITE_KEYWORDS;
            break;

        case 'product-detail':
            if (isset($data['product'])) {
                $product = $data['product'];
                $meta['title'] = htmlspecialchars($product['name']) . ' - ' . SITE_NAME;
                $meta['description'] = htmlspecialchars($product['description'] ?? 'Buy ' . htmlspecialchars($product['name']) . ' at ' . SITE_NAME . '. Quality products at great prices.');
                $meta['keywords'] = htmlspecialchars($product['name']) . ', buy, shop, ' . SITE_KEYWORDS;
                $meta['og_type'] = 'product';
                if (!empty($product['image'])) {
                    $meta['og_image'] = SITE_URL . '/assets/images/products/' . $product['image'];
                    $meta['twitter_image'] = SITE_URL . '/assets/images/products/' . $product['image'];
                }
            }
            break;

        case 'cart':
            $meta['title'] = 'Shopping Cart - ' . SITE_NAME;
            $meta['description'] = 'Review your shopping cart and proceed to checkout at ' . SITE_NAME . '.';
            $meta['keywords'] = 'cart, shopping cart, checkout, ' . SITE_KEYWORDS;
            break;

        case 'checkout':
            $meta['title'] = 'Checkout - ' . SITE_NAME;
            $meta['description'] = 'Complete your purchase securely at ' . SITE_NAME . '. Multiple payment options including M-Pesa.';
            $meta['keywords'] = 'checkout, payment, M-Pesa, ' . SITE_KEYWORDS;
            break;

        case 'about':
            $meta['title'] = 'About Us - ' . SITE_NAME;
            $meta['description'] = 'Learn more about ' . SITE_NAME . '. We are committed to providing quality products and excellent customer service.';
            $meta['keywords'] = 'about us, company, ' . SITE_KEYWORDS;
            break;

        case 'contact':
            $meta['title'] = 'Contact Us - ' . SITE_NAME;
            $meta['description'] = 'Get in touch with ' . SITE_NAME . '. We are here to help with any questions or concerns.';
            $meta['keywords'] = 'contact, support, help, ' . SITE_KEYWORDS;
            break;

        case 'services':
            $meta['title'] = 'Our Services - ' . SITE_NAME;
            $meta['description'] = 'Discover the services offered by ' . SITE_NAME . '. Fast delivery, secure payments, and excellent customer support.';
            $meta['keywords'] = 'services, delivery, support, ' . SITE_KEYWORDS;
            break;

        case 'logistics':
        case 'agriculture':
        case 'technology':
            $division = isset($data['division']) ? $data['division'] : [];
            $divisionName = $division['name'] ?? ucfirst($page);
            $divisionSummary = $division['summary'] ?? '';
            $meta['title'] = $divisionName . ' | ' . SITE_NAME;
            $meta['description'] = $divisionSummary;
            $meta['keywords'] = strtolower($divisionName) . ' kenya, ' . SITE_KEYWORDS;
            break;

        case 'login':
            $meta['title'] = 'Login - ' . SITE_NAME;
            $meta['description'] = 'Login to your ' . SITE_NAME . ' account to access your orders, wishlist, and more.';
            $meta['keywords'] = 'login, account, sign in, ' . SITE_KEYWORDS;
            break;

        case 'register':
            $meta['title'] = 'Register - ' . SITE_NAME;
            $meta['description'] = 'Create an account at ' . SITE_NAME . ' to enjoy exclusive offers and faster checkout.';
            $meta['keywords'] = 'register, sign up, account, ' . SITE_KEYWORDS;
            break;

        case 'orders':
            $meta['title'] = 'My Orders - ' . SITE_NAME;
            $meta['description'] = 'View and track your orders at ' . SITE_NAME . '.';
            $meta['keywords'] = 'orders, track order, history, ' . SITE_KEYWORDS;
            break;

        case 'profile':
            $meta['title'] = 'My Profile - ' . SITE_NAME;
            $meta['description'] = 'Manage your profile and account settings at ' . SITE_NAME . '.';
            $meta['keywords'] = 'profile, account settings, ' . SITE_KEYWORDS;
            break;

        default:
            // Admin pages - noindex
            if (strpos($page, 'admin') !== false) {
                $meta['noindex'] = true;
                $meta['nofollow'] = true;
                $meta['title'] = 'Admin - ' . SITE_NAME;
                $meta['description'] = 'Admin Dashboard';
            }
            break;
    }

    return $meta;
}

/**
 * Generate Open Graph meta tags
 * @param array $meta - SEO meta data
 * @return string - HTML meta tags
 */
function generate_og_tags($meta) {
    $tags = '';
    
    $tags .= '<meta property="og:title" content="' . htmlspecialchars($meta['title']) . '">' . "\n";
    $tags .= '<meta property="og:description" content="' . htmlspecialchars($meta['description']) . '">' . "\n";
    $tags .= '<meta property="og:type" content="' . htmlspecialchars($meta['og_type']) . '">' . "\n";
    $tags .= '<meta property="og:url" content="' . htmlspecialchars($meta['canonical']) . '">' . "\n";
    $tags .= '<meta property="og:image" content="' . htmlspecialchars($meta['og_image']) . '">' . "\n";
    $tags .= '<meta property="og:site_name" content="' . htmlspecialchars(SITE_NAME) . '">' . "\n";
    
    return $tags;
}

/**
 * Generate Twitter Card meta tags
 * @param array $meta - SEO meta data
 * @return string - HTML meta tags
 */
function generate_twitter_tags($meta) {
    $tags = '';
    
    $tags .= '<meta name="twitter:card" content="' . htmlspecialchars($meta['twitter_card']) . '">' . "\n";
    $tags .= '<meta name="twitter:title" content="' . htmlspecialchars($meta['title']) . '">' . "\n";
    $tags .= '<meta name="twitter:description" content="' . htmlspecialchars($meta['description']) . '">' . "\n";
    $tags .= '<meta name="twitter:image" content="' . htmlspecialchars($meta['twitter_image']) . '">' . "\n";
    $tags .= '<meta name="twitter:site" content="@' . parse_url(TWITTER_URL, PHP_URL_PATH) . '">' . "\n";
    
    return $tags;
}

/**
 * Generate Schema.org structured data
 * @param string $type - Schema type (Organization, Product, WebSite, etc.)
 * @param array $data - Additional data
 * @return string - JSON-LD structured data
 */
function generate_schema($type, $data = []) {
    $schema = [];
    
    switch ($type) {
        case 'Organization':
            $schema = [
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                'name' => SITE_NAME,
                'url' => SITE_URL,
                'logo' => SITE_LOGO,
                'description' => SITE_DESCRIPTION,
                'sameAs' => [
                    FACEBOOK_URL,
                    TWITTER_URL,
                    INSTAGRAM_URL
                ],
                'contactPoint' => [
                    '@type' => 'ContactPoint',
                    'telephone' => defined('SITE_PHONE') ? SITE_PHONE : '+254 712 789 477',
                    'contactType' => 'customer service'
                ]
            ];
            break;

        case 'WebSite':
            $schema = [
                '@context' => 'https://schema.org',
                '@type' => 'WebSite',
                'name' => SITE_NAME,
                'url' => SITE_URL,
                'description' => SITE_DESCRIPTION,
                'potentialAction' => [
                    '@type' => 'SearchAction',
                    'target' => SHOP_URL . '/products.php?search={search_term_string}',
                    'query-input' => 'required name=search_term_string'
                ]
            ];
            break;

        case 'Product':
            if (isset($data['product'])) {
                $product = $data['product'];
                $schema = [
                    '@context' => 'https://schema.org',
                    '@type' => 'Product',
                    'name' => htmlspecialchars($product['name']),
                    'description' => htmlspecialchars($product['description'] ?? ''),
                    'image' => !empty($product['image']) ? (is_array($product['image']) ? ($product['image'][0] ?? '') : $product['image']) : '',
                    'offers' => [
                        '@type' => 'Offer',
                        'price' => $product['price'] ?? 0,
                        'priceCurrency' => 'KES',
                        'availability' => 'https://schema.org/InStock',
                        'url' => SHOP_URL . '/product-detail.php?id=' . $product['id']
                    ]
                ];
            }
            break;

        case 'BreadcrumbList':
            if (isset($data['items']) && is_array($data['items'])) {
                $items = [];
                foreach ($data['items'] as $index => $item) {
                    $items[] = [
                        '@type' => 'ListItem',
                        'position' => $index + 1,
                        'name' => $item['name'],
                        'item' => $item['url']
                    ];
                }
                $schema = [
                    '@context' => 'https://schema.org',
                    '@type' => 'BreadcrumbList',
                    'itemListElement' => $items
                ];
            }
            break;
    }
    
    return !empty($schema) ? '<script type="application/ld+json">' . json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) . '</script>' : '';
}

/**
 * Generate canonical URL
 * @param string $url - Optional custom URL
 * @return string - Canonical link tag
 */
function generate_canonical($url = null) {
    $canonical = $url ?? SITE_URL . $_SERVER['REQUEST_URI'];
    return '<link rel="canonical" href="' . htmlspecialchars($canonical) . '">' . "\n";
}

/**
 * Generate robots meta tag
 * @param bool $noindex - Whether to noindex
 * @param bool $nofollow - Whether to nofollow
 * @return string - Robots meta tag
 */
function generate_robots_meta($noindex = false, $nofollow = false) {
    $content = [];
    if ($noindex) $content[] = 'noindex';
    if ($nofollow) $content[] = 'nofollow';
    
    if (empty($content)) {
        return '<meta name="robots" content="index, follow">' . "\n";
    }
    
    return '<meta name="robots" content="' . implode(', ', $content) . '">' . "\n";
}

/**
 * Clean and format URL for SEO
 * @param string $string - String to convert
 * @return string - SEO-friendly URL
 */
function seo_url($string) {
    $string = strtolower($string);
    $string = preg_replace('/[^a-z0-9\s-]/', '', $string);
    $string = preg_replace('/[\s-]+/', '-', $string);
    $string = trim($string, '-');
    return $string;
}

/**
 * Truncate text for meta descriptions
 * @param string $text - Text to truncate
 * @param int $length - Maximum length
 * @return string - Truncated text
 */
function truncate_meta($text, $length = 160) {
    $text = strip_tags($text);
    $text = preg_replace('/\s+/', ' ', $text);
    if (strlen($text) > $length) {
        $text = substr($text, 0, $length - 3) . '...';
    }
    return $text;
}
?>
