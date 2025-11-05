<?php
/**
 * Certificate Verification Widget
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class Bricks_Verification_Widget extends WP_Widget {
    
    /**
     * Constructor
     */
    public function __construct() {
        $widget_ops = array(
            'classname' => 'bricks-verification-widget',
            'description' => __('Display a certificate verification form in your sidebar or footer.', 'bricks-certificate-verify'),
        );
        
        parent::__construct(
            'bricks_verification_widget',
            __('Certificate Verification', 'bricks-certificate-verify'),
            $widget_ops
        );
    }
    
    /**
     * Widget output
     */
    public function widget($args, $instance) {
        // Merge with defaults
        $instance = wp_parse_args($instance, $this->get_defaults());
        
        echo $args['before_widget'];
        
        // Widget title
        if (!empty($instance['title'])) {
            echo $args['before_title'] . apply_filters('widget_title', $instance['title']) . $args['after_title'];
        }
        
        // Widget description
        if (!empty($instance['description'])) {
            echo '<p class="widget-description">' . esc_html($instance['description']) . '</p>';
        }
        
        // Display verification form
        $this->display_verification_form($instance);
        
        echo $args['after_widget'];
    }
    
    /**
     * Widget settings form
     */
    public function form($instance) {
        $instance = wp_parse_args($instance, $this->get_defaults());
        ?>
        <p>
            <label for="<?php echo $this->get_field_id('title'); ?>">
                <?php _e('Title:', 'bricks-certificate-verify'); ?>
            </label>
            <input class="widefat" 
                   id="<?php echo $this->get_field_id('title'); ?>" 
                   name="<?php echo $this->get_field_name('title'); ?>" 
                   type="text" 
                   value="<?php echo esc_attr($instance['title']); ?>" />
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('description'); ?>">
                <?php _e('Description:', 'bricks-certificate-verify'); ?>
            </label>
            <textarea class="widefat" 
                      id="<?php echo $this->get_field_id('description'); ?>" 
                      name="<?php echo $this->get_field_name('description'); ?>" 
                      rows="3"><?php echo esc_textarea($instance['description']); ?></textarea>
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('verification_type'); ?>">
                <?php _e('Default Verification Method:', 'bricks-certificate-verify'); ?>
            </label>
            <select class="widefat" 
                    id="<?php echo $this->get_field_id('verification_type'); ?>" 
                    name="<?php echo $this->get_field_name('verification_type'); ?>">
                <option value="id" <?php selected($instance['verification_type'], 'id'); ?>>
                    <?php _e('Certificate ID Only', 'bricks-certificate-verify'); ?>
                </option>
                <option value="name" <?php selected($instance['verification_type'], 'name'); ?>>
                    <?php _e('Holder Name Only', 'bricks-certificate-verify'); ?>
                </option>
                <option value="both" <?php selected($instance['verification_type'], 'both'); ?>>
                    <?php _e('Certificate ID + Holder Name', 'bricks-certificate-verify'); ?>
                </option>
            </select>
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('show_qr_scanner'); ?>">
                <input type="checkbox" 
                       id="<?php echo $this->get_field_id('show_qr_scanner'); ?>" 
                       name="<?php echo $this->get_field_name('show_qr_scanner'); ?>" 
                       value="1" 
                       <?php checked($instance['show_qr_scanner'], 1); ?> />
                <?php _e('Show QR Code Scanner', 'bricks-certificate-verify'); ?>
            </label>
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('show_results'); ?>">
                <input type="checkbox" 
                       id="<?php echo $this->get_field_id('show_results'); ?>" 
                       name="<?php echo $this->get_field_name('show_results'); ?>" 
                       value="1" 
                       <?php checked($instance['show_results'], 1); ?> />
                <?php _e('Show Results in Widget', 'bricks-certificate-verify'); ?>
            </label>
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('button_text'); ?>">
                <?php _e('Button Text:', 'bricks-certificate-verify'); ?>
            </label>
            <input class="widefat" 
                   id="<?php echo $this->get_field_id('button_text'); ?>" 
                   name="<?php echo $this->get_field_name('button_text'); ?>" 
                   type="text" 
                   value="<?php echo esc_attr($instance['button_text']); ?>" />
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('button_color'); ?>">
                <?php _e('Button Color:', 'bricks-certificate-verify'); ?>
            </label>
            <input class="widefat" 
                   id="<?php echo $this->get_field_id('button_color'); ?>" 
                   name="<?php echo $this->get_field_name('button_color'); ?>" 
                   type="color" 
                   value="<?php echo esc_attr($instance['button_color']); ?>" />
        </p>
        
        <p>
            <label for="<?php echo $this->get_field_id('redirect_url'); ?>">
                <?php _e('Redirect URL (optional):', 'bricks-certificate-verify'); ?>
            </label>
            <input class="widefat" 
                   id="<?php echo $this->get_field_id('redirect_url'); ?>" 
                   name="<?php echo $this->get_field_name('redirect_url'); ?>" 
                   type="url" 
                   value="<?php echo esc_attr($instance['redirect_url']); ?>" 
                   placeholder="https://example.com/verify" />
            <small><?php _e('Leave empty to show results in widget', 'bricks-certificate-verify'); ?></small>
        </p>
        <?php
    }
    
    /**
     * Update widget settings
     */
    public function update($new_instance, $old_instance) {
        $instance = array();
        
        $instance['title'] = sanitize_text_field($new_instance['title']);
        $instance['description'] = sanitize_textarea_field($new_instance['description']);
        $instance['verification_type'] = sanitize_text_field($new_instance['verification_type']);
        $instance['show_qr_scanner'] = isset($new_instance['show_qr_scanner']) ? 1 : 0;
        $instance['show_results'] = isset($new_instance['show_results']) ? 1 : 0;
        $instance['button_text'] = sanitize_text_field($new_instance['button_text']);
        $instance['button_color'] = sanitize_hex_color($new_instance['button_color']);
        $instance['redirect_url'] = esc_url_raw($new_instance['redirect_url']);
        
        return $instance;
    }
    
    /**
     * Get default widget settings
     */
    private function get_defaults() {
        return array(
            'title' => __('Verify Certificate', 'bricks-certificate-verify'),
            'description' => __('Enter your certificate details to verify authenticity', 'bricks-certificate-verify'),
            'verification_type' => 'id',
            'show_qr_scanner' => 1,
            'show_results' => 1,
            'button_text' => __('Verify', 'bricks-certificate-verify'),
            'button_color' => '#3498db',
            'redirect_url' => ''
        );
    }
    
    /**
     * Display verification form
     */
    private function display_verification_form($instance) {
        $widget_id = $this->id;
        ?>
        <div class="bricks-widget-verification-form" data-widget-id="<?php echo esc_attr($widget_id); ?>">
            <form class="bricks-widget-form" data-widget-id="<?php echo esc_attr($widget_id); ?>">
                <div class="bricks-widget-form-group">
                    <label for="widget-<?php echo $widget_id; ?>-certificate-id" class="bricks-widget-label">
                        <?php _e('Certificate ID', 'bricks-certificate-verify'); ?>
                        <?php if ($instance['verification_type'] === 'id' || $instance['verification_type'] === 'both'): ?>
                            <span class="required">*</span>
                        <?php endif; ?>
                    </label>
                    <input type="text" 
                           id="widget-<?php echo $widget_id; ?>-certificate-id" 
                           name="certificate_id" 
                           class="bricks-widget-input"
                           placeholder="<?php _e('Enter certificate number', 'bricks-certificate-verify'); ?>"
                           <?php echo ($instance['verification_type'] === 'id' || $instance['verification_type'] === 'both') ? 'required' : ''; ?>>
                </div>
                
                <?php if ($instance['verification_type'] === 'name' || $instance['verification_type'] === 'both'): ?>
                <div class="bricks-widget-form-group">
                    <label for="widget-<?php echo $widget_id; ?>-holder-name" class="bricks-widget-label">
                        <?php _e('Holder Name', 'bricks-certificate-verify'); ?>
                        <span class="required">*</span>
                    </label>
                    <input type="text" 
                           id="widget-<?php echo $widget_id; ?>-holder-name" 
                           name="holder_name" 
                           class="bricks-widget-input"
                           placeholder="<?php _e('Enter holder name', 'bricks-certificate-verify'); ?>"
                           required>
                </div>
                <?php endif; ?>
                
                <input type="hidden" name="verification_type" value="<?php echo esc_attr($instance['verification_type']); ?>">
                <input type="hidden" name="widget_id" value="<?php echo esc_attr($widget_id); ?>">
                
                <div class="bricks-widget-form-actions">
                    <button type="submit" class="bricks-widget-button" style="background-color: <?php echo esc_attr($instance['button_color']); ?>;">
                        <span class="button-text"><?php echo esc_html($instance['button_text']); ?></span>
                        <span class="loading-spinner" style="display: none;">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2" opacity="0.3"/>
                                <path d="M12 2C13.3132 2 14.6136 2.25866 15.8268 2.7612C17.0401 3.26375 18.1425 4.00035 19.0711 4.92893C19.9997 5.85752 20.7362 6.95991 21.2388 8.17317C21.7413 9.38642 22 10.6868 22 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </span>
                    </button>
                    
                    <?php if ($instance['show_qr_scanner']): ?>
                    <button type="button" class="bricks-widget-qr-button" title="<?php _e('Scan QR Code', 'bricks-certificate-verify'); ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect x="3" y="3" width="7" height="7" rx="1" stroke="currentColor" stroke-width="2"/>
                            <rect x="14" y="3" width="7" height="7" rx="1" stroke="currentColor" stroke-width="2"/>
                            <rect x="3" y="14" width="7" height="7" rx="1" stroke="currentColor" stroke-width="2"/>
                            <path d="M17 14H20V17H17V14Z" stroke="currentColor" stroke-width="2"/>
                            <path d="M20 17H21V21H17V20" stroke="currentColor" stroke-width="2"/>
                            <path d="M21 17V21" stroke="currentColor" stroke-width="2"/>
                        </svg>
                    </button>
                    <?php endif; ?>
                </div>
            </form>
            
            <?php if ($instance['show_results']): ?>
            <div class="bricks-widget-results" style="display: none;">
                <!-- Results will be populated by JavaScript -->
            </div>
            <?php endif; ?>
            
            <div class="bricks-widget-error" style="display: none;">
                <!-- Error messages will be populated by JavaScript -->
            </div>
        </div>
        
        <!-- QR Code Scanner Modal -->
        <?php if ($instance['show_qr_scanner']): ?>
        <div class="bricks-widget-qr-modal" data-widget-id="<?php echo esc_attr($widget_id); ?>" style="display: none;">
            <div class="bricks-widget-modal-content">
                <div class="bricks-widget-modal-header">
                    <h3><?php _e('Scan QR Code', 'bricks-certificate-verify'); ?></h3>
                    <button type="button" class="bricks-widget-modal-close">&times;</button>
                </div>
                <div class="bricks-widget-modal-body">
                    <div id="bricks-widget-qr-reader-<?php echo esc_attr($widget_id); ?>" class="bricks-widget-qr-reader" data-widget-id="<?php echo esc_attr($widget_id); ?>"></div>
                    <p class="bricks-widget-qr-instructions">
                        <?php _e('Point your camera at the QR code', 'bricks-certificate-verify'); ?>
                    </p>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <style>
        .bricks-widget-verification-form {
            font-size: 14px;
        }
        
        .bricks-widget-form-group {
            margin-bottom: 15px;
        }
        
        .bricks-widget-label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 12px;
        }
        
        .bricks-widget-label .required {
            color: #e74c3c;
            margin-left: 2px;
        }
        
        .bricks-widget-input {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            transition: border-color 0.3s ease;
            box-sizing: border-box;
        }
        
        .bricks-widget-input:focus {
            outline: none;
            border-color: #3498db;
            box-shadow: 0 0 0 2px rgba(52, 152, 219, 0.1);
        }
        
        .bricks-widget-form-actions {
            display: flex;
            gap: 8px;
            margin-top: 15px;
        }
        
        .bricks-widget-button {
            flex: 1;
            padding: 10px 15px;
            border: none;
            border-radius: 4px;
            color: white;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        
        .bricks-widget-button:hover {
            opacity: 0.9;
            transform: translateY(-1px);
        }
        
        .bricks-widget-button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }
        
        .bricks-widget-qr-button {
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-radius: 4px;
            padding: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            color: #2c3e50;
        }
        
        .bricks-widget-qr-button:hover {
            background: #e9ecef;
            border-color: #3498db;
            color: #3498db;
        }
        
        .loading-spinner {
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        
        .bricks-widget-results,
        .bricks-widget-error {
            margin-top: 15px;
            padding: 12px;
            border-radius: 4px;
            font-size: 13px;
        }
        
        .bricks-widget-results {
            background: #d5f4e6;
            border: 1px solid #27ae60;
            color: #27ae60;
        }
        
        .bricks-widget-error {
            background: #fdf2f2;
            border: 1px solid #e74c3c;
            color: #e74c3c;
        }
        
        /* Modal Styles */
        .bricks-widget-qr-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .bricks-widget-modal-content {
            background: white;
            border-radius: 8px;
            max-width: 400px;
            width: 90%;
            max-height: 80vh;
            overflow: hidden;
        }
        
        .bricks-widget-modal-header {
            padding: 15px;
            border-bottom: 1px solid #e1e8ed;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .bricks-widget-modal-header h3 {
            margin: 0;
            color: #2c3e50;
            font-size: 16px;
        }
        
        .bricks-widget-modal-close {
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: #7f8c8d;
            padding: 0;
            width: 24px;
            height: 24px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .bricks-widget-modal-close:hover {
            color: #e74c3c;
        }
        
        .bricks-widget-modal-body {
            padding: 15px;
            text-align: center;
        }
        
        .bricks-widget-qr-reader {
            width: 100%;
            max-width: 250px;
            margin: 0 auto 15px;
        }
        
        .bricks-widget-qr-instructions {
            color: #7f8c8d;
            font-size: 12px;
            margin: 0;
        }
        
        @media (max-width: 768px) {
            .bricks-widget-form-actions {
                flex-direction: column;
            }
            
            .bricks-widget-button {
                width: 100%;
            }
        }
        </style>
        
        <script>
        jQuery(document).ready(function($) {
            // Initialize widget-specific verification
            initWidgetVerification('<?php echo esc_js($widget_id); ?>', {
                showResults: <?php echo $instance['show_results'] ? 'true' : 'false'; ?>,
                redirectUrl: '<?php echo esc_js($instance['redirect_url']); ?>',
                showQrScanner: <?php echo $instance['show_qr_scanner'] ? 'true' : 'false'; ?>
            });
        });
        </script>
        <?php
    }
}
