<?php
// includes/breadcrumb.php
// Dynamic breadcrumb navigation generator

/**
 * Generate breadcrumb navigation for the current page
 * Usage: include 'includes/breadcrumb.php';
 */

function generateBreadcrumb() {
    // Get current URL path
    $current_page = basename($_SERVER['PHP_SELF']);
    $path_parts = explode('/', $_SERVER['PHP_SELF']);
    $path_parts = array_filter($path_parts);
    
    // Remove the first part (project folder if exists)
    if (isset($path_parts[1]) && $path_parts[1] == 'mswnh_records') {
        array_shift($path_parts);
    }
    array_shift($path_parts); // Remove project folder
    
    echo '<nav aria-label="breadcrumb">';
    echo '<ol class="breadcrumb">';
    
    // Home link
    echo '<li class="breadcrumb-item">';
    echo '<a href="../admin/index.php"><i class="bi bi-house"></i> Home</a>';
    echo '</li>';
    
    $url = '';
    $full_path = '';
    
    foreach ($path_parts as $index => $part) {
        if (strpos($part, '.php') === false) {
            // It's a folder
            $url .= '/' . $part;
            $display = ucfirst(str_replace('_', ' ', $part));
            $full_path .= '/' . $part;
            
            // Check if this folder has an index.php
            $index_file = $url . '/index.php';
            if (file_exists('..' . $index_file) || file_exists('.' . $index_file)) {
                echo '<li class="breadcrumb-item">';
                echo '<a href="' . $url . '/index.php">' . $display . '</a>';
                echo '</li>';
            } else {
                echo '<li class="breadcrumb-item active">' . $display . '</li>';
            }
        }
    }
    
    // Current page
    if ($current_page != 'index.php' && !empty($current_page)) {
        $page_name = str_replace('.php', '', $current_page);
        $display = ucfirst(str_replace('_', ' ', $page_name));
        echo '<li class="breadcrumb-item active" aria-current="page">' . $display . '</li>';
    }
    
    echo '</ol>';
    echo '</nav>';
}

// Generate breadcrumb if not in admin root
if (basename($_SERVER['PHP_SELF']) != 'index.php' || 
    strpos($_SERVER['PHP_SELF'], '/admin/') === false) {
    generateBreadcrumb();
}
?>