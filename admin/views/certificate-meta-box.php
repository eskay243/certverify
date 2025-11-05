<?php
/**
 * Certificate Meta Box Template
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="certificate-meta-box">
    <div class="certificate-form-layout">
        <div class="certificate-form-fields">
            <table class="form-table">
        <tr>
            <th scope="row">
                <label for="certificate_number"><?php _e('Certificate Number', 'bricks-certificate-verify'); ?></label>
            </th>
            <td>
                <input type="text" id="certificate_number" name="certificate_number" 
                       value="<?php echo esc_attr($certificate_number); ?>" 
                       class="regular-text" readonly />
                <p class="description"><?php _e('Auto-generated unique certificate ID', 'bricks-certificate-verify'); ?></p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="holder_name"><?php _e('Holder Name', 'bricks-certificate-verify'); ?> <span class="required">*</span></label>
            </th>
            <td>
                <input type="text" id="holder_name" name="holder_name" 
                       value="<?php echo esc_attr($holder_name); ?>" 
                       class="regular-text" required />
                <p class="description"><?php _e('Full name of the certificate holder', 'bricks-certificate-verify'); ?></p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="date_of_birth"><?php _e('Date of Birth', 'bricks-certificate-verify'); ?></label>
            </th>
            <td>
                <input type="date" id="date_of_birth" name="date_of_birth" 
                       value="<?php echo esc_attr($date_of_birth); ?>" 
                       class="regular-text" />
                <p class="description"><?php _e('Date of birth of the certificate holder', 'bricks-certificate-verify'); ?></p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="course_name"><?php _e('Course/Event Name', 'bricks-certificate-verify'); ?> <span class="required">*</span></label>
            </th>
            <td>
                <select id="course_name" name="course_name" class="regular-text" required>
                    <option value=""><?php _e('Select a course...', 'bricks-certificate-verify'); ?></option>
                    
                    <!-- NIMASA COURSES -->
                    <optgroup label="<?php _e('NIMASA COURSES', 'bricks-certificate-verify'); ?>">
                        <option value="Ship Security Awareness for All Seafarers" <?php selected($course_name, 'Ship Security Awareness for All Seafarers'); ?>>
                            Ship Security Awareness for All Seafarers (1 day)
                        </option>
                        <option value="Ship Security Awareness for Port Facility Personnel" <?php selected($course_name, 'Ship Security Awareness for Port Facility Personnel'); ?>>
                            Ship Security Awareness for Port Facility Personnel (2 days)
                        </option>
                        <option value="Port Facility Security Officer" <?php selected($course_name, 'Port Facility Security Officer'); ?>>
                            Port Facility Security Officer (2 days)
                        </option>
                        <option value="Ship Security Officer" <?php selected($course_name, 'Ship Security Officer'); ?>>
                            Ship Security Officer (2 days)
                        </option>
                    </optgroup>
                    
                    <!-- SHIP MANAGEMENT PROGRAMMES -->
                    <optgroup label="<?php _e('SHIP MANAGEMENT PROGRAMMES', 'bricks-certificate-verify'); ?>">
                        <option value="Advanced Maritime Security for Senior managers" <?php selected($course_name, 'Advanced Maritime Security for Senior managers'); ?>>
                            Advanced Maritime Security for Senior managers (3 days)
                        </option>
                        <option value="Offshore Stevedoring" <?php selected($course_name, 'Offshore Stevedoring'); ?>>
                            Offshore Stevedoring (3 days)
                        </option>
                        <option value="Introduction to Ship Management" <?php selected($course_name, 'Introduction to Ship Management'); ?>>
                            Introduction to Ship Management (2 days)
                        </option>
                        <option value="Ship Operational Expenses (OPEX)" <?php selected($course_name, 'Ship Operational Expenses (OPEX)'); ?>>
                            Ship Operational Expenses (OPEX) (1 day)
                        </option>
                        <option value="Introduction to Crew Management" <?php selected($course_name, 'Introduction to Crew Management'); ?>>
                            Introduction to Crew Management (2 days)
                        </option>
                    </optgroup>
                    
                    <!-- DRIVING TRAINING -->
                    <optgroup label="<?php _e('DRIVING TRAINING', 'bricks-certificate-verify'); ?>">
                        <option value="Driver Evaluation Report" <?php selected($course_name, 'Driver Evaluation Report'); ?>>
                            Driver Evaluation Report (1 day)
                        </option>
                        <option value="Driving Proficiency Training" <?php selected($course_name, 'Driving Proficiency Training'); ?>>
                            Driving Proficiency Training (1 day)
                        </option>
                        <option value="Defensive Driving Techniques" <?php selected($course_name, 'Defensive Driving Techniques'); ?>>
                            Defensive Driving Techniques (1 day)
                        </option>
                        <option value="Beginner Basics Assessment" <?php selected($course_name, 'Beginner Basics Assessment'); ?>>
                            Beginner Basics Assessment (1 day)
                        </option>
                        <option value="Advanced Driving Techniques" <?php selected($course_name, 'Advanced Driving Techniques'); ?>>
                            Advanced Driving Techniques (1 day)
                        </option>
                        <option value="Convoy Driving Techniques" <?php selected($course_name, 'Convoy Driving Techniques'); ?>>
                            Convoy Driving Techniques (1 day)
                        </option>
                        <option value="Night Driving Techniques" <?php selected($course_name, 'Night Driving Techniques'); ?>>
                            Night Driving Techniques (1 day)
                        </option>
                    </optgroup>
                </select>
                <p class="description"><?php _e('Select the course or event completed', 'bricks-certificate-verify'); ?></p>
                <div id="course-duration-info" style="margin-top: 10px; padding: 8px; background: #f0f0f0; border-radius: 4px; display: none;">
                    <strong><?php _e('Course Duration:', 'bricks-certificate-verify'); ?></strong> <span id="selected-duration"></span>
                </div>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="issue_date"><?php _e('Issue Date', 'bricks-certificate-verify'); ?> <span class="required">*</span></label>
            </th>
            <td>
                <input type="date" id="issue_date" name="issue_date" 
                       value="<?php echo esc_attr($issue_date); ?>" 
                       class="regular-text" required />
                <p class="description"><?php _e('Date when the certificate was issued', 'bricks-certificate-verify'); ?></p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="completion_date"><?php _e('Completion Date', 'bricks-certificate-verify'); ?></label>
            </th>
            <td>
                <input type="date" id="completion_date" name="completion_date" 
                       value="<?php echo esc_attr($completion_date); ?>" 
                       class="regular-text" />
                <p class="description"><?php _e('Date when the course/event was completed', 'bricks-certificate-verify'); ?></p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="instructor_name"><?php _e('Instructor Name', 'bricks-certificate-verify'); ?></label>
            </th>
            <td>
                <input type="text" id="instructor_name" name="instructor_name" 
                       value="<?php echo esc_attr($instructor_name); ?>" 
                       class="regular-text" />
                <p class="description"><?php _e('Name of the instructor or trainer', 'bricks-certificate-verify'); ?></p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="expiration_enabled"><?php _e('Certificate Expiration', 'bricks-certificate-verify'); ?></label>
            </th>
            <td>
                <label>
                    <input type="checkbox" id="expiration_enabled" name="expiration_enabled" 
                           value="1" <?php checked($expiration_enabled, '1'); ?> />
                    <?php _e('Enable certificate expiration', 'bricks-certificate-verify'); ?>
                </label>
                <p class="description"><?php _e('Check to enable expiration date for this certificate', 'bricks-certificate-verify'); ?></p>
            </td>
        </tr>
        
        <tr id="expiration-date-row" style="<?php echo $expiration_enabled ? '' : 'display: none;'; ?>">
            <th scope="row">
                <label for="expiration_date"><?php _e('Expiration Date', 'bricks-certificate-verify'); ?></label>
            </th>
            <td>
                <input type="date" id="expiration_date" name="expiration_date" 
                       value="<?php echo esc_attr($expiration_date); ?>" 
                       class="regular-text" />
                <p class="description"><?php _e('Date when the certificate expires (leave empty for no expiration)', 'bricks-certificate-verify'); ?></p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="training_centre_logo"><?php _e('Training Centre Logo', 'bricks-certificate-verify'); ?></label>
            </th>
            <td>
                <div class="logo-upload-container">
                    <input type="hidden" id="training_centre_logo" name="training_centre_logo" 
                           value="<?php echo esc_attr($training_centre_logo); ?>" />
                    <div id="logo-preview" class="logo-preview" style="<?php echo $training_centre_logo ? '' : 'display: none;'; ?>">
                        <img src="<?php echo esc_url($training_centre_logo); ?>" alt="Training Centre Logo" />
                        <button type="button" id="remove-logo" class="button button-secondary"><?php _e('Remove Logo', 'bricks-certificate-verify'); ?></button>
                    </div>
                    <button type="button" id="upload-logo" class="button button-secondary" style="<?php echo $training_centre_logo ? 'display: none;' : ''; ?>">
                        <?php _e('Upload Training Centre Logo', 'bricks-certificate-verify'); ?>
                    </button>
                </div>
                <p class="description"><?php _e('Upload the training centre logo to be displayed on the certificate', 'bricks-certificate-verify'); ?></p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="passport_image"><?php _e('Passport Image', 'bricks-certificate-verify'); ?></label>
            </th>
            <td>
                <div class="passport-upload-container">
                    <input type="hidden" id="passport_image" name="passport_image" 
                           value="<?php echo esc_attr($passport_image); ?>" />
                    <div id="passport-preview" class="passport-preview" style="<?php echo $passport_image ? '' : 'display: none;'; ?>">
                        <img src="<?php echo esc_url($passport_image); ?>" alt="Passport Image" />
                        <button type="button" id="remove-passport" class="button button-secondary"><?php _e('Remove Passport', 'bricks-certificate-verify'); ?></button>
                    </div>
                    <button type="button" id="upload-passport" class="button button-secondary" style="<?php echo $passport_image ? 'display: none;' : ''; ?>">
                        <?php _e('Upload Passport Image', 'bricks-certificate-verify'); ?>
                    </button>
                </div>
                <p class="description"><?php _e('Upload the certificate holder\'s passport image', 'bricks-certificate-verify'); ?></p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="nimasa_logo"><?php _e('NIMASA Logo', 'bricks-certificate-verify'); ?></label>
            </th>
            <td>
                <div class="logo-upload-container">
                    <input type="hidden" id="nimasa_logo" name="nimasa_logo" 
                           value="<?php echo esc_attr($nimasa_logo); ?>" />
                    <div id="nimasa-logo-preview" class="logo-preview" style="<?php echo $nimasa_logo ? '' : 'display: none;'; ?>">
                        <img src="<?php echo esc_url($nimasa_logo); ?>" alt="NIMASA Logo" />
                        <button type="button" id="remove-nimasa-logo" class="button button-secondary"><?php _e('Remove NIMASA Logo', 'bricks-certificate-verify'); ?></button>
                    </div>
                    <button type="button" id="upload-nimasa-logo" class="button button-secondary" style="<?php echo $nimasa_logo ? 'display: none;' : ''; ?>">
                        <?php _e('Upload Bottom Logo', 'bricks-certificate-verify'); ?>
                    </button>
                </div>
                <p class="description"><?php _e('Upload the bottom logo to be displayed in the authority section', 'bricks-certificate-verify'); ?></p>
            </td>
        </tr>
        
        <tr>
            <th scope="row">
                <label for="grade_score"><?php _e('Grade/Score', 'bricks-certificate-verify'); ?></label>
            </th>
            <td>
                <input type="text" id="grade_score" name="grade_score" 
                       value="<?php echo esc_attr($grade_score); ?>" 
                       class="regular-text" />
                <p class="description"><?php _e('Grade or score achieved (optional)', 'bricks-certificate-verify'); ?></p>
            </td>
        </tr>
            </table>
        </div>
        
        <!-- Real-time Certificate Preview -->
        <div class="certificate-preview-section">
            <h3><?php _e('Certificate Preview', 'bricks-certificate-verify'); ?></h3>
            <div class="preview-controls">
                <button type="button" id="refresh-preview" class="button button-secondary">
                    <?php _e('Refresh Preview', 'bricks-certificate-verify'); ?>
                </button>
                <button type="button" id="fullscreen-preview" class="button button-secondary">
                    <?php _e('Fullscreen Preview', 'bricks-certificate-verify'); ?>
                </button>
            </div>
            <div id="certificate-preview" class="certificate-preview-container">
                <div class="preview-loading" style="text-align: center; padding: 40px;">
                    <p><?php _e('Loading certificate preview...', 'bricks-certificate-verify'); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <style>
        .certificate-meta-box .required {
            color: #d63638;
            font-weight: bold;
        }
        
        .certificate-meta-box .form-table th {
            width: 150px;
            padding: 20px 10px 20px 0;
            vertical-align: top;
        }
        
        .certificate-meta-box .form-table td {
            padding: 15px 10px;
        }
        
        .certificate-meta-box .form-table input[type="text"],
        .certificate-meta-box .form-table input[type="date"] {
            width: 100%;
            max-width: 400px;
        }
        
        .certificate-meta-box .description {
            margin-top: 5px;
            font-style: italic;
            color: #666;
        }
        
        /* Force side-by-side layout */
        .certificate-form-layout {
            display: grid !important;
            grid-template-columns: 1fr 1fr !important;
            gap: 30px !important;
            margin-top: 20px !important;
        }
        
        .certificate-form-fields {
            background: white !important;
            padding: 20px !important;
            border: 1px solid #e1e8ed !important;
            border-radius: 8px !important;
        }
        
        .certificate-preview-section {
            background: #f9f9f9 !important;
            padding: 20px !important;
            border: 1px solid #e1e8ed !important;
            border-radius: 8px !important;
            height: fit-content !important;
        }
        
        .certificate-preview-section h3 {
            margin-top: 0 !important;
            color: #2c3e50 !important;
            font-size: 1.3em !important;
        }
        
        .certificate-preview-container {
            border: 1px solid #ddd !important;
            border-radius: 8px !important;
            background: white !important;
            min-height: 400px !important;
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
            padding: 20px !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1) !important;
        }
        
        .preview-controls {
            margin-bottom: 15px;
        }
        
        .preview-controls .button {
            margin-right: 10px;
        }
        
        .preview-loading {
            text-align: center;
            padding: 40px;
            color: #666;
        }
        
        .preview-error {
            text-align: center;
            padding: 40px;
            color: #d63638;
        }
        
        /* Responsive design */
        @media (max-width: 768px) {
            .certificate-form-layout {
                grid-template-columns: 1fr !important;
                gap: 20px !important;
            }
        }
    </style>
    
    <script>
    jQuery(document).ready(function($) {
        // Initialize expiration toggle
        $('#expiration_enabled').on('change', function() {
            if ($(this).is(':checked')) {
                $('#expiration-date-row').show();
            } else {
                $('#expiration-date-row').hide();
                $('#expiration_date').val('');
            }
        });
        
        // Initialize image uploads
        $('#upload-logo').on('click', function(e) {
            e.preventDefault();
            if (typeof wp === 'undefined' || !wp.media) {
                alert('WordPress media library is not available. Please refresh the page and try again.');
                return;
            }
            
            const customUploader = wp.media({
                title: 'Choose Training Centre Logo',
                button: { text: 'Choose Image' },
                multiple: false,
                library: { type: 'image' }
            });
            
            customUploader.on('select', function() {
                const attachment = customUploader.state().get('selection').first().toJSON();
                $('#training_centre_logo').val(attachment.url);
                $('#logo-preview img').attr('src', attachment.url);
                $('#logo-preview').show();
                $('#upload-logo').hide();
                $('#remove-logo').show();
                updateCertificatePreview();
            });
            
            customUploader.open();
        });
        
        $('#remove-logo').on('click', function(e) {
            e.preventDefault();
            $('#training_centre_logo').val('');
            $('#logo-preview').hide();
            $('#upload-logo').show();
            $('#remove-logo').hide();
            updateCertificatePreview();
        });
        
        $('#upload-passport').on('click', function(e) {
            e.preventDefault();
            if (typeof wp === 'undefined' || !wp.media) {
                alert('WordPress media library is not available. Please refresh the page and try again.');
                return;
            }
            
            const customUploader = wp.media({
                title: 'Choose Passport Image',
                button: { text: 'Choose Image' },
                multiple: false,
                library: { type: 'image' }
            });
            
            customUploader.on('select', function() {
                const attachment = customUploader.state().get('selection').first().toJSON();
                $('#passport_image').val(attachment.url);
                $('#passport-preview img').attr('src', attachment.url);
                $('#passport-preview').show();
                $('#upload-passport').hide();
                $('#remove-passport').show();
                updateCertificatePreview();
            });
            
            customUploader.open();
        });
        
        $('#remove-passport').on('click', function(e) {
            e.preventDefault();
            $('#passport_image').val('');
            $('#passport-preview').hide();
            $('#upload-passport').show();
            $('#remove-passport').hide();
            updateCertificatePreview();
        });
        
        // NIMASA Logo Upload
        $('#upload-nimasa-logo').on('click', function(e) {
            e.preventDefault();
            if (typeof wp === 'undefined' || !wp.media) {
                alert('WordPress media library is not available. Please refresh the page and try again.');
                return;
            }
            
            const customUploader = wp.media({
                title: 'Choose Bottom Logo',
                button: { text: 'Choose Image' },
                multiple: false,
                library: { type: 'image' }
            });
            
            customUploader.on('select', function() {
                const attachment = customUploader.state().get('selection').first().toJSON();
                $('#nimasa_logo').val(attachment.url);
                $('#nimasa-logo-preview img').attr('src', attachment.url);
                $('#nimasa-logo-preview').show();
                $('#upload-nimasa-logo').hide();
                $('#remove-nimasa-logo').show();
                updateCertificatePreview();
            });
            
            customUploader.open();
        });
        
        $('#remove-nimasa-logo').on('click', function(e) {
            e.preventDefault();
            $('#nimasa_logo').val('');
            $('#nimasa-logo-preview').hide();
            $('#upload-nimasa-logo').show();
            $('#remove-nimasa-logo').hide();
            updateCertificatePreview();
        });
        
        // Initialize preview functionality
        function updateCertificatePreview() {
            const previewContainer = $('#certificate-preview');
            previewContainer.html('<div class="preview-loading" style="text-align: center; padding: 40px;"><p>Loading certificate preview...</p></div>');
            
            const formData = {
                action: 'get_certificate_preview',
                nonce: '<?php echo wp_create_nonce('bricks_cert_admin_nonce'); ?>',
                holder_name: $('#holder_name').val(),
                date_of_birth: $('#date_of_birth').val(),
                course_name: $('#course_name').val(),
                issue_date: $('#issue_date').val(),
                completion_date: $('#completion_date').val(),
                instructor_name: $('#instructor_name').val(),
                grade_score: $('#grade_score').val(),
                expiration_enabled: $('#expiration_enabled').is(':checked'),
                expiration_date: $('#expiration_date').val(),
                training_centre_logo: $('#training_centre_logo').val(),
                passport_image: $('#passport_image').val(),
                nimasa_logo: $('#nimasa_logo').val(),
                certificate_number: $('#certificate_number').val()
            };
            
            // Debug logging
            console.log('Certificate Preview Form Data:', formData);
            console.log('Training Logo Value:', $('#training_centre_logo').val());
            console.log('Passport Image Value:', $('#passport_image').val());
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: formData,
                success: function(response) {
                    if (response.success) {
                        previewContainer.html(response.data.preview_html);
                    } else {
                        previewContainer.html('<div class="preview-error" style="text-align: center; padding: 40px; color: #d63638;"><p>Error loading preview: ' + response.data + '</p></div>');
                    }
                },
                error: function() {
                    previewContainer.html('<div class="preview-error" style="text-align: center; padding: 40px; color: #d63638;"><p>Error loading preview</p></div>');
                }
            });
        }
        
        // Auto-refresh preview when form fields change
        const formFields = ['#holder_name', '#date_of_birth', '#course_name', '#issue_date', '#completion_date', '#instructor_name', '#grade_score', '#expiration_date', '#training_centre_logo', '#passport_image', '#nimasa_logo'];
        
        formFields.forEach(selector => {
            $(selector).on('change input', function() {
                clearTimeout(window.previewTimeout);
                window.previewTimeout = setTimeout(updateCertificatePreview, 500);
            });
        });
        
        // Manual refresh button
        $('#refresh-preview').on('click', function() {
            updateCertificatePreview();
        });
        
        // Fullscreen preview
        $('#fullscreen-preview').on('click', function() {
            const previewData = {
                holder_name: $('#holder_name').val(),
                date_of_birth: $('#date_of_birth').val(),
                course_name: $('#course_name').val(),
                issue_date: $('#issue_date').val(),
                completion_date: $('#completion_date').val(),
                instructor_name: $('#instructor_name').val(),
                grade_score: $('#grade_score').val(),
                expiration_enabled: $('#expiration_enabled').is(':checked'),
                expiration_date: $('#expiration_date').val(),
                training_centre_logo: $('#training_centre_logo').val(),
                passport_image: $('#passport_image').val(),
                nimasa_logo: $('#nimasa_logo').val(),
                certificate_number: $('#certificate_number').val()
            };
            
            const modal = $('<div id="fullscreen-modal" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 999999; display: flex; align-items: center; justify-content: center;"><div style="background: white; max-width: 90%; max-height: 90%; overflow: auto; border-radius: 8px; position: relative;"><button id="close-fullscreen" style="position: absolute; top: 10px; right: 10px; background: #d63638; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer; z-index: 1000000;">Close</button><div id="fullscreen-preview-content" style="padding: 20px;"><div class="preview-loading" style="text-align: center; padding: 40px;"><p>Loading fullscreen preview...</p></div></div></div></div>');
            
            $('body').append(modal);
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'get_certificate_preview',
                    nonce: '<?php echo wp_create_nonce('bricks_cert_admin_nonce'); ?>',
                    ...previewData
                },
                success: function(response) {
                    if (response.success) {
                        $('#fullscreen-preview-content').html(response.data.preview_html);
                    } else {
                        $('#fullscreen-preview-content').html('<div class="preview-error" style="text-align: center; padding: 40px; color: #d63638;"><p>Error loading preview: ' + response.data + '</p></div>');
                    }
                },
                error: function() {
                    $('#fullscreen-preview-content').html('<div class="preview-error" style="text-align: center; padding: 40px; color: #d63638;"><p>Error loading preview</p></div>');
                }
            });
            
            $('#close-fullscreen, #fullscreen-modal').on('click', function(e) {
                if (e.target === this) {
                    $('#fullscreen-modal').remove();
                }
            });
            
            $(document).on('keyup.fullscreen', function(e) {
                if (e.keyCode === 27) {
                    $('#fullscreen-modal').remove();
                    $(document).off('keyup.fullscreen');
                }
            });
        });
        
        // Initial preview load
        updateCertificatePreview();
    });
    </script>
</div>
