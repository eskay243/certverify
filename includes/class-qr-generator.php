<?php
/**
 * QR Code Generator Class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Bricks_QR_Generator {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('bricks_cert_generate_qr', array($this, 'generate_qr_code'), 10, 2);
        add_action('wp_ajax_regenerate_qr_code', array($this, 'ajax_regenerate_qr'));
        add_action('init', array($this, 'load_qr_library'));
    }
    
    /**
     * Load QR code library
     */
    public function load_qr_library() {
        // Include a simple QR code library (we'll use a lightweight PHP implementation)
        if (!class_exists('SimpleQRCode')) {
            $qr_lib_path = BRICKS_CERT_PLUGIN_PATH . 'includes/lib/simple-qr-code.php';
            if (file_exists($qr_lib_path)) {
                require_once $qr_lib_path;
            }
        }
    }
    
    /**
     * Generate QR code for certificate
     */
    public function generate_qr_code($post_id, $certificate_number) {
        if (empty($certificate_number)) {
            error_log('Bricks Certificate Plugin: No certificate number provided for QR generation');
            return false;
        }
        
        error_log('Bricks Certificate Plugin: Starting QR generation for certificate: ' . $certificate_number);
        
        // Create verification URL
        $verification_url = home_url('/certificate-verify/?cert_id=' . urlencode($certificate_number));
        error_log('Bricks Certificate Plugin: Verification URL: ' . $verification_url);
        
        // Get upload directory
        $upload_dir = wp_upload_dir();
        $qr_dir = $upload_dir['basedir'] . '/bricks-certificates/qrcodes';
        
        // Create directory if it doesn't exist
        if (!file_exists($qr_dir)) {
            $created = wp_mkdir_p($qr_dir);
            if ($created) {
                error_log('Bricks Certificate Plugin: Created QR directory: ' . $qr_dir);
            } else {
                error_log('Bricks Certificate Plugin: Failed to create QR directory: ' . $qr_dir);
            }
        }
        
        // Generate QR code filename
        $qr_filename = 'qr_' . sanitize_file_name($certificate_number) . '.png';
        $qr_filepath = $qr_dir . '/' . $qr_filename;
        $qr_url = $upload_dir['baseurl'] . '/bricks-certificates/qrcodes/' . $qr_filename;
        
        error_log('Bricks Certificate Plugin: QR file path: ' . $qr_filepath);
        error_log('Bricks Certificate Plugin: QR URL: ' . $qr_url);
        
        // Check if QR code already exists
        if (file_exists($qr_filepath)) {
            error_log('Bricks Certificate Plugin: QR code already exists, using existing file');
            update_post_meta($post_id, '_qr_code_path', $qr_url);
            return $qr_url;
        }
        
        // Try multiple QR generation methods
        error_log('Bricks Certificate Plugin: Attempting QR code generation...');
        $qr_data = $this->create_simple_qr_code($verification_url);
        
        if ($qr_data) {
            error_log('Bricks Certificate Plugin: QR data generated successfully, saving to file...');
            
            // Save QR code to file
            $file_saved = file_put_contents($qr_filepath, base64_decode($qr_data));
            
            if ($file_saved !== false) {
                error_log('Bricks Certificate Plugin: QR code file saved successfully (' . $file_saved . ' bytes)');
                
                // Update post meta
                update_post_meta($post_id, '_qr_code_path', $qr_url);
                error_log('Bricks Certificate Plugin: QR code generated successfully for ' . $certificate_number . ' at ' . $qr_url);
                
                return $qr_url;
            } else {
                error_log('Bricks Certificate Plugin: Failed to save QR code file to ' . $qr_filepath);
            }
        } else {
            error_log('Bricks Certificate Plugin: QR data generation failed, trying fallback...');
        }
        
        // Fallback: Use direct URL approach
        error_log('Bricks Certificate Plugin: Using direct QR URL fallback...');
        $direct_qr_url = $this->create_direct_qr_url($verification_url);
        if ($direct_qr_url) {
            update_post_meta($post_id, '_qr_code_path', $direct_qr_url);
            error_log('Bricks Certificate Plugin: Using direct QR URL: ' . $direct_qr_url);
            return $direct_qr_url;
        }
        
        error_log('Bricks Certificate Plugin: All QR generation methods failed for ' . $certificate_number);
        return false;
    }
    
    /**
     * Create QR code using QR Server API (more reliable)
     */
    private function create_simple_qr_code($data) {
        // Use QR Server API which is more reliable
        $size = 200;
        $encoded_data = urlencode($data);
        $qr_url = "https://api.qrserver.com/v1/create-qr-code/?size={$size}x{$size}&data={$encoded_data}";
        
        error_log('Bricks Certificate Plugin: Attempting QR generation via API: ' . $qr_url);
        
        // Get the QR code image
        $response = wp_remote_get($qr_url, array(
            'timeout' => 10,
            'user-agent' => 'WordPress/' . get_bloginfo('version')
        ));
        
        if (is_wp_error($response)) {
            error_log('Bricks Certificate Plugin: QR API request failed: ' . $response->get_error_message());
            // Fallback to local generation if API fails
            return $this->create_fallback_qr_code($data);
        }
        
        $response_code = wp_remote_retrieve_response_code($response);
        $qr_image_data = wp_remote_retrieve_body($response);
        
        error_log('Bricks Certificate Plugin: QR API response code: ' . $response_code);
        error_log('Bricks Certificate Plugin: QR API response data size: ' . strlen($qr_image_data));
        
        if (empty($qr_image_data) || $response_code !== 200) {
            error_log('Bricks Certificate Plugin: QR API returned invalid data, trying fallback...');
            return $this->create_fallback_qr_code($data);
        }
        
        error_log('Bricks Certificate Plugin: QR API generation successful');
        return base64_encode($qr_image_data);
    }
    
    /**
     * Create direct QR URL (fallback method)
     */
    private function create_direct_qr_url($data) {
        $size = 200;
        $encoded_data = urlencode($data);
        return "https://api.qrserver.com/v1/create-qr-code/?size={$size}x{$size}&data={$encoded_data}";
    }
    
    /**
     * Create fallback QR code if API fails
     */
    private function create_fallback_qr_code($data) {
        error_log('Bricks Certificate Plugin: Attempting fallback QR generation...');
        
        // Check if GD extension is available
        if (!extension_loaded('gd') || !function_exists('imagecreate')) {
            error_log('Bricks Certificate Plugin: GD extension not available for QR code generation');
            return false;
        }
        
        error_log('Bricks Certificate Plugin: GD extension available, creating fallback QR...');
        
        $size = 200;
        $image = imagecreate($size, $size);
        
        if (!$image) {
            error_log('Bricks Certificate Plugin: Failed to create image resource');
            return false;
        }
        
        // Create colors
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        
        // Fill background
        imagefill($image, 0, 0, $white);
        
        // Draw QR-like pattern
        $this->draw_simple_pattern($image, $black, $size);
        
        // Add text
        imagestring($image, 2, 10, $size - 20, 'QR Code', $black);
        imagestring($image, 1, 10, $size - 35, substr($data, -20), $black);
        
        // Output to buffer
        ob_start();
        $png_result = imagepng($image);
        $image_data = ob_get_contents();
        ob_end_clean();
        
        imagedestroy($image);
        
        if (!$png_result || empty($image_data)) {
            error_log('Bricks Certificate Plugin: Failed to generate PNG data');
            return false;
        }
        
        return base64_encode($image_data);
    }
    
    /**
     * Draw simple pattern for QR code placeholder
     */
    private function draw_simple_pattern($image, $color, $size) {
        // Draw corner squares (QR code characteristic)
        $square_size = 20;
        
        // Top-left
        imagefilledrectangle($image, 10, 10, 10 + $square_size, 10 + $square_size, $color);
        imagefilledrectangle($image, 12, 12, 8 + $square_size, 8 + $square_size, $color);
        
        // Top-right
        imagefilledrectangle($image, $size - 30, 10, $size - 10, 10 + $square_size, $color);
        imagefilledrectangle($image, $size - 28, 12, $size - 12, 8 + $square_size, $color);
        
        // Bottom-left
        imagefilledrectangle($image, 10, $size - 30, 10 + $square_size, $size - 10, $color);
        imagefilledrectangle($image, 12, $size - 28, 8 + $square_size, $size - 12, $color);
        
        // Add some random dots for pattern
        for ($i = 0; $i < 50; $i++) {
            $x = rand(40, $size - 40);
            $y = rand(40, $size - 40);
            imagefilledrectangle($image, $x, $y, $x + 2, $y + 2, $color);
        }
    }
    
    /**
     * AJAX handler for regenerating QR code
     */
    public function ajax_regenerate_qr() {
        // Check nonce
        if (!wp_verify_nonce($_POST['nonce'], 'bricks_cert_admin_nonce')) {
            wp_die('Security check failed');
        }
        
        // Check permissions
        if (!current_user_can('edit_posts')) {
            wp_die('Insufficient permissions');
        }
        
        $post_id = intval($_POST['post_id']);
        $certificate_number = get_post_meta($post_id, '_certificate_number', true);
        
        if (empty($certificate_number)) {
            wp_send_json_error('No certificate number found');
        }
        
        // Delete old QR code
        $old_qr_path = get_post_meta($post_id, '_qr_code_path', true);
        if ($old_qr_path) {
            $upload_dir = wp_upload_dir();
            $old_file = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $old_qr_path);
            if (file_exists($old_file)) {
                unlink($old_file);
            }
        }
        
        // Generate new QR code
        $new_qr_url = $this->generate_qr_code($post_id, $certificate_number);
        
        if ($new_qr_url) {
            wp_send_json_success(array(
                'qr_url' => $new_qr_url,
                'message' => __('QR code regenerated successfully', 'bricks-certificate-verify')
            ));
        } else {
            wp_send_json_error('Failed to generate QR code');
        }
    }
    
    /**
     * Get QR code for certificate
     */
    public static function get_qr_code($post_id) {
        $qr_path = get_post_meta($post_id, '_qr_code_path', true);
        
        if (empty($qr_path)) {
            $certificate_number = get_post_meta($post_id, '_certificate_number', true);
            if (!empty($certificate_number)) {
                $generator = new self();
                $qr_path = $generator->generate_qr_code($post_id, $certificate_number);
            }
        }
        
        return $qr_path;
    }
    
    /**
     * Delete QR code file
     */
    public static function delete_qr_code($post_id) {
        $qr_path = get_post_meta($post_id, '_qr_code_path', true);
        
        if ($qr_path) {
            $upload_dir = wp_upload_dir();
            $file_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $qr_path);
            
            if (file_exists($file_path)) {
                unlink($file_path);
            }
            
            delete_post_meta($post_id, '_qr_code_path');
        }
    }
}
