<?php
/**
 * Admin Settings Class
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Bricks_Admin_Settings {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'), 20);
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
        add_action('wp_ajax_import_certificates', array($this, 'ajax_import_certificates'));
        add_action('wp_ajax_preview_template', array($this, 'ajax_preview_template'));
        add_action('wp_ajax_upload_certificate_template', array($this, 'ajax_upload_template'));
        add_action('wp_ajax_remove_certificate_template', array($this, 'ajax_remove_template'));
        add_action('wp_ajax_get_certificate_preview', array($this, 'ajax_get_certificate_preview'));
        
        // Refresh certificate template to ensure NIMASA logo placeholder is used
        add_action('admin_init', array($this, 'refresh_certificate_template'));
        
        // Force template refresh on admin load with URL parameter
        add_action('admin_init', array($this, 'handle_force_refresh'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        // Only add submenus to the existing certificate post type menu
        // The main menu is handled by the post type registration
        
        add_submenu_page(
            'edit.php?post_type=certificate',
            __('Settings', 'bricks-certificate-verify'),
            __('Settings', 'bricks-certificate-verify'),
            'manage_options',
            'bricks-certificate-settings',
            array($this, 'settings_page')
        );
        
        // Template Builder submenu
        add_submenu_page(
            'edit.php?post_type=certificate',
            __('Certificate Templates', 'bricks-certificate-verify'),
            __('Templates', 'bricks-certificate-verify'),
            'manage_options',
            'bricks-certificate-templates',
            array($this, 'template_builder_page')
        );
        
        // Bulk Import submenu
        add_submenu_page(
            'edit.php?post_type=certificate',
            __('Bulk Import', 'bricks-certificate-verify'),
            __('Bulk Import', 'bricks-certificate-verify'),
            'manage_options',
            'bricks-certificate-import',
            array($this, 'bulk_import_page')
        );
    }
    
    /**
     * Register settings
     */
    public function register_settings() {
        // General settings
        register_setting('bricks_cert_settings', 'bricks_cert_organization_name');
        register_setting('bricks_cert_settings', 'bricks_cert_verify_title');
        register_setting('bricks_cert_settings', 'bricks_cert_verify_description');
        register_setting('bricks_cert_settings', 'bricks_cert_verify_page_id');
        
        // Template settings
        register_setting('bricks_cert_template_settings', 'bricks_cert_template_settings');
        
        // Add dimension settings to the settings array
        add_filter('pre_update_option_bricks_cert_template_settings', array($this, 'sanitize_template_settings'));
        register_setting('bricks_cert_template_settings', 'bricks_cert_default_template');
        
        // Email settings
        register_setting('bricks_cert_email_settings', 'bricks_cert_email_notifications');
        register_setting('bricks_cert_email_settings', 'bricks_cert_email_from_name');
        register_setting('bricks_cert_email_settings', 'bricks_cert_email_from_email');
    }
    
    /**
     * Enqueue admin assets
     */
    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'bricks-certificate') !== false || strpos($hook, 'post.php') !== false || strpos($hook, 'post-new.php') !== false) {
            wp_enqueue_media();
            wp_enqueue_script('jquery-ui-sortable');
            wp_enqueue_script('jquery-ui-droppable');
        }
    }
    
    
    /**
     * Settings page
     */
    public function settings_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Certificate Verification Settings', 'bricks-certificate-verify'); ?></h1>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('bricks_cert_settings');
                do_settings_sections('bricks_cert_settings');
                ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="bricks_cert_organization_name"><?php _e('Organization Name', 'bricks-certificate-verify'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="bricks_cert_organization_name" 
                                   name="bricks_cert_organization_name" 
                                   value="<?php echo esc_attr(get_option('bricks_cert_organization_name', get_bloginfo('name'))); ?>" 
                                   class="regular-text" />
                            <p class="description"><?php _e('Name of your organization (appears on certificates)', 'bricks-certificate-verify'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="bricks_cert_verify_title"><?php _e('Verification Page Title', 'bricks-certificate-verify'); ?></label>
                        </th>
                        <td>
                            <input type="text" id="bricks_cert_verify_title" 
                                   name="bricks_cert_verify_title" 
                                   value="<?php echo esc_attr(get_option('bricks_cert_verify_title', __('Verify Certificate', 'bricks-certificate-verify'))); ?>" 
                                   class="regular-text" />
                            <p class="description"><?php _e('Title displayed on the verification page', 'bricks-certificate-verify'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="bricks_cert_verify_description"><?php _e('Verification Page Description', 'bricks-certificate-verify'); ?></label>
                        </th>
                        <td>
                            <textarea id="bricks_cert_verify_description" 
                                      name="bricks_cert_verify_description" 
                                      rows="3" 
                                      class="large-text"><?php echo esc_textarea(get_option('bricks_cert_verify_description', __('Enter your certificate details below to verify authenticity', 'bricks-certificate-verify'))); ?></textarea>
                            <p class="description"><?php _e('Description displayed on the verification page', 'bricks-certificate-verify'); ?></p>
                        </td>
                    </tr>
                    
                    <tr>
                        <th scope="row">
                            <label for="bricks_cert_verify_page_id"><?php _e('Verification Page', 'bricks-certificate-verify'); ?></label>
                        </th>
                        <td>
                            <?php
                            $verify_page_id = get_option('bricks_cert_verify_page_id');
                            wp_dropdown_pages(array(
                                'name' => 'bricks_cert_verify_page_id',
                                'selected' => $verify_page_id,
                                'show_option_none' => __('Select a page', 'bricks-certificate-verify'),
                                'option_none_value' => '0'
                            ));
                            ?>
                            <p class="description"><?php _e('Select the page where the verification form should be displayed', 'bricks-certificate-verify'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
    
    /**
     * Template builder page
     */
    public function template_builder_page() {
        $template_settings = get_option('bricks_cert_template_settings', array());
        $default_template = get_option('bricks_cert_default_template', '');
        
        ?>
        <div class="wrap">
            <h1><?php _e('Certificate Template Builder', 'bricks-certificate-verify'); ?></h1>
            
            <div class="bricks-cert-template-builder">
                <div class="template-preview-section">
                    <h2><?php _e('Template Preview', 'bricks-certificate-verify'); ?></h2>
                    <div id="template-preview" class="template-preview">
                        <!-- Preview will be loaded here -->
                    </div>
                    <button type="button" id="preview-template" class="button button-secondary">
                        <?php _e('Refresh Preview', 'bricks-certificate-verify'); ?>
                    </button>
                </div>
                
                <div class="template-settings-section">
                    <form id="template-settings-form">
                        <h2><?php _e('Template Settings', 'bricks-certificate-verify'); ?></h2>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row">
                                    <label for="background_color"><?php _e('Background Color', 'bricks-certificate-verify'); ?></label>
                                </th>
                                <td>
                                    <input type="color" id="background_color" 
                                           name="background_color" 
                                           value="<?php echo esc_attr(isset($template_settings['background_color']) ? $template_settings['background_color'] : '#ffffff'); ?>" />
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">
                                    <label for="text_color"><?php _e('Text Color', 'bricks-certificate-verify'); ?></label>
                                </th>
                                <td>
                                    <input type="color" id="text_color" 
                                           name="text_color" 
                                           value="<?php echo esc_attr(isset($template_settings['text_color']) ? $template_settings['text_color'] : '#2c3e50'); ?>" />
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">
                                    <label for="accent_color"><?php _e('Accent Color', 'bricks-certificate-verify'); ?></label>
                                </th>
                                <td>
                                    <input type="color" id="accent_color" 
                                           name="accent_color" 
                                           value="<?php echo esc_attr(isset($template_settings['accent_color']) ? $template_settings['accent_color'] : '#3498db'); ?>" />
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">
                                    <label><?php _e('Certificate Dimensions', 'bricks-certificate-verify'); ?></label>
                                </th>
                                <td>
                                    <div class="certificate-dimensions">
                                        <div class="dimension-inputs">
                                            <input type="number" id="cert_width" 
                                                   name="cert_width" 
                                                   value="<?php echo esc_attr(isset($template_settings['cert_width']) ? $template_settings['cert_width'] : '900'); ?>" 
                                                   step="0.1" />
                                            <span class="dimension-separator">×</span>
                                            <input type="number" id="cert_height" 
                                                   name="cert_height" 
                                                   value="<?php echo esc_attr(isset($template_settings['cert_height']) ? $template_settings['cert_height'] : '600'); ?>" 
                                                   step="0.1" />
                                            <select id="cert_unit" name="cert_unit">
                                                <option value="px" <?php selected(isset($template_settings['cert_unit']) ? $template_settings['cert_unit'] : 'px', 'px'); ?>><?php _e('Pixels', 'bricks-certificate-verify'); ?></option>
                                                <option value="cm" <?php selected(isset($template_settings['cert_unit']) ? $template_settings['cert_unit'] : 'px', 'cm'); ?>><?php _e('Centimeters', 'bricks-certificate-verify'); ?></option>
                                                <option value="in" <?php selected(isset($template_settings['cert_unit']) ? $template_settings['cert_unit'] : 'px', 'in'); ?>><?php _e('Inches', 'bricks-certificate-verify'); ?></option>
                                            </select>
                                            <button type="button" id="lock-aspect-ratio" class="button button-secondary" title="<?php _e('Lock aspect ratio', 'bricks-certificate-verify'); ?>">
                                                <span class="lock-icon">🔒</span>
                                            </button>
                                        </div>
                                        
                                        <div class="preset-sizes">
                                            <label><?php _e('Preset Sizes:', 'bricks-certificate-verify'); ?></label>
                                            <button type="button" class="button preset-size-btn" data-width="900" data-height="600" data-unit="px"><?php _e('Standard (3:2)', 'bricks-certificate-verify'); ?></button>
                                            <button type="button" class="button preset-size-btn" data-width="800" data-height="800" data-unit="px"><?php _e('Square (1:1)', 'bricks-certificate-verify'); ?></button>
                                            <button type="button" class="button preset-size-btn" data-width="1200" data-height="600" data-unit="px"><?php _e('Wide (2:1)', 'bricks-certificate-verify'); ?></button>
                                            <button type="button" class="button preset-size-btn" data-width="21" data-height="29.7" data-unit="cm"><?php _e('A4', 'bricks-certificate-verify'); ?></button>
                                            <button type="button" class="button preset-size-btn" data-width="8.5" data-height="11" data-unit="in"><?php _e('Letter', 'bricks-certificate-verify'); ?></button>
                                        </div>
                                        
                                        <p class="description">
                                            <?php _e('Set the certificate dimensions. Use pixels for web display, cm/inches for print.', 'bricks-certificate-verify'); ?>
                                        </p>
                                    </div>
                                </td>
                            </tr>
                            
                            <tr>
                                <th scope="row">
                                    <label for="background_image"><?php _e('Background Image', 'bricks-certificate-verify'); ?></label>
                                </th>
                                <td>
                                    <input type="url" id="background_image" 
                                           name="background_image" 
                                           value="<?php echo esc_attr(isset($template_settings['background_image']) ? $template_settings['background_image'] : ''); ?>" 
                                           class="regular-text" />
                                    <button type="button" id="upload-background-image" class="button">
                                        <?php _e('Upload Image', 'bricks-certificate-verify'); ?>
                                    </button>
                                    <p class="description"><?php _e('Optional background image for certificates', 'bricks-certificate-verify'); ?></p>
                                </td>
                            </tr>
                        </table>
                        
                        <h3><?php _e('Template Content', 'bricks-certificate-verify'); ?></h3>
                        <p class="description">
                            <?php _e('Use the following variables in your template:', 'bricks-certificate-verify'); ?>
                            <code>{{holder_name}}</code>, <code>{{course_name}}</code>, <code>{{issue_date}}</code>, 
                            <code>{{certificate_number}}</code>, <code>{{instructor_name}}</code>, <code>{{qr_code}}</code>
                        </p>
                        
                        <textarea id="template_content" 
                                  name="template_content" 
                                  rows="20" 
                                  class="large-text code"><?php echo esc_textarea($default_template); ?></textarea>
                        
                        <p class="submit">
                            <button type="submit" class="button button-primary">
                                <?php _e('Save Template', 'bricks-certificate-verify'); ?>
                            </button>
                        </p>
                    </form>
                </div>
            </div>
            
            <div class="template-presets">
                <h3><?php _e('Template Presets', 'bricks-certificate-verify'); ?></h3>
                <div class="preset-templates">
                    <button type="button" class="button preset-btn" data-preset="classic">
                        <?php _e('Classic', 'bricks-certificate-verify'); ?>
                    </button>
                    <button type="button" class="button preset-btn" data-preset="modern">
                        <?php _e('Modern', 'bricks-certificate-verify'); ?>
                    </button>
                    <button type="button" class="button preset-btn" data-preset="minimal">
                        <?php _e('Minimal', 'bricks-certificate-verify'); ?>
                    </button>
                    <button type="button" class="button preset-btn" data-preset="nimasa">
                        <?php _e('NIMASA Professional', 'bricks-certificate-verify'); ?>
                    </button>
                </div>
            </div>
            
            <div class="template-upload-section">
                <h3><?php _e('Custom Template Upload', 'bricks-certificate-verify'); ?></h3>
                <p class="description">
                    <?php _e('Upload a custom PDF or image template to use as the certificate background. The template will be overlaid with certificate data.', 'bricks-certificate-verify'); ?>
                </p>
                
                <?php
                $custom_template = get_option('bricks_cert_custom_template');
                if ($custom_template && isset($custom_template['file_url'])): ?>
                    <div class="current-template">
                        <h4><?php _e('Current Custom Template:', 'bricks-certificate-verify'); ?></h4>
                        <div class="template-preview">
                            <?php if (strpos($custom_template['file_type'], 'image/') === 0): ?>
                                <img src="<?php echo esc_url($custom_template['file_url']); ?>" 
                                     alt="Template Preview" 
                                     style="max-width: 300px; max-height: 200px; border: 1px solid #ddd; border-radius: 4px;" />
                            <?php else: ?>
                                <div class="pdf-preview">
                                    <p><strong><?php _e('PDF Template:', 'bricks-certificate-verify'); ?></strong> <?php echo esc_html($custom_template['file_name']); ?></p>
                                    <p><em><?php _e('Uploaded on:', 'bricks-certificate-verify'); ?> <?php echo esc_html($custom_template['uploaded_at']); ?></em></p>
                                </div>
                            <?php endif; ?>
                        </div>
                        <p>
                            <button type="button" id="remove-template" class="button button-secondary">
                                <?php _e('Remove Template', 'bricks-certificate-verify'); ?>
                            </button>
                        </p>
                    </div>
                <?php endif; ?>
                
                <form id="template-upload-form" enctype="multipart/form-data">
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="template_file"><?php _e('Upload Template', 'bricks-certificate-verify'); ?></label>
                            </th>
                            <td>
                                <input type="file" id="template_file" name="template_file" accept=".jpg,.jpeg,.png,.gif,.pdf" />
                                <p class="description">
                                    <?php _e('Supported formats: JPG, PNG, GIF, PDF. Maximum file size: 10MB', 'bricks-certificate-verify'); ?>
                                </p>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="submit">
                        <button type="submit" class="button button-primary">
                            <?php _e('Upload Template', 'bricks-certificate-verify'); ?>
                        </button>
                    </p>
                </form>
                
                <div id="upload-progress" style="display: none;">
                    <p><?php _e('Uploading template...', 'bricks-certificate-verify'); ?></p>
                </div>
            </div>
        </div>
        
        <style>
        .bricks-cert-template-builder {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-top: 20px;
        }
        
        .certificate-dimensions {
            max-width: 600px;
        }
        
        .dimension-inputs {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .dimension-inputs input[type="number"] {
            width: 80px;
            padding: 5px 8px;
        }
        
        .dimension-separator {
            font-weight: bold;
            color: #666;
        }
        
        .dimension-inputs select {
            padding: 5px 8px;
        }
        
        .lock-icon {
            font-size: 16px;
        }
        
        .lock-icon.locked {
            color: #0073aa;
        }
        
        .preset-sizes {
            margin-bottom: 15px;
        }
        
        .preset-sizes label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .preset-size-btn {
            margin-right: 8px;
            margin-bottom: 5px;
            font-size: 12px;
            padding: 4px 8px;
        }
        
        .preset-size-btn:hover {
            background: #0073aa;
            color: white;
        }
        
        .template-preview-section {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
        }
        
        .template-preview {
            border: 1px solid #ddd;
            min-height: 400px;
            background: white;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 8px;
        }
        
        .template-settings-section {
            background: white;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
        }
        
        .template-presets {
            margin-top: 30px;
            padding: 20px;
            background: #f9f9f9;
            border-radius: 8px;
        }
        
        .preset-templates {
            margin-top: 15px;
        }
        
        .preset-btn {
            margin-right: 10px;
            margin-bottom: 10px;
        }
        
        @media (max-width: 768px) {
            .bricks-cert-template-builder {
                grid-template-columns: 1fr;
            }
        }
        </style>
        <?php
    }
    
    /**
     * Bulk import page
     */
    public function bulk_import_page() {
        ?>
        <div class="wrap">
            <h1><?php _e('Bulk Import Certificates', 'bricks-certificate-verify'); ?></h1>
            
            <div class="bricks-cert-import-section">
                <h2><?php _e('Import from CSV', 'bricks-certificate-verify'); ?></h2>
                
                <form id="csv-import-form" enctype="multipart/form-data">
                    <table class="form-table">
                        <tr>
                            <th scope="row">
                                <label for="csv_file"><?php _e('CSV File', 'bricks-certificate-verify'); ?></label>
                            </th>
                            <td>
                                <input type="file" id="csv_file" name="csv_file" accept=".csv" required />
                                <p class="description">
                                    <?php _e('Upload a CSV file with certificate data. ', 'bricks-certificate-verify'); ?>
                                    <a href="#" id="download-sample-csv"><?php _e('Download sample CSV', 'bricks-certificate-verify'); ?></a>
                                </p>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="csv_encoding"><?php _e('File Encoding', 'bricks-certificate-verify'); ?></label>
                            </th>
                            <td>
                                <select id="csv_encoding" name="csv_encoding">
                                    <option value="UTF-8">UTF-8</option>
                                    <option value="ISO-8859-1">ISO-8859-1</option>
                                    <option value="Windows-1252">Windows-1252</option>
                                </select>
                            </td>
                        </tr>
                        
                        <tr>
                            <th scope="row">
                                <label for="csv_delimiter"><?php _e('Delimiter', 'bricks-certificate-verify'); ?></label>
                            </th>
                            <td>
                                <select id="csv_delimiter" name="csv_delimiter">
                                    <option value=",">, (comma)</option>
                                    <option value=";">; (semicolon)</option>
                                    <option value="\t">Tab</option>
                                </select>
                            </td>
                        </tr>
                    </table>
                    
                    <p class="submit">
                        <button type="submit" class="button button-primary">
                            <?php _e('Import Certificates', 'bricks-certificate-verify'); ?>
                        </button>
                    </p>
                </form>
            </div>
            
            <div class="import-progress" id="import-progress" style="display: none;">
                <h3><?php _e('Import Progress', 'bricks-certificate-verify'); ?></h3>
                <div class="progress-bar">
                    <div class="progress-fill" id="progress-fill"></div>
                </div>
                <p id="progress-text"><?php _e('Preparing import...', 'bricks-certificate-verify'); ?></p>
            </div>
            
            <div class="import-results" id="import-results" style="display: none;">
                <h3><?php _e('Import Results', 'bricks-certificate-verify'); ?></h3>
                <div id="import-summary"></div>
            </div>
        </div>
        
        <style>
        .bricks-cert-import-section {
            background: white;
            padding: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .progress-bar {
            width: 100%;
            height: 20px;
            background: #f0f0f0;
            border-radius: 10px;
            overflow: hidden;
            margin: 10px 0;
        }
        
        .progress-fill {
            height: 100%;
            background: #3498db;
            width: 0%;
            transition: width 0.3s ease;
        }
        
        .import-results {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #ddd;
        }
        </style>
        <?php
    }
    
    /**
     * AJAX import certificates
     */
    public function ajax_import_certificates() {
        // Check nonce and permissions
        if (!wp_verify_nonce($_POST['nonce'], 'bricks_cert_admin_nonce') || !current_user_can('manage_options')) {
            wp_die('Security check failed');
        }
        
        // Handle CSV import
        if (isset($_FILES['csv_file']) && $_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['csv_file'];
            $encoding = sanitize_text_field($_POST['encoding']);
            $delimiter = sanitize_text_field($_POST['delimiter']);
            
            $result = $this->process_csv_import($file, $encoding, $delimiter);
            wp_send_json_success($result);
        } else {
            wp_send_json_error('No file uploaded or upload error');
        }
    }
    
    /**
     * Process CSV import
     */
    private function process_csv_import($file, $encoding, $delimiter) {
        $csv_data = array();
        $handle = fopen($file['tmp_name'], 'r');
        
        if ($handle !== false) {
            // Read header row
            $headers = fgetcsv($handle, 0, $delimiter);
            
            // Read data rows
            while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
                if (count($row) === count($headers)) {
                    $csv_data[] = array_combine($headers, $row);
                }
            }
            
            fclose($handle);
        }
        
        $imported = 0;
        $errors = array();
        
        foreach ($csv_data as $index => $row) {
            $row_number = $index + 2; // +2 because of header and 0-based index
            
            try {
                // Create certificate post
                $post_data = array(
                    'post_type' => 'certificate',
                    'post_status' => 'publish',
                    'post_title' => sanitize_text_field($row['holder_name'] . ' - ' . $row['course_name']),
                );
                
                $post_id = wp_insert_post($post_data);
                
                if ($post_id) {
                    // Add meta data
                    $meta_fields = array(
                        '_holder_name' => 'holder_name',
                        '_course_name' => 'course_name',
                        '_issue_date' => 'issue_date',
                        '_completion_date' => 'completion_date',
                        '_instructor_name' => 'instructor_name',
                        '_grade_score' => 'grade_score',
                        '_certificate_status' => 'status'
                    );
                    
                    foreach ($meta_fields as $meta_key => $csv_key) {
                        if (isset($row[$csv_key]) && !empty($row[$csv_key])) {
                            update_post_meta($post_id, $meta_key, sanitize_text_field($row[$csv_key]));
                        }
                    }
                    
                    // Generate certificate number if not provided
                    $cert_number = isset($row['certificate_number']) ? sanitize_text_field($row['certificate_number']) : '';
                    if (empty($cert_number)) {
                        $cert_number = $this->generate_certificate_number($post_id);
                    }
                    update_post_meta($post_id, '_certificate_number', $cert_number);
                    
                    // Generate QR code
                    do_action('bricks_cert_generate_qr', $post_id, $cert_number);
                    
                    $imported++;
                } else {
                    $errors[] = "Row {$row_number}: Failed to create certificate";
                }
                
            } catch (Exception $e) {
                $errors[] = "Row {$row_number}: " . $e->getMessage();
            }
        }
        
        return array(
            'imported' => $imported,
            'total' => count($csv_data),
            'errors' => $errors
        );
    }
    
    /**
     * Generate certificate number for import
     */
    private function generate_certificate_number($post_id) {
        $prefix = 'BRC';
        $year = date('Y');
        $month = date('m');
        $day = date('d');
        
        return $prefix . $year . $month . $day . sprintf('%04d', $post_id);
    }
    
    /**
     * AJAX preview template
     */
    public function ajax_preview_template() {
        // Check nonce and permissions
        if (!wp_verify_nonce($_POST['nonce'], 'bricks_cert_admin_nonce') || !current_user_can('manage_options')) {
            wp_die('Security check failed');
        }
        
        $template_settings = array(
            'background_color' => sanitize_text_field($_POST['background_color']),
            'text_color' => sanitize_text_field($_POST['text_color']),
            'accent_color' => sanitize_text_field($_POST['accent_color']),
            'background_image' => esc_url_raw($_POST['background_image']),
            'cert_width' => isset($_POST['cert_width']) ? floatval($_POST['cert_width']) : '',
            'cert_height' => isset($_POST['cert_height']) ? floatval($_POST['cert_height']) : '',
            'cert_unit' => isset($_POST['cert_unit']) ? sanitize_text_field($_POST['cert_unit']) : 'px',
        );
        
        $template_content = wp_kses_post($_POST['template_content']);
        
        // Save settings
        update_option('bricks_cert_template_settings', $template_settings);
        update_option('bricks_cert_default_template', $template_content);
        
        // Generate preview HTML
        $preview_html = $this->generate_template_preview($template_content, $template_settings);
        
        wp_send_json_success(array(
            'preview_html' => $preview_html,
            'message' => __('Template saved and preview updated', 'bricks-certificate-verify')
        ));
    }
    
    /**
     * Generate template preview
     */
    private function generate_template_preview($template_content, $template_settings) {
        // Sample data for preview
        $sample_data = array(
            'holder_name' => 'John Doe',
            'course_name' => 'Advanced Web Development',
            'issue_date' => date('F j, Y'),
            'completion_date' => date('F j, Y'),
            'instructor_name' => 'Jane Smith',
            'certificate_number' => 'BRC20241201001',
            'grade_score' => '95%',
            'organization_name' => get_option('bricks_cert_organization_name', get_bloginfo('name')),
            'qr_code' => '<div class="sample-qr">QR Code</div>'
        );
        
        // Replace template variables
        $preview_content = str_replace(
            array_keys($sample_data),
            array_values($sample_data),
            $template_content
        );
        
        $preview_html = '<div class="template-preview-content" style="
            background-color: ' . esc_attr($template_settings['background_color']) . ';
            color: ' . esc_attr($template_settings['text_color']) . ';
            border: 3px solid ' . esc_attr($template_settings['accent_color']) . ';
            padding: 30px;
            border-radius: 8px;
            font-family: Times New Roman, serif;
            line-height: 1.6;
            position: relative;
            max-width: 600px;
            margin: 0 auto;
        ">';
        
        if (!empty($template_settings['background_image'])) {
            $preview_html .= '<div style="
                background-image: url(' . esc_url($template_settings['background_image']) . ');
                background-size: cover;
                background-position: center;
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                opacity: 0.1;
                z-index: 1;
            "></div>';
        }
        
        $preview_html .= '<div style="position: relative; z-index: 2;">';
        $preview_html .= $preview_content;
        $preview_html .= '</div>';
        $preview_html .= '</div>';
        
        return $preview_html;
    }
    
    /**
     * Handle template upload
     */
    public function ajax_upload_template() {
        check_ajax_referer('bricks_cert_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die('Unauthorized');
        }
        
        if (!isset($_FILES['template_file']) || $_FILES['template_file']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error('No file uploaded or upload error');
        }
        
        $file = $_FILES['template_file'];
        $allowed_types = array('image/jpeg', 'image/png', 'image/gif', 'application/pdf');
        
        if (!in_array($file['type'], $allowed_types)) {
            wp_send_json_error('Invalid file type. Please upload JPG, PNG, GIF, or PDF files only.');
        }
        
        $upload_dir = wp_upload_dir();
        $template_dir = $upload_dir['basedir'] . '/bricks-certificates/templates';
        
        if (!file_exists($template_dir)) {
            wp_mkdir_p($template_dir);
        }
        
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $file_name = 'certificate_template_' . time() . '.' . $file_extension;
        $file_path = $template_dir . '/' . $file_name;
        
        if (move_uploaded_file($file['tmp_name'], $file_path)) {
            $file_url = $upload_dir['baseurl'] . '/bricks-certificates/templates/' . $file_name;
            
            // Save template info
            $template_info = array(
                'file_name' => $file_name,
                'file_path' => $file_path,
                'file_url' => $file_url,
                'file_type' => $file['type'],
                'uploaded_at' => current_time('mysql')
            );
            
            update_option('bricks_cert_custom_template', $template_info);
            
            wp_send_json_success(array(
                'message' => 'Template uploaded successfully!',
                'template_url' => $file_url,
                'template_type' => $file['type']
            ));
        } else {
            wp_send_json_error('Failed to upload file');
        }
    }
    
    /**
     * Handle template removal
     */
    public function ajax_remove_template() {
        // Check nonce and permissions
        if (!wp_verify_nonce($_POST['nonce'], 'bricks_cert_admin_nonce') || !current_user_can('manage_options')) {
            wp_send_json_error('Security check failed');
            return;
        }
        
        try {
            $template_info = get_option('bricks_cert_custom_template');
            
            if ($template_info && isset($template_info['file_path']) && file_exists($template_info['file_path'])) {
                if (!unlink($template_info['file_path'])) {
                    wp_send_json_error('Failed to delete template file');
                    return;
                }
            }
            
            delete_option('bricks_cert_custom_template');
            
            wp_send_json_success('Template removed successfully!');
            
        } catch (Exception $e) {
            wp_send_json_error('Error removing template: ' . $e->getMessage());
        }
    }
    
    /**
     * Sanitize template settings
     */
    public function sanitize_template_settings($settings) {
        if (!is_array($settings)) {
            return $settings;
        }
        
        // Sanitize dimension settings based on unit
        if (isset($settings['cert_width']) && isset($settings['cert_unit'])) {
            $width = floatval($settings['cert_width']);
            $unit = $settings['cert_unit'];
            
            if ($unit === 'px') {
                $settings['cert_width'] = max(400, min(2000, $width));
            } elseif ($unit === 'cm') {
                $settings['cert_width'] = max(10, min(70, $width));
            } elseif ($unit === 'in') {
                $settings['cert_width'] = max(4, min(28, $width));
            }
        }
        
        if (isset($settings['cert_height']) && isset($settings['cert_unit'])) {
            $height = floatval($settings['cert_height']);
            $unit = $settings['cert_unit'];
            
            if ($unit === 'px') {
                $settings['cert_height'] = max(300, min(1500, $height));
            } elseif ($unit === 'cm') {
                $settings['cert_height'] = max(10, min(100, $height));
            } elseif ($unit === 'in') {
                $settings['cert_height'] = max(4, min(40, $height));
            }
        }
        
        if (isset($settings['cert_unit'])) {
            $allowed_units = array('px', 'cm', 'in');
            $settings['cert_unit'] = in_array($settings['cert_unit'], $allowed_units) ? $settings['cert_unit'] : 'px';
        }
        
        return $settings;
    }
    
    /**
     * AJAX get certificate preview
     */
    public function ajax_get_certificate_preview() {
        // Check nonce and permissions
        if (!wp_verify_nonce($_POST['nonce'], 'bricks_cert_admin_nonce') || !current_user_can('edit_posts')) {
            wp_send_json_error('Security check failed');
            return;
        }
        
        // Get form data
        $holder_name = sanitize_text_field($_POST['holder_name']);
        $date_of_birth = sanitize_text_field($_POST['date_of_birth']);
        $course_name = sanitize_text_field($_POST['course_name']);
        $issue_date = sanitize_text_field($_POST['issue_date']);
        $completion_date = sanitize_text_field($_POST['completion_date']);
        $instructor_name = sanitize_text_field($_POST['instructor_name']);
        $grade_score = sanitize_text_field($_POST['grade_score']);
        $expiration_enabled = isset($_POST['expiration_enabled']) && $_POST['expiration_enabled'] === 'true';
        $expiration_date = sanitize_text_field($_POST['expiration_date']);
        $training_centre_logo = esc_url_raw($_POST['training_centre_logo']);
        $passport_image = esc_url_raw($_POST['passport_image']);
        $nimasa_logo = esc_url_raw($_POST['nimasa_logo']);
        $certificate_number = sanitize_text_field($_POST['certificate_number']);
        
        // Debug logging
        error_log('Certificate Preview Debug - Training Logo: ' . $training_centre_logo);
        error_log('Certificate Preview Debug - Passport Image: ' . $passport_image);
        
        // Generate preview HTML
        $preview_html = $this->generate_certificate_preview_html(array(
            'holder_name' => $holder_name,
            'date_of_birth' => $date_of_birth,
            'course_name' => $course_name,
            'issue_date' => $issue_date,
            'completion_date' => $completion_date,
            'instructor_name' => $instructor_name,
            'grade_score' => $grade_score,
            'expiration_enabled' => $expiration_enabled,
            'expiration_date' => $expiration_date,
            'training_centre_logo' => $training_centre_logo,
            'passport_image' => $passport_image,
            'nimasa_logo' => $nimasa_logo,
            'certificate_number' => $certificate_number
        ));
        
        wp_send_json_success(array(
            'preview_html' => $preview_html
        ));
    }
    
    /**
     * Generate certificate preview HTML
     */
    private function generate_certificate_preview_html($data) {
        // Get template settings
        $template_settings = get_option('bricks_cert_template_settings', array());
        $default_template = get_option('bricks_cert_default_template', '');
        
        // Use default template if no custom template
        if (empty($default_template)) {
            $default_template = $this->get_default_certificate_template();
        }
        
        // Prepare data for template
        $template_data = array(
            'holder_name' => !empty($data['holder_name']) ? $data['holder_name'] : 'John Doe',
            'date_of_birth' => !empty($data['date_of_birth']) ? date('jS F Y', strtotime($data['date_of_birth'])) : '1st January 1990',
            'course_name' => !empty($data['course_name']) ? $data['course_name'] : 'Sample Course',
            'issue_date' => !empty($data['issue_date']) ? date('jS F Y', strtotime($data['issue_date'])) : date('jS F Y'),
            'completion_date' => !empty($data['completion_date']) ? date('jS F Y', strtotime($data['completion_date'])) : date('jS F Y'),
            'instructor_name' => !empty($data['instructor_name']) ? $data['instructor_name'] : 'Jane Smith',
            'grade_score' => !empty($data['grade_score']) ? $data['grade_score'] : '95%',
            'certificate_number' => !empty($data['certificate_number']) ? $data['certificate_number'] : 'BRC20241201001',
            'organization_name' => get_option('bricks_cert_organization_name', get_bloginfo('name')),
            'qr_code' => '<div class="sample-qr" style="width: 80px; height: 80px; border: 1px solid #ddd; display: flex; align-items: center; justify-content: center; font-size: 12px; background: #f0f0f0;">QR Code</div>'
        );
        
        // Add expiration info if enabled
        if ($data['expiration_enabled'] && !empty($data['expiration_date'])) {
            $template_data['expiration_date'] = date('F j, Y', strtotime($data['expiration_date']));
            $template_data['expiration_info'] = '<div class="expiration-info" style="margin-top: 20px; padding: 10px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px; color: #856404;"><strong>Valid until:</strong> ' . $template_data['expiration_date'] . '</div>';
        } else {
            $template_data['expiration_info'] = '';
        }
        
        // Add logo if provided
        if (!empty($data['training_centre_logo']) && filter_var($data['training_centre_logo'], FILTER_VALIDATE_URL)) {
            $template_data['training_centre_logo'] = '<div style="text-align: center; margin-bottom: 20px;"><img src="' . esc_url($data['training_centre_logo']) . '" alt="Training Centre Logo" style="max-width: 250px; height: auto; max-height: 100px; object-fit: contain;" /></div>';
        } else {
            $template_data['training_centre_logo'] = '<div style="text-align: center; margin-bottom: 20px; padding: 20px; border: 2px dashed #ccc; background: #f9f9f9;"><p style="margin: 0; color: #666; font-size: 0.9em;">Training Centre Logo</p><p style="margin: 5px 0 0 0; color: #999; font-size: 0.8em;">Upload a logo to display here</p></div>';
        }
        
        // Add passport image if provided
        if (!empty($data['passport_image']) && filter_var($data['passport_image'], FILTER_VALIDATE_URL)) {
            $template_data['passport_image'] = '<div style="text-align: center; margin: 20px 0;"><img src="' . esc_url($data['passport_image']) . '" alt="Passport Photo" style="width: 150px; height: 150px; object-fit: cover; border-radius: 8px; border: 2px solid #ddd; box-shadow: 0 2px 8px rgba(0,0,0,0.1);" /></div>';
        } else {
            $template_data['passport_image'] = '<div style="text-align: center; margin: 20px 0; width: 150px; height: 150px; border: 2px dashed #ccc; background: #f9f9f9; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-direction: column;"><p style="margin: 0; color: #666; font-size: 0.8em;">Passport Photo</p><p style="margin: 5px 0 0 0; color: #999; font-size: 0.7em;">Upload image</p></div>';
        }
        
        // Add NIMASA logo if provided
        if (!empty($data['nimasa_logo']) && filter_var($data['nimasa_logo'], FILTER_VALIDATE_URL)) {
            $template_data['nimasa_logo'] = '<div style="text-align: center; margin-bottom: 20px;"><img src="' . esc_url($data['nimasa_logo']) . '" alt="NIMASA Logo" style="max-width: 80px; height: auto; max-height: 80px; object-fit: contain;" /></div>';
        } else {
            $template_data['nimasa_logo'] = '<div style="text-align: center; margin: 20px 0; width: 80px; height: 80px; border: 2px dashed #ccc; background: #f9f9f9; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-direction: column;"><p style="margin: 0; color: #666; font-size: 0.8em;">NIMASA Logo</p><p style="margin: 5px 0 0 0; color: #999; font-size: 0.7em;">Upload image</p></div>';
        }
        
        // Replace template variables
        $preview_content = $default_template;
        foreach ($template_data as $key => $value) {
            $preview_content = str_replace('{{' . $key . '}}', $value, $preview_content);
        }
        
        // Apply template settings
        $background_color = isset($template_settings['background_color']) ? $template_settings['background_color'] : '#ffffff';
        $text_color = isset($template_settings['text_color']) ? $template_settings['text_color'] : '#2c3e50';
        $accent_color = isset($template_settings['accent_color']) ? $template_settings['accent_color'] : '#3498db';
        $background_image = isset($template_settings['background_image']) ? $template_settings['background_image'] : '';

        // Compute preview size from configured dimensions (convert to px for screen)
        $cert_width = isset($template_settings['cert_width']) ? floatval($template_settings['cert_width']) : 900;
        $cert_height = isset($template_settings['cert_height']) ? floatval($template_settings['cert_height']) : 600;
        $cert_unit = isset($template_settings['cert_unit']) ? $template_settings['cert_unit'] : 'px';

        // Convert to pixels (approximate 96 DPI)
        if ($cert_unit === 'cm') {
            $cert_width_px = $cert_width * 37.8; // 1 cm ≈ 37.8 px
            $cert_height_px = $cert_height * 37.8;
        } elseif ($cert_unit === 'in') {
            $cert_width_px = $cert_width * 96;   // 1 in = 96 px
            $cert_height_px = $cert_height * 96;
        } else {
            $cert_width_px = $cert_width;
            $cert_height_px = $cert_height;
        }

        $is_portrait = $cert_height_px > $cert_width_px;
        // Use full certificate dimensions for preview (no scaling down)
        $preview_width = $cert_width_px;
        $preview_height = $cert_height_px;

        $preview_html = '<div class="certificate-preview" style="
            background-color: ' . esc_attr($background_color) . ';
            color: ' . esc_attr($text_color) . ';
            border: 3px solid ' . esc_attr($accent_color) . ';
            padding: 30px;
            border-radius: 8px;
            font-family: Times New Roman, serif;
            line-height: 1.6;
            position: relative;
            width: ' . intval($preview_width) . 'px;
            height: ' . intval($preview_height) . 'px;
            margin: 0 auto;
            overflow: hidden;
        ">';
        
        if (!empty($background_image)) {
            $preview_html .= '<div style="
                background-image: url(' . esc_url($background_image) . ');
                background-size: cover;
                background-position: center;
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                opacity: 0.1;
                z-index: 1;
                border-radius: 5px;
            "></div>';
        }
        
        $preview_html .= '<div style="position: relative; z-index: 2;">';
        $preview_html .= $preview_content;
        $preview_html .= '</div>';
        $preview_html .= '</div>';
        
        return $preview_html;
    }
    
    /**
     * Force refresh certificate template with NIMASA logo placeholder
     */
    public function refresh_certificate_template() {
        $current_template = get_option('bricks_cert_default_template', '');
        
        // Check if template still has old hardcoded NIMASA placeholder
        if (strpos($current_template, 'NIMASA</span></div>') !== false) {
            // Replace old placeholder with new one
            $updated_template = str_replace(
                '<div style="width: 80px; height: 80px; border: 2px solid #2c3e50; border-radius: 50%; margin: 0 auto; display: flex; align-items: center; justify-content: center; background: #f8f9fa;"><span style="font-size: 0.8em; font-weight: bold; color: #2c3e50;">NIMASA</span></div>',
                '{{nimasa_logo}}',
                $current_template
            );
            
            update_option('bricks_cert_default_template', $updated_template);
        }
    }

    /**
     * Force refresh certificate template - clears and regenerates template
     */
    public function force_refresh_template() {
        // Clear the stored template to force regeneration
        delete_option('bricks_cert_default_template');
        
        // Get fresh template with updated placeholders
        $fresh_template = $this->get_default_certificate_template();
        update_option('bricks_cert_default_template', $fresh_template);
        
        return 'Template refreshed successfully';
    }

    /**
     * Handle force refresh via URL parameter
     */
    public function handle_force_refresh() {
        if (isset($_GET['refresh_template']) && $_GET['refresh_template'] === '1') {
            $this->force_refresh_template();
            
            // Redirect back to certificates page
            wp_redirect(admin_url('edit.php?post_type=certificate&template_refreshed=1'));
            exit;
        }
    }
    
    /**
     * Get default certificate template
     */
    private function get_default_certificate_template() {
        return '
            <div class="certificate-container" style="max-width: 800px; margin: 0 auto; padding: 40px; background: white; border: 1px solid #eee; font-family: Arial, sans-serif; color: #333;">
                <!-- Header Section -->
                <div class="certificate-header" style="text-align: center; margin-bottom: 30px;">
                    <div style="min-height: 60px; display: flex; align-items: center; justify-content: center;">
                        {{training_centre_logo}}
                    </div>
                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-top: 20px; font-size: 0.9em;">
                        <div style="text-align: left;">
                            <p style="margin: 0;">Certificate Number: {{certificate_number}}</p>
                        </div>
                        <div style="text-align: right;">
                            <p style="margin: 0;">8a Ogundana Street, Ikeja-Lagos State</p>
                            <p style="margin: 0;">www.brickslimited.com</p>
                            <p style="margin: 0;">training@brickslimited.com</p>
                        </div>
                    </div>
                </div>

                <!-- Course Title -->
                <h1 style="text-align: center; font-size: 2.2em; margin: 40px 0; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; color: #333;">{{course_name}}</h1>

                <!-- Recipient and Course Details -->
                <div class="certificate-body" style="text-align: center; margin: 40px 0;">
                    <p style="font-size: 1.1em; margin: 15px 0; color: #007bff;">This is to certify that</p>
                    <h3 class="holder-name" style="font-size: 2em; font-weight: bold; margin: 20px 0; color: #333; text-transform: uppercase; letter-spacing: 1px;">{{holder_name}}</h3>
                    <p style="font-size: 1em; font-style: italic; margin: 5px 0;">Born on {{date_of_birth}}</p>
                    
                    <div style="display: flex; justify-content: center; align-items: center; margin: 20px 0;">
                        <div style="flex: 1; text-align: right; padding-right: 20px;">
                            <p style="font-size: 1.1em; margin: 15px 0;">has completed the requirement of Section A/12 part A and B training of the International Ship and Port Facility Security (ISPS) Code and Chapter XI-2 of the Annex of the International Convention for the Safety of Life at Sea (SOLAS) 1974 as amended.</p>
                        </div>
                        <div style="flex: 0 0 auto; text-align: center;">
                            {{passport_image}}
                        </div>
                    </div>

                    <p style="font-size: 1.1em; margin: 15px 0;">Course Date: {{completion_date}}</p>
                    <p style="font-size: 1.1em; margin: 15px 0;">Issued this {{issue_date}}</p>
                    {{expiration_info}}
                </div>

                <!-- Disclaimer -->
                <div class="certificate-disclaimer" style="text-align: center; margin: 40px 0; font-size: 0.9em; font-style: italic; color: #666;">
                    <p>You are further required to maintain the highest professional standard in accordance with the provisions of the ISPS Code of Implementation Regulations 2014, as may be reviewed, and other relevant industry standards.</p>
                </div>

                <!-- Signatures -->
                <div class="certificate-footer" style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: 40px;">
                    <div class="signature-section" style="flex: 1; text-align: center;">
                        <div style="width: 200px; height: 1px; background-color: #333; margin: 0 auto 5px auto;"></div>
                        <p style="margin: 5px 0; font-weight: bold;">Signature of Holder</p>
                    </div>
                    <div class="signature-section" style="flex: 1; text-align: center;">
                        <div style="width: 200px; height: 1px; background-color: #333; margin: 0 auto 5px auto;"></div>
                        <p style="margin: 5px 0; font-weight: bold;">{{instructor_name}}</p>
                        <p style="margin: 0; font-size: 0.9em;">Signature of Instructor</p>
                    </div>
                </div>

                <!-- Authority Section -->
                <div class="certificate-authority" style="text-align: center; margin-top: 50px;">
                    <p style="font-size: 0.9em; margin-bottom: 15px;">This certificate is issued under the Authority of the Nigerian Maritime Administration and Safety Agency (NIMASA)</p>
                    <div style="min-height: 80px; display: flex; align-items: center; justify-content: center; flex-direction: column;">
                        {{nimasa_logo}}
                        <p style="margin: 10px 0 0 0; font-weight: bold; color: #007bff;">NIGERIAN MARITIME ADMINISTRATION & SAFETY AGENCY</p>
                    </div>
                </div>
                
                <!-- QR Code -->
                <div style="position: absolute; bottom: 20px; right: 20px;">
                    {{qr_code}}
                </div>
            </div>
        ';
    }
}
