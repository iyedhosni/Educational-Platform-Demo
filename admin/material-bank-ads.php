<?php
require_once '../config/config.php';
require_login('admin');

$user_id = $_SESSION['user_id'];
$page_title = 'Material Bank Advertisements';
$additional_css = [];

$error_message = '';
$success_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ads_action'])) {
    $ads_action = $_POST['ads_action'];
    
    switch ($ads_action) {
        case 'create':
            $image_url = trim($_POST['ads_image_url'] ?? '');
            $link_url = trim($_POST['ads_link_url'] ?? '');
            $display_order = (int)($_POST['ads_display_order'] ?? 0);
            $is_active = isset($_POST['ads_is_active']) ? 1 : 0;

            // Handle image upload
            if (isset($_FILES['ads_image_file']) && $_FILES['ads_image_file']['error'] === UPLOAD_ERR_OK) {
                $upload_result = upload_admin_image($_FILES['ads_image_file'], 'ads');
                if ($upload_result['success']) {
                    $image_url = $upload_result['path'];
                } else {
                    $error_message = $upload_result['message'] ?? 'Failed to upload image.';
                }
            }

            if (empty($image_url)) {
                $error_message = 'Image is required. Please upload an image file.';
            } elseif (empty($error_message)) {
                $result = createMaterialBankAd($image_url, $link_url !== '' ? $link_url : null, $is_active, $display_order);
                if (!empty($result['success'])) {
                    $success_message = 'Advertisement created successfully.';
                } else {
                    $error_message = $result['message'] ?? 'Failed to create advertisement.';
                }
            }
            break;

        case 'update':
            $ad_id = (int)($_POST['ad_id'] ?? 0);
            $image_url = trim($_POST['ads_image_url'] ?? '');
            $link_url = trim($_POST['ads_link_url'] ?? '');
            $display_order = (int)($_POST['ads_display_order'] ?? 0);
            $is_active = isset($_POST['ads_is_active']) ? 1 : 0;

            // Handle image upload
            if (isset($_FILES['ads_image_file']) && $_FILES['ads_image_file']['error'] === UPLOAD_ERR_OK) {
                $upload_result = upload_admin_image($_FILES['ads_image_file'], 'ads');
                if ($upload_result['success']) {
                    // Delete old image if it exists and is a local file
                    if (!empty($image_url) && strpos($image_url, 'assets/images/') === 0) {
                        $old_path = '../' . $image_url;
                        if (file_exists($old_path)) {
                            @unlink($old_path);
                        }
                    }
                    $image_url = $upload_result['path'];
                } else {
                    $error_message = $upload_result['message'] ?? 'Failed to upload image.';
                }
            }

            if ($ad_id <= 0) {
                $error_message = 'Invalid advertisement reference.';
            } elseif (empty($image_url)) {
                $error_message = 'Image is required. Please upload an image file.';
            } elseif (empty($error_message)) {
                $data = [
                    'image_url' => $image_url,
                    'display_order' => $display_order,
                    'is_active' => $is_active,
                    'link_url' => $link_url === '' ? null : $link_url
                ];
                $result = updateMaterialBankAd($ad_id, $data);
                if (!empty($result['success'])) {
                    $success_message = 'Advertisement updated successfully.';
                } else {
                    $error_message = $result['message'] ?? 'Failed to update advertisement.';
                }
            }
            break;

        case 'delete':
            $ad_id = (int)($_POST['ad_id'] ?? 0);
            if ($ad_id <= 0) {
                $error_message = 'Invalid advertisement reference.';
            } else {
                $result = deleteMaterialBankAd($ad_id);
                if (!empty($result['success'])) {
                    $success_message = 'Advertisement deleted successfully.';
                } else {
                    $error_message = $result['message'] ?? 'Failed to delete advertisement.';
                }
            }
            break;
    }
    
    // Redirect to prevent form resubmission
    if ($error_message || $success_message) {
        $params = [];
        if ($error_message) {
            $params['ads_err'] = $error_message;
        }
        if ($success_message) {
            $params['ads_msg'] = 'success';
        }
        header('Location: material-bank-ads.php' . ($params ? '?' . http_build_query($params) : '') . '#ads-management');
        exit();
    }
}

// Get all material bank ads
$material_ads = getAllMaterialBankAds();

// Handle success/error messages from URL
$ads_success_map = [
    'created' => 'Advertisement created successfully.',
    'updated' => 'Advertisement updated successfully.',
    'deleted' => 'Advertisement deleted successfully.'
];

if (isset($_GET['ads_msg']) && $_GET['ads_msg'] === 'success') {
    $success_message = 'Operation completed successfully.';
} elseif (isset($_GET['ads_msg']) && isset($ads_success_map[$_GET['ads_msg']])) {
    $success_message = $ads_success_map[$_GET['ads_msg']];
}
if (isset($_GET['ads_err'])) {
    $error_message = htmlspecialchars($_GET['ads_err']);
}

include 'includes/admin-header.php';
?>

<!-- Page Header -->
<div class="page-header-wrapper mb-6">
    <div class="page-header-content">
        <div class="page-header-text">
            <h1 class="text-3xl font-bold text-gray-900 mb-2">Material Bank Advertisements</h1>
            <p class="text-muted">Manage promotional banners displayed on material bank pages.</p>
        </div>
    </div>
</div>

<div class="forum-moderation">
    <?php if ($error_message): ?>
        <div class="alert alert-danger">
            <?php echo htmlspecialchars($error_message); ?>
        </div>
    <?php endif; ?>

    <?php if ($success_message): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($success_message); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['ads_msg']) && isset($ads_success_map[$_GET['ads_msg']])): ?>
        <div class="alert alert-success">
            <?php echo htmlspecialchars($ads_success_map[$_GET['ads_msg']]); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['ads_err'])): ?>
        <div class="alert alert-danger">
            <?php echo htmlspecialchars($_GET['ads_err']); ?>
        </div>
    <?php endif; ?>

    <div class="forum-ads-admin" id="ads-management">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h4 mb-0">Material Bank Advertisements</h2>
        </div>
        <p class="section-description">Manage image-based banners that appear on material bank pages. Provide an image URL (hosted asset) and optional destination link.</p>
        
        <form method="POST" class="mb-4" enctype="multipart/form-data">
            <div class="forum-ads-form-row">
                <div class="forum-ads-form-group">
                    <label for="ads_image_file_new">Image *</label>
                    <input type="file" id="ads_image_file_new" name="ads_image_file" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp,image/svg+xml" required>
                    <small style="display: block; margin-top: 0.25rem; font-size: 0.875rem; color: #6b7280;">Max 5MB</small>
                    <input type="hidden" id="ads_image_url_new" name="ads_image_url" value="">
                </div>
                <div class="forum-ads-form-group">
                    <label for="ads_link_url_new">Link URL</label>
                    <input type="url" id="ads_link_url_new" name="ads_link_url" placeholder="https://destination.com">
                </div>
                <div class="forum-ads-form-group">
                    <label for="ads_display_order_new">Display Order</label>
                    <input type="number" id="ads_display_order_new" name="ads_display_order" value="0">
                </div>
                <div class="forum-ads-checkbox">
                    <input type="checkbox" id="ads_is_active_new" name="ads_is_active" value="1" checked>
                    <label for="ads_is_active_new" class="mb-0">Active</label>
                </div>
            </div>
            <div class="mt-3">
                <button type="submit" name="ads_action" value="create" class="btn btn-primary">
                    <i class="fas fa-plus"></i> Add Advertisement
                </button>
            </div>
        </form>
        
        <?php if (!empty($material_ads) && is_array($material_ads) && count($material_ads) > 0): ?>
            <div class="forum-ads-list">
                <?php foreach ($material_ads as $ad): 
                    $is_active = !empty($ad['is_active']);
                ?>
                    <form method="POST" class="forum-ads-item" enctype="multipart/form-data">
                        <input type="hidden" name="ad_id" value="<?php echo (int)$ad['id']; ?>">
                        
                        <?php if (!empty($ad['image_url'])): ?>
                            <div class="forum-ads-preview">
                                <?php 
                                $img_src = $ad['image_url'];
                                // If it's a relative path, make it absolute
                                if (strpos($img_src, 'assets/images/') === 0) {
                                    $img_src = '../' . $img_src;
                                }
                                ?>
                                <img src="<?php echo htmlspecialchars($img_src); ?>" alt="Advertisement preview" onerror="this.style.display='none';">
                            </div>
                        <?php endif; ?>
                        
                        <div class="forum-ads-form-row">
                            <div class="forum-ads-form-group">
                                <label>Image *</label>
                                <input type="file" name="ads_image_file" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp,image/svg+xml">
                                <small style="display: block; margin-top: 0.25rem; font-size: 0.875rem; color: #6b7280;">Upload new image to replace existing (Max 5MB)</small>
                                <input type="hidden" name="ads_image_url" value="<?php echo htmlspecialchars($ad['image_url'] ?? ''); ?>">
                            </div>
                            <div class="forum-ads-form-group">
                                <label>Link URL</label>
                                <input type="url" name="ads_link_url" value="<?php echo htmlspecialchars($ad['link_url'] ?? ''); ?>">
                            </div>
                            <div class="forum-ads-form-group">
                                <label>Display Order</label>
                                <input type="number" name="ads_display_order" value="<?php echo (int)($ad['display_order'] ?? 0); ?>">
                            </div>
                            <div class="forum-ads-checkbox">
                                <input type="checkbox" id="ads_is_active_<?php echo (int)$ad['id']; ?>" name="ads_is_active" value="1" <?php echo $is_active ? 'checked' : ''; ?>>
                                <label for="ads_is_active_<?php echo (int)$ad['id']; ?>" class="mb-0">Active</label>
                            </div>
                        </div>
                        
                        <div class="d-flex gap-2 mt-3">
                            <button type="submit" name="ads_action" value="update" class="btn btn-success btn-sm">
                                <i class="fas fa-save"></i> Update
                            </button>
                            <button type="submit" name="ads_action" value="delete" class="btn btn-outline-danger btn-sm" onclick="return confirm('Delete this advertisement?');" formnovalidate>
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-muted mb-0">No ads configured yet. Add one using the form above.</p>
        <?php endif; ?>
    </div>
</div>

<style>
    .forum-moderation {
        padding: 24px;
    }
    
    .forum-ads-admin {
        background: var(--bg-white);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 32px;
    }
    
    .section-description {
        color: var(--text-muted);
        font-size: 14px;
        margin-bottom: 20px;
    }
    
    .forum-ads-form-row {
        display: flex;
        gap: 16px;
        flex-wrap: wrap;
        align-items: flex-start;
    }
    
    .forum-ads-form-group {
        flex: 1 1 220px;
        display: flex;
        flex-direction: column;
    }
    
    .forum-ads-form-group label {
        font-weight: 600;
        margin-bottom: 6px;
        font-size: 13px;
    }
    
    .forum-ads-form-group input[type="url"],
    .forum-ads-form-group input[type="number"] {
        padding: 8px 10px;
        border: 1px solid var(--border-color);
        border-radius: 4px;
        background: var(--bg-white);
        font-size: 14px;
    }
    
    .forum-ads-checkbox {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        margin-top: 30px;
    }
    
    .forum-ads-checkbox input[type="checkbox"] {
        width: 18px;
        height: 18px;
    }
    
    .forum-ads-list {
        display: flex;
        flex-direction: column;
        gap: 16px;
        margin-top: 20px;
    }
    
    .forum-ads-item {
        background: var(--bg-light);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 16px;
    }
    
    .forum-ads-preview {
        margin-bottom: 12px;
        text-align: center;
    }
    
    .forum-ads-preview img {
        max-width: 100%;
        max-height: 200px;
        border-radius: 4px;
        border: 1px solid var(--border-color);
    }
    
    .forum-ads-item .btn {
        min-width: 120px;
    }
    
    .d-flex {
        display: flex;
    }
    
    .justify-content-between {
        justify-content: space-between;
    }
    
    .align-items-center {
        align-items: center;
    }
    
    .gap-2 {
        gap: 8px;
    }
    
    .mb-0 {
        margin-bottom: 0;
    }
    
    .mb-3 {
        margin-bottom: 16px;
    }
    
    .mb-4 {
        margin-bottom: 24px;
    }
    
    .mt-3 {
        margin-top: 16px;
    }
    
    .h4 {
        font-size: 1.25rem;
        font-weight: 600;
    }
</style>

<?php include 'includes/admin-footer.php'; ?>
