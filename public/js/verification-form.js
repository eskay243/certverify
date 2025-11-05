/**
 * Certificate Verification Form JavaScript
 */

(function($) {
    'use strict';
    
    let qrCodeScanner = null;
    let isScanning = false;
    
    $(document).ready(function() {
        console.log('Initializing certificate verification form...');
        initVerificationForm();
        initQRScanner();
        initFormValidation();
    });
    
    // Also initialize when window loads (fallback)
    $(window).on('load', function() {
        console.log('Window loaded, re-initializing verification form...');
        if ($('#bricks-cert-verification-form').length > 0) {
            initVerificationForm();
            initQRScanner();
            initFormValidation();
        }
    });
    
    /**
     * Initialize verification form
     */
    function initVerificationForm() {
        console.log('Setting up verification form event handlers...');
        
        // Remove any existing event handlers to prevent duplicates
        $('#bricks-cert-verification-form').off('submit');
        $('#bricks-cert-verification-type').off('change');
        
        // Form submission
        $('#bricks-cert-verification-form').on('submit', function(e) {
            e.preventDefault();
            console.log('Form submitted');
            handleFormSubmission();
        });
        
        // Handle verification type change
        $('#bricks-cert-verification-type').on('change', function() {
            console.log('Verification type changed to:', $(this).val());
            updateFormFields();
        });
        
        // Also bind to input event for immediate feedback
        $('#bricks-cert-verification-type').on('input change', function() {
            console.log('Verification type input/change event:', $(this).val());
            updateFormFields();
        });
        
        // Initial form update
        console.log('Performing initial form update...');
        updateFormFields();
        
        console.log('Verification form initialization complete');
    }
    
    /**
     * Update form fields based on verification type
     */
    function updateFormFields() {
        const verificationType = $('#bricks-cert-verification-type').val();
        const certIdField = $('#bricks-cert-certificate-id');
        const holderNameField = $('#bricks-cert-holder-name');
        const certIdGroup = certIdField.closest('.bricks-cert-form-group');
        const holderNameGroup = holderNameField.closest('.bricks-cert-form-group');
        
        console.log('Updating form fields for verification type:', verificationType);
        
        // Reset all fields
        certIdField.prop('required', false);
        holderNameField.prop('required', false);
        
        // Show all fields first
        certIdGroup.show();
        holderNameGroup.show();
        
        switch (verificationType) {
            case 'id':
                console.log('Setting up ID-only verification');
                certIdField.prop('required', true);
                holderNameGroup.hide();
                holderNameField.val('');
                break;
            case 'name':
                console.log('Setting up name-only verification');
                holderNameField.prop('required', true);
                certIdGroup.hide();
                certIdField.val('');
                break;
            case 'both':
                console.log('Setting up both fields verification');
                certIdField.prop('required', true);
                holderNameField.prop('required', true);
                certIdGroup.show();
                holderNameGroup.show();
                break;
            default:
                console.log('Unknown verification type:', verificationType);
                break;
        }
    }
    
    /**
     * Handle form submission
     */
    function handleFormSubmission() {
        const form = $('#bricks-cert-verification-form');
        const submitButton = form.find('button[type="submit"]');
        const loadingSpinner = submitButton.find('.loading-spinner');
        const buttonText = submitButton.find('.button-text');
        
        // Get form data
        const formData = {
            certificate_id: $('#bricks-cert-certificate-id').val().trim(),
            holder_name: $('#bricks-cert-holder-name').val().trim(),
            verification_type: $('#bricks-cert-verification-type').val(),
            action: 'verify_certificate',
            nonce: bricksCertAjax.nonce
        };
        
        // Debug logging
        console.log('Form data:', formData);
        console.log('AJAX URL:', bricksCertAjax.ajax_url);
        console.log('Nonce:', bricksCertAjax.nonce);
        
        // Validate form
        if (!validateForm(formData)) {
            return;
        }
        
        // Show loading state
        setLoadingState(true);
        
        // Make AJAX request
        $.ajax({
            url: bricksCertAjax.ajax_url,
            type: 'POST',
            data: formData,
            timeout: 30000, // 30 second timeout
            success: function(response) {
                console.log('AJAX Success Response:', response);
                if (response.success) {
                    displayVerificationResult(response.data);
                } else {
                    displayError(response.data || bricksCertAjax.strings.error);
                }
            },
            error: function(xhr, status, error) {
                console.error('Verification error:', {
                    status: status,
                    error: error,
                    responseText: xhr.responseText,
                    statusCode: xhr.status
                });
                
                let errorMessage = bricksCertAjax.strings.error;
                if (xhr.status === 0) {
                    errorMessage = 'Network error. Please check your connection and try again.';
                } else if (xhr.status === 500) {
                    errorMessage = 'Server error. Please try again later.';
                } else if (xhr.status === 403) {
                    errorMessage = 'Security check failed. Please refresh the page and try again.';
                }
                
                displayError(errorMessage);
            },
            complete: function() {
                setLoadingState(false);
            }
        });
    }
    
    /**
     * Validate form data
     */
    function validateForm(data) {
        const errors = [];
        
        // Check verification type and required fields
        switch (data.verification_type) {
            case 'id':
                if (!data.certificate_id || data.certificate_id.trim() === '') {
                    errors.push('Certificate ID is required');
                }
                break;
            case 'name':
                if (!data.holder_name || data.holder_name.trim() === '') {
                    errors.push('Holder name is required');
                }
                break;
            case 'both':
                if (!data.certificate_id || data.certificate_id.trim() === '') {
                    errors.push('Certificate ID is required');
                }
                if (!data.holder_name || data.holder_name.trim() === '') {
                    errors.push('Holder name is required');
                }
                break;
        }
        
        if (errors.length > 0) {
            displayError(errors.join('<br>'));
            return false;
        }
        
        return true;
    }
    
    /**
     * Set loading state
     */
    function setLoadingState(loading) {
        const submitButton = $('#bricks-cert-verification-form button[type="submit"]');
        const loadingSpinner = submitButton.find('.loading-spinner');
        const buttonText = submitButton.find('.button-text');
        
        if (loading) {
            buttonText.text(bricksCertAjax.strings.loading);
            loadingSpinner.show();
            submitButton.prop('disabled', true);
        } else {
            buttonText.text('Verify Certificate');
            loadingSpinner.hide();
            submitButton.prop('disabled', false);
        }
    }
    
    /**
     * Display verification result
     */
    function displayVerificationResult(certificate) {
        hideMessages();
        
        const resultHtml = `
            <div class="bricks-cert-success">
                <div class="success-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="12" cy="12" r="10" stroke="#27ae60" stroke-width="2"/>
                        <path d="M9 12l2 2 4-4" stroke="#27ae60" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <h3>Certificate Verified Successfully!</h3>
                <div class="certificate-preview">
                    <h4>${escapeHtml(certificate.holder_name)}</h4>
                    <p><strong>Course:</strong> ${escapeHtml(certificate.course_name)}</p>
                    <p><strong>Issue Date:</strong> ${formatDate(certificate.issue_date)}</p>
                    <p><strong>Certificate ID:</strong> ${escapeHtml(certificate.certificate_number)}</p>
                    <p><strong>Status:</strong> <span class="status-valid">${escapeHtml(certificate.status)}</span></p>
                    ${certificate.expiration_enabled && certificate.expiration_date ? 
                        `<p><strong>Expiration Date:</strong> <span class="${isExpired(certificate.expiration_date) ? 'status-expired' : 'status-valid'}">${formatDate(certificate.expiration_date)}${isExpired(certificate.expiration_date) ? ' <small>(Expired)</small>' : ''}</span></p>` : 
                        ''
                    }
                </div>
                <div class="result-actions">
                    <a href="${certificate.verification_url}" target="_blank" class="view-full-certificate">
                        View Full Certificate
                    </a>
                    <button type="button" class="print-certificate" onclick="window.print()">
                        Print Certificate
                    </button>
                </div>
            </div>
        `;
        
        $('#bricks-cert-results').html(resultHtml).show();
        
        // Scroll to results
        $('html, body').animate({
            scrollTop: $('#bricks-cert-results').offset().top - 100
        }, 500);
    }
    
    /**
     * Display error message
     */
    function displayError(message) {
        hideMessages();
        
        const errorHtml = `
            <div class="bricks-cert-error-message">
                <div class="error-icon">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <circle cx="12" cy="12" r="10" stroke="#e74c3c" stroke-width="2"/>
                        <line x1="15" y1="9" x2="9" y2="15" stroke="#e74c3c" stroke-width="2" stroke-linecap="round"/>
                        <line x1="9" y1="9" x2="15" y2="15" stroke="#e74c3c" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </div>
                <p>${escapeHtml(message)}</p>
            </div>
        `;
        
        $('#bricks-cert-error').html(errorHtml).show();
        
        // Scroll to error
        $('html, body').animate({
            scrollTop: $('#bricks-cert-error').offset().top - 100
        }, 500);
    }
    
    /**
     * Hide all messages
     */
    function hideMessages() {
        $('#bricks-cert-results').hide();
        $('#bricks-cert-error').hide();
    }
    
    /**
     * Initialize QR scanner
     */
    function initQRScanner() {
        $('#bricks-cert-qr-scanner').on('click', function() {
            openQRScanner();
        });
        
        $('.bricks-cert-modal-close').on('click', function() {
            closeQRScanner();
        });
        
        $(document).on('click', '.bricks-cert-modal', function(e) {
            if (e.target === this) {
                closeQRScanner();
            }
        });
    }
    
    /**
     * Open QR scanner modal
     */
    function openQRScanner() {
        $('#bricks-cert-qr-modal').show();
        
        // Initialize scanner
        if (typeof Html5Qrcode !== 'undefined') {
            qrCodeScanner = new Html5Qrcode("bricks-cert-qr-reader");
            
            const config = {
                fps: 10,
                qrbox: { width: 250, height: 250 }
            };
            
            qrCodeScanner.start(
                { facingMode: "environment" },
                config,
                onQRCodeSuccess,
                onQRCodeError
            ).catch(err => {
                console.error('QR Scanner error:', err);
                displayError('Failed to start camera. Please ensure camera permissions are granted.');
                closeQRScanner();
            });
            
            isScanning = true;
        } else {
            displayError('QR code scanner is not available. Please enter certificate details manually.');
            closeQRScanner();
        }
    }
    
    /**
     * Close QR scanner modal
     */
    function closeQRScanner() {
        $('#bricks-cert-qr-modal').hide();
        
        if (qrCodeScanner && isScanning) {
            qrCodeScanner.stop().then(() => {
                qrCodeScanner.clear();
                isScanning = false;
            }).catch(err => {
                console.error('Error stopping QR scanner:', err);
            });
        }
    }
    
    /**
     * Handle successful QR code scan
     */
    function onQRCodeSuccess(decodedText, decodedResult) {
        console.log('QR Code detected:', decodedText);
        
        // Close scanner
        closeQRScanner();
        
        // Extract certificate ID from URL
        const urlParams = new URLSearchParams(decodedText.split('?')[1]);
        const certId = urlParams.get('cert_id');
        
        if (certId) {
            // Set certificate ID and trigger verification
            $('#bricks-cert-certificate-id').val(certId);
            $('#bricks-cert-verification-type').val('id').trigger('change');
            
            // Auto-submit form
            setTimeout(() => {
                handleFormSubmission();
            }, 500);
        } else {
            displayError('Invalid QR code format. Please scan a valid certificate QR code.');
        }
    }
    
    /**
     * Handle QR code scan error
     */
    function onQRCodeError(error) {
        // Only log errors, don't show them to user unless critical
        if (error.includes('No QR code found')) {
            // This is normal, don't show error
            return;
        }
        
        console.error('QR Scan error:', error);
    }
    
    /**
     * Initialize form validation
     */
    function initFormValidation() {
        // Real-time validation
        $('#bricks-cert-certificate-id, #bricks-cert-holder-name').on('blur', function() {
            validateField($(this));
        });
        
        // Clear validation on input
        $('#bricks-cert-certificate-id, #bricks-cert-holder-name').on('input', function() {
            clearFieldValidation($(this));
        });
    }
    
    /**
     * Validate individual field
     */
    function validateField($field) {
        const value = $field.val().trim();
        const fieldName = $field.attr('name');
        const verificationType = $('#bricks-cert-verification-type').val();
        
        let isValid = true;
        let errorMessage = '';
        
        // Check if field is required based on verification type
        if (verificationType === fieldName || verificationType === 'both') {
            if (!value) {
                isValid = false;
                errorMessage = `${getFieldLabel(fieldName)} is required`;
            }
        }
        
        if (!isValid) {
            showFieldError($field, errorMessage);
        } else {
            clearFieldValidation($field);
        }
        
        return isValid;
    }
    
    /**
     * Show field validation error
     */
    function showFieldError($field, message) {
        $field.addClass('error');
        
        let $errorMsg = $field.siblings('.field-error');
        if ($errorMsg.length === 0) {
            $errorMsg = $('<div class="field-error"></div>');
            $field.after($errorMsg);
        }
        
        $errorMsg.text(message).show();
    }
    
    /**
     * Clear field validation
     */
    function clearFieldValidation($field) {
        $field.removeClass('error');
        $field.siblings('.field-error').hide();
    }
    
    /**
     * Get field label
     */
    function getFieldLabel(fieldName) {
        const labels = {
            'certificate_id': 'Certificate ID',
            'holder_name': 'Holder Name'
        };
        return labels[fieldName] || fieldName;
    }
    
    /**
     * Escape HTML
     */
    function escapeHtml(text) {
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    /**
     * Format date
     */
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            year: 'numeric',
            month: 'long',
            day: 'numeric'
        });
    }
    
    /**
     * Check if certificate is expired
     */
    function isExpired(expirationDate) {
        if (!expirationDate) return false;
        const expiration = new Date(expirationDate);
        const now = new Date();
        return expiration < now;
    }
    
    // Initialize widget verification functions
    window.initWidgetVerification = function(widgetId, options) {
        const form = $(`.bricks-widget-verification-form[data-widget-id="${widgetId}"] form`);
        const resultsContainer = $(`.bricks-widget-results[data-widget-id="${widgetId}"]`);
        const errorContainer = $(`.bricks-widget-error[data-widget-id="${widgetId}"]`);
        
        form.on('submit', function(e) {
            e.preventDefault();
            handleWidgetSubmission(widgetId, options);
        });
        
        // QR scanner for widgets
        if (options.showQrScanner) {
            $(`.bricks-widget-qr-button[data-widget-id="${widgetId}"]`).on('click', function() {
                openWidgetQRScanner(widgetId);
            });
        }
    };
    
    function handleWidgetSubmission(widgetId, options) {
        const form = $(`.bricks-widget-verification-form[data-widget-id="${widgetId}"] form`);
        const submitButton = form.find('button[type="submit"]');
        
        // Get form data
        const formData = {
            certificate_id: form.find('input[name="certificate_id"]').val().trim(),
            holder_name: form.find('input[name="holder_name"]').val().trim(),
            verification_type: form.find('input[name="verification_type"]').val(),
            action: 'verify_certificate',
            nonce: bricksCertAjax.nonce
        };
        
        // Show loading state
        setWidgetLoadingState(widgetId, true);
        
        // Make AJAX request
        $.ajax({
            url: bricksCertAjax.ajax_url,
            type: 'POST',
            data: formData,
            success: function(response) {
                if (response.success) {
                    if (options.showResults) {
                        displayWidgetResult(widgetId, response.data);
                    } else if (options.redirectUrl) {
                        window.location.href = options.redirectUrl + '?cert_id=' + encodeURIComponent(formData.certificate_id);
                    } else {
                        window.open(response.data.verification_url, '_blank');
                    }
                } else {
                    displayWidgetError(widgetId, response.data || bricksCertAjax.strings.error);
                }
            },
            error: function() {
                displayWidgetError(widgetId, bricksCertAjax.strings.error);
            },
            complete: function() {
                setWidgetLoadingState(widgetId, false);
            }
        });
    }
    
    function setWidgetLoadingState(widgetId, loading) {
        const submitButton = $(`.bricks-widget-verification-form[data-widget-id="${widgetId}"] button[type="submit"]`);
        const buttonText = submitButton.find('.button-text');
        const loadingSpinner = submitButton.find('.loading-spinner');
        
        if (loading) {
            buttonText.text(bricksCertAjax.strings.loading);
            loadingSpinner.show();
            submitButton.prop('disabled', true);
        } else {
            buttonText.text('Verify');
            loadingSpinner.hide();
            submitButton.prop('disabled', false);
        }
    }
    
    function displayWidgetResult(widgetId, certificate) {
        const resultsContainer = $(`.bricks-widget-results[data-widget-id="${widgetId}"]`);
        const errorContainer = $(`.bricks-widget-error[data-widget-id="${widgetId}"]`);
        
        errorContainer.hide();
        
        const resultHtml = `
            <div class="widget-success">
                <div class="success-icon">✓</div>
                <h4>${escapeHtml(certificate.holder_name)}</h4>
                <p><strong>Course:</strong> ${escapeHtml(certificate.course_name)}</p>
                <p><strong>Date:</strong> ${formatDate(certificate.issue_date)}</p>
                <p><strong>Status:</strong> <span class="status-valid">Valid</span></p>
                <a href="${certificate.verification_url}" target="_blank" class="view-full-certificate">
                    View Full Certificate
                </a>
            </div>
        `;
        
        resultsContainer.html(resultHtml).show();
    }
    
    function displayWidgetError(widgetId, message) {
        const resultsContainer = $(`.bricks-widget-results[data-widget-id="${widgetId}"]`);
        const errorContainer = $(`.bricks-widget-error[data-widget-id="${widgetId}"]`);
        
        resultsContainer.hide();
        
        const errorHtml = `
            <div class="widget-error">
                <div class="error-icon">✗</div>
                <p>${escapeHtml(message)}</p>
            </div>
        `;
        
        errorContainer.html(errorHtml).show();
    }
    
    function openWidgetQRScanner(widgetId) {
        const modal = $(`.bricks-widget-qr-modal[data-widget-id="${widgetId}"]`);
        modal.show();
        
        // Initialize scanner
        if (typeof Html5Qrcode !== 'undefined') {
            const scanner = new Html5Qrcode(`bricks-widget-qr-reader-${widgetId}`);
            
            const config = {
                fps: 10,
                qrbox: { width: 200, height: 200 }
            };
            
            scanner.start(
                { facingMode: "environment" },
                config,
                function(decodedText) {
                    // Extract certificate ID from URL
                    const urlParams = new URLSearchParams(decodedText.split('?')[1]);
                    const certId = urlParams.get('cert_id');
                    
                    if (certId) {
                        $(`.bricks-widget-verification-form[data-widget-id="${widgetId}"] input[name="certificate_id"]`).val(certId);
                        modal.hide();
                        scanner.stop();
                    }
                },
                function(error) {
                    // Handle scan errors silently
                }
            );
            
            // Close modal
            modal.find('.bricks-widget-modal-close').on('click', function() {
                modal.hide();
                scanner.stop();
            });
        }
    }
    
})(jQuery);
