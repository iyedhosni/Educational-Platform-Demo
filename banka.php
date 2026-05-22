<?php
require_once 'config/config.php';

// Get current language
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$page_title = __('material_bank', 'Material Bank');
$additional_css = ['assets/css/homepage-corporate.css'];

// Get platform settings - language aware
$platform_name = get_setting_lang('platform_name', 'Educational Platform');
$primary_color = get_setting('primary_color', '#3498db');
$secondary_color = get_setting('secondary_color', '#2c3e50');

// Get URL parameters
$selected_level_id = isset($_GET['level']) ? (int)$_GET['level'] : null;
$selected_material_id = isset($_GET['material']) ? (int)$_GET['material'] : null;

// Function to extract Google Drive file ID from URL
function extract_google_drive_file_id($url) {
    // Pattern: https://drive.google.com/file/d/{FILE_ID}/view?usp=drive_link
    // Also handles: https://drive.google.com/open?id=FILE_ID
    // And: https://docs.google.com/file/d/FILE_ID
    if (preg_match('/\/d\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
        return $matches[1];
    }
    // Handle ?id= format
    if (preg_match('/[?&]id=([a-zA-Z0-9_-]+)/', $url, $matches)) {
        return $matches[1];
    }
    return null;
}

// Function to convert Google Drive URL to preview link
function get_google_drive_preview_url($url) {
    $file_id = extract_google_drive_file_id($url);
    if ($file_id) {
        return "https://drive.google.com/file/d/{$file_id}/preview";
    }
    return $url;
}

// Function to convert Google Drive URL to download link
function get_google_drive_download_url($url) {
    $file_id = extract_google_drive_file_id($url);
    if ($file_id) {
        return "https://drive.google.com/uc?export=download&id={$file_id}";
    }
    return $url;
}

// Function to convert Google Drive image URL to viewable format
function get_google_drive_image_url($url) {
    $file_id = extract_google_drive_file_id($url);
    if ($file_id) {
        // Convert to direct view URL for images
        // This works if the file is shared publicly (Anyone with the link)
        // Format: https://drive.google.com/uc?export=view&id=FILE_ID
        return "https://drive.google.com/uc?export=view&id={$file_id}";
    }
    return $url;
}

// Function to format file size
function format_file_size($bytes) {
    if ($bytes == null || $bytes == 0) {
        return __('unknown', 'Unknown');
    }
    
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    
    $bytes /= pow(1024, $pow);
    
    return round($bytes, 2) . ' ' . $units[$pow];
}

// Get all active levels
try {
    $levels = $db->fetchAll("SELECT * FROM levels WHERE is_active = 1 ORDER BY order_index, name");
} catch (Exception $e) {
    $levels = [];
}

// Get selected level info
$selected_level = null;
if ($selected_level_id) {
    try {
        $selected_level = $db->fetchOne("SELECT * FROM levels WHERE id = ? AND is_active = 1", [$selected_level_id]);
    } catch (Exception $e) {
        $selected_level = null;
    }
}

// Get materials for selected level
$materials = [];
if ($selected_level_id) {
    try {
        $materials = $db->fetchAll("SELECT * FROM material_bank_materials WHERE level_id = ? AND is_active = 1 ORDER BY order_index, name", [$selected_level_id]);
    } catch (Exception $e) {
        $materials = [];
    }
}

// Get selected material info
$selected_material = null;
if ($selected_material_id) {
    try {
        $selected_material = $db->fetchOne("SELECT * FROM material_bank_materials WHERE id = ? AND is_active = 1", [$selected_material_id]);
    } catch (Exception $e) {
        $selected_material = null;
    }
}

// Get files for selected material
$files = [];
if ($selected_material_id) {
    try {
        $files = $db->fetchAll("SELECT * FROM material_bank_files WHERE material_id = ? AND is_active = 1 ORDER BY order_index, file_name", [$selected_material_id]);
    } catch (Exception $e) {
        $files = [];
    }
}

// Get material bank ads (only one active ad)
$material_ads = [];
try {
    $material_ads = getActiveMaterialBankAds(1);
} catch (Exception $e) {
    error_log("Error fetching material bank ads: " . $e->getMessage());
    $material_ads = [];
}

include 'includes/header.php';

// Get material bank ads for banner (only one active ad)
$banner_ad = null;
if ($selected_material_id) {
    try {
        $all_ads = getActiveMaterialBankAds(1);
        if (!empty($all_ads)) {
            foreach ($all_ads as $ad) {
                if (!empty($ad['image_url']) && !empty($ad['is_active'])) {
                    $banner_ad = $ad;
                    break;
                }
            }
        }
    } catch (Exception $e) {
        error_log("Error fetching banner ad: " . $e->getMessage());
    }
}
?>

<?php if ($banner_ad): ?>
    <?php 
    // Convert Google Drive URL to viewable format if needed, or handle uploaded images
    $banner_image_url = $banner_ad['image_url'];
    if (strpos($banner_image_url, 'assets/images/') === 0) {
        // Uploaded image - already correct path
        $banner_image_url = $banner_image_url;
    } elseif (strpos($banner_image_url, 'drive.google.com') !== false) {
        $banner_image_url = get_google_drive_image_url($banner_image_url);
    }
    ?>
    <div class="full-width-ad-banner">
        <?php $ad_has_link = !empty($banner_ad['link_url']); ?>
        <?php if ($ad_has_link): ?>
            <a href="<?php echo htmlspecialchars($banner_ad['link_url']); ?>" target="_blank" rel="noopener noreferrer">
                <img src="<?php echo htmlspecialchars($banner_image_url); ?>" alt="<?php _e('advertisement', 'Advertisement'); ?>" loading="eager">
            </a>
        <?php else: ?>
            <img src="<?php echo htmlspecialchars($banner_image_url); ?>" alt="Advertisement" loading="eager">
        <?php endif; ?>
    </div>
<?php endif; ?>

<style>
    :root {
        --corporate-primary: <?php echo $primary_color; ?>;
        --corporate-secondary: <?php echo $secondary_color; ?>;
    }
    
    /* RTL Support for Arabic */
    <?php if ($is_rtl): ?>
    body {
        direction: rtl;
        text-align: right;
    }
    
    .breadcrumb,
    .cards-grid,
    .material-files-grid,
    .material-files-header {
        direction: rtl;
    }
    
    .material-files-header {
        flex-direction: row-reverse;
    }
    
    .card-title-row {
        flex-direction: row-reverse;
    }
    
    .card-arrow:hover {
        transform: translateX(-4px);
    }
    
    .material-file-actions {
        flex-direction: row-reverse;
    }
    <?php else: ?>
    body {
        direction: ltr;
        text-align: left;
    }
    <?php endif; ?>
    
    /* Material Bank Page Styles */
    .material-bank-container {
        min-height: 60vh;
    }
    
    .material-block {
        padding: 48px clamp(16px, 4vw, 72px);
    }
    
    .material-block--compact {
        padding-top: 28px;
        padding-bottom: 24px;
    }
    
    .material-block--alt {
        background: linear-gradient(180deg, rgba(248, 250, 252, 0.75) 0%, rgba(255, 255, 255, 0.9) 100%);
    }
    
    .material-block--files {
        padding: 32px clamp(16px, 4vw, 72px) 80px;
    }
    
    .material-bank-header {
        text-align: center;
        margin-bottom: 3rem;
        padding: 2rem 0;
    }
    
    .material-bank-header h1 {
        font-size: 2.5rem;
        font-weight: 700;
        color: var(--corporate-primary);
        margin-bottom: 0.5rem;
    }
    
    .material-bank-header p {
        font-size: 1.1rem;
        color: #6b7280;
    }
    
    /* Full Width Ad Banner - 100% screen width */
    .full-width-ad-banner {
        display: block;
        width: 100vw;
        max-width: 100vw;
        margin: 0;
        padding: 0;
        position: relative;
        left: 50%;
        transform: translateX(-50%);
        overflow: hidden;
        background: #ffffff;
        line-height: 0;
        box-sizing: border-box;
    }
    
    .full-width-ad-banner a {
        display: block;
        width: 100%;
        max-width: 100%;
        line-height: 0;
        margin: 0;
        padding: 0;
    }
    
    .full-width-ad-banner img {
        display: block;
        width: 100%;
        max-width: 100%;
        height: auto;
        max-height: 350px;
        min-height: 150px;
        object-fit: cover;
        object-position: center;
        margin: 0;
        padding: 0;
    }
    
    .full-width-ad-banner:hover {
        opacity: 0.98;
    }
    
    /* Ensure body/html don't create horizontal scroll */
    body {
        overflow-x: hidden;
    }
    
    .breadcrumb {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        margin-bottom: 2rem;
        flex-wrap: wrap;
    }
    
    .breadcrumb a {
        color: var(--corporate-primary);
        text-decoration: none;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        transition: color 0.3s ease;
    }
    
    .breadcrumb a:hover {
        color: var(--corporate-secondary);
        text-decoration: underline;
    }
    
    .breadcrumb span {
        color: #6b7280;
        margin: 0 0.5rem;
    }
    
    .breadcrumb .current {
        color: #111827;
        font-weight: 500;
    }
    
    /* Level and Material Cards */
    .cards-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-top: 2rem;
    }
    
    .card {
        background: white;
        border-radius: 4px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
        cursor: pointer;
        border: 1px solid #e5e7eb;
        display: flex;
        flex-direction: column;
    }
    
    .card-image {
        width: 100%;
        aspect-ratio: 1 / 1;
        background: linear-gradient(135deg, var(--corporate-primary) 0%, var(--corporate-secondary) 100%);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 3rem;
        overflow: hidden;
    }
    
    .card-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .card-body {
        padding: 1.25rem;
        flex-grow: 1;
        display: flex;
        flex-direction: column;
    }
    
    .card-title-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.5rem;
    }

    .card-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: #111827;
        line-height: 1.3;
    }
    
    .card-arrow {
        width: 40px;
        height: 40px;
        min-width: 40px;
        border-radius: 50%;
        background: var(--corporate-primary);
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        transition: all 0.3s ease;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
    }

    .card-arrow:hover {
        background: var(--corporate-secondary);
        transform: translateX(4px);
        color: #ffffff;
        text-decoration: none;
    }

    .card-description {
        font-size: 0.9rem;
        color: #6b7280;
        margin-bottom: 1rem;
        flex-grow: 1;
        line-height: 1.5;
    }
    
    .material-files-wrapper {
        padding: 32px clamp(12px, 3vw, 32px) 56px;
        background: linear-gradient(145deg, rgba(248, 250, 252, 0.96), rgba(255, 255, 255, 0.94));
    }

    .material-files-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 1.5rem;
        flex-wrap: wrap;
    }

    .material-files-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.35rem 0.85rem;
        background: rgba(59, 130, 246, 0.12);
        color: #2563eb;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .material-files-title {
        margin: 0.35rem 0;
        font-size: 2rem;
        font-weight: 700;
        color: #0f172a;
    }

    .material-files-description {
        margin: 0;
        font-size: 0.95rem;
        color: #475569;
        max-width: 520px;
    }

    .material-files-back {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.65rem 1.2rem;
        border-radius: 999px;
        background: rgba(59, 130, 246, 0.14);
        color: #1d4ed8;
        text-decoration: none;
        font-weight: 600;
        transition: transform 0.25s ease, background 0.25s ease, box-shadow 0.25s ease;
    }

    .material-files-back:hover {
        transform: translateY(-2px);
        background: rgba(37, 99, 235, 0.18);
        box-shadow: 0 12px 24px rgba(37, 99, 235, 0.18);
    }

    .material-files-grid {
        margin-top: 1.75rem;
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 1.25rem;
    }

    .material-file-card {
        position: relative;
        background: #ffffff;
        border-radius: 16px;
        padding: 18px 18px 20px;
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        border: 1px solid rgba(226, 232, 240, 0.8);
        box-shadow: 0 14px 30px rgba(15, 23, 42, 0.05);
        transition: transform 0.22s ease, box-shadow 0.22s ease;
    }

    .material-file-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 22px 48px rgba(15, 23, 42, 0.12);
    }

    .material-file-icon {
        width: 48px;
        height: 48px;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        color: var(--corporate-primary);
        background: rgba(59, 130, 246, 0.15);
        margin-bottom: 0.25rem;
    }

    .material-file-card[data-type="pdf"] .material-file-icon {
        background: rgba(248, 113, 113, 0.18);
        color: #dc2626;
    }

    .material-file-card[data-type="doc"],
    .material-file-card[data-type="docx"] {
        --file-accent: rgba(59, 130, 246, 0.18);
        --file-color: #1d4ed8;
    }

    .material-file-card[data-type="ppt"],
    .material-file-card[data-type="pptx"] {
        --file-accent: rgba(249, 115, 22, 0.18);
        --file-color: #ea580c;
    }

    .material-file-card[data-type="xls"],
    .material-file-card[data-type="xlsx"] {
        --file-accent: rgba(34, 197, 94, 0.18);
        --file-color: #15803d;
    }

    .material-file-card[data-type="pka"],
    .material-file-card[data-type="pkt"] {
        --file-accent: rgba(14, 165, 233, 0.18);
        --file-color: #0284c7;
    }

    .material-file-card[data-type="zip"],
    .material-file-card[data-type="rar"] {
        --file-accent: rgba(99, 102, 241, 0.18);
        --file-color: #4f46e5;
    }

    .material-file-card[data-type="doc"] .material-file-icon,
    .material-file-card[data-type="docx"] .material-file-icon,
    .material-file-card[data-type="ppt"] .material-file-icon,
    .material-file-card[data-type="pptx"] .material-file-icon,
    .material-file-card[data-type="xls"] .material-file-icon,
    .material-file-card[data-type="xlsx"] .material-file-icon,
    .material-file-card[data-type="pka"] .material-file-icon,
    .material-file-card[data-type="pkt"] .material-file-icon,
    .material-file-card[data-type="zip"] .material-file-icon,
    .material-file-card[data-type="rar"] .material-file-icon {
        background: var(--file-accent, rgba(59, 130, 246, 0.15));
        color: var(--file-color, var(--corporate-primary));
    }

    .material-file-name {
        font-size: 1.05rem;
        font-weight: 600;
        color: #1f2937;
        margin: 0;
        line-height: 1.35;
        max-height: 2.7em;
        overflow: hidden;
    }

    .material-file-meta {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.85rem;
        color: #64748b;
        flex-wrap: wrap;
    }

    .material-file-size {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.25rem 0.6rem;
        background: rgba(15, 23, 42, 0.05);
        border-radius: 999px;
        font-weight: 600;
        color: #1e293b;
    }

    .material-file-type {
        text-transform: uppercase;
        letter-spacing: 0.08em;
        font-size: 0.7rem;
        color: #94a3b8;
    }

    .material-file-actions {
        margin-top: auto;
        display: flex;
        gap: 0.6rem;
        flex-wrap: wrap;
    }

    .material-file-action {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.5rem 0.9rem;
        border-radius: 12px;
        font-size: 0.85rem;
        font-weight: 600;
        color: #1d4ed8;
        background: rgba(59, 130, 246, 0.12);
        text-decoration: none;
        transition: transform 0.18s ease, background 0.18s ease, box-shadow 0.18s ease;
    }

    .material-file-action:hover {
        transform: translateY(-2px);
        background: rgba(59, 130, 246, 0.18);
        box-shadow: 0 12px 24px rgba(59, 130, 246, 0.18);
    }

    .material-file-action.is-primary {
        background: var(--corporate-primary);
        color: #ffffff;
        box-shadow: 0 14px 30px rgba(15, 23, 42, 0.1);
    }

    .material-file-action.is-primary:hover {
        background: var(--corporate-secondary);
    }
    
    .material-ads-banner {
        margin-bottom: 2rem;
        padding: 1.5rem clamp(12px, 3vw, 32px);
        background: linear-gradient(145deg, rgba(59, 130, 246, 0.08), rgba(37, 99, 235, 0.05));
        border-radius: 16px;
        border: 1px solid rgba(59, 130, 246, 0.1);
        box-shadow: 0 10px 25px rgba(59, 130, 246, 0.08);
    }

    .material-ads-list {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        justify-items: center;
    }

    .material-ad-card {
        display: block;
        width: 100%;
        max-width: 400px;
        border-radius: 12px;
        overflow: hidden;
        background: #ffffff;
        border: 1px solid rgba(226, 232, 240, 0.8);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        line-height: 0;
    }

    .material-ad-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 30px rgba(0, 0, 0, 0.15);
    }

    .material-ad-card img {
        display: block;
        width: 100%;
        height: auto;
        object-fit: cover;
        min-height: 150px;
        background: #f3f4f6;
    }
    
    .material-ad-card:empty::before {
        content: "<?php echo __('no_image_available', 'No image available'); ?>";
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 150px;
        color: #9ca3af;
        font-size: 14px;
    }

    
    .card-button {
        width: 100%;
        padding: 0.75rem 1rem;
        background: var(--corporate-primary);
        color: white;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.95rem;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        position: relative;
    }
    
    .card-button:hover {
        background: var(--corporate-secondary);
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        color: white;
        text-decoration: none;
    }

    .card-button .btn-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 40px;
        height: 40px;
        min-width: 40px;
        border-radius: 50%;
        background: var(--corporate-primary);
        color: #ffffff;
        font-size: 0.82rem;
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.12);
        transition: all 0.3s ease;
    }

    .card-button:hover .btn-icon {
        background: var(--corporate-secondary);
        transform: translateX(-2px);
    }
    
    /* Files Table */
    .files-table-container {
        background: white;
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        overflow: hidden;
        margin-top: 2rem;
    }
    
    .files-table {
        width: 100%;
        border-collapse: collapse;
    }
    
    .files-table thead {
        background: #f9fafb;
        border-bottom: 2px solid #e5e7eb;
    }
    
    .files-table th {
        padding: 1rem;
        text-align: left;
        font-weight: 600;
        color: #111827;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .files-table td {
        padding: 1rem;
        border-bottom: 1px solid #e5e7eb;
        color: #374151;
    }
    
    .files-table tbody tr:hover {
        background: #f9fafb;
    }
    
    .files-table tbody tr:last-child td {
        border-bottom: none;
    }
    
    .file-name {
        font-weight: 500;
        color: #111827;
    }
    
    .file-size {
        color: #6b7280;
        font-size: 0.9rem;
    }
    
    .file-actions {
        display: flex;
        gap: 0.5rem;
    }
    
    .btn-view {
        padding: 0.5rem 1rem;
        background: var(--corporate-primary);
        color: white;
        border: none;
        border-radius: 6px;
        font-weight: 500;
        font-size: 0.85rem;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }
    
    .btn-view:hover {
        background: var(--corporate-secondary);
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        color: white;
        text-decoration: none;
    }
    
    .btn-download {
        padding: 0.5rem 1rem;
        background: #22c55e;
        color: white;
        border: none;
        border-radius: 6px;
        font-weight: 500;
        font-size: 0.85rem;
        cursor: pointer;
        transition: all 0.3s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }
    
    .btn-download:hover {
        background: #16a34a;
        transform: translateY(-1px);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        color: white;
        text-decoration: none;
    }
    
    /* Empty State */
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: #6b7280;
    }
    
    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1rem;
        opacity: 0.5;
        color: var(--corporate-primary);
    }
    
    .empty-state h3 {
        margin-bottom: 0.5rem;
        color: #374151;
        font-size: 1.5rem;
    }
    
    .empty-state p {
        margin-bottom: 2rem;
        font-size: 1.1rem;
    }
    
    /* Responsive Design */
    @media (max-width: 768px) {
        .material-bank-header h1 {
            font-size: 2rem;
        }
        
        .cards-grid {
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem;
        }

        .material-files-wrapper {
            padding: 24px 20px;
        }

        .material-files-title {
            font-size: 1.65rem;
        }
        
        /* Full-width ad banner on mobile */
        .full-width-ad-banner {
            width: 100%;
            max-width: 100%;
            left: 0;
            transform: none;
        }
        
        .full-width-ad-banner img {
            width: 100%;
            max-width: 100%;
            height: auto;
            max-height: none;
            min-height: auto;
            object-fit: contain;
        }

        
        .files-table {
            font-size: 0.85rem;
        }
        
        .files-table th,
        .files-table td {
            padding: 0.75rem 0.5rem;
        }
        
        .file-actions {
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .btn-view,
        .btn-download {
            width: 100%;
            justify-content: center;
        }
    }
    
    @media (max-width: 480px) {
        .cards-grid {
            grid-template-columns: 1fr;
        }

        .material-files-header {
            flex-direction: column;
        }

        .material-files-back {
            width: 100%;
            justify-content: center;
        }
        
        /* Full-width ad banner on small mobile */
        .full-width-ad-banner {
            width: 100%;
            max-width: 100%;
            left: 0;
            transform: none;
        }
        
        .full-width-ad-banner img {
            width: 100%;
            max-width: 100%;
            height: auto;
            max-height: none;
            min-height: auto;
            object-fit: contain;
        }
        
        .files-table-container {
            overflow-x: auto;
        }
        
        .files-table {
            min-width: 600px;
        }
    }
</style>

<!-- Material Bank Page -->
<div class="material-bank-container">
<?php if ($selected_level_id || $selected_material_id): ?>
    <section class="material-block material-block--alt material-block--compact">
        <div class="breadcrumb">
            <a href="banka.php">
                <i class="fa-solid fa-home"></i> <?php _e('home', 'Home'); ?>
            </a>
            <?php if ($selected_level_id && $selected_level): ?>
                <span>/</span>
                <?php if ($selected_material_id): ?>
                    <a href="banka.php?level=<?php echo $selected_level_id; ?>">
                        <?php echo htmlspecialchars($selected_level['name']); ?>
                    </a>
                <?php else: ?>
                    <span class="current"><?php echo htmlspecialchars($selected_level['name']); ?></span>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($selected_material_id && $selected_material): ?>
                <span>/</span>
                <span class="current"><?php echo htmlspecialchars($selected_material['name']); ?></span>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

    <?php if (!$selected_level_id): ?>
        <section class="material-block">
            <h2 class="section-title" style="text-align: <?php echo $is_rtl ? 'right' : 'left'; ?>; margin-bottom: 2rem; font-size: 2rem; margin-top: 0;"><?php _e('select_level', 'Select a Level'); ?></h2>
            <?php if (empty($levels)): ?>
                <div class="empty-state">
                    <i class="fa-solid fa-folder-open"></i>
                    <h3><?php _e('no_levels_available', 'No Levels Available'); ?></h3>
                    <p><?php _e('no_levels_available_text', 'There are no active levels available at the moment.'); ?></p>
                </div>
            <?php else: ?>
                <div class="cards-grid">
                    <?php foreach ($levels as $level): ?>
                        <div class="card" onclick="window.location.href='banka.php?level=<?php echo $level['id']; ?>'">
                            <div class="card-image">
                                <?php if (!empty($level['image_url'])): ?>
                                    <?php 
                                    $img_src = $level['image_url'];
                                    // If it's a relative path (uploaded image), make it absolute
                                    if (strpos($img_src, 'assets/images/') === 0) {
                                        $img_src = $img_src; // Already relative to root
                                    }
                                    ?>
                                    <img src="<?php echo htmlspecialchars($img_src); ?>" alt="<?php echo htmlspecialchars($level['name']); ?>" onerror="if(typeof handleImageError === 'function') { handleImageError(this); } else { this.style.display='none'; this.nextElementSibling.style.display='flex'; }">
                                    <i class="fa-solid fa-graduation-cap" style="display: none;"></i>
                                <?php else: ?>
                                    <i class="fa-solid fa-graduation-cap"></i>
                                <?php endif; ?>
                            </div>
                            <div class="card-body">
                                <div class="card-title-row">
                                    <h3 class="card-title"><?php echo htmlspecialchars($level['name']); ?></h3>
                                    <a href="banka.php?level=<?php echo $level['id']; ?>" class="card-arrow" aria-label="View materials for <?php echo htmlspecialchars($level['name']); ?>">
                                        <i class="fa-solid fa-arrow-right"></i>
                                    </a>
                                </div>
                                <?php if (!empty($level['description'])): ?>
                                    <p class="card-description"><?php echo htmlspecialchars($level['description']); ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
        
        <!-- Material Selection View -->
        <?php if ($selected_level_id && !$selected_material_id): ?>
            <section class="material-block material-block--alt">
                <?php if (!$selected_level): ?>
                    <div class="empty-state">
                        <i class="fa-solid fa-exclamation-triangle"></i>
                        <h3><?php _e('level_not_found', 'Level Not Found'); ?></h3>
                        <p><?php _e('level_not_found_text', 'The selected level does not exist or is not active.'); ?></p>
                    </div>
                <?php elseif (empty($materials)): ?>
                    <div class="empty-state">
                        <i class="fa-solid fa-folder-open"></i>
                        <h3><?php _e('no_materials_available', 'No Materials Available'); ?></h3>
                        <p><?php _e('no_materials_available_text', 'There are no materials available for this level at the moment.'); ?></p>
                    </div>
                <?php else: ?>
                    <div class="section-header" style="margin-bottom: 3rem;">
                        <h2 class="section-title" style="font-size: 2rem; margin-top: 0;">
                            <?php echo str_replace('{level}', htmlspecialchars($selected_level['name']), __('materials_for_level', 'Materials for {level}')); ?>
                        </h2>
                    </div>
                    <div class="cards-grid">
                <?php foreach ($materials as $material): ?>
                    <div class="card" onclick="window.location.href='banka.php?level=<?php echo $selected_level_id; ?>&material=<?php echo $material['id']; ?>'">
                        <div class="card-image">
                            <?php if (!empty($material['image_url'])): ?>
                                <?php 
                                $img_src = $material['image_url'];
                                // If it's a relative path (uploaded image), it's already correct
                                if (strpos($img_src, 'assets/images/') === 0) {
                                    $img_src = $img_src; // Already relative to root
                                }
                                ?>
                                <img src="<?php echo htmlspecialchars($img_src); ?>" alt="<?php echo htmlspecialchars($material['name']); ?>" onerror="if(typeof handleImageError === 'function') { handleImageError(this); } else { this.style.display='none'; this.nextElementSibling.style.display='flex'; }">
                                <i class="fa-solid fa-book" style="display: none;"></i>
                            <?php else: ?>
                                <i class="fa-solid fa-book"></i>
                            <?php endif; ?>
                        </div>
                        <div class="card-body">
                            <div class="card-title-row">
                                <h3 class="card-title"><?php echo htmlspecialchars($material['name']); ?></h3>
                                <a href="banka.php?level=<?php echo $selected_level_id; ?>&material=<?php echo $material['id']; ?>" class="card-arrow" aria-label="View files for <?php echo htmlspecialchars($material['name']); ?>">
                                    <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>
                            <?php if (!empty($material['description'])): ?>
                                <p class="card-description"><?php echo htmlspecialchars($material['description']); ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        
        <!-- Files Table View -->
        <?php elseif ($selected_level_id && $selected_material_id): ?>
            <section class="material-block material-block--files">
                <?php if (!$selected_level || !$selected_material): ?>
                    <div class="empty-state">
                        <i class="fa-solid fa-exclamation-triangle"></i>
                        <h3><?php _e('not_found', 'Not Found'); ?></h3>
                        <p><?php _e('not_found_text', 'The selected level or material does not exist or is not active.'); ?></p>
                    </div>
                <?php elseif (empty($files)): ?>
                    <div class="empty-state">
                        <i class="fa-solid fa-file"></i>
                        <h3><?php _e('no_files_available', 'No Files Available'); ?></h3>
                        <p><?php _e('no_files_available_text', 'There are no files available for this material at the moment.'); ?></p>
                    </div>
                <?php else: ?>
                    <div class="material-files-wrapper">
                        <div class="material-files-header">
                            <div>
                                <div class="material-files-chip">
                                    <?php echo htmlspecialchars($selected_level['name']); ?>
                                </div>
                                <h2 class="material-files-title">
                                    <?php echo htmlspecialchars($selected_material['name']); ?>
                                </h2>
                                <?php if (!empty($selected_material['description'])): ?>
                                    <p class="material-files-description">
                                        <?php echo htmlspecialchars($selected_material['description']); ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                            <a href="banka.php?level=<?php echo $selected_level_id; ?>" class="material-files-back">
                                <i class="fa-solid fa-arrow-turn-up"></i>
                                <span><?php _e('browse_materials', 'Browse Materials'); ?></span>
                            </a>
                        </div>
                        
                        <?php
                            $file_icon_map = [
                                'pdf' => 'fa-file-pdf',
                                'doc' => 'fa-file-word',
                                'docx' => 'fa-file-word',
                                'xls' => 'fa-file-excel',
                                'xlsx' => 'fa-file-excel',
                                'ppt' => 'fa-file-powerpoint',
                                'pptx' => 'fa-file-powerpoint',
                                'zip' => 'fa-file-zipper',
                                'rar' => 'fa-file-zipper',
                                'mp4' => 'fa-file-video',
                                'mp3' => 'fa-file-audio',
                                'png' => 'fa-file-image',
                                'jpg' => 'fa-file-image',
                                'jpeg' => 'fa-file-image',
                                'gif' => 'fa-file-image',
                                'pkt' => 'fa-diagram-project',
                                'pka' => 'fa-diagram-project',
                            ];
                        ?>
                        <div class="material-files-grid">
                            <?php foreach ($files as $file): ?>
                                <?php
                                    $preview_url = get_google_drive_preview_url($file['google_drive_url']);
                                    $download_url = get_google_drive_download_url($file['google_drive_url']);
                                    $file_size = format_file_size($file['file_size']);
                                    $file_type = strtolower($file['file_type'] ?? '');
                                    $icon_class = $file_icon_map[$file_type] ?? 'fa-file-lines';
                                ?>
                                <article class="material-file-card" data-type="<?php echo htmlspecialchars($file_type ?: 'default'); ?>">
                                    <div class="material-file-icon">
                                        <i class="fa-solid <?php echo $icon_class; ?>"></i>
                                    </div>
                                    <h3 class="material-file-name" title="<?php echo htmlspecialchars($file['file_name']); ?>">
                                        <?php echo htmlspecialchars($file['file_name']); ?>
                                    </h3>
                                    <div class="material-file-meta">
                                        <span class="material-file-size"><?php echo $file_size; ?></span>
                                        <span class="material-file-type"><?php echo htmlspecialchars($file_type ?: 'file'); ?></span>
                                    </div>
                                    <div class="material-file-actions">
                                        <a href="<?php echo htmlspecialchars($preview_url); ?>" target="_blank" class="material-file-action is-primary">
                                            <i class="fa-solid fa-eye"></i>
                                            <span><?php _e('read', 'Read'); ?></span>
                                        </a>
                                        <a href="<?php echo htmlspecialchars($download_url); ?>" target="_blank" class="material-file-action">
                                            <i class="fa-solid fa-download"></i>
                                            <span><?php _e('save', 'Save'); ?></span>
                                        </a>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>
</div>

<script>
    (function() {
        function updateCardBodyHeights() {
            document.querySelectorAll('.card').forEach(function(card) {
                var image = card.querySelector('.card-image');
                var body = card.querySelector('.card-body');
                if (!image || !body) {
                    return;
                }
                var imageHeight = image.getBoundingClientRect().height;
                if (imageHeight > 0) {
                    body.style.minHeight = (imageHeight * 0.28) + 'px';
                }
            });
        }

        if (typeof ResizeObserver !== 'undefined') {
            var resizeObserver = new ResizeObserver(updateCardBodyHeights);
            document.querySelectorAll('.card-image').forEach(function(image) {
                resizeObserver.observe(image);
            });
        }

        window.addEventListener('load', updateCardBodyHeights);
        window.addEventListener('resize', updateCardBodyHeights);
        document.addEventListener('DOMContentLoaded', updateCardBodyHeights);
    })();
    // Ensure handleImageError is available for banka images
    if (typeof window.handleImageError === 'undefined') {
        window.handleImageError = function(img) {
            if (!img || img.hasAttribute('data-error-handled')) return;
            img.setAttribute('data-error-handled', 'true');
            img.style.display = 'none';
            // Show fallback icon if it exists
            if (img.nextElementSibling && img.nextElementSibling.style) {
                img.nextElementSibling.style.display = 'flex';
            }
        };
    }
</script>

<?php include 'includes/footer.php'; ?>

