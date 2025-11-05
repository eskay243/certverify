<?php
/**
 * Certificate Verification Form Template
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Check if we should display a certificate (cert_id parameter present)
if (isset($_GET['cert_id']) && !empty($_GET['cert_id'])) {
    $cert_id = sanitize_text_field($_GET['cert_id']);
    
    // Load the verification handler
    if (class_exists('Bricks_Certificate_Verification_Handler')) {
        $handler = new Bricks_Certificate_Verification_Handler();
        $result = $handler->verify_certificate_by_id_rest($cert_id);
        
        if ($result && !is_wp_error($result)) {
            // Display certificate result
            $handler->display_certificate_result($result);
            return;
        } else {
            // Display error
            $handler->display_verification_error(__('Certificate not found', 'bricks-certificate-verify'));
            return;
        }
    }
}

// Get shortcode attributes if available
$show_title = isset($atts['show_title']) ? $atts['show_title'] === 'true' : true;
$title = isset($atts['title']) ? $atts['title'] : __('Verify Certificate', 'bricks-certificate-verify');
$show_description = isset($atts['show_description']) ? $atts['show_description'] === 'true' : true;
$description = isset($atts['description']) ? $atts['description'] : __('Enter your certificate details below to verify authenticity', 'bricks-certificate-verify');
?>

<div class="bricks-cert-verification-form">
    <?php if ($show_title): ?>
        <h2 class="bricks-cert-title"><?php echo esc_html($title); ?></h2>
    <?php endif; ?>
    
    <?php if ($show_description): ?>
        <p class="bricks-cert-description"><?php echo esc_html($description); ?></p>
    <?php endif; ?>
    
    <form id="bricks-cert-verification-form" class="bricks-cert-form" method="post" action="">
        <?php wp_nonce_field('bricks_cert_verify', 'bricks_cert_nonce'); ?>
        <div class="bricks-cert-form-group">
            <label for="bricks-cert-verification-type" class="bricks-cert-label">
                <?php _e('Verification Method', 'bricks-certificate-verify'); ?>
            </label>
            <select id="bricks-cert-verification-type" name="verification_type" class="bricks-cert-select">
                <option value="id"><?php _e('Certificate ID Only', 'bricks-certificate-verify'); ?></option>
                <option value="name"><?php _e('Holder Name Only', 'bricks-certificate-verify'); ?></option>
                <option value="both"><?php _e('Certificate ID + Holder Name', 'bricks-certificate-verify'); ?></option>
            </select>
        </div>
        
        <div class="bricks-cert-form-group">
            <label for="bricks-cert-certificate-id" class="bricks-cert-label">
                <?php _e('Certificate ID', 'bricks-certificate-verify'); ?>
                <span class="required">*</span>
            </label>
            <input type="text" 
                   id="bricks-cert-certificate-id" 
                   name="certificate_id" 
                   class="bricks-cert-input"
                   placeholder="<?php _e('Enter certificate number', 'bricks-certificate-verify'); ?>"
                   required>
        </div>
        
        <div class="bricks-cert-form-group">
            <label for="bricks-cert-holder-name" class="bricks-cert-label">
                <?php _e('Holder Name', 'bricks-certificate-verify'); ?>
                <span class="required">*</span>
            </label>
            <input type="text" 
                   id="bricks-cert-holder-name" 
                   name="holder_name" 
                   class="bricks-cert-input"
                   placeholder="<?php _e('Enter holder name', 'bricks-certificate-verify'); ?>"
                   required>
        </div>
        
        <div class="bricks-cert-form-actions">
            <button type="submit" class="bricks-cert-button bricks-cert-button-primary">
                <span class="button-text"><?php _e('Verify Certificate', 'bricks-certificate-verify'); ?></span>
                <span class="loading-spinner" style="display: none;">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2" opacity="0.3"/>
                        <path d="M12 2C13.3132 2 14.6136 2.25866 15.8268 2.7612C17.0401 3.26375 18.1425 4.00035 19.0711 4.92893C19.9997 5.85752 20.7362 6.95991 21.2388 8.17317C21.7413 9.38642 22 10.6868 22 12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </span>
            </button>
            
            <button type="button" id="bricks-cert-qr-scanner" class="bricks-cert-button bricks-cert-button-secondary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect x="3" y="3" width="7" height="7" rx="1" stroke="currentColor" stroke-width="2"/>
                    <rect x="14" y="3" width="7" height="7" rx="1" stroke="currentColor" stroke-width="2"/>
                    <rect x="3" y="14" width="7" height="7" rx="1" stroke="currentColor" stroke-width="2"/>
                    <path d="M17 14H20V17H17V14Z" stroke="currentColor" stroke-width="2"/>
                    <path d="M20 17H21V21H17V20" stroke="currentColor" stroke-width="2"/>
                    <path d="M21 17V21" stroke="currentColor" stroke-width="2"/>
                </svg>
                <?php _e('Scan QR Code', 'bricks-certificate-verify'); ?>
            </button>
        </div>
    </form>
    
    <!-- QR Code Scanner Modal -->
    <div id="bricks-cert-qr-modal" class="bricks-cert-modal" style="display: none;">
        <div class="bricks-cert-modal-content">
            <div class="bricks-cert-modal-header">
                <h3><?php _e('Scan QR Code', 'bricks-certificate-verify'); ?></h3>
                <button type="button" class="bricks-cert-modal-close">&times;</button>
            </div>
            <div class="bricks-cert-modal-body">
                <div id="bricks-cert-qr-reader"></div>
                <p class="bricks-cert-qr-instructions">
                    <?php _e('Point your camera at the QR code on the certificate', 'bricks-certificate-verify'); ?>
                </p>
            </div>
        </div>
    </div>
    
    <!-- Results Container -->
    <div id="bricks-cert-results" class="bricks-cert-results" style="display: none;">
        <!-- Results will be populated by JavaScript -->
    </div>
    
    <!-- Error Messages -->
    <div id="bricks-cert-error" class="bricks-cert-error" style="display: none;">
        <!-- Error messages will be populated by JavaScript -->
    </div>
</div>

<script>
// Fallback JavaScript for verification form
jQuery(document).ready(function($) {
    console.log('Fallback JavaScript loaded for verification form');
    
    // Ensure the form functionality works even if main script fails
    function updateFormFieldsFallback() {
        const verificationType = $('#bricks-cert-verification-type').val();
        const certIdField = $('#bricks-cert-certificate-id');
        const holderNameField = $('#bricks-cert-holder-name');
        const certIdGroup = certIdField.closest('.bricks-cert-form-group');
        const holderNameGroup = holderNameField.closest('.bricks-cert-form-group');
        
        console.log('Fallback: Updating form fields for verification type:', verificationType);
        
        // Reset all fields
        certIdField.prop('required', false);
        holderNameField.prop('required', false);
        
        // Show all fields first
        certIdGroup.show();
        holderNameGroup.show();
        
        switch (verificationType) {
            case 'id':
                console.log('Fallback: Setting up ID-only verification');
                certIdField.prop('required', true);
                holderNameGroup.hide();
                holderNameField.val('');
                break;
            case 'name':
                console.log('Fallback: Setting up name-only verification');
                holderNameField.prop('required', true);
                certIdGroup.hide();
                certIdField.val('');
                break;
            case 'both':
                console.log('Fallback: Setting up both fields verification');
                certIdField.prop('required', true);
                holderNameField.prop('required', true);
                certIdGroup.show();
                holderNameGroup.show();
                break;
        }
    }
    
    // Bind the change event
    $('#bricks-cert-verification-type').on('change', function() {
        console.log('Fallback: Verification type changed to:', $(this).val());
        updateFormFieldsFallback();
    });
    
    // Initial form update
    updateFormFieldsFallback();
    
    // Also try to initialize after a short delay in case of script loading issues
    setTimeout(function() {
        if (typeof bricksCertAjax === 'undefined') {
            console.log('Main verification script not loaded, using fallback');
            updateFormFieldsFallback();
        }
    }, 1000);
});
</script>

<style>
.bricks-cert-verification-form {
    max-width: 600px;
    margin: 0 auto;
    padding: 20px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.bricks-cert-title {
    color: #2c3e50;
    text-align: center;
    margin-bottom: 10px;
    font-size: 2em;
    font-weight: 600;
}

.bricks-cert-description {
    text-align: center;
    color: #7f8c8d;
    margin-bottom: 30px;
    font-size: 1.1em;
}

.bricks-cert-form {
    background: #ffffff;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
    border: 1px solid #e1e8ed;
}

.bricks-cert-form-group {
    margin-bottom: 20px;
}

.bricks-cert-label {
    display: block;
    margin-bottom: 8px;
    font-weight: 600;
    color: #2c3e50;
    font-size: 14px;
}

.bricks-cert-label .required {
    color: #e74c3c;
    margin-left: 4px;
}

.bricks-cert-input,
.bricks-cert-select {
    width: 100%;
    padding: 12px 16px;
    border: 2px solid #e1e8ed;
    border-radius: 8px;
    font-size: 16px;
    transition: border-color 0.3s ease, box-shadow 0.3s ease;
    background: #ffffff;
}

.bricks-cert-input:focus,
.bricks-cert-select:focus {
    outline: none;
    border-color: #3498db;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
}

.bricks-cert-form-actions {
    display: flex;
    gap: 12px;
    margin-top: 30px;
}

.bricks-cert-button {
    flex: 1;
    padding: 14px 24px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-decoration: none;
}

.bricks-cert-button-primary {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
}

.bricks-cert-button-primary:hover {
    background: linear-gradient(135deg, #2980b9, #21618c);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
}

.bricks-cert-button-secondary {
    background: #ffffff;
    color: #2c3e50;
    border: 2px solid #e1e8ed;
}

.bricks-cert-button-secondary:hover {
    background: #f8f9fa;
    border-color: #3498db;
    color: #3498db;
}

.bricks-cert-button:disabled {
    opacity: 0.6;
    cursor: not-allowed;
    transform: none !important;
}

.loading-spinner {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

/* Modal Styles */
.bricks-cert-modal {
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

.bricks-cert-modal-content {
    background: white;
    border-radius: 12px;
    max-width: 500px;
    width: 90%;
    max-height: 80vh;
    overflow: hidden;
}

.bricks-cert-modal-header {
    padding: 20px;
    border-bottom: 1px solid #e1e8ed;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.bricks-cert-modal-header h3 {
    margin: 0;
    color: #2c3e50;
}

.bricks-cert-modal-close {
    background: none;
    border: none;
    font-size: 24px;
    cursor: pointer;
    color: #7f8c8d;
    padding: 0;
    width: 30px;
    height: 30px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.bricks-cert-modal-close:hover {
    color: #e74c3c;
}

.bricks-cert-modal-body {
    padding: 20px;
    text-align: center;
}

#bricks-cert-qr-reader {
    width: 100%;
    max-width: 300px;
    margin: 0 auto 20px;
}

.bricks-cert-qr-instructions {
    color: #7f8c8d;
    font-size: 14px;
}

/* Results and Error Styles */
.bricks-cert-results,
.bricks-cert-error {
    margin-top: 20px;
    padding: 20px;
    border-radius: 8px;
}

.bricks-cert-results {
    background: #d5f4e6;
    border: 1px solid #27ae60;
    color: #27ae60;
}

.bricks-cert-error {
    background: #fdf2f2;
    border: 1px solid #e74c3c;
    color: #e74c3c;
}

/* Form field transitions */
.bricks-cert-form-group {
    transition: all 0.3s ease;
    overflow: hidden;
}

.bricks-cert-form-group.hidden {
    display: none !important;
    opacity: 0;
    max-height: 0;
    margin: 0;
    padding: 0;
}

/* Ensure proper field visibility */
.bricks-cert-form-group:not(.hidden) {
    display: block;
    opacity: 1;
    max-height: none;
}

/* Responsive Design */
@media (max-width: 768px) {
    .bricks-cert-verification-form {
        padding: 15px;
    }
    
    .bricks-cert-form {
        padding: 20px;
    }
    
    .bricks-cert-form-actions {
        flex-direction: column;
    }
    
    .bricks-cert-title {
        font-size: 1.5em;
    }
}
</style>
