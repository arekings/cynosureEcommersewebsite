<?php
/**
 * Breadcrumb Navigation Component
 * Generates SEO-friendly breadcrumbs with Schema.org structured data
 */

require_once 'seo-config.php';

/**
 * Generate breadcrumb navigation
 * @param array $items - Array of breadcrumb items with 'name' and 'url' keys
 * @return string - HTML breadcrumb navigation
 */
function generate_breadcrumbs($items) {
    if (empty($items) || !is_array($items)) {
        return '';
    }
    
    $base_url = SITE_URL;
    $html = '<nav aria-label="Breadcrumb" class="bg-gray-100 py-3 px-4 mb-6">';
    $html .= '<ol class="flex items-center space-x-2 text-sm">';
    
    foreach ($items as $index => $item) {
        $is_last = $index === count($items) - 1;
        
        if ($is_last) {
            // Last item - no link
            $html .= '<li class="text-gray-900 font-medium">' . htmlspecialchars($item['name']) . '</li>';
        } else {
            // Not last item - with link
            $url = strpos($item['url'], 'http') === 0 ? $item['url'] : $base_url . '/' . ltrim($item['url'], '/');
            $html .= '<li>';
            $html .= '<a href="' . htmlspecialchars($url) . '" class="text-purple-600 hover:text-purple-800 transition-colors">';
            $html .= htmlspecialchars($item['name']);
            $html .= '</a>';
            $html .= '<i class="fas fa-chevron-right text-gray-400 text-xs ml-2"></i>';
            $html .= '</li>';
        }
    }
    
    $html .= '</ol>';
    $html .= '</nav>';
    
    // Add Schema.org structured data
    $schema_items = [];
    foreach ($items as $index => $item) {
        $url = strpos($item['url'], 'http') === 0 ? $item['url'] : $base_url . '/' . ltrim($item['url'], '/');
        $schema_items[] = [
            'name' => $item['name'],
            'url' => $url
        ];
    }
    
    $html .= generate_schema('BreadcrumbList', ['items' => $schema_items]);
    
    return $html;
}

/**
 * Get default breadcrumbs for current page
 * @param string $page - Current page name
 * @param array $data - Additional data (product name, category, etc.)
 * @return array - Breadcrumb items
 */
function get_page_breadcrumbs($page, $data = []) {
    $breadcrumbs = [
        ['name' => 'Home', 'url' => 'index.php']
    ];
    
    switch ($page) {
        case 'home':
            // Just home
            break;
            
        case 'products':
            $breadcrumbs[] = ['name' => 'Products', 'url' => 'products.php'];
            break;
            
        case 'product-detail':
            $breadcrumbs[] = ['name' => 'Products', 'url' => 'products.php'];
            if (isset($data['product'])) {
                $breadcrumbs[] = [
                    'name' => htmlspecialchars($data['product']['name']),
                    'url' => 'product-detail.php?id=' . $data['product']['id']
                ];
            }
            break;
            
        case 'cart':
            $breadcrumbs[] = ['name' => 'Shopping Cart', 'url' => 'cart.php'];
            break;
            
        case 'checkout':
            $breadcrumbs[] = ['name' => 'Checkout', 'url' => 'checkout.php'];
            break;
            
        case 'about':
            $breadcrumbs[] = ['name' => 'About Us', 'url' => 'about.php'];
            break;
            
        case 'contact':
            $breadcrumbs[] = ['name' => 'Contact Us', 'url' => 'contact.php'];
            break;
            
        case 'services':
            $breadcrumbs[] = ['name' => 'Services', 'url' => 'services.php'];
            break;
            
        case 'login':
            $breadcrumbs[] = ['name' => 'Login', 'url' => 'login.php'];
            break;
            
        case 'register':
            $breadcrumbs[] = ['name' => 'Register', 'url' => 'register.php'];
            break;
            
        case 'orders':
            $breadcrumbs[] = ['name' => 'My Orders', 'url' => 'orders.php'];
            break;
            
        case 'profile':
            $breadcrumbs[] = ['name' => 'My Profile', 'url' => 'profile.php'];
            break;
            
        case 'order-details':
            $breadcrumbs[] = ['name' => 'My Orders', 'url' => 'orders.php'];
            $breadcrumbs[] = ['name' => 'Order Details', 'url' => ''];
            break;
            
        case 'track-order':
            $breadcrumbs[] = ['name' => 'Track Order', 'url' => 'track-order.php'];
            break;
            
        case 'addresses':
            $breadcrumbs[] = ['name' => 'My Addresses', 'url' => 'addresses.php'];
            break;
            
        case 'wallet':
            $breadcrumbs[] = ['name' => 'My Wallet', 'url' => 'wallet.php'];
            break;
            
        default:
            $breadcrumbs[] = ['name' => ucfirst($page), 'url' => $page . '.php'];
            break;
    }
    
    return $breadcrumbs;
}

/**
 * Display breadcrumbs for current page
 * @param array $custom_items - Optional custom breadcrumb items
 */
function display_breadcrumbs($custom_items = null) {
    $current_page = basename($_SERVER['PHP_SELF'], '.php');
    
    if ($custom_items !== null) {
        $items = $custom_items;
    } else {
        $data = isset($product) ? ['product' => $product] : [];
        $items = get_page_breadcrumbs($current_page, $data);
    }
    
    echo generate_breadcrumbs($items);
}
?>
