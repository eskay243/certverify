<?php
/**
 * Plugin Name: Bricks Certificate Verification
 * Plugin URI: https://your-website.com
 * Description: A comprehensive certificate verification system with QR code support, customizable templates, and multi-parameter search functionality.
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://your-website.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: bricks-certificate-verify
 * Domain Path: /languages
 * Requires at least: 6.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * Network: false
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants (only if not already defined)
if (!defined('BRICKS_CERT_PLUGIN_URL')) {
    define('BRICKS_CERT_PLUGIN_URL', plugin_dir_url(__FILE__));
}
if (!defined('BRICKS_CERT_PLUGIN_PATH')) {
    define('BRICKS_CERT_PLUGIN_PATH', plugin_dir_path(__FILE__));
}
if (!defined('BRICKS_CERT_VERSION')) {
    define('BRICKS_CERT_VERSION', '1.0.0');
}

/**
 * Main plugin class
 */
if (!class_exists('Bricks_Certificate_Verification')) {
class Bricks_Certificate_Verification {
    
    /**
     * Plugin instance
     */
    private static $instance = null;
    
    /**
     * Get plugin instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // Initialize on WordPress init hook
        add_action('init', array($this, 'init'), 1);
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        // Load plugin classes
        $this->load_classes();
        
        // Initialize components
        $this->init_components();
        
        // Enqueue scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        
        // Load text domain after init
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        
        // Debug logging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('Bricks Certificate Plugin: Initialized successfully');
        }
    }
    
    /**
     * Load text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain('bricks-certificate-verify', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * Load plugin classes
     */
    private function load_classes() {
        $classes = array(
            'includes/class-certificate-post-type.php',
            'includes/class-certificate-verification.php',
            'includes/class-qr-generator.php',
            'includes/class-admin-settings.php',
            'widgets/class-verification-widget.php'
        );
        
        foreach ($classes as $class) {
            $file_path = BRICKS_CERT_PLUGIN_PATH . $class;
            if (file_exists($file_path)) {
                require_once $file_path;
            } else {
                error_log('Bricks Certificate Plugin: Missing file - ' . $file_path);
            }
        }
    }
    
    /**
     * Initialize plugin components
     */
    private function init_components() {
        try {
            // Initialize custom post type
            if (class_exists('Bricks_Certificate_Post_Type')) {
                new Bricks_Certificate_Post_Type();
            } else {
                error_log('Bricks Certificate Plugin: Bricks_Certificate_Post_Type class not found');
            }
            
            // Initialize verification system
            if (class_exists('Bricks_Certificate_Verification_Handler')) {
                new Bricks_Certificate_Verification_Handler();
            }
            
            // Initialize QR generator
            if (class_exists('Bricks_QR_Generator')) {
                new Bricks_QR_Generator();
            }
            
            // Initialize admin settings
            if (class_exists('Bricks_Admin_Settings')) {
                new Bricks_Admin_Settings();
            }
            
            // Register widget
            add_action('widgets_init', array($this, 'register_widgets'));
            
        } catch (Exception $e) {
            error_log('Bricks Certificate Plugin: Error initializing components - ' . $e->getMessage());
        }
    }
    
    /**
     * Register widgets
     */
    public function register_widgets() {
        register_widget('Bricks_Verification_Widget');
    }
    
    /**
     * Enqueue frontend assets
     */
    public function enqueue_frontend_assets() {
        wp_enqueue_style(
            'bricks-cert-public-style',
            BRICKS_CERT_PLUGIN_URL . 'public/css/public-style.css',
            array(),
            BRICKS_CERT_VERSION
        );
        
        wp_enqueue_script(
            'html5-qrcode',
            'https://unpkg.com/html5-qrcode@2.3.8/minified/html5-qrcode.min.js',
            array(),
            '2.3.8',
            true
        );
        
        // Add QR scanner initialization
        wp_add_inline_script('bricks-cert-verification', '
            window.Html5Qrcode = window.Html5Qrcode || null;
        ');
        
        wp_enqueue_script(
            'bricks-cert-verification',
            BRICKS_CERT_PLUGIN_URL . 'public/js/verification-form.js',
            array('jquery', 'html5-qrcode'),
            BRICKS_CERT_VERSION,
            true
        );
        
        // Localize script for AJAX
        wp_localize_script('bricks-cert-verification', 'bricksCertAjax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'rest_url' => rest_url('bricks-cert/v1/'),
            'nonce' => wp_create_nonce('bricks_cert_nonce'),
            'strings' => array(
                'loading' => __('Verifying certificate...', 'bricks-certificate-verify'),
                'invalid_cert' => __('Invalid certificate ID or holder name.', 'bricks-certificate-verify'),
                'error' => __('An error occurred. Please try again.', 'bricks-certificate-verify'),
                'qr_scan_error' => __('QR code scan failed. Please try again.', 'bricks-certificate-verify'),
            )
        ));
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        global $post_type;
        
        // Only load on certificate pages
        if ($post_type === 'certificate' || strpos($hook, 'bricks-certificate') !== false) {
            wp_enqueue_style(
                'bricks-cert-admin-style',
                BRICKS_CERT_PLUGIN_URL . 'admin/css/admin-style.css',
                array(),
                BRICKS_CERT_VERSION
            );
            
            wp_enqueue_script(
                'bricks-cert-admin-script',
                BRICKS_CERT_PLUGIN_URL . 'admin/js/admin-script.js',
                array('jquery'),
                BRICKS_CERT_VERSION,
                true
            );
            
            wp_localize_script('bricks-cert-admin-script', 'bricksCertAdmin', array(
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('bricks_cert_admin_nonce'),
                'strings' => array(
                    'confirm_delete' => __('Are you sure you want to delete this certificate?', 'bricks-certificate-verify'),
                    'template_saved' => __('Template saved successfully!', 'bricks-certificate-verify'),
                )
            ));
        }
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create upload directory for QR codes
        $upload_dir = wp_upload_dir();
        $qr_dir = $upload_dir['basedir'] . '/bricks-certificates/qrcodes';
        
        if (!file_exists($qr_dir)) {
            wp_mkdir_p($qr_dir);
        }
        
        // Add .htaccess for security if directory was created
        if (file_exists($qr_dir)) {
            $htaccess_content = "Options -Indexes\n";
            $htaccess_content .= "<Files ~ \"^.*\">\n";
            $htaccess_content .= "    Order allow,deny\n";
            $htaccess_content .= "    Deny from all\n";
            $htaccess_content .= "</Files>\n";
            
            file_put_contents($qr_dir . '/.htaccess', $htaccess_content);
        }
        
        // Capabilities are handled by WordPress standard post capabilities
        
        // Flush rewrite rules to ensure post type is registered
        flush_rewrite_rules();
        
        // Force re-register post types
        if (class_exists('Bricks_Certificate_Post_Type')) {
            $post_type_class = new Bricks_Certificate_Post_Type();
            $post_type_class->register_certificate_post_type();
        }
        
        // Regenerate QR codes for existing certificates
        $this->regenerate_existing_qr_codes();
        
        // Create verification page if it doesn't exist
        $this->create_verification_page();
    }
    
    
    /**
     * Regenerate QR codes for existing certificates
     */
    private function regenerate_existing_qr_codes() {
        if (class_exists('Bricks_QR_Generator')) {
            $certificates = get_posts(array(
                'post_type' => 'certificate',
                'post_status' => 'publish',
                'posts_per_page' => -1,
                'meta_query' => array(
                    array(
                        'key' => '_certificate_number',
                        'compare' => 'EXISTS'
                    )
                )
            ));
            
            $qr_generator = new Bricks_QR_Generator();
            
            foreach ($certificates as $certificate) {
                $certificate_number = get_post_meta($certificate->ID, '_certificate_number', true);
                if (!empty($certificate_number)) {
                    $qr_generator->generate_qr_code($certificate->ID, $certificate_number);
                }
            }
        }
    }
    
    /**
     * Create verification page if it doesn't exist
     */
    private function create_verification_page() {
        // Check if verification page already exists
        $page = get_page_by_path('certificate-verify');
        
        if (!$page) {
            // Create the verification page
            $page_data = array(
                'post_title' => 'Certificate Verification',
                'post_content' => '[certificate_verification_form]',
                'post_status' => 'publish',
                'post_type' => 'page',
                'post_name' => 'certificate-verify',
                'post_author' => 1
            );
            
            $page_id = wp_insert_post($page_data);
            
            if ($page_id && !is_wp_error($page_id)) {
                // Set the verification page ID option
                update_option('bricks_cert_verify_page_id', $page_id);
                
                error_log('Bricks Certificate Plugin: Created verification page with ID ' . $page_id);
                error_log('Bricks Certificate Plugin: Verification page URL: ' . get_permalink($page_id));
            } else {
                error_log('Bricks Certificate Plugin: Failed to create verification page. Error: ' . (is_wp_error($page_id) ? $page_id->get_error_message() : 'Unknown error'));
            }
        } else {
            error_log('Bricks Certificate Plugin: Existing verification page found with ID: ' . $page->ID);
            
            // Update existing page to ensure it has the shortcode
            if (strpos($page->post_content, '[certificate_verification_form]') === false) {
                error_log('Bricks Certificate Plugin: Updating existing page content...');
                $page_data = array(
                    'ID' => $page->ID,
                    'post_content' => '[certificate_verification_form]'
                );
                wp_update_post($page_data);
            }
            
            // Set the verification page ID option
            update_option('bricks_cert_verify_page_id', $page->ID);
            error_log('Bricks Certificate Plugin: Using existing verification page with ID: ' . $page->ID);
            error_log('Bricks Certificate Plugin: Verification page URL: ' . get_permalink($page->ID));
        }
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
    }
}
}

// Initialize the plugin immediately
Bricks_Certificate_Verification::get_instance();
