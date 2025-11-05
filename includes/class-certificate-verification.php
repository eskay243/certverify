<?php
/**
 * Certificate Verification Class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Bricks_Certificate_Verification_Handler {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('rest_api_init', array($this, 'register_rest_routes'));
        add_action('wp_ajax_verify_certificate', array($this, 'ajax_verify_certificate'));
        add_action('wp_ajax_nopriv_verify_certificate', array($this, 'ajax_verify_certificate'));
        add_shortcode('bricks_certificate_verify', array($this, 'verification_shortcode'));
        add_shortcode('certificate_verification_form', array($this, 'verification_shortcode'));
        add_action('wp', array($this, 'handle_certificate_verification_early'));
    }
    
    /**
     * Register REST API routes
     */
    public function register_rest_routes() {
        register_rest_route('bricks-cert/v1', '/verify', array(
            'methods' => 'POST',
            'callback' => array($this, 'verify_certificate_rest'),
            'permission_callback' => '__return_true',
            'args' => array(
                'certificate_id' => array(
                    'required' => false,
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'holder_name' => array(
                    'required' => false,
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'verification_type' => array(
                    'required' => false,
                    'type' => 'string',
                    'default' => 'id',
                    'enum' => array('id', 'name', 'both'),
                ),
            ),
        ));
        
        register_rest_route('bricks-cert/v1', '/verify/(?P<cert_id>[a-zA-Z0-9\-]+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'verify_certificate_by_id'),
            'permission_callback' => '__return_true',
            'args' => array(
                'cert_id' => array(
                    'required' => true,
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_text_field',
                ),
            ),
        ));
    }
    
    /**
     * Add rewrite rules for verification page
     */
    public function add_rewrite_rules() {
        // Main verification page
        add_rewrite_rule(
            '^certificate-verify/?$',
            'index.php?cert_verify_page=1',
            'top'
        );
        
        // Certificate verification with ID
        add_rewrite_rule(
            '^certificate-verify/([a-zA-Z0-9\-_]+)/?$',
            'index.php?cert_verify_page=1&cert_id=$matches[1]',
            'top'
        );
        
        // Alternative format with query parameter
        add_rewrite_rule(
            '^certificate-verify/\?cert_id=([a-zA-Z0-9\-_]+)/?$',
            'index.php?cert_verify_page=1&cert_id=$matches[1]',
            'top'
        );
    }
    
    /**
     * Add query vars
     */
    public function add_query_vars($vars) {
        $vars[] = 'cert_verify_page';
        $vars[] = 'cert_id';
        return $vars;
    }
    
    /**
     * Handle verification page
     */
    public function handle_verification_page() {
        // Check if this is a certificate verification request
        $is_verify_page = get_query_var('cert_verify_page');
        $cert_id = get_query_var('cert_id');
        
        // Also check for direct URL parameters
        if (!$is_verify_page && isset($_GET['cert_id'])) {
            $cert_id = sanitize_text_field($_GET['cert_id']);
            $is_verify_page = true;
        }
        
        if ($is_verify_page) {
            // Prevent 404 by setting proper headers
            status_header(200);
            
            if (!empty($cert_id)) {
                $result = $this->verify_certificate_by_id_rest($cert_id);
                
                if ($result && !is_wp_error($result)) {
                    // Display certificate
                    $this->display_certificate_result($result);
                    exit;
                } else {
                    // Display error
                    $this->display_verification_error(__('Certificate not found', 'bricks-certificate-verify'));
                    exit;
                }
            } else {
                // Display verification form
                $this->display_verification_form();
                exit;
            }
        }
    }
    
    /**
     * Flush rewrite rules if needed
     */
    public function flush_rewrite_rules_if_needed() {
        $rules = get_option('rewrite_rules');
        if (!isset($rules['^certificate-verify/?$'])) {
            flush_rewrite_rules();
        }
    }
    
    /**
     * Handle certificate verification early (before 404)
     */
    public function handle_certificate_verification_early() {
        global $wp;
        
        // Check if this is a certificate verification request
        $request_uri = $_SERVER['REQUEST_URI'];
        
        // Pattern: /certificate-verify/CERTIFICATE_ID/
        if (preg_match('#^/certificate-verify/([a-zA-Z0-9\-_]+)/?$#', $request_uri, $matches)) {
            $cert_id = $matches[1];
            $this->display_certificate_by_id($cert_id);
            exit;
        }
        
        // Pattern: /certificate-verify/?cert_id=CERTIFICATE_ID
        if (strpos($request_uri, '/certificate-verify/') === 0 && isset($_GET['cert_id'])) {
            $cert_id = sanitize_text_field($_GET['cert_id']);
            $this->display_certificate_by_id($cert_id);
            exit;
        }
        
        // Pattern: /certificate-verify/ (just the form)
        if ($request_uri === '/certificate-verify/' || $request_uri === '/certificate-verify') {
            $this->display_verification_form();
            exit;
        }
    }
    
    /**
     * Display certificate by ID
     */
    private function display_certificate_by_id($cert_id) {
        // Prevent 404
        status_header(200);
        
        // Verify certificate
        $result = $this->verify_certificate_by_id_rest($cert_id);
        
        if ($result && !is_wp_error($result)) {
            // Display certificate
            $this->display_certificate_result($result);
        } else {
            // Display error
            $this->display_verification_error(__('Certificate not found', 'bricks-certificate-verify'));
        }
    }
    
    /**
     * Verification shortcode
     */
    public function verification_shortcode($atts) {
        $atts = shortcode_atts(array(
            'show_title' => 'true',
            'title' => __('Verify Certificate', 'bricks-certificate-verify'),
            'show_description' => 'true',
            'description' => __('Enter your certificate details below to verify authenticity', 'bricks-certificate-verify'),
        ), $atts);
        
        ob_start();
        include BRICKS_CERT_PLUGIN_PATH . 'public/templates/verification-form.php';
        return ob_get_clean();
    }
    
    /**
     * AJAX verify certificate
     */
    public function ajax_verify_certificate() {
        // Verify nonce
        if (!wp_verify_nonce($_POST['nonce'], 'bricks_cert_nonce')) {
            wp_send_json_error('Security check failed');
        }
        
        $certificate_id = sanitize_text_field($_POST['certificate_id']);
        $holder_name = sanitize_text_field($_POST['holder_name']);
        $verification_type = sanitize_text_field($_POST['verification_type']);
        
        $result = $this->verify_certificate_data($certificate_id, $holder_name, $verification_type);
        
        if ($result && !is_wp_error($result)) {
            wp_send_json_success($result);
        } else {
            $error_message = is_wp_error($result) ? $result->get_error_message() : __('Certificate not found', 'bricks-certificate-verify');
            wp_send_json_error($error_message);
        }
    }
    
    /**
     * REST API verify certificate
     */
    public function verify_certificate_rest($request) {
        $certificate_id = $request->get_param('certificate_id');
        $holder_name = $request->get_param('holder_name');
        $verification_type = $request->get_param('verification_type');
        
        $result = $this->verify_certificate_data($certificate_id, $holder_name, $verification_type);
        
        if ($result && !is_wp_error($result)) {
            return new WP_REST_Response($result, 200);
        } else {
            $error_message = is_wp_error($result) ? $result->get_error_message() : __('Certificate not found', 'bricks-certificate-verify');
            return new WP_Error('cert_not_found', $error_message, array('status' => 404));
        }
    }
    
    /**
     * REST API verify certificate by ID
     */
    public function verify_certificate_by_id($request) {
        $cert_id = $request->get_param('cert_id');
        return $this->verify_certificate_by_id_rest($cert_id);
    }
    
    /**
     * Verify certificate by ID only
     */
    public function verify_certificate_by_id_rest($cert_id) {
        $args = array(
            'post_type' => 'certificate',
            'post_status' => 'publish',
            'meta_query' => array(
                array(
                    'key' => '_certificate_number',
                    'value' => $cert_id,
                    'compare' => '='
                )
            ),
            'posts_per_page' => 1,
        );
        
        $certificates = get_posts($args);
        
        if (empty($certificates)) {
            return new WP_Error('cert_not_found', 'Certificate not found');
        }
        
        return $this->format_certificate_data($certificates[0]);
    }
    
    /**
     * Main verification logic
     */
    public function verify_certificate_data($certificate_id, $holder_name, $verification_type) {
        // Rate limiting check
        if (!$this->check_rate_limit()) {
            return new WP_Error('rate_limit', 'Too many verification attempts. Please try again later.');
        }
        
        $args = array(
            'post_type' => 'certificate',
            'post_status' => 'publish',
            'posts_per_page' => 1,
        );
        
        $meta_query = array();
        
        // Build meta query based on verification type
        switch ($verification_type) {
            case 'id':
                if (empty($certificate_id)) {
                    return new WP_Error('invalid_input', 'Certificate ID is required');
                }
                $meta_query[] = array(
                    'key' => '_certificate_number',
                    'value' => $certificate_id,
                    'compare' => '='
                );
                break;
                
            case 'name':
                if (empty($holder_name)) {
                    return new WP_Error('invalid_input', 'Holder name is required');
                }
                $meta_query[] = array(
                    'key' => '_holder_name',
                    'value' => $holder_name,
                    'compare' => 'LIKE'
                );
                break;
                
            case 'both':
                if (empty($certificate_id) || empty($holder_name)) {
                    return new WP_Error('invalid_input', 'Both certificate ID and holder name are required');
                }
                $meta_query[] = array(
                    'key' => '_certificate_number',
                    'value' => $certificate_id,
                    'compare' => '='
                );
                $meta_query[] = array(
                    'key' => '_holder_name',
                    'value' => $holder_name,
                    'compare' => 'LIKE'
                );
                $args['meta_query']['relation'] = 'AND';
                break;
        }
        
        if (!empty($meta_query)) {
            $args['meta_query'] = $meta_query;
        }
        
        $certificates = get_posts($args);
        
        if (empty($certificates)) {
            return new WP_Error('cert_not_found', 'Certificate not found');
        }
        
        $certificate = $certificates[0];
        
        // Check certificate status
        $status = get_post_meta($certificate->ID, '_certificate_status', true);
        if ($status !== 'valid') {
            return new WP_Error('invalid_status', 'Certificate is ' . $status);
        }
        
        return $this->format_certificate_data($certificate);
    }
    
    /**
     * Format certificate data for response
     */
    private function format_certificate_data($certificate) {
        // Get QR code path from meta
        $qr_code_path = get_post_meta($certificate->ID, '_qr_code_path', true);
        
        // If no QR code exists, generate one
        if (empty($qr_code_path)) {
            $certificate_number = get_post_meta($certificate->ID, '_certificate_number', true);
            if (!empty($certificate_number) && class_exists('Bricks_QR_Generator')) {
                $qr_generator = new Bricks_QR_Generator();
                $qr_code_path = $qr_generator->generate_qr_code($certificate->ID, $certificate_number);
            }
            
            // Fallback to direct URL if generation fails
            if (empty($qr_code_path)) {
                $certificate_number = get_post_meta($certificate->ID, '_certificate_number', true);
                $verification_url = home_url('/certificate-verify/?cert_id=' . urlencode($certificate_number));
                $qr_code_path = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($verification_url);
            }
        }
        
        return array(
            'id' => $certificate->ID,
            'certificate_number' => get_post_meta($certificate->ID, '_certificate_number', true),
            'holder_name' => get_post_meta($certificate->ID, '_holder_name', true),
            'course_name' => get_post_meta($certificate->ID, '_course_name', true),
            'issue_date' => get_post_meta($certificate->ID, '_issue_date', true),
            'completion_date' => get_post_meta($certificate->ID, '_completion_date', true),
            'instructor_name' => get_post_meta($certificate->ID, '_instructor_name', true),
            'grade_score' => get_post_meta($certificate->ID, '_grade_score', true),
            'status' => get_post_meta($certificate->ID, '_certificate_status', true),

            // NEW: fields required by the public template
            'date_of_birth' => get_post_meta($certificate->ID, '_date_of_birth', true),
            'training_centre_logo' => get_post_meta($certificate->ID, '_training_centre_logo', true),
            'passport_image' => get_post_meta($certificate->ID, '_passport_image', true),
            'nimasa_logo' => get_post_meta($certificate->ID, '_nimasa_logo', true),
            'expiration_enabled' => get_post_meta($certificate->ID, '_expiration_enabled', true),
            'expiration_date' => get_post_meta($certificate->ID, '_expiration_date', true),

            // Existing QR and links
            'qr_code' => $qr_code_path,
            'verification_url' => $this->get_certificate_verification_url(get_post_meta($certificate->ID, '_certificate_number', true)),
            'verified_at' => current_time('mysql'),
        );
    }
    
    /**
     * Check rate limiting
     */
    private function check_rate_limit() {
        $ip = $_SERVER['REMOTE_ADDR'];
        $transient_key = 'bricks_cert_rate_limit_' . md5($ip);
        
        $attempts = get_transient($transient_key);
        
        if ($attempts === false) {
            set_transient($transient_key, 1, HOUR_IN_SECONDS);
            return true;
        }
        
        if ($attempts >= 10) { // 10 attempts per hour
            return false;
        }
        
        set_transient($transient_key, $attempts + 1, HOUR_IN_SECONDS);
        return true;
    }
    
    /**
     * Get certificate verification URL
     */
    private function get_certificate_verification_url($certificate_number) {
        if (empty($certificate_number)) {
            return home_url('/certificate-verify/');
        }
        
        // Use a more reliable approach - create a custom endpoint
        $verification_page_id = get_option('bricks_cert_verify_page_id');
        
        if ($verification_page_id) {
            // Use the verification page with query parameter
            return get_permalink($verification_page_id) . '?cert_id=' . urlencode($certificate_number);
        } else {
            // Fallback to query parameter format
            return home_url('/certificate-verify/?cert_id=' . urlencode($certificate_number));
        }
    }
    
    /**
     * Display verification form
     */
    private function display_verification_form() {
        $title = get_option('bricks_cert_verify_title', __('Verify Certificate', 'bricks-certificate-verify'));
        $description = get_option('bricks_cert_verify_description', __('Enter your certificate details below to verify authenticity', 'bricks-certificate-verify'));
        
        include BRICKS_CERT_PLUGIN_PATH . 'public/templates/verification-form.php';
    }
    
    /**
     * Display certificate result
     */
    private function display_certificate_result($certificate_data) {
        include BRICKS_CERT_PLUGIN_PATH . 'public/templates/verification-result.php';
    }
    
    /**
     * Display verification error
     */
    private function display_verification_error($message) {
        $error_title = __('Verification Failed', 'bricks-certificate-verify');
        include BRICKS_CERT_PLUGIN_PATH . 'public/templates/verification-error.php';
    }
}
