/**
 * Admin JavaScript for Certificate Verification Plugin
 */

(function($) {
    'use strict';
    
    $(document).ready(function() {
        initAdminScripts();
        initGlobalNotificationHandlers();
    });
    
    /**
     * Initialize global notification handlers
     */
    function initGlobalNotificationHandlers() {
        // Handle existing WordPress notices
        $(document).on('click', '.notice-dismiss', function(e) {
            e.preventDefault();
            const notice = $(this).closest('.notice');
            notice.fadeOut(300, function() {
                $(this).remove();
            });
        });
        
        // Handle custom notices
        $(document).on('click', '[data-notice-id]', function(e) {
            e.preventDefault();
            const noticeId = $(this).data('notice-id');
            const notice = $('#' + noticeId);
            notice.fadeOut(300, function() {
                $(this).remove();
            });
        });
    }
    
    /**
     * Initialize admin scripts
     */
    function initAdminScripts() {
        initQRRegeneration();
        initTemplateBuilder();
        initBulkImport();
        initMediaUploader();
        initTemplateUpload();
        initDimensionControls();
        initCourseSelection();
        initExpirationToggle();
        initImageUploads();
        initCertificatePreview();
    }
    
    /**
     * Initialize QR code regeneration
     */
    function initQRRegeneration() {
        $(document).on('click', '#regenerate-qr', function(e) {
            e.preventDefault();
            
            const button = $(this);
            const postId = button.data('post-id') || $('#post_ID').val();
            
            if (!postId) {
                alert('No post ID found');
                return;
            }
            
            // Show loading state
            button.prop('disabled', true).text('Regenerating...');
            
            $.ajax({
                url: bricksCertAdmin.ajax_url,
                type: 'POST',
                data: {
                    action: 'regenerate_qr_code',
                    post_id: postId,
                    nonce: bricksCertAdmin.nonce
                },
                success: function(response) {
                    if (response.success) {
                        // Update QR code image or show new one
                        const qrImage = button.siblings('img');
                        if (qrImage.length) {
                            qrImage.attr('src', response.data.qr_url + '?t=' + Date.now());
                        } else {
                            // Create new image if none exists
                            const newImg = $('<img src="' + response.data.qr_url + '" alt="QR Code" style="max-width: 100px; height: auto; border: 1px solid #ddd; border-radius: 4px;">');
                            button.before(newImg);
                        }
                        
                        // Show success message
                        showAdminNotice('QR code regenerated successfully!', 'success');
                    } else {
                        showAdminNotice('Failed to regenerate QR code: ' + response.data, 'error');
                    }
                },
                error: function() {
                    showAdminNotice('An error occurred while regenerating QR code', 'error');
                },
                complete: function() {
                    button.prop('disabled', false).text('Regenerate QR Code');
                }
            });
        });
    }
    
    /**
     * Initialize template builder
     */
    function initTemplateBuilder() {
        const form = $('#template-settings-form');
        const previewContainer = $('#template-preview');
        
        // Auto-save on changes
        form.find('input, textarea, select').on('change input', function() {
            debounce(saveTemplateSettings, 1000)();
        });
        
        // Manual save
        form.on('submit', function(e) {
            e.preventDefault();
            saveTemplateSettings();
        });
        
        // Preview button
        $('#preview-template').on('click', function() {
            updatePreview();
        });
        
        // Template presets
        $('.preset-btn').on('click', function() {
            const preset = $(this).data('preset');
            loadTemplatePreset(preset);
        });
        
        // Initial preview
        updatePreview();
    }
    
    /**
     * Save template settings
     */
    function saveTemplateSettings() {
        const formData = {
            action: 'preview_template',
            nonce: bricksCertAdmin.nonce,
            background_color: $('#background_color').val(),
            text_color: $('#text_color').val(),
            accent_color: $('#accent_color').val(),
            background_image: $('#background_image').val(),
            template_content: $('#template_content').val(),
            cert_width: $('#cert_width').val(),
            cert_height: $('#cert_height').val(),
            cert_unit: $('#cert_unit').val()
        };
        
        $.ajax({
            url: bricksCertAdmin.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    $('#template-preview').html(response.data.preview_html);
                    showAdminNotice(response.data.message, 'success');
                } else {
                    showAdminNotice('Failed to save template: ' + response.data, 'error');
                }
            },
            error: function() {
                showAdminNotice('An error occurred while saving template', 'error');
            }
        });
    }
    
    /**
     * Update preview
     */
    function updatePreview() {
        const templateContent = $('#template_content').val();
        const backgroundColor = $('#background_color').val();
        const textColor = $('#text_color').val();
        const accentColor = $('#accent_color').val();
        const backgroundImage = $('#background_image').val();
        
        const previewHtml = generatePreviewHtml(templateContent, {
            background_color: backgroundColor,
            text_color: textColor,
            accent_color: accentColor,
            background_image: backgroundImage
        });
        
        $('#template-preview').html(previewHtml);
    }
    
    /**
     * Generate preview HTML
     */
    function generatePreviewHtml(templateContent, settings) {
        const sampleData = {
            '{{holder_name}}': 'John Doe',
            '{{course_name}}': 'Advanced Web Development',
            '{{issue_date}}': new Date().toLocaleDateString('en-US', { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            }),
            '{{completion_date}}': new Date().toLocaleDateString('en-US', { 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric' 
            }),
            '{{instructor_name}}': 'Jane Smith',
            '{{certificate_number}}': 'BRC20241201001',
            '{{grade_score}}': '95%',
            '{{organization_name}}': 'Your Organization',
            '{{qr_code}}': '<div class="sample-qr" style="width: 80px; height: 80px; border: 1px solid #ddd; display: flex; align-items: center; justify-content: center; font-size: 12px; background: #f0f0f0;">QR Code</div>'
        };
        
        let previewContent = templateContent;
        Object.keys(sampleData).forEach(key => {
            previewContent = previewContent.replace(new RegExp(key, 'g'), sampleData[key]);
        });
        
        let previewHtml = `
            <div class="template-preview-content" style="
                background-color: ${settings.background_color};
                color: ${settings.text_color};
                border: 3px solid ${settings.accent_color};
                padding: 30px;
                border-radius: 8px;
                font-family: 'Times New Roman', serif;
                line-height: 1.6;
                position: relative;
                max-width: 600px;
                margin: 0 auto;
                min-height: 400px;
            ">
        `;
        
        if (settings.background_image) {
            previewHtml += `
                <div style="
                    background-image: url('${settings.background_image}');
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
                "></div>
            `;
        }
        
        previewHtml += `
            <div style="position: relative; z-index: 2;">
                ${previewContent}
            </div>
        </div>
        `;
        
        return previewHtml;
    }
    
    /**
     * Load template preset
     */
    function loadTemplatePreset(preset) {
        const presets = {
            classic: `
                <div class="certificate-header" style="text-align: center; margin-bottom: 30px;">
                    <h2 style="color: {{accent_color}}; margin-bottom: 10px; font-size: 1.2em;">{{organization_name}}</h2>
                    <h1 style="font-size: 2.5em; margin: 0; font-weight: bold; text-transform: uppercase; letter-spacing: 2px;">CERTIFICATE OF COMPLETION</h1>
                </div>
                
                <div class="certificate-body" style="text-align: center; margin: 40px 0;">
                    <p style="font-size: 1.1em; margin: 15px 0;">This is to certify that</p>
                    <h3 class="holder-name" style="font-size: 2em; font-weight: bold; margin: 20px 0; color: {{accent_color}}; text-transform: uppercase; letter-spacing: 1px;">{{holder_name}}</h3>
                    <p style="font-size: 1.1em; margin: 15px 0;">has successfully completed</p>
                    <h4 class="course-name" style="font-size: 1.5em; font-weight: bold; margin: 20px 0;">{{course_name}}</h4>
                    <p style="font-size: 1.1em; margin: 15px 0;">on {{issue_date}}</p>
                </div>
                
                <div class="certificate-footer" style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: 40px;">
                    <div class="signature-section" style="flex: 1;">
                        <div style="width: 200px; height: 1px; background-color: {{text_color}}; margin-bottom: 5px;"></div>
                        <p style="margin: 5px 0; font-weight: bold;">{{instructor_name}}</p>
                        <p style="margin: 0; font-size: 0.9em;">Instructor</p>
                    </div>
                    <div class="certificate-number" style="text-align: right; font-size: 0.9em;">
                        <p style="margin: 0;">Certificate ID: {{certificate_number}}</p>
                    </div>
                </div>
                
                <div class="qr-code-section" style="position: absolute; bottom: 20px; right: 20px;">
                    {{qr_code}}
                </div>
            `,
            modern: `
                <div style="background: linear-gradient(135deg, {{accent_color}}20, {{accent_color}}10); padding: 40px; border-radius: 12px; position: relative;">
                    <div class="certificate-header" style="text-align: center; margin-bottom: 40px;">
                        <div style="width: 80px; height: 80px; background: {{accent_color}}; border-radius: 50%; margin: 0 auto 20px; display: flex; align-items: center; justify-content: center; color: white; font-size: 2em; font-weight: bold;">✓</div>
                        <h1 style="font-size: 2.2em; margin: 0; font-weight: 300; color: {{text_color}};">Certificate of Achievement</h1>
                        <p style="color: {{accent_color}}; margin: 10px 0 0 0; font-size: 1.1em;">{{organization_name}}</p>
                    </div>
                    
                    <div class="certificate-body" style="text-align: center; margin: 40px 0;">
                        <p style="font-size: 1.2em; margin: 20px 0; color: {{text_color}}80;">This certificate is presented to</p>
                        <h2 class="holder-name" style="font-size: 2.5em; font-weight: 300; margin: 30px 0; color: {{text_color}};">{{holder_name}}</h2>
                        <p style="font-size: 1.1em; margin: 20px 0; color: {{text_color}}80;">for successfully completing</p>
                        <h3 class="course-name" style="font-size: 1.8em; font-weight: 400; margin: 25px 0; color: {{accent_color}};">{{course_name}}</h4>
                        <p style="font-size: 1em; margin: 30px 0; color: {{text_color}}80;">Completed on {{issue_date}}</p>
                    </div>
                    
                    <div class="certificate-footer" style="display: flex; justify-content: space-between; align-items: center; margin-top: 50px;">
                        <div class="certificate-number" style="font-size: 0.9em; color: {{text_color}}80;">
                            <p style="margin: 0;">Certificate ID: {{certificate_number}}</p>
                        </div>
                        <div class="qr-code-section">
                            {{qr_code}}
                        </div>
                    </div>
                </div>
            `,
            minimal: `
                <div style="padding: 60px 40px; text-align: center;">
                    <div class="certificate-header" style="margin-bottom: 60px;">
                        <h1 style="font-size: 2.8em; margin: 0 0 10px 0; font-weight: 100; color: {{text_color}}; letter-spacing: 3px;">CERTIFICATE</h1>
                        <div style="width: 100px; height: 2px; background: {{accent_color}}; margin: 0 auto;"></div>
                    </div>
                    
                    <div class="certificate-body" style="margin: 60px 0;">
                        <p style="font-size: 1.1em; margin: 20px 0; color: {{text_color}}80; font-weight: 300;">{{holder_name}}</p>
                        <p style="font-size: 0.9em; margin: 10px 0; color: {{text_color}}60; font-weight: 300;">has completed</p>
                        <p style="font-size: 1.3em; margin: 30px 0; color: {{accent_color}}; font-weight: 400;">{{course_name}}</p>
                        <p style="font-size: 0.8em; margin: 40px 0; color: {{text_color}}60;">{{issue_date}}</p>
                    </div>
                    
                    <div class="certificate-footer" style="margin-top: 80px; font-size: 0.7em; color: {{text_color}}40;">
                        <p style="margin: 0;">{{certificate_number}}</p>
                        <div style="margin: 20px auto 0; width: 60px;">{{qr_code}}</div>
                    </div>
                </div>
            `,
            nimasa: `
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
            `
        };
        
        if (presets[preset]) {
            $('#template_content').val(presets[preset]);
            updatePreview();
            showAdminNotice(`Loaded ${preset} template`, 'success');
        }
    }
    
    /**
     * Initialize bulk import
     */
    function initBulkImport() {
        const importForm = $('#csv-import-form');
        const progressContainer = $('#import-progress');
        const resultsContainer = $('#import-results');
        
        // CSV import form
        importForm.on('submit', function(e) {
            e.preventDefault();
            
            const formData = new FormData(this);
            formData.append('action', 'import_certificates');
            formData.append('nonce', bricksCertAdmin.nonce);
            
            // Show progress
            progressContainer.show();
            resultsContainer.hide();
            
            // Start import
            $.ajax({
                url: bricksCertAdmin.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        showImportResults(response.data);
                    } else {
                        showImportError(response.data);
                    }
                },
                error: function() {
                    showImportError('An error occurred during import');
                },
                complete: function() {
                    progressContainer.hide();
                }
            });
        });
        
        // Sample CSV download
        $('#download-sample-csv').on('click', function(e) {
            e.preventDefault();
            downloadSampleCSV();
        });
    }
    
    /**
     * Show import results
     */
    function showImportResults(data) {
        const resultsContainer = $('#import-results');
        const summaryContainer = $('#import-summary');
        
        let summaryHtml = `
            <div class="import-success">
                <h4 style="color: #27ae60; margin: 0 0 15px 0;">✓ Import Completed Successfully</h4>
                <p><strong>Imported:</strong> ${data.imported} certificates</p>
                <p><strong>Total processed:</strong> ${data.total} rows</p>
        `;
        
        if (data.errors && data.errors.length > 0) {
            summaryHtml += `
                <div class="import-errors" style="margin-top: 15px;">
                    <h5 style="color: #e74c3c; margin: 0 0 10px 0;">Errors (${data.errors.length}):</h5>
                    <ul style="margin: 0; padding-left: 20px; color: #e74c3c;">
            `;
            
            data.errors.forEach(error => {
                summaryHtml += `<li>${error}</li>`;
            });
            
            summaryHtml += `
                    </ul>
                </div>
            `;
        }
        
        summaryHtml += '</div>';
        
        summaryContainer.html(summaryHtml);
        resultsContainer.show();
    }
    
    /**
     * Show import error
     */
    function showImportError(message) {
        const resultsContainer = $('#import-results');
        const summaryContainer = $('#import-summary');
        
        const errorHtml = `
            <div class="import-error">
                <h4 style="color: #e74c3c; margin: 0 0 15px 0;">✗ Import Failed</h4>
                <p>${message}</p>
            </div>
        `;
        
        summaryContainer.html(errorHtml);
        resultsContainer.show();
    }
    
    /**
     * Download sample CSV
     */
    function downloadSampleCSV() {
        const csvContent = [
            'holder_name,course_name,issue_date,completion_date,instructor_name,grade_score,certificate_number,status',
            'John Doe,Advanced Web Development,2024-01-15,2024-01-15,Jane Smith,95%,BRC20240115001,valid',
            'Jane Smith,Digital Marketing Fundamentals,2024-01-20,2024-01-20,Bob Johnson,88%,BRC20240120002,valid',
            'Mike Wilson,Project Management,2024-01-25,2024-01-25,Sarah Davis,92%,BRC20240125003,valid'
        ].join('\n');
        
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        
        link.setAttribute('href', url);
        link.setAttribute('download', 'certificate-import-sample.csv');
        link.style.visibility = 'hidden';
        
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }
    
    /**
     * Initialize media uploader
     */
    function initMediaUploader() {
        $('#upload-background-image').on('click', function(e) {
            e.preventDefault();
            
            const customUploader = wp.media({
                title: 'Choose Background Image',
                button: {
                    text: 'Choose Image'
                },
                multiple: false
            });
            
            customUploader.on('select', function() {
                const attachment = customUploader.state().get('selection').first().toJSON();
                $('#background_image').val(attachment.url);
                updatePreview();
            });
            
            customUploader.open();
        });
    }
    
    /**
     * Show admin notice
     */
    function showAdminNotice(message, type) {
        const noticeClass = type === 'error' ? 'notice-error' : 'notice-success';
        const noticeId = 'admin-notice-' + Date.now();
        const notice = $(`
            <div id="${noticeId}" class="notice ${noticeClass} is-dismissible" style="margin: 20px 0;">
                <p>${message}</p>
                <button type="button" class="notice-dismiss" data-notice-id="${noticeId}">
                    <span class="screen-reader-text">Dismiss this notice.</span>
                </button>
            </div>
        `);
        
        $('.wrap h1').after(notice);
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            if (notice.length) {
                notice.fadeOut(300, function() {
                    $(this).remove();
                });
            }
        }, 5000);
        
        // Manual dismiss - use event delegation for better reliability
        $(document).off('click.notice-dismiss').on('click.notice-dismiss', '.notice-dismiss', function(e) {
            e.preventDefault();
            const targetNotice = $(this).closest('.notice');
            targetNotice.fadeOut(300, function() {
                $(this).remove();
            });
        });
        
        // Also handle the X button click directly
        notice.find('.notice-dismiss').on('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            notice.fadeOut(300, function() {
                $(this).remove();
            });
        });
    }
    
    /**
     * Initialize template upload
     */
    function initTemplateUpload() {
        const uploadForm = $('#template-upload-form');
        const removeButton = $('#remove-template');
        const progressDiv = $('#upload-progress');
        
        // Template upload form
        uploadForm.on('submit', function(e) {
            e.preventDefault();
            
            const fileInput = $('#template_file')[0];
            if (!fileInput.files.length) {
                showAdminNotice('Please select a file to upload', 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'upload_certificate_template');
            formData.append('template_file', fileInput.files[0]);
            formData.append('nonce', bricksCertAdmin.nonce);
            
            // Show progress
            progressDiv.show();
            uploadForm.hide();
            
            $.ajax({
                url: bricksCertAdmin.ajax_url,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        showAdminNotice(response.data.message, 'success');
                        // Reload page to show new template
                        setTimeout(() => {
                            location.reload();
                        }, 1500);
                    } else {
                        showAdminNotice('Upload failed: ' + response.data, 'error');
                    }
                },
                error: function() {
                    showAdminNotice('An error occurred during upload', 'error');
                },
                complete: function() {
                    progressDiv.hide();
                    uploadForm.show();
                }
            });
        });
        
        // Remove template button
        removeButton.on('click', function() {
            if (confirm('Are you sure you want to remove the current template?')) {
                const button = $(this);
                button.prop('disabled', true).text('Removing...');
                
                $.ajax({
                    url: bricksCertAdmin.ajax_url,
                    type: 'POST',
                    data: {
                        action: 'remove_certificate_template',
                        nonce: bricksCertAdmin.nonce
                    },
                    success: function(response) {
                        if (response.success) {
                            showAdminNotice(response.data, 'success');
                            // Reload page to update display
                            setTimeout(() => {
                                location.reload();
                            }, 1500);
                        } else {
                            showAdminNotice('Failed to remove template: ' + (response.data || 'Unknown error'), 'error');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Template removal error:', {xhr, status, error});
                        showAdminNotice('An error occurred while removing template: ' + error, 'error');
                    },
                    complete: function() {
                        button.prop('disabled', false).text('Remove Template');
                    }
                });
            }
        });
    }
    
    /**
     * Validate dimensions based on unit
     */
    function validateDimensions() {
        const widthInput = $('#cert_width');
        const heightInput = $('#cert_height');
        const unitSelect = $('#cert_unit');
        
        const unit = unitSelect.val();
        const width = parseFloat(widthInput.val());
        const height = parseFloat(heightInput.val());
        
        // Clear previous validation
        widthInput[0].setCustomValidity('');
        heightInput[0].setCustomValidity('');
        
        // Set validation based on unit
        if (unit === 'px') {
            if (width < 400 || width > 2000) {
                widthInput[0].setCustomValidity('Width must be between 400 and 2000 pixels');
            }
            if (height < 300 || height > 1500) {
                heightInput[0].setCustomValidity('Height must be between 300 and 1500 pixels');
            }
        } else if (unit === 'cm') {
            if (width < 10 || width > 70) {
                widthInput[0].setCustomValidity('Width must be between 10 and 70 cm');
            }
            if (height < 10 || height > 100) {
                heightInput[0].setCustomValidity('Height must be between 10 and 100 cm');
            }
        } else if (unit === 'in') {
            if (width < 4 || width > 28) {
                widthInput[0].setCustomValidity('Width must be between 4 and 28 inches');
            }
            if (height < 4 || height > 40) {
                heightInput[0].setCustomValidity('Height must be between 4 and 40 inches');
            }
        }
    }

    /**
     * Initialize dimension controls
     */
    function initDimensionControls() {
        const widthInput = $('#cert_width');
        const heightInput = $('#cert_height');
        const unitSelect = $('#cert_unit');
        const lockButton = $('#lock-aspect-ratio');
        const presetButtons = $('.preset-size-btn');
        
        let isLocked = false;
        let aspectRatio = 0;
        
        // Lock/unlock aspect ratio
        lockButton.on('click', function() {
            isLocked = !isLocked;
            const lockIcon = lockButton.find('.lock-icon');
            
            if (isLocked) {
                lockIcon.addClass('locked').text('🔒');
                // Calculate current aspect ratio
                const width = parseFloat(widthInput.val());
                const height = parseFloat(heightInput.val());
                if (height > 0) {
                    aspectRatio = width / height;
                }
            } else {
                lockIcon.removeClass('locked').text('🔓');
                aspectRatio = 0;
            }
        });
        
        // Handle width change
        widthInput.on('input', function() {
            if (isLocked && aspectRatio > 0) {
                const newWidth = parseFloat($(this).val());
                const newHeight = newWidth / aspectRatio;
                heightInput.val(Math.round(newHeight));
                updatePreview();
            }
            validateDimensions();
        });
        
        // Handle height change
        heightInput.on('input', function() {
            if (isLocked && aspectRatio > 0) {
                const newHeight = parseFloat($(this).val());
                const newWidth = newHeight * aspectRatio;
                widthInput.val(Math.round(newWidth));
                updatePreview();
            }
            validateDimensions();
        });
        
        // Handle unit change
        unitSelect.on('change', function() {
            updatePreview();
            validateDimensions();
        });
        
        // Add validation on input change
        widthInput.on('change', validateDimensions);
        heightInput.on('change', validateDimensions);
        
        // Handle preset buttons
        presetButtons.on('click', function() {
            const width = $(this).data('width');
            const height = $(this).data('height');
            const unit = $(this).data('unit');
            
            widthInput.val(width);
            heightInput.val(height);
            unitSelect.val(unit);
            
            // Update aspect ratio if locked
            if (isLocked) {
                aspectRatio = width / height;
            }
            
            // Validate after setting preset values
            validateDimensions();
            updatePreview();
        });
        
        // Update preview function
        function updatePreview() {
            const width = widthInput.val();
            const height = heightInput.val();
            const unit = unitSelect.val();
            
            // Update CSS custom properties
            const widthValue = unit === 'px' ? width + 'px' : width + unit;
            const heightValue = unit === 'px' ? height + 'px' : height + unit;
            
            $('.bricks-cert-certificate').css({
                '--cert-width': widthValue,
                '--cert-height': heightValue,
                'width': widthValue,
                'height': heightValue
            });
            
            // Update preview container
            $('#template-preview').css({
                'max-width': widthValue,
                'max-height': heightValue
            });
        }
        
        // Initialize preview
        updatePreview();
    }
    
    /**
     * Initialize course selection functionality
     */
    function initCourseSelection() {
        const courseSelect = $('#course_name');
        const durationInfo = $('#course-duration-info');
        const selectedDuration = $('#selected-duration');
        
        // Course duration mapping
        const courseDurations = {
            'Ship Security Awareness for All Seafarers': '1 day',
            'Ship Security Awareness for Port Facility Personnel': '2 days',
            'Port Facility Security Officer': '2 days',
            'Ship Security Officer': '2 days',
            'Advanced Maritime Security for Senior managers': '3 days',
            'Offshore Stevedoring': '3 days',
            'Introduction to Ship Management': '2 days',
            'Ship Operational Expenses (OPEX)': '1 day',
            'Introduction to Crew Management': '2 days',
            'Driver Evaluation Report': '1 day',
            'Driving Proficiency Training': '1 day',
            'Defensive Driving Techniques': '1 day',
            'Beginner Basics Assessment': '1 day',
            'Advanced Driving Techniques': '1 day',
            'Convoy Driving Techniques': '1 day',
            'Night Driving Techniques': '1 day'
        };
        
        // Handle course selection change
        courseSelect.on('change', function() {
            const selectedCourse = $(this).val();
            
            if (selectedCourse && courseDurations[selectedCourse]) {
                selectedDuration.text(courseDurations[selectedCourse]);
                durationInfo.show();
            } else {
                durationInfo.hide();
            }
        });
        
        // Initialize duration display if course is already selected
        const currentCourse = courseSelect.val();
        if (currentCourse && courseDurations[currentCourse]) {
            selectedDuration.text(courseDurations[currentCourse]);
            durationInfo.show();
        }
    }
    
    /**
     * Initialize expiration toggle functionality
     */
    function initExpirationToggle() {
        const expirationCheckbox = $('#expiration_enabled');
        const expirationDateRow = $('#expiration-date-row');
        
        expirationCheckbox.on('change', function() {
            if ($(this).is(':checked')) {
                expirationDateRow.show();
            } else {
                expirationDateRow.hide();
                $('#expiration_date').val('');
            }
        });
    }
    
    /**
     * Initialize image upload functionality
     */
    function initImageUploads() {
        // Training Centre Logo Upload
        $('#upload-logo').on('click', function(e) {
            e.preventDefault();
            openMediaUploader('training_centre_logo', 'logo-preview', 'upload-logo', 'remove-logo');
        });
        
        $('#remove-logo').on('click', function(e) {
            e.preventDefault();
            removeImage('training_centre_logo', 'logo-preview', 'upload-logo', 'remove-logo');
        });
        
        // Passport Image Upload
        $('#upload-passport').on('click', function(e) {
            e.preventDefault();
            openMediaUploader('passport_image', 'passport-preview', 'upload-passport', 'remove-passport');
        });
        
        $('#remove-passport').on('click', function(e) {
            e.preventDefault();
            removeImage('passport_image', 'passport-preview', 'upload-passport', 'remove-passport');
        });
        
        // NIMASA Logo Upload
        $('#upload-nimasa-logo').on('click', function(e) {
            e.preventDefault();
            openMediaUploader('nimasa_logo', 'nimasa-logo-preview', 'upload-nimasa-logo', 'remove-nimasa-logo');
        });
        
        $('#remove-nimasa-logo').on('click', function(e) {
            e.preventDefault();
            removeImage('nimasa_logo', 'nimasa-logo-preview', 'upload-nimasa-logo', 'remove-nimasa-logo');
        });
    }
    
    /**
     * Open media uploader
     */
    function openMediaUploader(inputId, previewId, uploadButtonId, removeButtonId) {
        // Check if wp.media is available
        if (typeof wp === 'undefined' || !wp.media) {
            alert('WordPress media library is not available. Please refresh the page and try again.');
            return;
        }
        
        const customUploader = wp.media({
            title: 'Choose Image',
            button: {
                text: 'Choose Image'
            },
            multiple: false,
            library: {
                type: 'image'
            }
        });
        
        customUploader.on('select', function() {
            const attachment = customUploader.state().get('selection').first().toJSON();
            $('#' + inputId).val(attachment.url);
            $('#' + previewId + ' img').attr('src', attachment.url);
            $('#' + previewId).show();
            $('#' + uploadButtonId).hide();
            $('#' + removeButtonId).show();
            
            // Trigger preview update
            updateCertificatePreview();
        });
        
        customUploader.open();
    }
    
    /**
     * Remove image
     */
    function removeImage(inputId, previewId, uploadButtonId, removeButtonId) {
        $('#' + inputId).val('');
        $('#' + previewId).hide();
        $('#' + uploadButtonId).show();
        $('#' + removeButtonId).hide();
        
        // Trigger preview update
        updateCertificatePreview();
    }
    
    /**
     * Initialize certificate preview functionality
     */
    function initCertificatePreview() {
        // Auto-refresh preview when form fields change
        const formFields = [
            '#holder_name', '#date_of_birth', '#course_name', '#issue_date', '#completion_date', 
            '#instructor_name', '#grade_score', '#expiration_date', 
            '#training_centre_logo', '#passport_image', '#nimasa_logo'
        ];
        
        formFields.forEach(selector => {
            $(selector).on('change input', debounce(updateCertificatePreview, 500));
        });
        
        // Manual refresh button
        $('#refresh-preview').on('click', function() {
            updateCertificatePreview();
        });
        
        // Fullscreen preview
        $('#fullscreen-preview').on('click', function() {
            openFullscreenPreview();
        });
        
        // Initial preview load
        updateCertificatePreview();
    }
    
    /**
     * Update certificate preview
     */
    function updateCertificatePreview() {
        const previewContainer = $('#certificate-preview');
        const loadingHtml = '<div class="preview-loading" style="text-align: center; padding: 40px;"><p>Loading certificate preview...</p></div>';
        
        previewContainer.html(loadingHtml);
        
        // Collect form data
        const formData = {
            action: 'get_certificate_preview',
            nonce: bricksCertAdmin.nonce,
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
        
        $.ajax({
            url: bricksCertAdmin.ajax_url,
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
    
    /**
     * Open fullscreen preview
     */
    function openFullscreenPreview() {
        const previewData = {
            holder_name: $('#holder_name').val(),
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
        
        // Create fullscreen modal
        const modal = $(`
            <div id="fullscreen-modal" style="
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0,0,0,0.8);
                z-index: 999999;
                display: flex;
                align-items: center;
                justify-content: center;
            ">
                <div style="
                    background: white;
                    max-width: 90%;
                    max-height: 90%;
                    overflow: auto;
                    border-radius: 8px;
                    position: relative;
                ">
                    <button id="close-fullscreen" style="
                        position: absolute;
                        top: 10px;
                        right: 10px;
                        background: #d63638;
                        color: white;
                        border: none;
                        padding: 8px 12px;
                        border-radius: 4px;
                        cursor: pointer;
                        z-index: 1000000;
                    ">Close</button>
                    <div id="fullscreen-preview-content" style="padding: 20px;">
                        <div class="preview-loading" style="text-align: center; padding: 40px;">
                            <p>Loading fullscreen preview...</p>
                        </div>
                    </div>
                </div>
            </div>
        `);
        
        $('body').append(modal);
        
        // Load preview content
        $.ajax({
            url: bricksCertAdmin.ajax_url,
            type: 'POST',
            data: {
                action: 'get_certificate_preview',
                nonce: bricksCertAdmin.nonce,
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
        
        // Close modal handlers
        $('#close-fullscreen, #fullscreen-modal').on('click', function(e) {
            if (e.target === this) {
                $('#fullscreen-modal').remove();
            }
        });
        
        // ESC key to close
        $(document).on('keyup.fullscreen', function(e) {
            if (e.keyCode === 27) {
                $('#fullscreen-modal').remove();
                $(document).off('keyup.fullscreen');
            }
        });
    }
    
    /**
     * Debounce function
     */
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
})(jQuery);
