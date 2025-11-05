<?php
/**
 * Certificate Verification Error Template
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

$error_message = isset($message) ? $message : __('Certificate not found or invalid', 'bricks-certificate-verify');
?>

<div class="bricks-cert-error-page">
    <div class="bricks-cert-error-header">
        <div class="bricks-cert-error-icon">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="12" cy="12" r="10" stroke="#e74c3c" stroke-width="2"/>
                <line x1="15" y1="9" x2="9" y2="15" stroke="#e74c3c" stroke-width="2" stroke-linecap="round"/>
                <line x1="9" y1="9" x2="15" y2="15" stroke="#e74c3c" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </div>
        <h1 class="bricks-cert-error-title"><?php echo esc_html($error_title); ?></h1>
        <p class="bricks-cert-error-message"><?php echo esc_html($error_message); ?></p>
    </div>
    
    <div class="bricks-cert-error-suggestions">
        <h3><?php _e('What you can do:', 'bricks-certificate-verify'); ?></h3>
        <ul>
            <li><?php _e('Double-check the certificate ID and holder name for typos', 'bricks-certificate-verify'); ?></li>
            <li><?php _e('Make sure you\'re using the correct verification method', 'bricks-certificate-verify'); ?></li>
            <li><?php _e('Try scanning the QR code again if you used the scanner', 'bricks-certificate-verify'); ?></li>
            <li><?php _e('Contact the certificate issuer if you believe this is an error', 'bricks-certificate-verify'); ?></li>
        </ul>
    </div>
    
    <div class="bricks-cert-error-actions">
        <a href="<?php echo home_url('/certificate-verify/'); ?>" class="bricks-cert-retry-button">
            <?php _e('Try Again', 'bricks-certificate-verify'); ?>
        </a>
    </div>
</div>

<style>
.bricks-cert-error-page {
    max-width: 600px;
    margin: 0 auto;
    padding: 20px;
    text-align: center;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
}

.bricks-cert-error-header {
    margin-bottom: 40px;
}

.bricks-cert-error-icon {
    margin-bottom: 20px;
}

.bricks-cert-error-title {
    color: #e74c3c;
    font-size: 2.5em;
    margin: 0 0 10px 0;
    font-weight: 600;
}

.bricks-cert-error-message {
    color: #7f8c8d;
    font-size: 1.2em;
    margin: 0;
    line-height: 1.5;
}

.bricks-cert-error-suggestions {
    background: #f8f9fa;
    padding: 30px;
    border-radius: 12px;
    margin: 30px 0;
    text-align: left;
}

.bricks-cert-error-suggestions h3 {
    margin-top: 0;
    color: #2c3e50;
    font-size: 1.3em;
    text-align: center;
    margin-bottom: 20px;
}

.bricks-cert-error-suggestions ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.bricks-cert-error-suggestions li {
    padding: 10px 0;
    border-bottom: 1px solid #e1e8ed;
    position: relative;
    padding-left: 30px;
    color: #2c3e50;
    line-height: 1.5;
}

.bricks-cert-error-suggestions li:last-child {
    border-bottom: none;
}

.bricks-cert-error-suggestions li:before {
    content: "•";
    color: #3498db;
    font-weight: bold;
    position: absolute;
    left: 0;
    font-size: 1.2em;
}

.bricks-cert-error-actions {
    margin-top: 30px;
}

.bricks-cert-retry-button {
    background: linear-gradient(135deg, #3498db, #2980b9);
    color: white;
    text-decoration: none;
    padding: 14px 30px;
    border-radius: 8px;
    font-size: 16px;
    font-weight: 600;
    display: inline-block;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
}

.bricks-cert-retry-button:hover {
    background: linear-gradient(135deg, #2980b9, #21618c);
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
    color: white;
    text-decoration: none;
}

/* Responsive Design */
@media (max-width: 768px) {
    .bricks-cert-error-page {
        padding: 15px;
    }
    
    .bricks-cert-error-title {
        font-size: 2em;
    }
    
    .bricks-cert-error-suggestions {
        padding: 20px;
    }
    
    .bricks-cert-error-suggestions li {
        padding-left: 25px;
    }
}
</style>
