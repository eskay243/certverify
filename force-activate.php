<?php
/**
 * Force Activation Script
 * Run this to manually activate the plugin and register the post type
 */

// This should be run from within WordPress context
if (!defined('ABSPATH')) {
    die('This script must be run from within WordPress');
}

echo "=== Force Activating Bricks Certificate Plugin ===\n\n";

// 1. Load the plugin
$plugin_file = 'bricks-certificate-verify/bricks-certificate-verify.php';
if (is_plugin_active($plugin_file)) {
    echo "Plugin is already active.\n";
} else {
    echo "Activating plugin...\n";
    $result = activate_plugin($plugin_file);
    if (is_wp_error($result)) {
        echo "Error activating plugin: " . $result->get_error_message() . "\n";
    } else {
        echo "Plugin activated successfully.\n";
    }
}

// 2. Force register post type
echo "\nRegistering post type...\n";
if (class_exists('Bricks_Certificate_Post_Type')) {
    $post_type = new Bricks_Certificate_Post_Type();
    $result = $post_type->register_certificate_post_type();
    if (is_wp_error($result)) {
        echo "Error registering post type: " . $result->get_error_message() . "\n";
    } else {
        echo "Post type registered successfully.\n";
    }
} else {
    echo "Post type class not found.\n";
}

// 3. Flush rewrite rules
echo "\nFlushing rewrite rules...\n";
flush_rewrite_rules();
echo "Rewrite rules flushed.\n";

// 4. Check if post type exists
echo "\nChecking post type registration...\n";
$post_types = get_post_types(array('public' => false), 'names');
if (in_array('certificate', $post_types)) {
    echo "Certificate post type is registered.\n";
} else {
    echo "Certificate post type is NOT registered.\n";
}

// 5. Check admin menu
echo "\nChecking admin menu...\n";
global $menu;
$found = false;
if (isset($menu) && is_array($menu)) {
    foreach ($menu as $item) {
        if (is_array($item) && isset($item[0]) && strpos($item[0], 'Certificates') !== false) {
            $found = true;
            echo "Certificates menu found in admin.\n";
            break;
        }
    }
}

if (!$found) {
    echo "Certificates menu NOT found in admin.\n";
}

echo "\n=== Activation Complete ===\n";
echo "Please refresh your WordPress admin page and look for 'Certificates' in the sidebar.\n";
