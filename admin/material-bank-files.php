<?php
require_once '../config/config.php';
require_login('admin');

$user_id = $_SESSION['user_id'];

$page_title = 'Material Files';
$additional_css = [];

$error_message = '';
$success_message = '';

// Get material_id from URL
$material_id = isset($_GET['material_id']) ? (int)$_GET['material_id'] : 0;

// Get material info
$material = null;
if ($material_id > 0) {
    try {
        $material = $db->fetchOne("SELECT m.*, l.name as level_name 
                                   FROM material_bank_materials m 
                                   JOIN levels l ON m.level_id = l.id 
                                   WHERE m.id = ?", [$material_id]);
    } catch (Exception $e) {
        $error_message = 'Material not found.';
    }
}

if (!$material) {
    header('Location: material-bank.php');
    exit();
}

if (isset($_GET['message'])) {
    switch ($_GET['message']) {
        case 'file_created':
            $success_message = 'File created successfully!';
            break;
        case 'file_updated':
            $success_message = 'File updated successfully!';
            break;
        case 'file_deleted':
            $success_message = 'File deleted successfully.';
            break;
        case 'bulk_created':
            $created = max(0, (int)($_GET['created'] ?? 0));
            $skipped = max(0, (int)($_GET['skipped'] ?? 0));
            $success_message = "Bulk import completed: {$created} file(s) added";
            if ($skipped > 0) {
                $success_message .= ", {$skipped} skipped (already existed).";
            }
            break;
    }
}

// Function to extract Google Drive file ID from URL
function extract_google_drive_file_id($url) {
    if (preg_match('/\/d\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
        return $matches[1];
    }
    return null;
}

// Function to extract Google Drive folder ID from URL
function extract_google_drive_folder_id($url) {
    if (preg_match('/\/folders\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
        return $matches[1];
    }
    if (preg_match('/[?&]id=([a-zA-Z0-9_-]+)/', $url, $matches)) {
        return $matches[1];
    }
    return null;
}

// Function to get file metadata from Google Drive URL
function get_google_drive_file_info($url) {
    $file_id = extract_google_drive_file_id($url);
    if (!$file_id) {
        return ['size' => null, 'type' => null, 'name' => null];
    }
    
    $info = ['size' => null, 'type' => null, 'name' => null];
    
    // Method 1: Try to get info from the view page HTML (most reliable for Google Drive)
    $view_url = "https://drive.google.com/file/d/{$file_id}/view";
    $ch = curl_init($view_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8',
        'Accept-Language: en-US,en;q=0.9',
        'Accept-Encoding: gzip, deflate, br',
        'Connection: keep-alive',
        'Upgrade-Insecure-Requests: 1',
    ]);
    curl_setopt($ch, CURLOPT_ENCODING, ''); // Automatically handle gzip/deflate
    
    $html = curl_exec($ch);
    $curl_error = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    // If curl failed, log the error but continue
    if ($curl_error) {
        error_log("Google Drive file info fetch error: " . $curl_error);
    }
    
    if ($html && $http_code == 200 && strlen($html) > 100) {
        // Extract file name from title
        if (preg_match('/<title>([^<]+)<\/title>/i', $html, $title_matches)) {
            $title = trim($title_matches[1]);
            // Remove " - Google Drive" or similar suffixes
            $title = preg_replace('/\s*-\s*Google\s+Drive.*$/i', '', $title);
            if (!empty($title) && $title !== 'Google Drive' && $title !== 'Untitled') {
                $info['name'] = $title;
                
                // Extract extension from title if present
                if (preg_match('/\.([a-z0-9]+)$/i', $title, $ext_matches)) {
                    $info['type'] = strtolower($ext_matches[1]);
                }
            }
        }
        
        // Try to extract file size from HTML - Google Drive embeds this in various formats
        // Strategy: Look for embedded JSON data first, then fall back to text patterns
        
        // Pattern 1: Look for sizeBytes in JSON data (most common format in Google Drive HTML)
        // Try with different quote styles and whitespace variations
        if (preg_match('/["\']sizeBytes["\']\s*:\s*["\']?(\d+)["\']?/i', $html, $size_matches)) {
            $info['size'] = (int)$size_matches[1];
        }
        // Pattern 2: Look for fileSizeBytes
        elseif (preg_match('/["\']fileSizeBytes["\']\s*:\s*["\']?(\d+)["\']?/i', $html, $size_matches)) {
            $info['size'] = (int)$size_matches[1];
        }
        // Pattern 3: Look for sizeBytes without quotes (JSON format)
        elseif (preg_match('/\bsizeBytes\s*[:=]\s*(\d+)/i', $html, $size_matches)) {
            $info['size'] = (int)$size_matches[1];
        }
        // Pattern 4: Look for _DRIVE_fileSizeBytes (Google Drive specific variable)
        elseif (preg_match('/_DRIVE_fileSizeBytes["\']?\s*:\s*["\']?(\d+)["\']?/i', $html, $size_matches)) {
            $info['size'] = (int)$size_matches[1];
        }
        // Pattern 5: Look for window['DRIVE_ivd_data'] or similar structures
        elseif (preg_match('/window\[["\']DRIVE[^"\']*["\']\]\s*=\s*\{[^}]*sizeBytes["\']?\s*:\s*["\']?(\d+)["\']?/is', $html, $size_matches)) {
            $info['size'] = (int)$size_matches[1];
        }
        // Pattern 6: Look for size in JSON with reasonable value (4+ digits to avoid false positives)
        elseif (preg_match('/["\']size["\']\s*:\s*["\']?(\d{4,})["\']?/i', $html, $size_matches)) {
            $size_val = (int)$size_matches[1];
            // Only use if it's a reasonable file size (between 1KB and 100GB)
            if ($size_val >= 1024 && $size_val <= 107374182400) {
                $info['size'] = $size_val;
            }
        }
        // Pattern 7: Look for human-readable size with context (e.g., "File size: 2.5 MB")
        elseif (preg_match('/(?:File\s+size|Size|File\s+Size|file\s+size)\s*:?\s*([\d,]+\.?\d*)\s*(KB|MB|GB|TB|Bytes?)/i', $html, $size_matches)) {
            $size_val = (float)str_replace(',', '', $size_matches[1]);
            $unit = strtoupper(trim($size_matches[2]));
            
            if (stripos($unit, 'KB') !== false || $unit === 'K') {
                $info['size'] = (int)($size_val * 1024);
            } elseif (stripos($unit, 'MB') !== false || $unit === 'M') {
                $info['size'] = (int)($size_val * 1024 * 1024);
            } elseif (stripos($unit, 'GB') !== false || $unit === 'G') {
                $info['size'] = (int)($size_val * 1024 * 1024 * 1024);
            } elseif (stripos($unit, 'TB') !== false || $unit === 'T') {
                $info['size'] = (int)($size_val * 1024 * 1024 * 1024 * 1024);
            } elseif (stripos($unit, 'BYTE') !== false || $unit === 'B') {
                $info['size'] = (int)$size_val;
            }
        }
        // Pattern 8: Try to parse JSON-LD structured data
        elseif (preg_match('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/is', $html, $json_ld_matches)) {
            $json_data = json_decode($json_ld_matches[1], true);
            if ($json_data && isset($json_data['contentSize'])) {
                $info['size'] = (int)$json_data['contentSize'];
            }
        }
        // Pattern 9: Look for size in var declarations (JavaScript variables)
        elseif (preg_match('/var\s+\w*size\w*\s*=\s*["\']?(\d{4,})["\']?/i', $html, $size_matches)) {
            $size_val = (int)$size_matches[1];
            if ($size_val >= 1024 && $size_val <= 107374182400) {
                $info['size'] = $size_val;
            }
        }
        // Pattern 10: Last resort - look for any reasonable number with KB/MB/GB/TB in visible text
        elseif (preg_match('/([\d,]{2,}\.?\d*)\s*(KB|MB|GB|TB)\b/i', $html, $size_matches)) {
            $size_val = (float)str_replace(',', '', $size_matches[1]);
            $unit = strtoupper(trim($size_matches[2]));
            
            // Only use if size is reasonable (between 1 KB and 10 GB)
            $calculated_size = 0;
            $is_reasonable = false;
            
            if (stripos($unit, 'KB') !== false && $size_val >= 1 && $size_val <= 10485760) {
                $calculated_size = (int)($size_val * 1024);
                $is_reasonable = true;
            } elseif (stripos($unit, 'MB') !== false && $size_val >= 0.1 && $size_val <= 10240) {
                $calculated_size = (int)($size_val * 1024 * 1024);
                $is_reasonable = true;
            } elseif (stripos($unit, 'GB') !== false && $size_val >= 0.001 && $size_val <= 10) {
                $calculated_size = (int)($size_val * 1024 * 1024 * 1024);
                $is_reasonable = true;
            }
            
            if ($is_reasonable && $calculated_size > 0) {
                $info['size'] = $calculated_size;
            }
        }
        
        // Try to extract MIME type from HTML
        if (!$info['type']) {
            // Pattern 1: Look for mimeType in JSON data
            if (preg_match('/"mimeType"\s*:\s*["\']([^"\']+)["\']/i', $html, $mime_matches)) {
                $mime_type = trim($mime_matches[1]);
                
                // Map MIME types to extensions
                $mime_to_ext = [
                    'application/pdf' => 'pdf',
                    'application/msword' => 'doc',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
                    'application/vnd.ms-excel' => 'xls',
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
                    'application/vnd.ms-powerpoint' => 'ppt',
                    'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
                    'application/vnd.google-apps.document' => 'gdoc',
                    'application/vnd.google-apps.spreadsheet' => 'gsheet',
                    'application/vnd.google-apps.presentation' => 'gslides',
                    'text/plain' => 'txt',
                    'text/html' => 'html',
                    'text/csv' => 'csv',
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/gif' => 'gif',
                    'image/webp' => 'webp',
                    'video/mp4' => 'mp4',
                    'video/mpeg' => 'mpg',
                    'audio/mpeg' => 'mp3',
                    'audio/mp3' => 'mp3',
                    'application/zip' => 'zip',
                    'application/x-rar-compressed' => 'rar',
                ];
                
                if (isset($mime_to_ext[$mime_type])) {
                    $info['type'] = $mime_to_ext[$mime_type];
                } elseif (preg_match('/(\w+)\/(\w+)/', $mime_type, $type_matches)) {
                    // Fallback: use second part of MIME type
                    $info['type'] = strtolower($type_matches[2]);
                }
            }
        }
    }
    
    // Method 2: Try to get actual file size by making a HEAD request to download URL
    // Note: Google Drive often requires confirmation for large files, so this may not always work
    if (!$info['size']) {
        $download_url = "https://drive.google.com/uc?export=download&id={$file_id}";
        
        $ch = curl_init($download_url);
        curl_setopt($ch, CURLOPT_NOBODY, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, true);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 10);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Accept: */*',
            'Accept-Language: en-US,en;q=0.9',
            'Connection: keep-alive',
        ]);
        
        $response = @curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $header_size = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $final_url = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        
        if ($response && $header_size > 0) {
            $headers = substr($response, 0, $header_size);
            
            // Extract Content-Length from headers
            // Check all header lines (sometimes appears multiple times due to redirects)
            if (preg_match_all('/Content-Length:\s*(\d+)/i', $headers, $all_matches)) {
                // Get the largest size value (usually the final redirect)
                $sizes = array_map('intval', $all_matches[1]);
                $size = max($sizes);
                
                // Only use if it's a reasonable file size (larger than 1KB, smaller than 100GB)
                // Small sizes (< 1KB) are usually confirmation/warning pages, not the actual file
                if ($size >= 1024 && $size <= 107374182400) {
                    $info['size'] = $size;
                }
            }
            
            // Extract Content-Type from headers (only if we don't have type yet)
            if (!$info['type']) {
                // Get the last Content-Type (from final redirect)
                if (preg_match_all('/Content-Type:\s*([^\r\n]+)/i', $headers, $type_matches)) {
                    $content_type = trim(end($type_matches[1]));
                    $content_type = preg_replace('/;.*$/', '', $content_type); // Remove charset, etc.
                    
                    // Skip HTML content types (usually confirmation pages)
                    if (stripos($content_type, 'text/html') === false) {
                        $mime_to_ext = [
                            'application/pdf' => 'pdf',
                            'application/msword' => 'doc',
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
                            'application/vnd.ms-excel' => 'xls',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
                            'application/vnd.ms-powerpoint' => 'ppt',
                            'application/vnd.openxmlformats-officedocument.presentationml.presentation' => 'pptx',
                            'text/plain' => 'txt',
                            'text/html' => 'html',
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/gif' => 'gif',
                            'video/mp4' => 'mp4',
                            'audio/mpeg' => 'mp3',
                        ];
                        
                        if (isset($mime_to_ext[$content_type])) {
                            $info['type'] = $mime_to_ext[$content_type];
                        }
                    }
                }
            }
        }
        
        curl_close($ch);
        
        // Method 2b: Try to get file size using Range request (more reliable for some files)
        if (!$info['size']) {
            $range_url = "https://drive.google.com/uc?export=download&id={$file_id}";
            
            $ch_range = curl_init($range_url);
            curl_setopt($ch_range, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch_range, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch_range, CURLOPT_HEADER, true);
            curl_setopt($ch_range, CURLOPT_NOBODY, false);
            curl_setopt($ch_range, CURLOPT_RANGE, '0-0'); // Request only first byte
            curl_setopt($ch_range, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
            curl_setopt($ch_range, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch_range, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch_range, CURLOPT_MAXREDIRS, 10);
            
            $response_range = @curl_exec($ch_range);
            if ($response_range) {
                $header_size_range = curl_getinfo($ch_range, CURLINFO_HEADER_SIZE);
                if ($header_size_range > 0) {
                    $headers_range = substr($response_range, 0, $header_size_range);
                    
                    // Check for Content-Range header (e.g., "bytes 0-0/1234567")
                    if (preg_match('/Content-Range:\s*bytes\s*\d+-\d+\/(\d+)/i', $headers_range, $range_matches)) {
                        $size = (int)$range_matches[1];
                        if ($size >= 1024 && $size <= 107374182400) {
                            $info['size'] = $size;
                        }
                    }
                    // Also check Content-Length
                    elseif (preg_match('/Content-Length:\s*(\d+)/i', $headers_range, $length_matches)) {
                        $size = (int)$length_matches[1];
                        if ($size >= 1024 && $size <= 107374182400) {
                            $info['size'] = $size;
                        }
                    }
                }
            }
            curl_close($ch_range);
        }
    }
    
    // Method 3: If still no size, try to extract from sharing URL format
    // Some Google Drive files have metadata in the sharing preview URL
    if (!$info['size']) {
        $share_url = "https://drive.google.com/file/d/{$file_id}/preview";
        $ch_share = curl_init($share_url);
        curl_setopt($ch_share, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch_share, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch_share, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
        curl_setopt($ch_share, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch_share, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch_share, CURLOPT_HTTPHEADER, [
            'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
        ]);
        
        $html_share = @curl_exec($ch_share);
        curl_close($ch_share);
        
        if ($html_share && strlen($html_share) > 100) {
            // Try to find sizeBytes in the preview page
            if (preg_match('/["\']sizeBytes["\']\s*:\s*["\']?(\d+)["\']?/i', $html_share, $share_size_matches)) {
                $info['size'] = (int)$share_size_matches[1];
            }
        }
    }
    
    // Extract file extension from URL if type is still unknown
    if (!$info['type'] && preg_match('/\.([a-z0-9]+)(?:\?|$)/i', $url, $ext_matches)) {
        $info['type'] = strtolower($ext_matches[1]);
    }
    
    return $info;
}

/**
 * Fetch list of files from a Google Drive folder URL.
 *
 * @param string $folder_url
 * @param int $max_files
 * @return array<int,array<string,mixed>>
 * @throws Exception
 */
function get_google_drive_folder_files($folder_url, $max_files = 100) {
    $folder_id = extract_google_drive_folder_id($folder_url);
    if (!$folder_id) {
        throw new Exception('Invalid Google Drive folder URL.');
    }
    
    $list_url = "https://drive.google.com/embeddedfolderview?id={$folder_id}#list";
    $ch = curl_init($list_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36');
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_ENCODING, '');
    
    $html = curl_exec($ch);
    $curl_error = curl_error($ch);
    curl_close($ch);
    
    if ($curl_error) {
        throw new Exception('Failed to fetch folder contents: ' . $curl_error);
    }
    
    if (!$html || strlen($html) < 50) {
        throw new Exception('Folder content appears empty or inaccessible.');
    }
    
    $files = [];
    $matches = [];
    
    if (preg_match_all('/class="flip-entry[^"]*"[^>]*data-target="resource"[^>]*data-id="([^"]+)"[^>]*data-is-dir="(true|false)"/i', $html, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $match) {
            $file_id = $match[1];
            $is_dir = strtolower($match[2]) === 'true';
            
            if ($is_dir) {
                continue;
            }
            
            if (isset($files[$file_id])) {
                continue;
            }
            
            $file_url = "https://drive.google.com/file/d/{$file_id}/view?usp=drive_link";
            $file_info = get_google_drive_file_info($file_url);
            
            $file_name = $file_info['name'] ?: ('File_' . $file_id);
            $file_size = $file_info['size'] ?? null;
            $file_type = $file_info['type'] ?? null;
            
            if (!$file_type && preg_match('/\.([a-z0-9]+)$/i', $file_name, $ext_matches)) {
                $file_type = strtolower($ext_matches[1]);
            }
            
            $files[$file_id] = [
                'id' => $file_id,
                'name' => $file_name,
                'url' => $file_url,
                'size' => $file_size,
                'type' => $file_type,
            ];
            
            if (count($files) >= $max_files) {
                break;
            }
        }
    }
    
    // Fallback: try to capture file IDs from direct links if no entries discovered
    if (empty($files) && preg_match_all('/https:\/\/drive\.google\.com\/file\/d\/([a-zA-Z0-9_-]+)\//i', $html, $linkMatches)) {
        foreach ($linkMatches[1] as $file_id) {
            if (isset($files[$file_id])) {
                continue;
            }
            
            $file_url = "https://drive.google.com/file/d/{$file_id}/view?usp=drive_link";
            $file_info = get_google_drive_file_info($file_url);
            
            $file_name = $file_info['name'] ?: ('File_' . $file_id);
            $file_size = $file_info['size'] ?? null;
            $file_type = $file_info['type'] ?? null;
            
            if (!$file_type && preg_match('/\.([a-z0-9]+)$/i', $file_name, $ext_matches)) {
                $file_type = strtolower($ext_matches[1]);
            }
            
            $files[$file_id] = [
                'id' => $file_id,
                'name' => $file_name,
                'url' => $file_url,
                'size' => $file_size,
                'type' => $file_type,
            ];
            
            if (count($files) >= $max_files) {
                break;
            }
        }
    }
    
    if (empty($files)) {
        throw new Exception('No files found in the provided folder.');
    }
    
    return array_values($files);
}

// Function to format file size
function format_file_size($bytes) {
    if ($bytes == null || $bytes == 0) {
        return 'Unknown';
    }
    
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    
    $bytes /= pow(1024, $pow);
    
    return round($bytes, 2) . ' ' . $units[$pow];
}

// Function to convert size string to bytes
function convert_size_to_bytes($size_string) {
    if (empty($size_string)) {
        return null;
    }
    
    $size_string = trim($size_string);
    
    // Try to match pattern like "2.5 MB", "500KB", "1.2 GB", "2.5M", "500 B", "1024", etc.
    // Pattern: number (optional space) unit (K/M/G/T followed by optional B)
    if (preg_match('/^([\d.]+)\s*([KMGT]B?|B)$/i', $size_string, $matches)) {
        $value = (float)$matches[1];
        $unit = strtoupper(trim($matches[2]));
        
        // Handle bytes (B) or no unit - if just a number, assume bytes
        if (empty($unit) || $unit === 'B') {
            return (int)$value;
        }
        
        // Normalize unit - remove B if present
        $unit_normalized = str_replace('B', '', $unit);
        
        switch ($unit_normalized) {
            case 'K':
                return (int)($value * 1024);
            case 'M':
                return (int)($value * 1024 * 1024);
            case 'G':
                return (int)($value * 1024 * 1024 * 1024);
            case 'T':
                return (int)($value * 1024 * 1024 * 1024 * 1024);
            default:
                // If unit doesn't match, assume bytes
                return (int)$value;
        }
    }
    
    // If no match, try to parse as plain number (assume bytes)
    if (is_numeric($size_string)) {
        return (int)(float)$size_string;
    }
    
    return null;
}

// Handle file creation
// Handle AJAX request for fetching file info
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_file_info' && isset($_GET['url'])) {
    header('Content-Type: application/json');
    $url = urldecode($_GET['url']);
    
    try {
        $info = get_google_drive_file_info($url);
        
        // Format file size for display if available
        if ($info['size']) {
            $info['size_formatted'] = format_file_size($info['size']);
        } else {
            $info['size_formatted'] = null;
        }
        
        // Add debug info (can be removed in production)
        if (isset($_GET['debug']) && $_GET['debug'] == '1') {
            $info['debug'] = [
                'url' => $url,
                'file_id' => extract_google_drive_file_id($url),
            ];
        }
        
        echo json_encode($info);
    } catch (Exception $e) {
        echo json_encode([
            'error' => 'Failed to fetch file info: ' . $e->getMessage(), 
            'size' => null, 
            'type' => null, 
            'name' => null
        ]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] === 'get_folder_files' && isset($_GET['folder_url'])) {
    header('Content-Type: application/json');
    $folder_url = urldecode($_GET['folder_url']);
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 50;
    if ($limit <= 0) {
        $limit = 50;
    } elseif ($limit > 200) {
        $limit = 200;
    }
    
    try {
        $files = get_google_drive_folder_files($folder_url, $limit);
        $formatted = [];
        foreach ($files as $file) {
            $formatted[] = [
                'id' => $file['id'],
                'name' => $file['name'],
                'url' => $file['url'],
                'size_bytes' => $file['size'],
                'size_formatted' => $file['size'] ? format_file_size($file['size']) : null,
                'type' => $file['type'],
            ];
        }
        
        echo json_encode([
            'success' => true,
            'count' => count($formatted),
            'files' => $formatted,
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage(),
        ]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'bulk_import_folder') {
    $folder_url = sanitize_input($_POST['folder_url'] ?? '');
    $order_start = (int)($_POST['order_start'] ?? 0);
    $limit = isset($_POST['bulk_limit']) ? max(1, min(200, (int)$_POST['bulk_limit'])) : 50;
    
    if (empty($folder_url)) {
        $error_message = 'Please provide a Google Drive folder URL.';
    } else {
        try {
            $files_to_import = get_google_drive_folder_files($folder_url, $limit);
            if (empty($files_to_import)) {
                throw new Exception('No files found in the provided folder.');
            }
            
            $pdo = $db->getConnection();
            if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
            }
            
            $created = 0;
            $skipped = 0;
            $currentOrder = $order_start;
            
            foreach ($files_to_import as $file) {
                // Skip if file already exists for this material
                $existing = $db->fetchOne("SELECT id FROM material_bank_files WHERE material_id = ? AND google_drive_url = ?", [$material_id, $file['url']]);
                if ($existing) {
                    $skipped++;
                    continue;
                }
                
                $db->query(
                    "INSERT INTO material_bank_files (material_id, file_name, google_drive_url, file_size, file_type, order_index) 
                     VALUES (?, ?, ?, ?, ?, ?)",
                    [
                        $material_id,
                        $file['name'],
                        $file['url'],
                        $file['size'],
                        $file['type'] ?: null,
                        $currentOrder
                    ]
                );
                
                $created++;
                $currentOrder++;
            }
            
            if ($pdo->inTransaction()) {
                $pdo->commit();
            }
            
            $query = http_build_query([
                'material_id' => $material_id,
                'message' => 'bulk_created',
                'created' => $created,
                'skipped' => $skipped,
            ]);
            header('Location: material-bank-files.php?' . $query);
            exit();
        } catch (Exception $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error_message = 'Failed to import folder files: ' . $e->getMessage();
            error_log("Bulk folder import error: " . $e->getMessage());
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create_file') {
    $file_name = sanitize_input($_POST['file_name'] ?? '');
    $google_drive_url = sanitize_input($_POST['google_drive_url'] ?? '');
    $file_size_input = sanitize_input($_POST['file_size'] ?? '');
    $file_type = sanitize_input($_POST['file_type'] ?? '');
    $order_index = (int)($_POST['order_index'] ?? 0);
    
    // Convert file size to bytes
    $file_size = convert_size_to_bytes($file_size_input);
    
    // Auto-fetch file info if size or type is not provided
    if ((!$file_size || !$file_type || empty($file_name)) && !empty($google_drive_url)) {
        $file_info = get_google_drive_file_info($google_drive_url);
        
        // Use auto-fetched info if not manually provided
        if (!$file_size && $file_info['size']) {
            $file_size = $file_info['size'];
        }
        if (!$file_type && $file_info['type']) {
            $file_type = $file_info['type'];
        }
        // Use auto-fetched name if file name is empty
        if (empty($file_name) && $file_info['name']) {
            $file_name = $file_info['name'];
        }
    }
    
    // Extract file name from URL if still not provided
    if (empty($file_name) && !empty($google_drive_url)) {
        // Try to extract from URL or use a default
        $file_id = extract_google_drive_file_id($google_drive_url);
        $file_name = $file_id ? 'File_' . $file_id : 'Untitled File';
    }
    
    if (empty($file_name) || empty($google_drive_url)) {
        $error_message = 'Please fill in all required fields.';
    } else {
        try {
            // Validate Google Drive URL
            if (!extract_google_drive_file_id($google_drive_url)) {
                $error_message = 'Invalid Google Drive URL format.';
            } else {
                $db->query("INSERT INTO material_bank_files (material_id, file_name, google_drive_url, file_size, file_type, order_index) VALUES (?, ?, ?, ?, ?, ?)", 
                           [$material_id, $file_name, $google_drive_url, $file_size, $file_type ?: null, $order_index]);
                $success_message = 'File created successfully!';
                header('Location: material-bank-files.php?material_id=' . $material_id . '&message=file_created');
                exit();
            }
        } catch (Exception $e) {
            $error_message = 'Failed to create file. Please try again.';
            error_log("File creation error: " . $e->getMessage());
        }
    }
}

// Handle file update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_file') {
    $file_id = (int)($_POST['file_id'] ?? 0);
    $file_name = sanitize_input($_POST['file_name'] ?? '');
    $google_drive_url = sanitize_input($_POST['google_drive_url'] ?? '');
    $file_size_input = sanitize_input($_POST['file_size'] ?? '');
    $file_type = sanitize_input($_POST['file_type'] ?? '');
    $order_index = (int)($_POST['order_index'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    
    // Convert file size to bytes
    $file_size = convert_size_to_bytes($file_size_input);
    
    // Auto-fetch file info if URL changed or size/type is missing
    if (!empty($google_drive_url)) {
        try {
            $existing_file = $db->fetchOne("SELECT google_drive_url FROM material_bank_files WHERE id = ?", [$file_id]);
            $url_changed = !$existing_file || $existing_file['google_drive_url'] !== $google_drive_url;
            
            // Fetch info if URL changed or if size/type is missing
            if ($url_changed || (!$file_size || !$file_type)) {
                $file_info = get_google_drive_file_info($google_drive_url);
                
                // Use auto-fetched info if not manually provided or if URL changed
                if ((!$file_size || $url_changed) && $file_info['size']) {
                    $file_size = $file_info['size'];
                }
                if ((!$file_type || $url_changed) && $file_info['type']) {
                    $file_type = $file_info['type'];
                }
                // Use auto-fetched name if file name is empty or URL changed
                if ((empty($file_name) || $url_changed) && $file_info['name']) {
                    $file_name = $file_info['name'];
                }
            }
        } catch (Exception $e) {
            // Continue with existing values if fetch fails
            error_log("Error fetching file info: " . $e->getMessage());
        }
    }
    
    if (empty($file_name) || empty($google_drive_url) || $file_id <= 0) {
        $error_message = 'Please fill in all required fields.';
    } else {
        try {
            // Validate Google Drive URL
            if (!extract_google_drive_file_id($google_drive_url)) {
                $error_message = 'Invalid Google Drive URL format.';
            } else {
                $db->query("UPDATE material_bank_files SET file_name = ?, google_drive_url = ?, file_size = ?, file_type = ?, order_index = ?, is_active = ? WHERE id = ?", 
                           [$file_name, $google_drive_url, $file_size, $file_type ?: null, $order_index, $is_active, $file_id]);
                $success_message = 'File updated successfully!';
                header('Location: material-bank-files.php?material_id=' . $material_id . '&message=file_updated');
                exit();
            }
        } catch (Exception $e) {
            $error_message = 'Failed to update file. Please try again.';
            error_log("File update error: " . $e->getMessage());
        }
    }
}

// Handle file deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_file') {
    $file_id = (int)($_POST['file_id'] ?? 0);
    
    if ($file_id > 0) {
        try {
            $db->query("DELETE FROM material_bank_files WHERE id = ?", [$file_id]);
            header('Location: material-bank-files.php?material_id=' . $material_id . '&message=file_deleted');
            exit();
        } catch (Exception $e) {
            $error_message = 'Failed to delete file. Please try again.';
            error_log("File deletion error: " . $e->getMessage());
        }
    }
}

// Get all files for this material
try {
    $files = $db->fetchAll("SELECT * FROM material_bank_files WHERE material_id = ? ORDER BY order_index, file_name", [$material_id]);
} catch (Exception $e) {
    $files = [];
    error_log("Failed to fetch files: " . $e->getMessage());
}

$next_order_index = 0;
if (!empty($files)) {
    foreach ($files as $file) {
        if (isset($file['order_index'])) {
            $next_order_index = max($next_order_index, ((int)$file['order_index']) + 1);
        }
    }
}

include 'includes/admin-header.php';
?>

<!-- Page Header -->
<div class="page-header-wrapper mb-6">
    <div class="page-header-content">
        <div class="page-header-text">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Material Files</h1>
            <p class="text-muted">
                Managing files for: <strong><?php echo htmlspecialchars($material['name']); ?></strong> 
                (<?php echo htmlspecialchars($material['level_name']); ?>)
            </p>
        </div>
        <div style="display: flex; gap: 1rem; align-items: center;">
            <a href="material-bank.php" class="btn btn-outline btn-lg">
                <i class="fas fa-arrow-left"></i> Back to Materials
            </a>
            <button class="btn btn-secondary btn-lg page-header-btn" onclick="openModal('bulkImportModal')">
                <i class="fas fa-folder-plus"></i>
                <span class="btn-text">Bulk Import</span>
            </button>
            <button class="btn btn-primary btn-lg page-header-btn" onclick="openModal('createFileModal')">
                <?php echo icon('plus', 'md'); ?>
                <span class="btn-text">Add New File</span>
            </button>
        </div>
    </div>
</div>

<?php if ($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade-in">
        <?php echo $error_message; ?>
        <button type="button" class="alert-close">×</button>
    </div>
<?php endif; ?>

<?php if ($success_message): ?>
    <div class="alert alert-success alert-dismissible fade-in">
        <?php echo htmlspecialchars($success_message); ?>
        <button type="button" class="alert-close">×</button>
    </div>
<?php endif; ?>

<!-- Files Table -->
<div class="table-container" data-table id="filesTable">
    <div class="table-header">
        <h2 class="table-title">Files (<?php echo count($files); ?>)</h2>
        <div class="table-actions">
            <div class="table-search">
                <span class="table-search-icon"><?php echo icon('magnifying-glass', 'sm'); ?></span>
                <input type="text" class="table-search-input" placeholder="Search files..." aria-label="Search files">
            </div>
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th class="sortable" data-sort="order">
                        <span class="header-text-full">Order</span>
                        <span class="header-text-short">#</span>
                    </th>
                    <th class="sortable" data-sort="name">
                        <span class="header-text-full">File Name</span>
                        <span class="header-text-short">Name</span>
                    </th>
                    <th>
                        <span class="header-text-full">Google Drive URL</span>
                        <span class="header-text-short">URL</span>
                    </th>
                    <th class="sortable" data-sort="size">
                        <span class="header-text-full">Size</span>
                        <span class="header-text-short">Size</span>
                    </th>
                    <th>
                        <span class="header-text-full">Type</span>
                        <span class="header-text-short">Type</span>
                    </th>
                    <th class="sortable" data-sort="status">Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($files)): ?>
                    <tr>
                        <td colspan="7" class="text-center" style="padding: 3rem;">
                            <div style="margin-bottom: 1rem;"><i class="fas fa-file" style="font-size: 4rem; color: #9ca3af;"></i></div>
                            <h4 class="text-gray-700 mb-2">No Files Found</h4>
                            <p class="text-muted mb-4">Get started by adding your first file</p>
                            <button class="btn btn-primary" onclick="openModal('createFileModal')">
                                Add First File
                            </button>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($files as $file): ?>
                        <tr>
                            <td>
                                <span class="badge badge-gray">#<?php echo $file['order_index']; ?></span>
                            </td>
                            <td>
                                <strong class="font-semibold text-gray-900">
                                    <?php echo htmlspecialchars($file['file_name']); ?>
                                </strong>
                            </td>
                            <td>
                                <a href="<?php echo htmlspecialchars($file['google_drive_url']); ?>" target="_blank" class="text-sm text-blue-600 hover:underline" style="word-break: break-all; max-width: 300px; display: inline-block;">
                                    <?php echo htmlspecialchars(substr($file['google_drive_url'], 0, 50)) . '...'; ?>
                                </a>
                            </td>
                            <td>
                                <span class="text-sm text-gray-600"><?php echo format_file_size($file['file_size']); ?></span>
                            </td>
                            <td>
                                <span class="badge badge-info"><?php echo htmlspecialchars($file['file_type'] ?: 'N/A'); ?></span>
                            </td>
                            <td>
                                <?php if ($file['is_active']): ?>
                                    <span class="badge badge-success">Active</span>
                                <?php else: ?>
                                    <span class="badge badge-gray">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="table-actions-cell">
                                    <a href="<?php echo htmlspecialchars($file['google_drive_url']); ?>" target="_blank" class="btn btn-sm btn-info" title="View File">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <button class="btn btn-sm btn-secondary" onclick='openEditModal(<?php echo json_encode($file); ?>)' title="Edit">
                                        <?php echo icon('pencil', 'sm'); ?>
                                    </button>
                                    <button class="btn btn-sm btn-danger" onclick="deleteFile(<?php echo $file['id']; ?>, '<?php echo htmlspecialchars(addslashes($file['file_name'])); ?>')" title="Delete">
                                        <?php echo icon('trash', 'sm'); ?>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Create File Modal -->
<div class="modal" id="createFileModal">
    <div class="modal-dialog" style="max-width: 600px;">
        <div class="modal-header">
            <h3 class="modal-title">Add New File</h3>
            <button class="modal-close" onclick="closeModal('createFileModal')" aria-label="Close">×</button>
        </div>
        <form method="POST" action="" onsubmit="showLoading(event.submitter)">
            <input type="hidden" name="action" value="create_file">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="create_file_name" class="form-label required">File Name</label>
                    <input type="text" id="create_file_name" name="file_name" class="form-control" required placeholder="e.g., Math_Worksheet_1.pdf">
                    <small class="form-hint">File name will be auto-extracted from URL if left empty</small>
                </div>
                
                <div class="form-group">
                    <label for="create_google_drive_url" class="form-label required">Google Drive URL</label>
                    <input type="url" id="create_google_drive_url" name="google_drive_url" class="form-control" required placeholder="https://drive.google.com/file/d/FILE_ID/view?usp=drive_link">
                    <small class="form-hint">Paste the Google Drive file link here</small>
                    <div id="create_url_validation" style="margin-top: 0.5rem; display: none;">
                        <span id="create_url_valid" style="color: #22c55e; display: none;"><i class="fas fa-check-circle"></i> Valid Google Drive URL</span>
                        <span id="create_url_invalid" style="color: #e74c3c; display: none;"><i class="fas fa-exclamation-circle"></i> Invalid Google Drive URL format</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline" style="margin-top: 0.5rem;" onclick="autoFetchFileInfo('create')" id="create_fetch_btn">
                        <i class="fas fa-magic"></i> Auto-Fetch File Info
                    </button>
                    <span id="create_fetch_status" style="margin-left: 0.5rem; display: none;"></span>
                </div>
                
                <div class="form-group">
                    <label for="create_file_size" class="form-label">File Size</label>
                    <div style="display: flex; gap: 0.5rem; align-items: center;">
                        <input type="text" id="create_file_size" name="file_size" class="form-control" placeholder="e.g., 2.5 MB, 500 KB, 1.2 GB">
                        <select id="create_file_size_unit" class="form-control" style="width: 100px;" onchange="updateFileSizeInput('create')">
                            <option value="">Manual</option>
                            <option value="KB">KB</option>
                            <option value="MB">MB</option>
                            <option value="GB">GB</option>
                        </select>
                    </div>
                    <small class="form-hint">Enter size with unit (e.g., "2.5 MB") or use unit dropdown. Size will be auto-detected if available.</small>
                    <div id="create_file_size_bytes" style="margin-top: 0.5rem; color: #6b7280; font-size: 0.875rem; display: none;">
                        <span id="create_size_result"></span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="create_file_type" class="form-label">File Type</label>
                    <input type="text" id="create_file_type" name="file_type" class="form-control" placeholder="e.g., pdf, docx, xlsx">
                    <small class="form-hint">Optional: File extension or type. Will be auto-detected if available.</small>
                </div>
                
                <div class="form-group">
                    <label for="create_order_index" class="form-label">Display Order</label>
                    <input type="number" id="create_order_index" name="order_index" class="form-control" value="0" min="0">
                    <small class="form-hint">Lower numbers appear first in the list</small>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('createFileModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add File</button>
            </div>
        </form>
    </div>
</div>

<!-- Bulk Import Modal -->
<div class="modal" id="bulkImportModal">
    <div class="modal-dialog" style="max-width: 680px;">
        <div class="modal-header">
            <h3 class="modal-title">Bulk Import from Google Drive Folder</h3>
            <button class="modal-close" onclick="closeModal('bulkImportModal')" aria-label="Close">×</button>
        </div>
        <form method="POST" action="" id="bulkImportForm" onsubmit="showLoading(event.submitter)">
            <input type="hidden" name="action" value="bulk_import_folder">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="bulk_folder_url" class="form-label required">Google Drive Folder URL</label>
                    <input type="url" id="bulk_folder_url" name="folder_url" class="form-control" required placeholder="https://drive.google.com/drive/folders/FOLDER_ID?usp=sharing">
                    <small class="form-hint">Paste a publicly accessible Google Drive folder link. Files inside the folder will be imported automatically.</small>
                </div>
                
                <div class="form-group" style="display: flex; gap: 1rem; flex-wrap: wrap;">
                    <div style="flex: 1; min-width: 200px;">
                        <label for="bulk_order_start" class="form-label">Starting Display Order</label>
                        <input type="number" id="bulk_order_start" name="order_start" class="form-control" min="0" value="<?php echo $next_order_index; ?>">
                        <small class="form-hint">First imported file will use this display order.</small>
                    </div>
                    <div style="flex: 1; min-width: 200px;">
                        <label for="bulk_limit" class="form-label">Max Files to Import</label>
                        <input type="number" id="bulk_limit" name="bulk_limit" class="form-control" min="1" max="200" value="50">
                        <small class="form-hint">Limit the number of files processed per import.</small>
                    </div>
                </div>
                
                <div class="form-group" style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                    <button type="button" class="btn btn-outline btn-sm" onclick="previewFolderFiles()">
                        <i class="fas fa-eye"></i> Preview Folder
                    </button>
                    <span id="bulk_preview_status" style="display: none;"></span>
                </div>
                
                <div id="bulk_preview_container" style="display: none; border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px; max-height: 280px; overflow-y: auto;">
                    <div style="margin-bottom: 0.5rem; font-weight: 600;" id="bulk_preview_summary"></div>
                    <div id="bulk_preview_list"></div>
                </div>
                
                <div class="form-group" style="margin-top: 1rem;">
                    <div class="alert alert-info" style="margin: 0;">
                        <strong>Tip:</strong> File names, sizes, and types will be detected automatically. Existing files with the same URL will be skipped.
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('bulkImportModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Import Files</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit File Modal -->
<div class="modal" id="editFileModal">
    <div class="modal-dialog" style="max-width: 600px;">
        <div class="modal-header">
            <h3 class="modal-title">Edit File</h3>
            <button class="modal-close" onclick="closeModal('editFileModal')" aria-label="Close">×</button>
        </div>
        <form method="POST" action="" id="editFileForm" onsubmit="showLoading(event.submitter)">
            <input type="hidden" name="action" value="update_file">
            <input type="hidden" name="file_id" id="edit_file_id">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_file_name" class="form-label required">File Name</label>
                    <input type="text" id="edit_file_name" name="file_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_google_drive_url" class="form-label required">Google Drive URL</label>
                    <input type="url" id="edit_google_drive_url" name="google_drive_url" class="form-control" required>
                    <small class="form-hint">Paste the Google Drive file link here</small>
                    <div id="edit_url_validation" style="margin-top: 0.5rem; display: none;">
                        <span id="edit_url_valid" style="color: #22c55e; display: none;"><i class="fas fa-check-circle"></i> Valid Google Drive URL</span>
                        <span id="edit_url_invalid" style="color: #e74c3c; display: none;"><i class="fas fa-exclamation-circle"></i> Invalid Google Drive URL format</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline" style="margin-top: 0.5rem;" onclick="autoFetchFileInfo('edit')" id="edit_fetch_btn">
                        <i class="fas fa-magic"></i> Auto-Fetch File Info
                    </button>
                    <span id="edit_fetch_status" style="margin-left: 0.5rem; display: none;"></span>
                </div>
                
                <div class="form-group">
                    <label for="edit_file_size" class="form-label">File Size</label>
                    <div style="display: flex; gap: 0.5rem; align-items: center;">
                        <input type="text" id="edit_file_size" name="file_size" class="form-control" placeholder="e.g., 2.5 MB">
                        <select id="edit_file_size_unit" class="form-control" style="width: 100px;" onchange="updateFileSizeInput('edit')">
                            <option value="">Manual</option>
                            <option value="KB">KB</option>
                            <option value="MB">MB</option>
                            <option value="GB">GB</option>
                        </select>
                    </div>
                    <small class="form-hint">Enter size with unit (e.g., "2.5 MB") or use unit dropdown</small>
                    <div id="edit_file_size_bytes" style="margin-top: 0.5rem; color: #6b7280; font-size: 0.875rem; display: none;">
                        <span id="edit_size_result"></span>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="edit_file_type" class="form-label">File Type</label>
                    <input type="text" id="edit_file_type" name="file_type" class="form-control" placeholder="e.g., pdf, docx">
                </div>
                
                <div class="form-group">
                    <label for="edit_order_index" class="form-label">Display Order</label>
                    <input type="number" id="edit_order_index" name="order_index" class="form-control" min="0">
                </div>
                
                <div class="form-check">
                    <input type="checkbox" id="edit_is_active" name="is_active" class="form-check-input">
                    <label for="edit_is_active" class="form-check-label">Active</label>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editFileModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update File</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Form (Hidden) -->
<form method="POST" action="" id="deleteFileForm" style="display: none;">
    <input type="hidden" name="action" value="delete_file">
    <input type="hidden" name="file_id" id="delete_file_id">
</form>

<script>
// Extract Google Drive file ID from URL
function extractGoogleDriveFileId(url) {
    const match = url.match(/\/d\/([a-zA-Z0-9_-]+)/);
    return match ? match[1] : null;
}

// Validate Google Drive URL
function validateGoogleDriveUrl(url, prefix) {
    const validationDiv = document.getElementById(prefix + '_url_validation');
    const validSpan = document.getElementById(prefix + '_url_valid');
    const invalidSpan = document.getElementById(prefix + '_url_invalid');
    
    if (!url.trim()) {
        validationDiv.style.display = 'none';
        return false;
    }
    
    validationDiv.style.display = 'block';
    const fileId = extractGoogleDriveFileId(url);
    
    if (fileId) {
        validSpan.style.display = 'inline';
        invalidSpan.style.display = 'none';
        return true;
    } else {
        validSpan.style.display = 'none';
        invalidSpan.style.display = 'inline';
        return false;
    }
}

// Auto-fetch file info from Google Drive URL
function autoFetchFileInfo(prefix) {
    const urlInput = document.getElementById(prefix + '_google_drive_url');
    const nameInput = document.getElementById(prefix + '_file_name');
    const sizeInput = document.getElementById(prefix + '_file_size');
    const typeInput = document.getElementById(prefix + '_file_type');
    const fetchBtn = document.getElementById(prefix + '_fetch_btn');
    const fetchStatus = document.getElementById(prefix + '_fetch_status');
    const url = urlInput.value.trim();
    
    if (!url) {
        alert('Please enter a Google Drive URL first');
        return;
    }
    
    // Validate URL format
    if (!validateGoogleDriveUrl(url, prefix)) {
        alert('Invalid Google Drive URL format');
        return;
    }
    
    // Show loading state
    const originalBtnText = fetchBtn.innerHTML;
    fetchBtn.disabled = true;
    fetchBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Fetching...';
    fetchStatus.style.display = 'inline';
    fetchStatus.innerHTML = '<span style="color: #3b82f6;"><i class="fas fa-circle-notch fa-spin"></i> Fetching file information...</span>';
    
    // Make AJAX request to get file info
    fetch('?action=get_file_info&url=' + encodeURIComponent(url) + '&material_id=<?php echo $material_id; ?>')
        .then(response => {
            if (!response.ok) {
                throw new Error('HTTP error! status: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            let fetchedItems = [];
            
            // Check for error in response
            if (data.error) {
                throw new Error(data.error);
            }
            
            // Update file name if empty
            if (!nameInput.value.trim() && data.name) {
                nameInput.value = data.name;
                fetchedItems.push('name');
            }
            
            // Update file size - always update if we got it from API
            if (data.size && data.size > 0) {
                // Format size for display (convert bytes to readable format)
                let sizeDisplay = '';
                if (data.size >= 1073741824) {
                    sizeDisplay = (data.size / 1073741824).toFixed(2) + ' GB';
                } else if (data.size >= 1048576) {
                    sizeDisplay = (data.size / 1048576).toFixed(2) + ' MB';
                } else if (data.size >= 1024) {
                    sizeDisplay = (data.size / 1024).toFixed(2) + ' KB';
                } else {
                    sizeDisplay = data.size + ' B';
                }
                
                sizeInput.value = sizeDisplay;
                fetchedItems.push('size (' + (data.size_formatted || sizeDisplay) + ')');
                
                // Update size display
                updateFileSizeInput(prefix);
            }
            
            // Update file type if empty or if we got new data
            if (data.type) {
                if (!typeInput.value.trim() || data.type !== typeInput.value.trim()) {
                    typeInput.value = data.type;
                    fetchedItems.push('type');
                }
            }
            
            // Show success message with details
            if (fetchedItems.length > 0) {
                fetchStatus.innerHTML = '<span style="color: #22c55e;"><i class="fas fa-check-circle"></i> Fetched: ' + fetchedItems.join(', ') + '</span>';
            } else if (data.size || data.type || data.name) {
                fetchStatus.innerHTML = '<span style="color: #f59e0b;"><i class="fas fa-info-circle"></i> Info found but fields may already have values.</span>';
            } else {
                fetchStatus.innerHTML = '<span style="color: #f59e0b;"><i class="fas fa-exclamation-triangle"></i> Could not automatically detect file size/type. Please enter manually.</span>';
            }
            
            setTimeout(() => {
                fetchStatus.style.display = 'none';
            }, 5000);
        })
        .catch(error => {
            console.error('Error fetching file info:', error);
            fetchStatus.innerHTML = '<span style="color: #e74c3c;"><i class="fas fa-exclamation-circle"></i> Could not fetch file info automatically. Please enter manually.</span>';
            setTimeout(() => {
                fetchStatus.style.display = 'none';
            }, 5000);
        })
        .finally(() => {
            fetchBtn.disabled = false;
            fetchBtn.innerHTML = originalBtnText;
        });
}

// Setup auto-fetch on URL change (optional - can be enabled for auto-fetch on paste)
function setupAutoFetchOnUrlChange(prefix) {
    const urlInput = document.getElementById(prefix + '_google_drive_url');
    if (!urlInput) return;
    
    // Optional: Auto-validate URL as user types
    urlInput.addEventListener('blur', function() {
        const url = this.value.trim();
        if (url) {
            validateGoogleDriveUrl(url, prefix);
        }
    });
}

// Update file size input with unit
function updateFileSizeInput(prefix) {
    const sizeInput = document.getElementById(prefix + '_file_size');
    const unitSelect = document.getElementById(prefix + '_file_size_unit');
    const bytesDiv = document.getElementById(prefix + '_file_size_bytes');
    const resultSpan = document.getElementById(prefix + '_size_result');
    
    if (!sizeInput || !unitSelect) return;
    
    const unit = unitSelect.value;
    let currentValue = sizeInput.value.trim();
    
    // Extract numeric value from current input (remove any existing unit)
    const numericMatch = currentValue.match(/^([\d.]+)/);
    const value = numericMatch ? parseFloat(numericMatch[1]) : 0;
    
    if (unit && value > 0) {
        // Update input with value + unit
        sizeInput.value = value + ' ' + unit;
        
        // Calculate and display bytes
        let bytes = 0;
        switch(unit) {
            case 'KB':
                bytes = value * 1024;
                break;
            case 'MB':
                bytes = value * 1024 * 1024;
                break;
            case 'GB':
                bytes = value * 1024 * 1024 * 1024;
                break;
        }
        
        if (resultSpan && bytesDiv) {
            resultSpan.textContent = formatBytes(bytes) + ' (' + bytes.toLocaleString() + ' bytes)';
            bytesDiv.style.display = 'block';
        }
    } else if (currentValue && !unit) {
        // If there's a value but no unit selected, try to calculate bytes from the value
        const sizeMatch = currentValue.match(/^([\d.]+)\s*([KMGT]B?)$/i);
        if (sizeMatch) {
            const val = parseFloat(sizeMatch[1]);
            const u = sizeMatch[2].toUpperCase();
            let bytes = 0;
            
            if (u === 'B' || !u) {
                bytes = val;
            } else if (u.includes('K')) {
                bytes = val * 1024;
            } else if (u.includes('M')) {
                bytes = val * 1024 * 1024;
            } else if (u.includes('G')) {
                bytes = val * 1024 * 1024 * 1024;
            } else if (u.includes('T')) {
                bytes = val * 1024 * 1024 * 1024 * 1024;
            }
            
            if (resultSpan && bytesDiv && bytes > 0) {
                resultSpan.textContent = formatBytes(bytes) + ' (' + bytes.toLocaleString() + ' bytes)';
                bytesDiv.style.display = 'block';
            } else if (bytesDiv) {
                bytesDiv.style.display = 'none';
            }
        } else if (bytesDiv) {
            bytesDiv.style.display = 'none';
        }
    } else if (bytesDiv) {
        bytesDiv.style.display = 'none';
    }
}

// Format bytes to human readable
function formatBytes(bytes) {
    if (bytes == 0) return '0 B';
    const k = 1024;
    const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i];
}

// Convert size string to bytes for display
function convertSizeToBytes(sizeString) {
    if (!sizeString) return 0;
    const match = sizeString.match(/^([\d.]+)\s*(KB|MB|GB|TB)?$/i);
    if (!match) return parseFloat(sizeString) || 0;
    
    const value = parseFloat(match[1]);
    const unit = (match[2] || 'B').toUpperCase();
    
    switch(unit) {
        case 'KB': return value * 1024;
        case 'MB': return value * 1024 * 1024;
        case 'GB': return value * 1024 * 1024 * 1024;
        case 'TB': return value * 1024 * 1024 * 1024 * 1024;
        default: return value;
    }
}

// Open edit modal with file data
function openEditModal(file) {
    document.getElementById('edit_file_id').value = file.id;
    document.getElementById('edit_file_name').value = file.file_name;
    document.getElementById('edit_google_drive_url').value = file.google_drive_url;
    
    // Format file size for display (convert bytes to readable format)
    let fileSizeDisplay = '';
    if (file.file_size && file.file_size > 0) {
        // Convert bytes to human-readable format for display
        const bytes = parseInt(file.file_size);
        if (bytes >= 1073741824) {
            fileSizeDisplay = (bytes / 1073741824).toFixed(2) + ' GB';
        } else if (bytes >= 1048576) {
            fileSizeDisplay = (bytes / 1048576).toFixed(2) + ' MB';
        } else if (bytes >= 1024) {
            fileSizeDisplay = (bytes / 1024).toFixed(2) + ' KB';
        } else {
            fileSizeDisplay = bytes + ' B';
        }
    }
    document.getElementById('edit_file_size').value = fileSizeDisplay;
    
    document.getElementById('edit_file_type').value = file.file_type || '';
    document.getElementById('edit_order_index').value = file.order_index;
    document.getElementById('edit_is_active').checked = file.is_active == 1;
    
    // Validate URL
    validateGoogleDriveUrl(file.google_drive_url, 'edit');
    
    // Update file size display
    if (fileSizeDisplay) {
        updateFileSizeInput('edit');
    }
    
    openModal('editFileModal');
}

// Delete file with confirmation
function deleteFile(fileId, fileName) {
    if (confirm(`Are you sure you want to delete "${fileName}"?\n\nThis action cannot be undone.`)) {
        document.getElementById('delete_file_id').value = fileId;
        document.getElementById('deleteFileForm').submit();
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return str.replace(/[&<>"']/g, function(char) {
        switch (char) {
            case '&': return '&amp;';
            case '<': return '&lt;';
            case '>': return '&gt;';
            case '"': return '&quot;';
            case "'": return '&#39;';
            default: return char;
        }
    });
}

function previewFolderFiles() {
    const urlInput = document.getElementById('bulk_folder_url');
    const limitInput = document.getElementById('bulk_limit');
    const statusSpan = document.getElementById('bulk_preview_status');
    const container = document.getElementById('bulk_preview_container');
    const list = document.getElementById('bulk_preview_list');
    const summary = document.getElementById('bulk_preview_summary');
    
    if (!urlInput) {
        return;
    }
    
    const folderUrl = urlInput.value.trim();
    const limitValue = parseInt((limitInput && limitInput.value) ? limitInput.value : '50', 10) || 50;
    
    container.style.display = 'none';
    summary.textContent = '';
    list.innerHTML = '';
    
    if (!folderUrl) {
        alert('Please paste a Google Drive folder URL first.');
        return;
    }
    
    statusSpan.style.display = 'inline';
    statusSpan.innerHTML = '<span style="color: #3b82f6;"><i class="fas fa-circle-notch fa-spin"></i> Fetching folder contents...</span>';
    
    const endpoint = '?action=get_folder_files&material_id=<?php echo (int)$material_id; ?>&limit=' + limitValue + '&folder_url=' + encodeURIComponent(folderUrl);
    
    fetch(endpoint)
        .then(response => {
            if (!response.ok) {
                throw new Error('HTTP error ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            if (!data.success) {
                throw new Error(data.error || 'Unable to fetch folder contents.');
            }
            
            if (!data.files || !data.files.length) {
                statusSpan.innerHTML = '<span style="color: #f59e0b;"><i class="fas fa-exclamation-triangle"></i> No files detected in this folder.</span>';
                setTimeout(() => { statusSpan.style.display = 'none'; }, 5000);
                return;
            }
            
            summary.textContent = data.count + ' file(s) detected';
            list.innerHTML = data.files.map((file, index) => {
                const size = file.size_formatted ? file.size_formatted : 'Unknown size';
                const type = file.type ? file.type.toUpperCase() : 'Unknown type';
                return (
                    '<div class="bulk-preview-item">' +
                        '<div class="bulk-preview-title">' +
                            '<span class="bulk-preview-index">#' + (index + 1) + '</span>' +
                            '<span>' + escapeHtml(file.name) + '</span>' +
                        '</div>' +
                        '<div class="bulk-preview-meta">' +
                            '<span>' + escapeHtml(size) + '</span>' +
                            '<span>' + escapeHtml(type) + '</span>' +
                        '</div>' +
                        '<div class="bulk-preview-url">' + escapeHtml(file.url) + '</div>' +
                    '</div>'
                );
            }).join('');
            
            container.style.display = 'block';
            statusSpan.innerHTML = '<span style="color: #22c55e;"><i class="fas fa-check-circle"></i> Folder preview ready.</span>';
            setTimeout(() => { statusSpan.style.display = 'none'; }, 4000);
        })
        .catch(error => {
            console.error('Folder preview error:', error);
            statusSpan.innerHTML = '<span style="color: #e74c3c;"><i class="fas fa-exclamation-circle"></i> ' + escapeHtml(error.message || 'Failed to load folder') + '</span>';
            setTimeout(() => { statusSpan.style.display = 'none'; }, 6000);
        });
}

// Add event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Initialize auto-fetch setup
    setupAutoFetchOnUrlChange('create');
    setupAutoFetchOnUrlChange('edit');
    
    // Google Drive URL validation
    const createUrlInput = document.getElementById('create_google_drive_url');
    const editUrlInput = document.getElementById('edit_google_drive_url');
    
    if (createUrlInput) {
        createUrlInput.addEventListener('input', function() {
            validateGoogleDriveUrl(this.value, 'create');
        });
    }
    
    if (editUrlInput) {
        editUrlInput.addEventListener('input', function() {
            validateGoogleDriveUrl(this.value, 'edit');
        });
    }
    
    // File size input handling
    const createSizeInput = document.getElementById('create_file_size');
    const editSizeInput = document.getElementById('edit_file_size');
    
    if (createSizeInput) {
        createSizeInput.addEventListener('input', function() {
            updateFileSizeInput('create');
        });
    }
    
    if (editSizeInput) {
        editSizeInput.addEventListener('input', function() {
            updateFileSizeInput('edit');
        });
    }
    
    // Search functionality
    const searchInput = document.querySelector('.table-search-input');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#filesTable tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(searchTerm)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
});
</script>

<style>
/* Theme overrides: flat, primary color, 6px radius */
:root { 
    --primary-color: <?php echo get_setting('primary_color', '#3b82f6'); ?>; 
    --radius: 6px; 
}

/* Table Actions Cell */
.table-actions-cell {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    align-items: center;
}

.table-actions-cell .btn {
    flex-shrink: 0;
}

/* Page Header Responsive */
.page-header-wrapper {
    width: 100%;
    max-width: 100%;
    overflow-x: hidden;
}

.page-header-content {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
    flex-wrap: wrap;
}

.page-header-text {
    flex: 1;
    min-width: 0;
}

.page-header-btn {
    flex-shrink: 0;
    white-space: nowrap;
}

/* Responsive Design */
@media (max-width: 768px) {
    .page-header-content {
        flex-direction: column;
        align-items: stretch;
    }
    
    .page-header-content > div:last-child {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .page-header-btn {
        width: 100%;
        justify-content: center;
    }
    
    .table th:nth-child(3),
    .table td:nth-child(3) {
        display: none;
    }
    
    .table th:nth-child(5),
    .table td:nth-child(5) {
        display: none;
    }
}

.bulk-preview-item {
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    padding: 10px 12px;
    margin-bottom: 8px;
    background: #f9fafb;
    font-size: 0.9rem;
}

.bulk-preview-title {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: 600;
    color: #111827;
    margin-bottom: 4px;
}

.bulk-preview-index {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 24px;
    height: 24px;
    border-radius: 12px;
    background: #e0e7ff;
    color: #4338ca;
    font-size: 0.8rem;
    font-weight: 600;
}

.bulk-preview-meta {
    display: flex;
    gap: 1rem;
    font-size: 0.8rem;
    color: #4b5563;
    margin-bottom: 4px;
}

.bulk-preview-url {
    font-size: 0.75rem;
    color: #1d4ed8;
    word-break: break-all;
}
</style>

<?php include 'includes/admin-footer.php'; ?>

