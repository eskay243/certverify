<?php
/**
 * Certificate Verification Result Template
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get certificate data
$certificate = $certificate_data;

/**
 * Generate QR code HTML with fallback
 */
function get_qr_code_html($certificate) {
    $qr_code_url = '';
    
    // Try to get existing QR code
    if (!empty($certificate['qr_code'])) {
        $qr_code_url = $certificate['qr_code'];
        error_log('Bricks Certificate Plugin: Using existing QR code: ' . $qr_code_url);
    } else {
        // Generate fallback QR code using direct URL
        $certificate_number = $certificate['certificate_number'];
        $verification_url = home_url('/certificate-verify/?cert_id=' . urlencode($certificate_number));
        $qr_code_url = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=" . urlencode($verification_url);
        error_log('Bricks Certificate Plugin: Using direct QR URL: ' . $qr_code_url);
    }
    
    if (!empty($qr_code_url)) {
        return '<img src="' . esc_url($qr_code_url) . '" alt="QR Code" class="certificate-qr" style="width: 100px; height: 100px; border: 3px solid #d4af37; border-radius: 8px; padding: 5px; background: white;" onerror="this.style.display=\'none\'; this.nextElementSibling.style.display=\'flex\';" />';
    }
    
    // If all else fails, show a placeholder with the verification URL
    $verification_url = home_url('/certificate-verify/?cert_id=' . urlencode($certificate['certificate_number']));
    return '<div class="qr-placeholder" style="width: 100px; height: 100px; border: 3px solid #d4af37; border-radius: 8px; padding: 5px; background: white; display: flex; align-items: center; justify-content: center; color: #666; font-size: 12px; text-align: center;">QR Code<br><small>Scan to verify</small></div>';
}
?>

<div class="bricks-cert-result-page">
    <div class="bricks-cert-result-header">
        <div class="bricks-cert-success-icon">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="12" cy="12" r="10" stroke="#27ae60" stroke-width="2"/>
                <path d="M9 12l2 2 4-4" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <h1 class="bricks-cert-result-title"><?php _e('Certificate Verified Successfully!', 'bricks-certificate-verify'); ?></h1>
        <p class="bricks-cert-result-subtitle"><?php _e('This certificate is authentic and valid', 'bricks-certificate-verify'); ?></p>
    </div>
    
    <div class="bricks-cert-certificate-display">
        <!-- Customizable Certificate Template -->
        <div class="bricks-cert-certificate" id="certificate-template">
            <?php
            // Get template settings from admin
            $template_settings = get_option('bricks_cert_template_settings', array());
            $background_image = isset($template_settings['background_image']) ? $template_settings['background_image'] : '';
            $background_color = isset($template_settings['background_color']) ? $template_settings['background_color'] : '#ffffff';
            $text_color = isset($template_settings['text_color']) ? $template_settings['text_color'] : '#2c3e50';
            $accent_color = isset($template_settings['accent_color']) ? $template_settings['accent_color'] : '#3498db';
            
            // Get dimension settings
            $cert_width = isset($template_settings['cert_width']) ? $template_settings['cert_width'] : '900';
            $cert_height = isset($template_settings['cert_height']) ? $template_settings['cert_height'] : '600';
            $cert_unit = isset($template_settings['cert_unit']) ? $template_settings['cert_unit'] : 'px';
            
            // Check for custom uploaded template
            $custom_template = get_option('bricks_cert_custom_template');
            if ($custom_template && isset($custom_template['file_url'])) {
                $background_image = $custom_template['file_url'];
            }
            
            // Use the same template as admin preview
            $template_content = get_option('bricks_cert_default_template', '');
            
            if (empty($template_content)) {
                // Use the NIMASA template as default
                $template_content = '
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
                            <div style="width: 80px; height: 80px; border: 2px solid #2c3e50; border-radius: 50%; margin: 0 auto; display: flex; align-items: center; justify-content: center; background: #f8f9fa;">
                                <span style="font-size: 0.8em; font-weight: bold; color: #2c3e50;">NIMASA</span>
                            </div>
                            <p style="margin: 10px 0 0 0; font-weight: bold; color: #007bff;">NIGERIAN MARITIME ADMINISTRATION & SAFETY AGENCY</p>
                        </div>
                    </div>
                    
                    <!-- QR Code -->
                    <div style="position: absolute; bottom: 20px; right: 20px;">
                        {{qr_code}}
                    </div>
                </div>';
            }
            
            // Replace template variables
            $organization_name = get_option('bricks_cert_organization_name', get_bloginfo('name'));
            $organization_initial = strtoupper(substr($organization_name, 0, 1));
            
            $template_content = str_replace(
                array(
                    '{{organization_name}}',
                    '{{organization_initial}}',
                    '{{holder_name}}',
                    '{{course_name}}',
                    '{{issue_date}}',
                    '{{completion_date}}',
                    '{{instructor_name}}',
                    '{{certificate_number}}',
                    '{{grade_score}}',
                    '{{qr_code}}',
                    '{{training_centre_logo}}',
                    '{{passport_image}}',
                    '{{date_of_birth}}',
                    '{{nimasa_logo}}',
                    '{{expiration_info}}'
                ),
                array(
                    $organization_name,
                    $organization_initial,
                    esc_html($certificate['holder_name']),
                    esc_html($certificate['course_name']),
                    date('F j, Y', strtotime($certificate['issue_date'])),
                    !empty($certificate['completion_date']) ? date('F j, Y', strtotime($certificate['completion_date'])) : date('F j, Y', strtotime($certificate['issue_date'])),
                    esc_html($certificate['instructor_name']),
                    esc_html($certificate['certificate_number']),
                    esc_html($certificate['grade_score']),
                    get_qr_code_html($certificate),
                    !empty($certificate['training_centre_logo']) ? '<img src="' . esc_url($certificate['training_centre_logo']) . '" alt="Training Centre Logo" style="max-width: 250px; height: auto; max-height: 100px; object-fit: contain;" />' : '',
                    !empty($certificate['passport_image']) ? '<img src="' . esc_url($certificate['passport_image']) . '" alt="Passport Photo" style="width: 150px; height: 150px; object-fit: cover; border-radius: 8px; border: 2px solid #ddd; box-shadow: 0 2px 8px rgba(0,0,0,0.1);" />' : '',
                    !empty($certificate['date_of_birth']) ? date('jS F Y', strtotime($certificate['date_of_birth'])) : '',
                    !empty($certificate['nimasa_logo']) ? '<img src="' . esc_url($certificate['nimasa_logo']) . '" alt="NIMASA Logo" style="max-width: 80px; height: auto; max-height: 80px; object-fit: contain;" />' : '<div style="text-align: center; margin: 20px 0; width: 80px; height: 80px; border: 2px dashed #ccc; background: #f9f9f9; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-direction: column;"><p style="margin: 0; color: #666; font-size: 0.8em;">NIMASA Logo</p><p style="margin: 5px 0 0 0; color: #999; font-size: 0.7em;">Upload image</p></div>',
                    !empty($certificate['expiration_enabled']) && !empty($certificate['expiration_date']) ? '<div class="expiration-info" style="margin-top: 20px; padding: 10px; background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 4px; color: #856404;"><strong>Valid until:</strong> ' . date('F j, Y', strtotime($certificate['expiration_date'])) . '</div>' : ''
                ),
                $template_content
            );
            
            // Wrap template content in proper structure
            echo '<div class="certificate-template-content">';
            echo $template_content;
            echo '</div>';
            ?>
        </div>
        
        <style>
            @import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;700;900&family=Open+Sans:wght@300;400;600&display=swap');
            
            .bricks-cert-certificate {
                background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
                color: <?php echo esc_attr($text_color); ?>;
                <?php if (!empty($background_image)): ?>
                background-image: url('<?php echo esc_url($background_image); ?>');
                background-size: cover;
                background-position: center;
                background-repeat: no-repeat;
                <?php endif; ?>
                border: 4px solid #d4af37;
                border-radius: 20px;
                padding: 40px;
                margin: 20px 0;
                position: relative;
                width: <?php echo esc_attr($cert_width . $cert_unit); ?>;
                height: <?php echo esc_attr($cert_height . $cert_unit); ?>;
                max-width: 100%;
                margin-left: auto;
                margin-right: auto;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
                font-family: 'Open Sans', sans-serif;
                line-height: 1.6;
                overflow-y: auto;
                overflow-x: hidden;
                box-sizing: border-box;
            }
            
            .certificate-border-decoration {
                position: absolute;
                top: 20px;
                left: 20px;
                right: 20px;
                bottom: 20px;
                border: 2px solid #d4af37;
                border-radius: 15px;
                pointer-events: none;
            }
            
            .certificate-border-decoration::before {
                content: '';
                position: absolute;
                top: 10px;
                left: 10px;
                right: 10px;
                bottom: 10px;
                border: 1px solid #d4af37;
                border-radius: 10px;
            }
            
            .certificate-header {
                text-align: center;
                margin-bottom: 50px;
                position: relative;
            }
            
            .organization-logo {
                margin-bottom: 20px;
            }
            
            .logo-circle {
                width: 100px;
                height: 100px;
                background: linear-gradient(135deg, #d4af37, #f4d03f);
                border-radius: 50%;
                margin: 0 auto;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 3em;
                font-weight: 900;
                color: #2c3e50;
                box-shadow: 0 8px 25px rgba(212, 175, 55, 0.3);
                border: 4px solid #ffffff;
            }
            
            .organization-name {
                font-size: 1.4em;
                margin-bottom: 15px;
                color: <?php echo esc_attr($accent_color); ?>;
                font-weight: 600;
                letter-spacing: 1px;
            }
            
            .certificate-title {
                font-family: 'Playfair Display', serif;
                font-size: 3.5em;
                margin: 0;
                font-weight: 900;
                text-transform: uppercase;
                letter-spacing: 3px;
                color: #2c3e50;
                text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
            }
            
            .title-underline {
                width: 200px;
                height: 4px;
                background: linear-gradient(90deg, transparent, #d4af37, transparent);
                margin: 20px auto 0;
                border-radius: 2px;
            }
            
            .certificate-body {
                text-align: center;
                margin: 50px 0;
            }
            
            .certificate-text {
                font-size: 1.3em;
                margin: 20px 0;
                color: #555;
                font-weight: 400;
            }
            
            .holder-name {
                font-family: 'Playfair Display', serif;
                font-size: 3em;
                font-weight: 700;
                margin: 30px 0;
                color: #2c3e50;
                text-transform: uppercase;
                letter-spacing: 2px;
                text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
            }
            
            .course-name {
                font-size: 2em;
                font-weight: 600;
                margin: 30px 0;
                color: #d4af37;
                text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
            }
            
            .certificate-details-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
                margin: 50px 0;
                padding: 30px;
                background: rgba(255, 255, 255, 0.8);
                border-radius: 15px;
                box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            }
            
            .detail-item {
                text-align: center;
                padding: 15px;
                background: white;
                border-radius: 10px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                border-left: 4px solid #d4af37;
            }
            
            .detail-label {
                display: block;
                font-size: 0.9em;
                font-weight: 600;
                color: #2c3e50;
                margin-bottom: 8px;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            
            .detail-value {
                font-size: 1.1em;
                font-weight: 500;
                color: #34495e;
            }
            
            .certificate-footer {
                display: flex;
                justify-content: space-between;
                align-items: flex-end;
                margin: 50px 0 30px;
                padding: 30px 0;
                border-top: 3px solid #ecf0f1;
            }
            
            .signature-section {
                flex: 1;
                text-align: center;
            }
            
            .signature-line {
                width: 250px;
                height: 2px;
                background: linear-gradient(90deg, transparent, #2c3e50, transparent);
                margin: 0 auto 15px;
            }
            
            .signature-name {
                font-weight: 700;
                color: #2c3e50;
                font-size: 1.1em;
                margin: 0;
            }
            
            .signature-title {
                color: #7f8c8d;
                font-size: 0.9em;
                margin: 5px 0 0 0;
            }
            
            .certificate-number {
                text-align: right;
                font-size: 0.9em;
                background: #f8f9fa;
                padding: 15px;
                border-radius: 8px;
                border-left: 4px solid #d4af37;
            }
            
            .qr-code-section {
                position: absolute;
                bottom: 30px;
                right: 30px;
                text-align: center;
                background: white;
                padding: 15px;
                border-radius: 10px;
                box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            }
            
            .certificate-qr {
                width: 100px;
                height: 100px;
                border: 3px solid #d4af37;
                border-radius: 8px;
                padding: 5px;
                background: white;
            }
            
            .qr-text {
                font-size: 0.8em;
                color: #7f8c8d;
                margin: 8px 0 0 0;
                font-weight: 500;
            }
            
            .certificate-seal {
                position: absolute;
                top: 50%;
                right: 50px;
                transform: translateY(-50%);
            }
            
            .seal-circle {
                width: 80px;
                height: 80px;
                background: linear-gradient(135deg, #d4af37, #f4d03f);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 5px 15px rgba(212, 175, 55, 0.3);
                border: 4px solid #ffffff;
            }
            
            .seal-inner {
                font-size: 2em;
                font-weight: 900;
                color: #2c3e50;
            }
            
            /* Ensure template content inherits certificate styling */
            .certificate-template-content {
                width: 100%;
                height: 100%;
            }
            
            .certificate-template-content * {
                box-sizing: border-box;
            }
        </style>
    </div>
    
    <div class="bricks-cert-result-actions">
        <button id="print-certificate" class="bricks-cert-action-button">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M6 9V2H18V9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M6 18H4C3.46957 18 2.96086 17.7893 2.58579 17.4142C2.21071 17.0391 2 16.5304 2 16V11C2 10.4696 2.21071 9.96086 2.58579 9.58579C2.96086 9.21071 3.46957 9 4 9H20C20.5304 9 21.0391 9.21071 21.4142 9.58579C21.7893 9.96086 22 10.4696 22 11V16C22 16.5304 21.7893 17.0391 21.4142 17.4142C21.0391 17.7893 20.5304 18 20 18H18" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M18 14H18.01" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <?php _e('Print Certificate', 'bricks-certificate-verify'); ?>
        </button>
        
        <button id="download-certificate" class="bricks-cert-action-button">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M21 15V19C21 19.5304 20.7893 20.0391 20.4142 20.4142C20.0391 20.7893 19.5304 21 19 21H5C4.46957 21 3.96086 20.7893 3.58579 20.4142C3.21071 20.0391 3 19.5304 3 19V15" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <polyline points="7,10 12,15 17,10" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <line x1="12" y1="15" x2="12" y2="3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <?php _e('Download PDF', 'bricks-certificate-verify'); ?>
        </button>
        
        <button id="share-certificate" class="bricks-cert-action-button">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="18" cy="5" r="3" stroke="currentColor" stroke-width="2"/>
                <circle cx="6" cy="12" r="3" stroke="currentColor" stroke-width="2"/>
                <circle cx="18" cy="19" r="3" stroke="currentColor" stroke-width="2"/>
                <line x1="8.59" y1="13.51" x2="15.42" y2="17.49" stroke="currentColor" stroke-width="2"/>
                <line x1="15.41" y1="6.51" x2="8.59" y2="10.49" stroke="currentColor" stroke-width="2"/>
            </svg>
            <?php _e('Share', 'bricks-certificate-verify'); ?>
        </button>
    </div>
    
    <div class="bricks-cert-verification-details">
        <h3><?php _e('Verification Details', 'bricks-certificate-verify'); ?></h3>
        <table class="bricks-cert-details-table">
            <tr>
                <td><strong><?php _e('Certificate ID:', 'bricks-certificate-verify'); ?></strong></td>
                <td><?php echo esc_html($certificate['certificate_number']); ?></td>
            </tr>
            <tr>
                <td><strong><?php _e('Holder Name:', 'bricks-certificate-verify'); ?></strong></td>
                <td><?php echo esc_html($certificate['holder_name']); ?></td>
            </tr>
            <tr>
                <td><strong><?php _e('Course/Event:', 'bricks-certificate-verify'); ?></strong></td>
                <td><?php echo esc_html($certificate['course_name']); ?></td>
            </tr>
            <tr>
                <td><strong><?php _e('Issue Date:', 'bricks-certificate-verify'); ?></strong></td>
                <td><?php echo date('F j, Y', strtotime($certificate['issue_date'])); ?></td>
            </tr>
            <?php if (!empty($certificate['completion_date'])): ?>
            <tr>
                <td><strong><?php _e('Completion Date:', 'bricks-certificate-verify'); ?></strong></td>
                <td><?php echo date('F j, Y', strtotime($certificate['completion_date'])); ?></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($certificate['expiration_enabled']) && !empty($certificate['expiration_date'])): ?>
            <tr>
                <td><strong><?php _e('Expiration Date:', 'bricks-certificate-verify'); ?></strong></td>
                <td>
                    <?php 
                    $expiration_date = strtotime($certificate['expiration_date']);
                    $current_date = current_time('timestamp');
                    $is_expired = $expiration_date < $current_date;
                    ?>
                    <span class="<?php echo $is_expired ? 'status-expired' : 'status-valid'; ?>">
                        <?php echo date('F j, Y', $expiration_date); ?>
                        <?php if ($is_expired): ?>
                            <small>(Expired)</small>
                        <?php endif; ?>
                    </span>
                </td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($certificate['instructor_name'])): ?>
            <tr>
                <td><strong><?php _e('Instructor:', 'bricks-certificate-verify'); ?></strong></td>
                <td><?php echo esc_html($certificate['instructor_name']); ?></td>
            </tr>
            <?php endif; ?>
            <?php if (!empty($certificate['grade_score'])): ?>
            <tr>
                <td><strong><?php _e('Grade/Score:', 'bricks-certificate-verify'); ?></strong></td>
                <td><?php echo esc_html($certificate['grade_score']); ?></td>
            </tr>
            <?php endif; ?>
            <tr>
                <td><strong><?php _e('Status:', 'bricks-certificate-verify'); ?></strong></td>
                <td><span class="status-valid"><?php echo ucfirst($certificate['status']); ?></span></td>
            </tr>
            <tr>
                <td><strong><?php _e('Verified At:', 'bricks-certificate-verify'); ?></strong></td>
                <td><?php echo date('F j, Y \a\t g:i A', strtotime($certificate['verified_at'])); ?></td>
            </tr>
        </table>
    </div>
    
    <div class="bricks-cert-back-to-verify">
        <a href="<?php echo home_url('/certificate-verify/'); ?>" class="bricks-cert-back-link">
            ← <?php _e('Verify Another Certificate', 'bricks-certificate-verify'); ?>
        </a>
    </div>
</div>

<style>
.bricks-cert-result-page {
    max-width: 900px;
    margin: 0 auto;
    padding: 20px;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.bricks-cert-result-header {
    text-align: center;
    margin-bottom: 40px;
}

.bricks-cert-success-icon {
    margin-bottom: 20px;
}

.bricks-cert-result-title {
    color: #27ae60;
    font-size: 2.5em;
    margin: 0 0 10px 0;
    font-weight: 600;
}

.bricks-cert-result-subtitle {
    color: #7f8c8d;
    font-size: 1.2em;
    margin: 0;
}

.bricks-cert-result-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin: 30px 0;
    flex-wrap: wrap;
}

.bricks-cert-action-button {
    background: #3498db;
    color: white;
    border: none;
    padding: 12px 24px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
}

.bricks-cert-action-button:hover {
    background: #2980b9;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
}

.bricks-cert-verification-details {
    background: #f8f9fa;
    padding: 30px;
    border-radius: 12px;
    margin: 30px 0;
}

.bricks-cert-verification-details h3 {
    margin-top: 0;
    color: #2c3e50;
    font-size: 1.5em;
}

.bricks-cert-details-table {
    width: 100%;
    border-collapse: collapse;
}

.bricks-cert-details-table td {
    padding: 12px 0;
    border-bottom: 1px solid #e1e8ed;
    vertical-align: top;
}

.bricks-cert-details-table td:first-child {
    width: 40%;
    font-weight: 600;
    color: #2c3e50;
}

.status-valid {
    color: #27ae60;
    font-weight: bold;
}

.status-expired {
    color: #e74c3c;
    font-weight: bold;
}

.bricks-cert-back-to-verify {
    text-align: center;
    margin-top: 40px;
}

.bricks-cert-back-link {
    color: #3498db;
    text-decoration: none;
    font-weight: 600;
    font-size: 1.1em;
    transition: color 0.3s ease;
}

.bricks-cert-back-link:hover {
    color: #2980b9;
}

/* Print Styles */
@media print {
    .bricks-cert-result-actions,
    .bricks-cert-verification-details,
    .bricks-cert-back-to-verify {
        display: none;
    }
    
    .bricks-cert-certificate {
        box-shadow: none;
        border: 2px solid #000;
        margin: 0;
        padding: 30px;
    }
}

/* Responsive Design */
@media (max-width: 768px) {
    .bricks-cert-result-title {
        font-size: 2em;
    }
    
    .bricks-cert-certificate {
        padding: 20px;
    }
    
    .certificate-header h1 {
        font-size: 2em;
    }
    
    .holder-name {
        font-size: 1.5em;
    }
    
    .certificate-footer {
        flex-direction: column;
        gap: 20px;
        text-align: center;
    }
    
    .bricks-cert-result-actions {
        flex-direction: column;
        align-items: center;
    }
    
    .bricks-cert-action-button {
        width: 100%;
        max-width: 250px;
        justify-content: center;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Simple print functionality
    const printButton = document.getElementById('print-certificate');
    if (printButton) {
        printButton.addEventListener('click', function() {
            window.print();
        });
    }
    
    // Simple download functionality
    const downloadButton = document.getElementById('download-certificate');
    if (downloadButton) {
        downloadButton.addEventListener('click', function() {
            alert('PDF download feature requires additional setup. Contact administrator.');
        });
    }
    
    // Simple share functionality
    const shareButton = document.getElementById('share-certificate');
    if (shareButton) {
        shareButton.addEventListener('click', function() {
            if (navigator.share) {
                navigator.share({
                    title: 'Certificate Verification',
                    text: 'Check out this verified certificate!',
                    url: window.location.href
                });
            } else {
                // Fallback: copy to clipboard
                navigator.clipboard.writeText(window.location.href).then(function() {
                    alert('Certificate link copied to clipboard!');
                });
            }
        });
    }
});
</script>
