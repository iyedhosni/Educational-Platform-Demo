<?php
/**
 * PWA Icons Generator
 * This script generates all required icon sizes from a single source image
 * 
 * Usage:
 * 1. Place your source icon (512x512 or larger) in assets/images/ as "source-icon.png"
 * 2. Run this script: php generate-pwa-icons.php
 * 3. Or access via web: http://yoursite.com/generate-pwa-icons.php
 * 4. Icons will be generated in assets/images/
 */

// Detect if running from command line or web
$is_cli = (php_sapi_name() === 'cli');

// For web access, require admin login
if (!$is_cli) {
    require_once 'config/config.php';
    require_login('admin');
    
    // Set content type for web
    header('Content-Type: text/plain; charset=utf-8');
}

// Check if GD library is available
if (!extension_loaded('gd')) {
    $error = "❌ Error: GD library is not installed. Please install php-gd extension.\n";
    if ($is_cli) {
        die($error);
    } else {
        http_response_code(500);
        die($error);
    }
}

// Load platform settings (if not already loaded from web access)
if ($is_cli) {
    require_once 'config/config.php';
    require_once 'includes/functions.php';
}

// Configuration
$outputDir = 'assets/images/';

// Icon sizes to generate
$sizes = [72, 96, 128, 144, 152, 192, 384, 512];

// Try to get platform icon from settings
$platform_icon_url = get_setting('platform_icon_url', '');
$logo_url = get_setting('logo_url', '');

// Determine source image
if (!empty($platform_icon_url) && file_exists($platform_icon_url)) {
    $sourceImage = $platform_icon_url;
    echo "📌 Using platform icon from settings: $sourceImage\n\n";
} elseif (!empty($logo_url) && file_exists($logo_url)) {
    $sourceImage = $logo_url;
    echo "📌 Using platform logo from settings: $sourceImage\n\n";
} elseif (file_exists('assets/images/source-icon.png')) {
    $sourceImage = 'assets/images/source-icon.png';
    echo "📌 Using source-icon.png\n\n";
} else {
    die("❌ Error: No source image found!\n\n" .
        "Options:\n" .
        "1. Set platform icon in Admin → Settings\n" .
        "2. Place your icon at: assets/images/source-icon.png\n" .
        "3. Icon should be 512x512 or larger\n");
}

// Create output directory if it doesn't exist
if (!is_dir($outputDir)) {
    mkdir($outputDir, 0755, true);
}

echo "🎨 PWA Icons Generator\n";
echo "=====================\n\n";

// Load source image
$imageInfo = getimagesize($sourceImage);
$sourceWidth = $imageInfo[0];
$sourceHeight = $imageInfo[1];
$mimeType = $imageInfo['mime'];

echo "📷 Source image: {$sourceWidth}x{$sourceHeight}\n";
echo "📁 Output directory: $outputDir\n\n";

// Create image resource based on mime type
switch ($mimeType) {
    case 'image/jpeg':
        $source = imagecreatefromjpeg($sourceImage);
        break;
    case 'image/png':
        $source = imagecreatefrompng($sourceImage);
        break;
    case 'image/gif':
        $source = imagecreatefromgif($sourceImage);
        break;
    default:
        die("❌ Error: Unsupported image format. Please use PNG, JPEG, or GIF.\n");
}

// Generate icons for each size
foreach ($sizes as $size) {
    $outputFile = $outputDir . "icon-{$size}x{$size}.png";
    
    // Create new image
    $resized = imagecreatetruecolor($size, $size);
    
    // Enable alpha blending for transparency
    imagealphablending($resized, false);
    imagesavealpha($resized, true);
    
    // Create transparent background
    $transparent = imagecolorallocatealpha($resized, 0, 0, 0, 127);
    imagefill($resized, 0, 0, $transparent);
    
    // Enable alpha blending for resampling
    imagealphablending($resized, true);
    
    // Resample image
    imagecopyresampled(
        $resized,
        $source,
        0, 0,
        0, 0,
        $size, $size,
        $sourceWidth, $sourceHeight
    );
    
    // Save PNG
    if (imagepng($resized, $outputFile, 9)) {
        echo "✅ Generated: icon-{$size}x{$size}.png\n";
    } else {
        echo "❌ Failed: icon-{$size}x{$size}.png\n";
    }
    
    // Free memory
    imagedestroy($resized);
}

// Clean up
imagedestroy($source);

echo "\n✨ Done! All icons have been generated.\n";
echo "📍 Icons location: $outputDir\n\n";

echo "📝 Next steps:\n";
echo "1. Review the generated icons\n";
echo "2. Test PWA installation on your device\n";
echo "3. Visit your site and look for the 'Install' button in Chrome/Edge\n";
echo "4. On mobile, tap 'Add to Home Screen' from browser menu\n";

