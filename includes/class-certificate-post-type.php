<?php
/**
 * Certificate Custom Post Type Class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Bricks_Certificate_Post_Type {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('init', array($this, 'register_certificate_post_type'));
        add_action('add_meta_boxes', array($this, 'add_certificate_meta_boxes'));
        add_action('save_post', array($this, 'save_certificate_meta'));
        add_action('wp_insert_post', array($this, 'auto_generate_certificate_id'));
        add_action('publish_certificate', array($this, 'ensure_qr_code_on_publish'), 10, 2);
        add_filter('manage_certificate_posts_columns', array($this, 'add_certificate_columns'));
        add_action('manage_certificate_posts_custom_column', array($this, 'populate_certificate_columns'), 10, 2);
    }
    
    /**
     * Register certificate custom post type
     */
    public function register_certificate_post_type() {
        // Always register the post type, capabilities are handled by WordPress
        
        $labels = array(
            'name'                  => _x('Certificates', 'Post type general name', 'bricks-certificate-verify'),
            'singular_name'         => _x('Certificate', 'Post type singular name', 'bricks-certificate-verify'),
            'menu_name'             => _x('Certificates', 'Admin Menu text', 'bricks-certificate-verify'),
            'name_admin_bar'        => _x('Certificate', 'Add New on Toolbar', 'bricks-certificate-verify'),
            'add_new'               => __('Add New', 'bricks-certificate-verify'),
            'add_new_item'          => __('Add New Certificate', 'bricks-certificate-verify'),
            'new_item'              => __('New Certificate', 'bricks-certificate-verify'),
            'edit_item'             => __('Edit Certificate', 'bricks-certificate-verify'),
            'view_item'             => __('View Certificate', 'bricks-certificate-verify'),
            'all_items'             => __('All Certificates', 'bricks-certificate-verify'),
            'search_items'          => __('Search Certificates', 'bricks-certificate-verify'),
            'parent_item_colon'     => __('Parent Certificates:', 'bricks-certificate-verify'),
            'not_found'             => __('No certificates found.', 'bricks-certificate-verify'),
            'not_found_in_trash'    => __('No certificates found in Trash.', 'bricks-certificate-verify'),
            'featured_image'        => _x('Certificate Image', 'Overrides the "Featured Image" phrase', 'bricks-certificate-verify'),
            'set_featured_image'    => _x('Set certificate image', 'Overrides the "Set featured image" phrase', 'bricks-certificate-verify'),
            'remove_featured_image' => _x('Remove certificate image', 'Overrides the "Remove featured image" phrase', 'bricks-certificate-verify'),
            'use_featured_image'    => _x('Use as certificate image', 'Overrides the "Use as featured image" phrase', 'bricks-certificate-verify'),
            'archives'              => _x('Certificate archives', 'The post type archive label', 'bricks-certificate-verify'),
            'insert_into_item'      => _x('Insert into certificate', 'Overrides the "Insert into post" phrase', 'bricks-certificate-verify'),
            'uploaded_to_this_item' => _x('Uploaded to this certificate', 'Overrides the "Uploaded to this post" phrase', 'bricks-certificate-verify'),
            'filter_items_list'     => _x('Filter certificates list', 'Screen reader text for the filter links', 'bricks-certificate-verify'),
            'items_list_navigation' => _x('Certificates list navigation', 'Screen reader text for the pagination', 'bricks-certificate-verify'),
            'items_list'            => _x('Certificates list', 'Screen reader text for the items list', 'bricks-certificate-verify'),
        );
        
        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'publicly_queryable' => true,
            'show_ui'            => true,
            'show_in_menu'       => true,
            'show_in_admin_bar'  => true,
            'query_var'          => true,
            'rewrite'            => array('slug' => 'certificate'),
            'capability_type'    => 'post',
            'map_meta_cap'       => true,
            'has_archive'        => false,
            'hierarchical'       => false,
            'menu_position'      => 25,
            'menu_icon'          => 'dashicons-awards',
            'supports'           => array('title', 'editor', 'thumbnail'),
            'show_in_rest'       => true,
            'rest_base'          => 'certificates',
            'can_export'         => true,
        );
        
        $result = register_post_type('certificate', $args);
        
        // Debug logging
        if (defined('WP_DEBUG') && WP_DEBUG) {
            if (is_wp_error($result)) {
                error_log('Bricks Certificate Plugin: Post type registration failed - ' . $result->get_error_message());
            } else {
                error_log('Bricks Certificate Plugin: Post type registered successfully');
            }
        }
        
        return $result;
    }
    
    /**
     * Add certificate meta boxes
     */
    public function add_certificate_meta_boxes() {
        add_meta_box(
            'certificate_details',
            __('Certificate Details', 'bricks-certificate-verify'),
            array($this, 'certificate_details_callback'),
            'certificate',
            'normal',
            'high'
        );
        
        add_meta_box(
            'certificate_status',
            __('Certificate Status', 'bricks-certificate-verify'),
            array($this, 'certificate_status_callback'),
            'certificate',
            'side',
            'high'
        );
    }
    
    /**
     * Certificate details meta box callback
     */
    public function certificate_details_callback($post) {
        // Add nonce field
        wp_nonce_field('save_certificate_meta', 'certificate_meta_nonce');
        
        // Get existing meta values
        $certificate_number = get_post_meta($post->ID, '_certificate_number', true);
        $holder_name = get_post_meta($post->ID, '_holder_name', true);
        $date_of_birth = get_post_meta($post->ID, '_date_of_birth', true);
        $course_name = get_post_meta($post->ID, '_course_name', true);
        $issue_date = get_post_meta($post->ID, '_issue_date', true);
        $completion_date = get_post_meta($post->ID, '_completion_date', true);
        $instructor_name = get_post_meta($post->ID, '_instructor_name', true);
        $grade_score = get_post_meta($post->ID, '_grade_score', true);
        $expiration_enabled = get_post_meta($post->ID, '_expiration_enabled', true);
        $expiration_date = get_post_meta($post->ID, '_expiration_date', true);
        $training_centre_logo = get_post_meta($post->ID, '_training_centre_logo', true);
        $passport_image = get_post_meta($post->ID, '_passport_image', true);
        $nimasa_logo = get_post_meta($post->ID, '_nimasa_logo', true);
        
        // Auto-generate certificate number if empty
        if (empty($certificate_number)) {
            $certificate_number = $this->generate_certificate_number($post->ID);
        }
        
        include BRICKS_CERT_PLUGIN_PATH . 'admin/views/certificate-meta-box.php';
    }
    
    /**
     * Certificate status meta box callback
     */
    public function certificate_status_callback($post) {
        wp_nonce_field('save_certificate_meta', 'certificate_meta_nonce');
        
        $status = get_post_meta($post->ID, '_certificate_status', true);
        $status = empty($status) ? 'valid' : $status;
        
        $qr_code_path = get_post_meta($post->ID, '_qr_code_path', true);
        
        echo '<p><label for="certificate_status"><strong>' . __('Status:', 'bricks-certificate-verify') . '</strong></label></p>';
        echo '<select name="certificate_status" id="certificate_status">';
        echo '<option value="valid" ' . selected($status, 'valid', false) . '>' . __('Valid', 'bricks-certificate-verify') . '</option>';
        echo '<option value="invalid" ' . selected($status, 'invalid', false) . '>' . __('Invalid', 'bricks-certificate-verify') . '</option>';
        echo '<option value="revoked" ' . selected($status, 'revoked', false) . '>' . __('Revoked', 'bricks-certificate-verify') . '</option>';
        echo '</select>';
        
        // Always show QR code section
        echo '<p><strong>' . __('QR Code:', 'bricks-certificate-verify') . '</strong></p>';
        
        if (!empty($qr_code_path)) {
            echo '<img src="' . esc_url($qr_code_path) . '" alt="QR Code" style="max-width: 100px; height: auto; border: 1px solid #ddd; border-radius: 4px;">';
        } else {
            echo '<p style="color: #666; font-style: italic;">' . __('No QR code generated yet', 'bricks-certificate-verify') . '</p>';
        }
        
        echo '<p><a href="#" id="regenerate-qr" class="button button-secondary" data-post-id="' . esc_attr($post->ID) . '">' . __('Regenerate QR Code', 'bricks-certificate-verify') . '</a></p>';
        
        // Add View Certificate link
        $certificate_number = get_post_meta($post->ID, '_certificate_number', true);
        if (!empty($certificate_number)) {
            $view_url = home_url('/certificate-verify/?cert_id=' . urlencode($certificate_number));
            echo '<p><a href="' . esc_url($view_url) . '" target="_blank" class="button button-primary">' . __('View Full Certificate', 'bricks-certificate-verify') . '</a></p>';
        }
    }
    
    /**
     * Save certificate meta data
     */
    public function save_certificate_meta($post_id) {
        // Check if nonce is valid
        if (!isset($_POST['certificate_meta_nonce']) || !wp_verify_nonce($_POST['certificate_meta_nonce'], 'save_certificate_meta')) {
            return;
        }
        
        // Check if user has permission
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Check if autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        // Check post type
        if (get_post_type($post_id) !== 'certificate') {
            return;
        }
        
        // Save meta fields
        $meta_fields = array(
            'certificate_number' => '_certificate_number',
            'holder_name' => '_holder_name',
            'date_of_birth' => '_date_of_birth',
            'course_name' => '_course_name',
            'issue_date' => '_issue_date',
            'completion_date' => '_completion_date',
            'instructor_name' => '_instructor_name',
            'grade_score' => '_grade_score',
            'certificate_status' => '_certificate_status',
            'expiration_enabled' => '_expiration_enabled',
            'expiration_date' => '_expiration_date',
            'training_centre_logo' => '_training_centre_logo',
            'passport_image' => '_passport_image',
            'nimasa_logo' => '_nimasa_logo'
        );
        
        foreach ($meta_fields as $form_field => $meta_key) {
            if (isset($_POST[$form_field])) {
                $value = sanitize_text_field($_POST[$form_field]);
                update_post_meta($post_id, $meta_key, $value);
            }
        }
        
        // Generate QR code if certificate number exists
        if (!empty($_POST['certificate_number'])) {
            error_log('Bricks Certificate Plugin: Certificate saved, generating QR code for: ' . $_POST['certificate_number']);
            $this->generate_qr_code($post_id, $_POST['certificate_number']);
        } else {
            error_log('Bricks Certificate Plugin: No certificate number found in POST data');
        }
    }
    
    /**
     * Auto-generate certificate ID
     */
    public function auto_generate_certificate_id($post_id) {
        if (get_post_type($post_id) !== 'certificate') {
            return;
        }
        
        $certificate_number = get_post_meta($post_id, '_certificate_number', true);
        
        if (empty($certificate_number)) {
            $certificate_number = $this->generate_certificate_number($post_id);
            update_post_meta($post_id, '_certificate_number', $certificate_number);
            
            // Generate QR code for the new certificate
            $this->generate_qr_code($post_id, $certificate_number);
        }
    }
    
    /**
     * Generate unique certificate number
     */
    private function generate_certificate_number($post_id) {
        $prefix = 'BRC';
        $year = date('Y');
        $month = date('m');
        $day = date('d');
        
        // Create base number
        $base_number = $prefix . $year . $month . $day . sprintf('%04d', $post_id);
        
        // Check if number already exists
        $existing = get_posts(array(
            'post_type' => 'certificate',
            'meta_query' => array(
                array(
                    'key' => '_certificate_number',
                    'value' => $base_number,
                    'compare' => '='
                )
            ),
            'fields' => 'ids'
        ));
        
        if (empty($existing)) {
            return $base_number;
        }
        
        // Add random suffix if exists
        return $base_number . '-' . wp_rand(1000, 9999);
    }
    
    /**
     * Ensure QR code is generated when certificate is published
     */
    public function ensure_qr_code_on_publish($post_id, $post) {
        if ($post->post_type !== 'certificate') {
            return;
        }
        
        $certificate_number = get_post_meta($post_id, '_certificate_number', true);
        if (!empty($certificate_number)) {
            error_log('Bricks Certificate Plugin: Certificate published, ensuring QR code for: ' . $certificate_number);
            $this->generate_qr_code($post_id, $certificate_number);
        }
    }
    
    /**
     * Generate QR code for certificate
     */
    private function generate_qr_code($post_id, $certificate_number) {
        // Generate QR code directly using the QR Generator class
        if (class_exists('Bricks_QR_Generator')) {
            $qr_generator = new Bricks_QR_Generator();
            $qr_url = $qr_generator->generate_qr_code($post_id, $certificate_number);
            
            if ($qr_url) {
                error_log('Bricks Certificate Plugin: QR code generated for certificate ' . $certificate_number);
            } else {
                error_log('Bricks Certificate Plugin: Failed to generate QR code for certificate ' . $certificate_number);
            }
        } else {
            error_log('Bricks Certificate Plugin: Bricks_QR_Generator class not found');
        }
    }
    
    /**
     * Add custom columns to certificate list
     */
    public function add_certificate_columns($columns) {
        $new_columns = array();
        
        // Reorder columns
        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = $columns['title'];
        $new_columns['certificate_number'] = __('Certificate ID', 'bricks-certificate-verify');
        $new_columns['holder_name'] = __('Holder Name', 'bricks-certificate-verify');
        $new_columns['course_name'] = __('Course', 'bricks-certificate-verify');
        $new_columns['issue_date'] = __('Issue Date', 'bricks-certificate-verify');
        $new_columns['status'] = __('Status', 'bricks-certificate-verify');
        $new_columns['date'] = $columns['date'];
        
        return $new_columns;
    }
    
    /**
     * Populate custom columns
     */
    public function populate_certificate_columns($column, $post_id) {
        switch ($column) {
            case 'certificate_number':
                echo get_post_meta($post_id, '_certificate_number', true);
                break;
                
            case 'holder_name':
                echo get_post_meta($post_id, '_holder_name', true);
                break;
                
            case 'course_name':
                echo get_post_meta($post_id, '_course_name', true);
                break;
                
            case 'issue_date':
                $date = get_post_meta($post_id, '_issue_date', true);
                echo $date ? date('M j, Y', strtotime($date)) : '—';
                break;
                
            case 'status':
                $status = get_post_meta($post_id, '_certificate_status', true);
                $status_colors = array(
                    'valid' => '#46b450',
                    'invalid' => '#dc3232',
                    'revoked' => '#ffb900'
                );
                $color = isset($status_colors[$status]) ? $status_colors[$status] : '#666';
                echo '<span style="color: ' . $color . '; font-weight: bold;">' . ucfirst($status) . '</span>';
                
                // Add View Certificate link
                $certificate_number = get_post_meta($post_id, '_certificate_number', true);
                if (!empty($certificate_number)) {
                    $view_url = home_url('/certificate-verify/?cert_id=' . urlencode($certificate_number));
                    echo '<br><a href="' . esc_url($view_url) . '" target="_blank" class="button button-small" style="margin-top: 5px;">View Certificate</a>';
                }
                break;
        }
    }
}
