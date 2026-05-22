<?php
/**
 * Logo Proxy Script
 * Serves logo with proper cache headers
 * This ensures caching works even if .htaccess doesn't
 */

// Prevent direct access outside of image requests
if (php_sapi_name() !== 'cli') {
    // Set proper cache headers BEFORE any output
    header('Cache-Control: public, max-age=31536000, immutable');
    header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT');
    header('Pragma: public');
    
    // Get logo path from database or default
    require_once __DIR__ . '/config/config.php';
    
    $logo_path = get_setting('logo_url', 'assets/images/logo.png');
    
    if (empty($logo_path)) {
        $logo_path = 'assets/images/logo.png';
    }
    
    // Clean the path
    $logo_path = ltrim($logo_path, '/');
    
    // Try to find the file
    $possible_paths = [
        __DIR__ . '/' . $logo_path,
        $_SERVER['DOCUMENT_ROOT'] . '/' . $logo_path,
        dirname(__DIR__) . '/' . $logo_path,
    ];
    
    $file_path = null;
    foreach ($possible_paths as $path) {
        if (file_exists($path) && is_file($path)) {
            $file_path = $path;
            break;
        }
    }
    
    // Extract subdirectory from SITE_URL if needed
    if (!$file_path) {
        $site_url = get_setting('site_url', SITE_URL);
        $url_parts = parse_url($site_url);
        $path_prefix = isset($url_parts['path']) ? trim($url_parts['path'], '/') : '';
        
        if ($path_prefix) {
            $test_path = $_SERVER['DOCUMENT_ROOT'] . '/' . $path_prefix . '/' . $logo_path;
            if (file_exists($test_path) && is_file($test_path)) {
                $file_path = $test_path;
            }
        }
    }
    
    if (!$file_path || !file_exists($file_path)) {
        http_response_code(404);
        die('Logo not found');
    }
    
    // Get file info
    $mime_type = mime_content_type($file_path);
    $file_size = filesize($file_path);
    $last_modified = filemtime($file_path);
    
    // Set content type
    header('Content-Type: ' . $mime_type);
    header('Content-Length: ' . $file_size);
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $last_modified) . ' GMT');
    
    // Handle If-Modified-Since (for 304 responses)
    if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE'])) {
        $if_modified_since = strtotime($_SERVER['HTTP_IF_MODIFIED_SINCE']);
        if ($if_modified_since >= $last_modified) {
            http_response_code(304);
            exit;
        }
    }
    
    // Output the file
    readfile($file_path);
    exit;
}

