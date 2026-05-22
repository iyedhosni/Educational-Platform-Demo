<?php
require_once '../config/config.php';
require_login('admin');

$user_id = $_SESSION['user_id'];
$page_title = 'Generate Pack Codes';
$additional_css = [];

$error_message = '';
$success_message = '';
$generated_codes = [];

// Get pack_id from URL parameter
$pack_id = (int)($_GET['pack_id'] ?? 0);

// Handle code generation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'generate_codes') {
    $pack_id = (int)($_POST['pack_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);
    $expires_at = $_POST['expires_at'] ?? null;
    
    if ($pack_id <= 0 || $quantity <= 0) {
        $error_message = 'Please select a pack and enter a valid quantity.';
    } elseif (empty($expires_at)) {
        $error_message = 'Expiration date is required.';
    } elseif (strtotime($expires_at) < strtotime('today')) {
        $error_message = 'Expiration date must be in the future.';
    } elseif ($quantity > 100) {
        $error_message = 'Maximum 100 codes can be generated at once.';
    } else {
        try {
            $pack = $db->fetchOne("SELECT * FROM packs WHERE id = ?", [$pack_id]);
            if (!$pack) {
                $error_message = 'Selected pack not found.';
            } else {
                $db->beginTransaction();
                
                $generated_codes = [];
                $expires_timestamp = date('Y-m-d H:i:s', strtotime($expires_at));
                
                for ($i = 0; $i < $quantity; $i++) {
                    do {
                        $code = strtoupper(substr(md5(uniqid(rand(), true)), 0, 12));
                        $existing = $db->fetchOne("SELECT id FROM pack_codes WHERE code = ?", [$code]);
                    } while ($existing);
                    
                    $db->query("INSERT INTO pack_codes (pack_id, code, expires_at, created_by) VALUES (?, ?, ?, ?)", 
                               [$pack_id, $code, $expires_timestamp, $user_id]);
                    
                    $generated_codes[] = [
                        'code' => $code,
                        'pack_name' => $pack['name'],
                        'expires_at' => $expires_timestamp
                    ];
                }
                
                $db->commit();
                $success_message = "Successfully generated {$quantity} pack code(s) for '{$pack['name']}'.";
            }
        } catch (Exception $e) {
            $db->rollback();
            $error_message = 'Failed to generate codes. Please try again.';
            error_log("Code generation error: " . $e->getMessage());
        }
    }
}

// Get all packs
try {
    $packs = $db->fetchAll("SELECT p.*, l.name as level_name FROM packs p JOIN levels l ON p.level_id = l.id WHERE p.is_active = 1 ORDER BY p.name");
} catch (Exception $e) {
    $packs = [];
}

// Get recent codes with pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$per_page = 25;
$offset = ($page - 1) * $per_page;

try {
    $recent_codes = $db->fetchAll("SELECT pc.*, p.name as pack_name, u.full_name as created_by_name 
                                   FROM pack_codes pc 
                                   JOIN packs p ON pc.pack_id = p.id 
                                   JOIN users u ON pc.created_by = u.id 
                                   ORDER BY pc.created_at DESC 
                                   LIMIT ? OFFSET ?", [$per_page, $offset]);
    
    // Get total count for pagination
    $total_codes_count = $db->fetchOne("SELECT COUNT(*) as total FROM pack_codes")['total'] ?? 0;
    $total_pages = ceil($total_codes_count / $per_page);
} catch (Exception $e) {
    $recent_codes = [];
    $total_codes_count = 0;
    $total_pages = 1;
}

// Statistics
$stats = [
    'total_codes' => $db->fetchOne("SELECT COUNT(*) as count FROM pack_codes")['count'] ?? 0,
    'active_codes' => $db->fetchOne("SELECT COUNT(*) as count FROM pack_codes WHERE is_used = 0")['count'] ?? 0,
    'used_codes' => $db->fetchOne("SELECT COUNT(*) as count FROM pack_codes WHERE is_used = 1")['count'] ?? 0,
    'expired_codes' => $db->fetchOne("SELECT COUNT(*) as count FROM pack_codes WHERE expires_at IS NOT NULL AND DATE(expires_at) < CURDATE()")['count'] ?? 0,
];

include 'includes/admin-header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-6">
    <div>
        <h1 class="text-3xl font-bold text-gray-900 mb-2">Generate Pack Codes</h1>
        <p class="text-muted">Create activation codes for learning packs</p>
    </div>
    <a href="packs.php" class="btn btn-outline">
        ← Back to Packs
    </a>
</div>

<?php if ($error_message): ?>
    <div class="alert alert-danger alert-dismissible fade-in">
        <?php echo $error_message; ?>
        <button type="button" class="alert-close">×</button>
    </div>
<?php endif; ?>

<?php if ($success_message): ?>
    <div class="alert alert-success alert-dismissible fade-in">
        <?php echo $success_message; ?>
        <button type="button" class="alert-close">×</button>
    </div>
<?php endif; ?>

<!-- Statistics Cards -->
<div class="row mb-8">
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.1s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['total_codes'] ?? 0); ?></div>
                    <div class="kpi-label">Total Codes</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('key','xs'); ?> Access Codes</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('key', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.2s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['active_codes'] ?? 0); ?></div>
                    <div class="kpi-label">Active Codes</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('check-circle','xs'); ?> Available</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('check-circle', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.3s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['used_codes'] ?? 0); ?></div>
                    <div class="kpi-label">Used Codes</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('chart-bar','xs'); ?> Redeemed</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('chart-bar', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up flat-surface" style="animation-delay: 0.4s;">
            <div class="stat-card-header">
                <div>
                    <div class="kpi-number"><?php echo number_format($stats['expired_codes'] ?? 0); ?></div>
                    <div class="kpi-label">Expired Codes</div>
                    <div class="stat-change positive">
                        <span class="chip"><?php echo icon('clock','xs'); ?> Expired</span>
                    </div>
                </div>
                <div class="stat-icon">
                    <?php echo icon('clock', 'lg'); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Generate Codes Form -->
<div class="card mb-8 slide-in-up">
    <div class="card-header">
        <h3 class="card-title">Generate New Codes</h3>
    </div>
    <div class="card-body">
        <form method="POST" action="" onsubmit="showLoading(event.submitter)">
            <input type="hidden" name="action" value="generate_codes">
            
            <div class="row">
                <div class="col-6">
                    <div class="form-group">
                        <label for="pack_id" class="form-label required">Select Pack</label>
                        <select id="pack_id" name="pack_id" class="form-control" required>
                            <option value="">Choose a pack...</option>
                            <?php foreach ($packs as $pack): ?>
                                <option value="<?php echo $pack['id']; ?>" <?php echo $pack_id == $pack['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($pack['name'] . ' - ' . $pack['level_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-3">
                    <div class="form-group">
                        <label for="quantity" class="form-label required">Quantity</label>
                        <input type="number" id="quantity" name="quantity" class="form-control" value="10" min="1" max="100" required>
                        <small class="form-hint">Max 100 codes per batch</small>
                    </div>
                </div>
                <div class="col-3">
                    <div class="form-group">
                        <label for="expires_at" class="form-label required">Expiration Date</label>
                        <input type="date" id="expires_at" name="expires_at" class="form-control" required>
                        <small class="form-hint">Required</small>
                    </div>
                </div>
            </div>
            
            <div class="text-center">
                <button type="submit" class="btn btn-primary btn-lg">
                    <?php echo icon('key', 'md'); ?> Generate Codes
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Generated Codes Display -->
<?php if (!empty($generated_codes)): ?>
<div class="card mb-8 slide-in-up">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">✅ Generated Codes (<?php echo count($generated_codes); ?>)</h3>
        <button class="btn btn-sm btn-secondary" onclick="copyAllCodes()"><?php echo icon('clipboard', 'sm'); ?> Copy All</button>
    </div>
    <div class="card-body">
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 1rem;">
            <?php foreach ($generated_codes as $code_data): ?>
                <div class="code-card">
                    <code class="code-text"><?php echo $code_data['code']; ?></code>
                    <button class="btn btn-sm btn-outline" onclick="copyCode('<?php echo $code_data['code']; ?>')"><?php echo icon('clipboard', 'sm'); ?></button>
                </div>
            <?php endforeach; ?>
        </div>
        <textarea id="all-codes" style="position: absolute; left: -9999px;">
<?php foreach ($generated_codes as $code_data): ?>
<?php echo $code_data['code'] . "\n"; ?>
<?php endforeach; ?>
        </textarea>
    </div>
</div>
<?php endif; ?>

<!-- Recent Codes Table -->
<div class="table-container" data-table id="codesTable">
    <div class="table-header">
        <h2 class="table-title">All Codes</h2>
        <div class="table-actions">
            <div class="table-search">
                <span class="table-search-icon"><?php echo icon('magnifying-glass', 'sm'); ?></span>
                <input type="text" class="table-search-input" placeholder="Search codes..." aria-label="Search">
            </div>
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="table">
            <thead>
                <tr>
                    <th class="sortable">Code</th>
                    <th>Pack</th>
                    <th>Status</th>
                    <th class="sortable created-header-desktop">Created</th>
                    <th class="expires-header-desktop">Expires</th>
                    <th class="created-expires-header-mobile" style="display: none;">Date</th>
                    <th class="created-by-header-desktop">Created By</th>
                    <th class="actions-header-desktop">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recent_codes as $code): ?>
                    <tr>
                        <td class="code-cell">
                            <code class="code-clickable" onclick="copyCode('<?php echo $code['code']; ?>')" title="Click to copy" style="background: var(--gray-100); padding: 0.25rem 0.5rem; border-radius: 4px; font-weight: 600; cursor: pointer;">
                                <?php echo $code['code']; ?>
                            </code>
                        </td>
                        <td class="text-sm"><?php echo htmlspecialchars($code['pack_name']); ?></td>
                        <td>
                            <?php if ($code['is_used']): ?>
                                <span class="badge badge-success">Used</span>
                            <?php elseif ($code['expires_at']): 
                                // Compare dates properly - code expires at end of expiration date
                                $expires_date = date('Y-m-d', strtotime($code['expires_at']));
                                $today_date = date('Y-m-d');
                                $is_expired = $expires_date < $today_date;
                                ?>
                                <?php if ($is_expired): ?>
                                    <span class="badge badge-danger">Expired</span>
                                <?php else: ?>
                                    <span class="badge badge-info">Active</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge badge-info">Active</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-sm text-muted created-cell-desktop"><?php echo format_date($code['created_at'], 'M j, Y'); ?></td>
                        <td class="text-sm text-muted expires-cell-desktop">
                            <?php echo $code['expires_at'] ? format_date($code['expires_at'], 'M j, Y') : 'Never'; ?>
                        </td>
                        <td class="text-sm text-muted created-expires-cell-mobile" style="display: none;">
                            <div class="date-info-mobile">
                                <div><strong>Created:</strong> <?php echo format_date($code['created_at'], 'M j, Y'); ?></div>
                                <div><strong>Expires:</strong> <?php echo $code['expires_at'] ? format_date($code['expires_at'], 'M j, Y') : 'Never'; ?></div>
                            </div>
                        </td>
                        <td class="text-sm text-muted created-by-cell-desktop"><?php echo htmlspecialchars($code['created_by_name']); ?></td>
                        <td class="actions-cell-desktop">
                            <button class="btn btn-sm btn-secondary" onclick="copyCode('<?php echo $code['code']; ?>')" title="Copy">
                                <?php echo icon('clipboard', 'sm'); ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Pagination -->
    <?php if ($total_pages > 1): ?>
        <nav aria-label="Codes pagination" class="mt-4">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                            <?php echo icon('chevron-left', 'sm'); ?> Previous
                        </a>
                    </li>
                <?php endif; ?>
                
                <?php 
                // Show page numbers (current page ± 2 pages)
                $start_page = max(1, $page - 2);
                $end_page = min($total_pages, $page + 2);
                
                // Always show first page if not in range
                if ($start_page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => 1])) ?>">1</a>
                    </li>
                    <?php if ($start_page > 2): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
                
                <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                
                <?php 
                // Always show last page if not in range
                if ($end_page < $total_pages): ?>
                    <?php if ($end_page < $total_pages - 1): ?>
                        <li class="page-item disabled">
                            <span class="page-link">...</span>
                        </li>
                    <?php endif; ?>
                    <li class="page-item">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $total_pages])) ?>"><?= $total_pages ?></a>
                    </li>
                <?php endif; ?>
                
                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                            Next <?php echo icon('chevron-right', 'sm'); ?>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            <div class="text-center text-muted mt-2" style="font-size: 0.875rem;">
                Showing <?= $offset + 1 ?> to <?= min($offset + $per_page, $total_codes_count) ?> of <?= number_format($total_codes_count) ?> codes
            </div>
        </nav>
    <?php endif; ?>
</div>

<style>
.code-card {
    background: var(--gray-50);
    border: 2px solid var(--gray-300);
    border-radius: var(--radius-lg);
    padding: var(--space-4);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: var(--space-2);
    transition: all var(--transition-fast);
}

.code-card:hover {
    border-color: var(--primary-500);
    background: var(--gray-100);
}

.code-text {
    font-family: var(--font-mono);
    font-size: var(--text-base);
    font-weight: var(--font-bold);
    color: var(--primary-600);
    flex: 1;
}

:root { 
    --primary-color: <?php echo get_setting('primary_color', '#3b82f6'); ?>; 
    --radius: 6px; 
}

.flat-surface { 
    background: #ffffff !important; 
    border: 1px solid var(--gray-200) !important; 
    border-left: 4px solid var(--primary-color) !important;
}

.kpi-number { 
    font-size: 1.75rem; 
    font-weight: 800; 
    color: var(--gray-900);
}

.kpi-label { 
    color: var(--gray-600); 
    font-size: 0.9rem; 
    margin-top: 0.25rem;
}

.chip { 
    display: inline-flex; 
    align-items: center; 
    gap: 6px; 
    padding: 4px 8px; 
    border-radius: var(--radius); 
    background: #f3f4f6; 
    font-size: 12px; 
    color: #374151; 
    margin-top: 0.5rem;
}

.stat-icon { 
    background: var(--primary-color) !important; 
    color: #fff !important;
    border-radius: var(--radius) !important;
}

.stat-change.positive {
    color: var(--success-600);
}

.stat-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.stat-card-header > div:first-child {
    flex: 1;
}

/* Statistics Cards Responsive */
@media (max-width: 1200px) {
    .row .col-3 {
        flex: 0 0 50%;
        max-width: 50%;
    }
}

@media (max-width: 768px) {
    .row {
        margin-left: 0;
        margin-right: 0;
    }
    
    .row > div {
        margin-bottom: 1rem;
        padding-left: 0.5rem;
        padding-right: 0.5rem;
    }
    
    .row .col-3 {
        flex: 0 0 100%;
        max-width: 100%;
    }
    
    .kpi-number {
        font-size: 1.5rem;
    }
    
    .kpi-label {
        font-size: 0.85rem;
    }
    
    .chip {
        font-size: 11px;
        padding: 3px 6px;
    }
}

@media (max-width: 480px) {
    .kpi-number {
        font-size: 1.25rem;
    }
    
    .kpi-label {
        font-size: 0.8rem;
    }
    
    .chip {
        font-size: 10px;
        padding: 2px 5px;
    }
    
    .stat-icon {
        width: 40px;
        height: 40px;
    }
}

/* Recent Codes Table Responsive */
.code-clickable {
    transition: all 0.2s ease;
    user-select: none;
    position: relative;
}

.code-clickable:hover {
    background: var(--primary-100) !important;
    color: var(--primary-700) !important;
    transform: scale(1.02);
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

.code-clickable:active {
    transform: scale(0.98);
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
}

/* Mobile-specific styling for code clickable */
@media (max-width: 768px) {
    .code-clickable {
        border: 2px solid transparent;
    }
    
    .code-clickable:hover,
    .code-clickable:focus {
        border-color: var(--primary-300);
        outline: none;
    }
}

.date-info-mobile {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
    font-size: 0.875rem;
}

.date-info-mobile div {
    line-height: 1.4;
}

.date-info-mobile strong {
    color: var(--gray-700);
    font-weight: 600;
    margin-right: 0.5rem;
}

@media (max-width: 768px) {
    .table-container {
        overflow-x: hidden;
        width: 100%;
        max-width: 100%;
    }
    
    .table-responsive {
        overflow-x: hidden;
        width: 100%;
        max-width: 100%;
    }
    
    .table {
        width: 100%;
        max-width: 100%;
        table-layout: fixed;
        min-width: 0;
    }
    
    /* Hide desktop columns on mobile */
    .created-header-desktop,
    .expires-header-desktop,
    .created-by-header-desktop,
    .actions-header-desktop,
    .created-cell-desktop,
    .expires-cell-desktop,
    .created-by-cell-desktop,
    .actions-cell-desktop {
        display: none !important;
    }
    
    /* Show mobile columns */
    .created-expires-header-mobile,
    .created-expires-cell-mobile {
        display: table-cell !important;
    }
    
    /* Column widths for mobile */
    .table th:first-child,
    .table td:first-child {
        width: 25%;
        min-width: 120px;
    }
    
    .table th:nth-child(2),
    .table td:nth-child(2) {
        width: 30%;
        min-width: 100px;
    }
    
    .table th:nth-child(3),
    .table td:nth-child(3) {
        width: 15%;
        min-width: 70px;
    }
    
    .table th:nth-child(4),
    .table td:nth-child(4) {
        width: 30%;
        min-width: 120px;
    }
    
    /* Make code more prominent and clickable on mobile */
    .code-cell {
        width: 25%;
    }
    
    .code-clickable {
        display: block;
        padding: 0.5rem 0.75rem !important;
        text-align: center;
        width: 100%;
        max-width: 100%;
        box-sizing: border-box;
        word-break: break-all;
    }
    
    /* Adjust table cell padding */
    .table td,
    .table th {
        padding: 0.75rem 0.5rem;
        font-size: 0.875rem;
    }
    
    .table th {
        font-size: 0.75rem;
    }
    
    /* Stack table content better */
    .table td {
        vertical-align: middle;
    }
    
    /* Pack name truncation on mobile */
    .table td:nth-child(2) {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
}

@media (max-width: 480px) {
    .table-container {
        padding: 0;
    }
    
    .table-header {
        padding: 0.75rem;
        flex-direction: column;
        align-items: stretch;
        gap: 0.75rem;
    }
    
    .table-title {
        font-size: 1.125rem;
    }
    
    .table-search {
        width: 100%;
    }
    
    .table {
        width: 100%;
        max-width: 100%;
        font-size: 0.8125rem;
        table-layout: fixed;
    }
    
    .table td,
    .table th {
        padding: 0.5rem 0.375rem;
        font-size: 0.8125rem;
    }
    
    .table th {
        font-size: 0.7rem;
        padding: 0.5rem 0.25rem;
    }
    
    /* Adjust column widths for very small screens */
    .table th:first-child,
    .table td:first-child {
        width: 28%;
        min-width: 100px;
    }
    
    .table th:nth-child(2),
    .table td:nth-child(2) {
        width: 25%;
        min-width: 80px;
    }
    
    .table th:nth-child(3),
    .table td:nth-child(3) {
        width: 15%;
        min-width: 60px;
    }
    
    .table th:nth-child(4),
    .table td:nth-child(4) {
        width: 32%;
        min-width: 100px;
    }
    
    .code-clickable {
        padding: 0.375rem 0.5rem !important;
        font-size: 0.7rem;
        word-break: break-all;
        line-height: 1.3;
    }
    
    .date-info-mobile {
        font-size: 0.7rem;
        gap: 0.2rem;
    }
    
    .date-info-mobile div {
        line-height: 1.3;
    }
    
    .date-info-mobile strong {
        font-size: 0.7rem;
        margin-right: 0.25rem;
        display: inline-block;
        min-width: 50px;
    }
    
    /* Make badges smaller */
    .badge {
        font-size: 0.65rem;
        padding: 0.15rem 0.35rem;
    }
    
    /* Pack name truncation */
    .table td:nth-child(2) {
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 0.75rem;
    }
}

/* Pagination Styles */
.pagination {
    display: flex;
    list-style: none;
    padding: 0;
    margin: 0;
    gap: 0.5rem;
    flex-wrap: wrap;
    justify-content: center;
    align-items: center;
}

.justify-content-center {
    justify-content: center;
}

.page-item {
    display: inline-block;
}

.page-link {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.5rem 0.75rem;
    border: 1px solid var(--gray-300);
    background: var(--white);
    color: var(--gray-700);
    border-radius: var(--radius-md);
    font-size: 0.875rem;
    text-decoration: none;
    transition: all var(--transition-fast);
    cursor: pointer;
}

.page-link:hover {
    background: var(--gray-50);
    border-color: var(--gray-400);
    color: var(--gray-900);
}

.page-item.active .page-link {
    background: var(--primary-500);
    color: var(--white);
    border-color: var(--primary-500);
    font-weight: 600;
}

.page-item.disabled .page-link {
    opacity: 0.5;
    cursor: not-allowed;
    pointer-events: none;
}

@media (max-width: 768px) {
    .pagination {
        gap: 0.25rem;
    }
    
    .page-link {
        padding: 0.375rem 0.5rem;
        font-size: 0.8125rem;
    }
}

@media (max-width: 480px) {
    .page-link {
        padding: 0.25rem 0.375rem;
        font-size: 0.75rem;
    }
    
    .page-link span {
        display: none;
    }
}
</style>

<script>
function copyCode(code) {
    navigator.clipboard.writeText(code).then(() => {
        showToast('Code copied to clipboard!', 'success');
    }).catch(() => {
        showToast('Failed to copy code', 'danger');
    });
}

function copyAllCodes() {
    const textarea = document.getElementById('all-codes');
    textarea.select();
    navigator.clipboard.writeText(textarea.value).then(() => {
        showToast('All codes copied to clipboard!', 'success');
    }).catch(() => {
        showToast('Failed to copy codes', 'danger');
    });
}
</script>

<?php include 'includes/admin-footer.php'; ?>
