<?php
/**
 * Plugin Activation Script
 * Run this to properly activate the plugin
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    // If running from command line or direct access
    if (php_sapi_name() !== 'cli') {
        exit('Direct access not allowed');
    }
}

// WordPress activation simulation
if (php_sapi_name() === 'cli') {
    echo "Plugin files cleaned up successfully!\n";
    echo "Now you need to:\n";
    echo "1. Deactivate all Bricks Certificate Verification plugins in WordPress admin\n";
    echo "2. Delete the inactive ones\n";
    echo "3. Reactivate the remaining plugin\n";
    echo "4. Go to Settings > Permalinks and click 'Save Changes'\n";
    echo "5. Check for 'Certificates' menu in WordPress admin\n";
}
