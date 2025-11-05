<?php
/**
 * Simple QR Code Library (Placeholder)
 * This is a basic implementation for demonstration purposes.
 * In production, use a proper QR code library like phpqrcode or endroid/qr-code
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

class SimpleQRCode {
    
    /**
     * Generate QR code data (placeholder)
     */
    public static function generate($data, $size = 200) {
        // This is a placeholder implementation
        // In production, replace with actual QR code generation
        
        $image = imagecreate($size, $size);
        
        // Create colors
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        
        // Fill background
        imagefill($image, 0, 0, $white);
        
        // Draw simple pattern
        self::draw_pattern($image, $black, $size);
        
        // Add data text (truncated)
        $text = substr($data, 0, 30) . '...';
        imagestring($image, 2, 10, $size - 20, 'QR', $black);
        imagestring($image, 1, 10, $size - 35, $text, $black);
        
        // Output to buffer
        ob_start();
        imagepng($image);
        $image_data = ob_get_contents();
        ob_end_clean();
        
        imagedestroy($image);
        
        return base64_encode($image_data);
    }
    
    /**
     * Draw simple QR-like pattern
     */
    private static function draw_pattern($image, $color, $size) {
        $square_size = 20;
        
        // Corner squares
        imagefilledrectangle($image, 10, 10, 10 + $square_size, 10 + $square_size, $color);
        imagefilledrectangle($image, 12, 12, 8 + $square_size, 8 + $square_size, $color);
        
        imagefilledrectangle($image, $size - 30, 10, $size - 10, 10 + $square_size, $color);
        imagefilledrectangle($image, $size - 28, 12, $size - 12, 8 + $square_size, $color);
        
        imagefilledrectangle($image, 10, $size - 30, 10 + $square_size, $size - 10, $color);
        imagefilledrectangle($image, 12, $size - 28, 8 + $square_size, $size - 12, $color);
        
        // Random dots
        for ($i = 0; $i < 50; $i++) {
            $x = rand(40, $size - 40);
            $y = rand(40, $size - 40);
            imagefilledrectangle($image, $x, $y, $x + 2, $y + 2, $color);
        }
    }
}
