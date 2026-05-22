<?php
require_once 'config/config.php';

// Get current language
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$page_title = __('my_moyen', 'My Moyen');
$additional_css = ['assets/css/homepage-corporate.css'];

// Get platform settings - language aware
$primary_color = get_setting('primary_color', '#3498db');
$secondary_color = get_setting('secondary_color', '#2c3e50');

// Check if user is logged in
$is_logged_in = is_logged_in();
$user_id = $_SESSION['user_id'] ?? null;
$user_name = $_SESSION['user_name'] ?? null;

// Get educational level - only from GET parameter (explicit selection)
// Always ask for level selection unless explicitly provided via GET parameter
$educational_level_name = null;
$guest_level_id = null;

// Only use level if explicitly provided via GET parameter
if (isset($_GET['level_id'])) {
    $guest_level_id = (int)$_GET['level_id'];
    $_SESSION['guest_level_id'] = $guest_level_id;
    
    if ($guest_level_id) {
        try {
            $level_info = $db->fetchOne("SELECT name FROM levels WHERE id = ? AND is_active = 1", [$guest_level_id]);
            $educational_level_name = $level_info['name'] ?? null;
        } catch (Exception $e) {
            error_log("Error getting guest level: " . $e->getMessage());
            $educational_level_name = null;
        }
    }
} else {
    // No level_id in GET parameter - clear any stored session level to force selection
    unset($_SESSION['guest_level_id']);
}

// Get all active levels for the selection overlay (for guests)
$available_levels = [];
try {
    $available_levels = $db->fetchAll("SELECT id, name, description FROM levels WHERE is_active = 1 ORDER BY order_index, name");
} catch (Exception $e) {
    error_log("Error getting available levels: " . $e->getMessage());
    $available_levels = [];
}

// Map educational level names to branch IDs
$level_to_branch = [
    'bac info' => 'computer_science',
    'bacinfo' => 'computer_science',
    'bac_info' => 'computer_science',
    'علوم إعلامية' => 'computer_science',
    'علوم الإعلامية' => 'computer_science',
    
    'bac tech' => 'tech',
    'bactech' => 'bac_tech',
    'bac_tech' => 'tech',
    'علوم تقنية' => 'tech',
    'العلوم التقنية' => 'tech',
    
    'bac math' => 'math',
    'bacmath' => 'math',
    'bac_math' => 'math',
    'رياضيات' => 'math',
    'الرياضيات' => 'math',
    
    'bac science' => 'science_exp',
    'bacscience' => 'science_exp',
    'bac_science' => 'science_exp',
    'علوم تجريبية' => 'science_exp',
    'العلوم التجريبية' => 'science_exp',
    
    'bac lettres' => 'letters',
    'baclettres' => 'letters',
    'bac_lettres' => 'letters',
    'آداب' => 'letters',
    'الآداب' => 'letters',
    
    'bac economy' => 'economy',
    'baceconomy' => 'economy',
    'bac_economy' => 'economy',
    'اقتصاد وتصرف' => 'economy',
    'الاقتصاد والتصرف' => 'economy',
    
    'math' => 'math',
    'science_exp' => 'science_exp',
    'letters' => 'letters',
    'economy' => 'economy',
    'tech' => 'tech',
    'computer_science' => 'computer_science'
];

// Determine branch ID from educational level
$branch_id = null;
if ($educational_level_name) {
    $level_name_lower = strtolower(trim($educational_level_name));
    if (isset($level_to_branch[$level_name_lower])) {
        $branch_id = $level_to_branch[$level_name_lower];
    } else {
        foreach ($level_to_branch as $key => $value) {
            if (strpos($level_name_lower, $key) !== false || strpos($key, $level_name_lower) !== false) {
                $branch_id = $value;
                break;
            }
        }
    }
}

if (!$branch_id) {
    $branch_id = 'math';
}

// Branch data from reference files
$branchesData = [
    [
        'name' => 'الرياضيات',
        'id' => 'math',
        'subjects' => [
            ['name' => 'الرياضيات', 'coefficient' => 4],
            ['name' => 'العلوم الفيزيائية', 'coefficient' => 4],
            ['name' => 'علوم الحياة والأرض', 'coefficient' => 1],
            ['name' => 'الفرنسية', 'coefficient' => 1],
            ['name' => 'الفلسفة', 'coefficient' => 1],
            ['name' => 'الإعلامية', 'coefficient' => 1],
            ['name' => 'العربية', 'coefficient' => 1],
            ['name' => 'الإنجليزية', 'coefficient' => 1],
            ['name' => 'التربية البدنية', 'coefficient' => 1],
            ['name' => 'الخيار', 'coefficient' => 1, 'is_option' => true]
        ],
        'distinctive_subjects' => ['الرياضيات', 'العلوم الفيزيائية'],
        'total_coefficient' => 15
    ],
    [
        'name' => 'العلوم التجريبية',
        'id' => 'science_exp',
        'subjects' => [
            ['name' => 'الرياضيات', 'coefficient' => 3],
            ['name' => 'العلوم الفيزيائية', 'coefficient' => 4],
            ['name' => 'علوم الحياة والأرض', 'coefficient' => 4],
            ['name' => 'الفرنسية', 'coefficient' => 1],
            ['name' => 'الفلسفة', 'coefficient' => 1],
            ['name' => 'العربية', 'coefficient' => 1],
            ['name' => 'الإنجليزية', 'coefficient' => 1],
            ['name' => 'التربية البدنية', 'coefficient' => 1],
            ['name' => 'الإعلامية', 'coefficient' => 1],
            ['name' => 'الخيار', 'coefficient' => 1, 'is_option' => true]
        ],
        'distinctive_subjects' => ['علوم الحياة والأرض', 'العلوم الفيزيائية'],
        'total_coefficient' => 17
    ],
    [
        'name' => 'الآداب',
        'id' => 'letters',
        'subjects' => [
            ['name' => 'العلوم الإسلامية', 'coefficient' => 1],
            ['name' => 'التاريخ والجغرافيا', 'coefficient' => 3],
            ['name' => 'الفرنسية', 'coefficient' => 2],
            ['name' => 'الفلسفة', 'coefficient' => 4],
            ['name' => 'الإعلامية', 'coefficient' => 1],
            ['name' => 'العربية', 'coefficient' => 4],
            ['name' => 'الإنجليزية', 'coefficient' => 2],
            ['name' => 'التربية البدنية', 'coefficient' => 1],
            ['name' => 'الخيار', 'coefficient' => 1, 'is_option' => true]
        ],
        'distinctive_subjects' => ['العربية', 'الفلسفة'],
        'total_coefficient' => 18
    ],
    [
        'name' => 'الاقتصاد والتصرف',
        'id' => 'economy',
        'subjects' => [
            ['name' => 'الرياضيات', 'coefficient' => 2],
            ['name' => 'المحاسبة', 'coefficient' => 3],
            ['name' => 'الفرنسية', 'coefficient' => 1],
            ['name' => 'الفلسفة', 'coefficient' => 1],
            ['name' => 'الإعلامية', 'coefficient' => 1],
            ['name' => 'العربية', 'coefficient' => 1],
            ['name' => 'الاقتصاد', 'coefficient' => 3],
            ['name' => 'التاريخ والجغرافيا', 'coefficient' => 2],
            ['name' => 'الإنجليزية', 'coefficient' => 1],
            ['name' => 'التربية البدنية', 'coefficient' => 1],
            ['name' => 'الخيار', 'coefficient' => 1, 'is_option' => true]
        ],
        'distinctive_subjects' => ['الاقتصاد', 'المحاسبة'],
        'total_coefficient' => 16
    ],
    [
        'name' => 'العلوم التقنية',
        'id' => 'tech',
        'subjects' => [
            ['name' => 'التكنولوجيا', 'coefficient' => 4],
            ['name' => 'الرياضيات', 'coefficient' => 3],
            ['name' => 'العلوم الفيزيائية', 'coefficient' => 2],
            ['name' => 'العربية', 'coefficient' => 1],
            ['name' => 'الفلسفة', 'coefficient' => 1],
            ['name' => 'الفرنسية', 'coefficient' => 1],
            ['name' => 'الإنجليزية', 'coefficient' => 1],
            ['name' => 'العلوم الإسلامية', 'coefficient' => 1],
            ['name' => 'التربية البدنية', 'coefficient' => 1],
            ['name' => 'الخيار', 'coefficient' => 1, 'is_option' => true]
        ],
        'distinctive_subjects' => ['التكنولوجيا', 'الرياضيات'],
        'total_coefficient' => 15
    ],
    [
        'name' => 'علوم الإعلامية',
        'id' => 'computer_science',
        'subjects' => [
            ['name' => 'الرياضيات', 'coefficient' => 3],
            ['name' => 'العلوم الفيزيائية', 'coefficient' => 2],
            ['name' => 'الخوارزميات والبرمجة', 'coefficient' => 3],
            ['name' => 'أنظمة وتكنولوجيات المعلوماتية', 'coefficient' => 3],
            ['name' => 'الفرنسية', 'coefficient' => 1],
            ['name' => 'الفلسفة', 'coefficient' => 1],
            ['name' => 'العربية', 'coefficient' => 1],
            ['name' => 'الإنجليزية', 'coefficient' => 1],
            ['name' => 'التربية البدنية', 'coefficient' => 1],
            ['name' => 'الخيار', 'coefficient' => 1, 'is_option' => true]
        ],
        'distinctive_subjects' => ['الخوارزميات والبرمجة', 'أنظمة وتكنولوجيات المعلوماتية', 'الرياضيات'],
        'total_coefficient' => 16
    ]
];

// Find the selected branch
$selectedBranch = null;
foreach ($branchesData as $branch) {
    if ($branch['id'] === $branch_id) {
        $selectedBranch = $branch;
        break;
    }
}

if (!$selectedBranch) {
    $selectedBranch = $branchesData[0];
}

include 'includes/header.php';
?>

<style>
    :root {
        --primary-color: <?php echo get_setting('primary_color', '#3b82f6'); ?>;
        --radius: 6px;
    }

    <?php if ($is_rtl): ?>
    .calculator-wrapper { direction: rtl; }
    .level-overlay { direction: rtl; }
    <?php endif; ?>

    /* Level Selection Overlay */
    .level-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.8);
        backdrop-filter: blur(8px);
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 2rem;
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.3s ease, visibility 0.3s ease;
    }

    .level-overlay.show {
        opacity: 1;
        visibility: visible;
    }

    .level-overlay-content {
        background: white;
        padding: 2.5rem;
        max-width: 800px;
        width: 100%;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        transform: scale(0.9);
        transition: transform 0.3s ease;
    }

    .level-overlay.show .level-overlay-content {
        transform: scale(1);
    }

    .level-overlay-title {
        font-size: 1.75rem;
        font-weight: 700;
        color: #111827;
        margin-bottom: 1rem;
        text-align: center;
    }

    .level-overlay-subtitle {
        font-size: 1rem;
        color: #6b7280;
        text-align: center;
        margin-bottom: 2rem;
    }

    .levels-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .level-card {
        background: #f9fafb;
        border: 1px solid #e5e7eb;
        padding: 1.5rem;
        cursor: pointer;
        transition: all 0.2s ease;
        text-align: center;
    }

    .level-card:hover {
        border-color: var(--primary-color);
        background: white;
        transform: translateY(-4px);
        box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
    }

    .level-card.selected {
        border-color: var(--primary-color);
        background: #eff6ff;
        border-width: 2px;
    }

    .level-card-name {
        font-size: 1.125rem;
        font-weight: 600;
        color: #111827;
        margin-bottom: 0.5rem;
    }

    .level-card-description {
        font-size: 0.875rem;
        color: #6b7280;
    }

    .calculator-wrapper {
        max-width: 1400px;
        margin: 0 auto;
        padding: 2rem 1.5rem;
    }

    /* Main Calculator Card */
    .calculator-card {
        background: white;
        border: 1px solid #e5e7eb;
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .card-header {
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #f3f4f6;
    }

    .card-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #111827;
        margin: 0;
    }

    /* Goal Simulator */
    .goal-simulator {
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        padding: 1.5rem;
        margin-bottom: 2rem;
    }

    .goal-simulator h3 {
        font-size: 1.125rem;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .goal-controls {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }

    .target-average-blocks {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(80px, 1fr));
        gap: 0.75rem;
        margin-bottom: 0.5rem;
    }

    .target-average-block {
        aspect-ratio: 1;
        border: 2px solid;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        position: relative;
        overflow: hidden;
    }

    .target-average-block .block-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: #1e293b;
        position: relative;
        z-index: 1;
    }

    .goal-input {
        width: 120px;
        padding: 0.625rem 0.875rem;
        border: 1px solid #cbd5e1;
        text-align: center;
        font-size: 1rem;
        font-weight: 600;
        background: white;
        transition: all 0.2s ease;
    }

    .goal-input:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.1);
    }

    .goal-note {
        font-size: 0.875rem;
        color: #64748b;
        text-align: center;
        margin-top: 1rem;
        font-weight: 500;
    }

    /* Subjects Grid */
    .subjects-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
        gap: 1.25rem;
        margin-bottom: 1.5rem;
    }

    .subject-item {
        background: white;
        border: 1px solid #e5e7eb;
        padding: 1.5rem;
        transition: all 0.2s ease;
        position: relative;
    }

    .subject-item:hover {
        border-color: var(--primary-color);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    }

    .subject-item.locked {
        border-left: 3px solid var(--primary-color);
        background: #f8fafc;
    }

    .subject-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: 1.25rem;
        gap: 1rem;
    }

    .subject-info {
        flex: 1;
        text-align: <?php echo $is_rtl ? 'right' : 'left'; ?>;
    }

    .subject-name {
        font-size: 1.125rem;
        font-weight: 700;
        color: #111827;
        margin-bottom: 0.5rem;
        line-height: 1.4;
    }

    .subject-meta {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .subject-coefficient {
        font-size: 0.875rem;
        color: #475569;
        font-weight: 600;
        background: #e2e8f0;
        padding: 0.375rem 0.75rem;
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
    }

    .subject-type-badge {
        font-size: 0.75rem;
        color: #64748b;
        background: #f1f5f9;
        padding: 0.25rem 0.625rem;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .subject-actions {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .subject-controls {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .grade-input-wrapper {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .grade-input-label {
        font-size: 0.875rem;
        color: #64748b;
        font-weight: 500;
        white-space: nowrap;
        min-width: 60px;
    }

    .grade-input {
        flex: 1;
        padding: 0.875rem 1rem;
        border: 1px solid #d1d5db;
        font-size: 1.125rem;
        font-weight: 700;
        text-align: center;
        background: #fafafa;
        color: #111827;
        transition: all 0.2s ease;
        max-width: 120px;
    }

    .grade-input:focus {
        outline: none;
        border-color: var(--primary-color);
        background: white;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }

    .grade-input.error {
        border-color: #ef4444;
        background: #fef2f2;
    }

    .grade-input:disabled {
        background-color: #f3f4f6;
        cursor: not-allowed;
        opacity: 0.6;
    }

    .lock-btn {
        background: #f1f5f9;
        border: 1px solid #d1d5db;
        padding: 0.625rem;
        cursor: pointer;
        transition: all 0.2s ease;
        color: #64748b;
        font-size: 1rem;
        width: 44px;
        height: 44px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .lock-btn:hover {
        background: #e2e8f0;
        color: #475569;
        border-color: #94a3b8;
    }

    .lock-btn.locked {
        background: var(--primary-color);
        color: white;
        border-color: var(--primary-color);
    }

    .lock-btn.locked:hover {
        background: #2563eb;
        border-color: #2563eb;
    }

    .exempt-checkbox {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem;
        background: #f9fafb;
        border: 1px solid #e5e7eb;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .exempt-checkbox:hover {
        background: #f3f4f6;
        border-color: #d1d5db;
    }

    .exempt-checkbox input[type="checkbox"] {
        width: 18px;
        height: 18px;
        cursor: pointer;
        accent-color: var(--primary-color);
    }

    .exempt-checkbox label {
        font-size: 0.875rem;
        color: #374151;
        font-weight: 500;
        cursor: pointer;
        user-select: none;
    }

    /* Buttons */
    .buttons-container {
        display: flex;
        gap: 1rem;
        justify-content: center;
        margin-top: 1.5rem;
        flex-wrap: wrap;
    }

    .btn {
        padding: 0.875rem 2rem;
        border: none;
        font-size: 1rem;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .btn-primary {
        background: var(--primary-color);
        color: white;
    }

    .btn-primary:hover {
        background: #2563eb;
        transform: translateY(-2px);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }

    .btn-secondary {
        background: #f1f5f9;
        color: #475569;
        border: 2px solid #cbd5e1;
    }

    .btn-secondary:hover {
        background: #e2e8f0;
        transform: translateY(-2px);
    }

    /* Error Message */
    .error-message {
        color: #ef4444;
        font-size: 0.9rem;
        text-align: center;
        margin-top: 1rem;
        padding: 0.875rem 1.25rem;
        background: #fef2f2;
        border: 1px solid #fecaca;
        display: none;
        font-weight: 500;
    }

    .error-message.show {
        display: block;
        animation: slideDown 0.3s ease;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Results Section */
    .results-section {
        display: none;
        background: white;
        border: 1px solid #e5e7eb;
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .results-section.active {
        display: block;
        animation: fadeInUp 0.5s ease;
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .results-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .result-item {
        text-align: center;
        padding: 1.5rem 1rem;
        background: #f9fafb;
        border: 1px solid #e5e7eb;
        transition: all 0.2s ease;
    }

    .result-item:hover {
        border-color: var(--primary-color);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }

    .result-label {
        font-size: 0.875rem;
        color: #64748b;
        margin-bottom: 0.75rem;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }

    .result-value {
        font-size: 2rem;
        font-weight: 700;
        color: var(--primary-color);
    }

    .status-badge {
        display: inline-block;
        padding: 0.75rem 2rem;
        font-size: 1.125rem;
        font-weight: 600;
        text-align: center;
        margin-top: 1rem;
    }

    .status-pass {
        background-color: rgba(34, 197, 94, 0.15);
        color: #16a34a;
        border: 2px solid rgba(34, 197, 94, 0.3);
    }

    .status-rescue {
        background-color: rgba(245, 158, 11, 0.15);
        color: #d97706;
        border: 2px solid rgba(245, 158, 11, 0.3);
    }

    .status-monitoring {
        background-color: rgba(234, 179, 8, 0.15);
        color: #a16207;
        border: 2px solid rgba(234, 179, 8, 0.3);
    }

    .status-fail {
        background-color: rgba(239, 68, 68, 0.15);
        color: #dc2626;
        border: 2px solid rgba(239, 68, 68, 0.3);
    }

    #universityButtonContainer {
        animation: fadeInUp 0.5s ease;
    }

    #chooseUniversityBtn {
        padding: 1rem 2.5rem;
        font-size: 1.1rem;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
    }

    #chooseUniversityBtn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(59, 130, 246, 0.4);
    }

    /* University Section */
    .university-section {
        animation: fadeInUp 0.6s ease;
        transition: all 0.5s ease;
    }

    .university-section.show {
        display: block !important;
    }

    #showUniversityBtn {
        animation: fadeIn 0.5s ease;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .university-stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
        padding: 1.5rem;
        background: #f9fafb;
    }

    .university-stat-card {
        text-align: center;
        background: white;
        padding: 1rem;
        border: 1px solid #e5e7eb;
    }

    .university-stat-label {
        font-size: 0.875rem;
        color: #6b7280;
        margin-bottom: 0.5rem;
        font-weight: 500;
    }

    .university-stat-value {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--primary-color);
    }

    .universities-grid-section {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 1rem;
    }

    .university-option-card {
        background: white;
        border: 1px solid #e5e7eb;
        padding: 1.25rem;
        transition: all 0.2s ease;
    }

    .university-option-card:hover {
        border-color: var(--primary-color);
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        transform: translateY(-2px);
    }

    .university-option-card h4 {
        margin: 0 0 0.75rem 0;
        font-size: 1.125rem;
        font-weight: 700;
        color: #111827;
    }

    .university-option-card p {
        margin: 0.5rem 0;
        font-size: 0.875rem;
        color: #6b7280;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .university-option-card p i {
        color: var(--primary-color);
        width: 16px;
    }

    .university-option-card .min-score {
        display: inline-block;
        padding: 0.375rem 0.75rem;
        background: #f3f4f6;
        font-size: 0.875rem;
        font-weight: 600;
        color: #374151;
        margin-top: 0.5rem;
    }

    .eligibility-indicator {
        display: inline-block;
        width: 12px;
        height: 12px;
        margin-left: 0.5rem;
    }

    .eligibility-indicator.eligible {
        background: #22c55e;
    }

    .eligibility-indicator.maybe {
        background: #f59e0b;
    }

    .eligibility-indicator.not-eligible {
        background: #ef4444;
    }

    .eligibility-text {
        font-size: 0.875rem;
        color: #6b7280;
        margin-left: 0.5rem;
    }

    @media (max-width: 768px) {
        .universities-grid-section {
            grid-template-columns: 1fr;
        }

        .university-stats-row {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    /* Info Section */
    .info-section {
        background: white;
        border: 1px solid #e5e7eb;
        padding: 2rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .info-title {
        font-size: 1.125rem;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 1rem;
    }

    .distinctive-subjects {
        margin-top: 1rem;
    }

    .distinctive-subjects span {
        display: inline-block;
        padding: 0.375rem 1rem;
        background: var(--primary-color);
        color: white;
        font-size: 0.875rem;
        margin: 0.25rem;
    }

    .info-list {
        font-size: 0.9rem;
        color: #374151;
        line-height: 1.8;
    }

    .info-list p {
        margin-bottom: 0.5rem;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .calculator-wrapper {
            padding: 1rem;
        }

        .subjects-grid {
            grid-template-columns: 1fr;
        }

        .results-grid {
            grid-template-columns: 1fr;
        }

        .buttons-container {
            flex-direction: column;
        }

        .btn {
            width: 100%;
        }

        .target-average-blocks {
            grid-template-columns: repeat(5, 1fr);
            gap: 0.5rem;
        }

        .target-average-block .block-value {
            font-size: 1.25rem;
        }

        .target-average-block.selected .block-value {
            font-size: 1.4rem;
        }

        .levels-grid {
            grid-template-columns: 1fr;
        }

        .level-overlay-content {
            padding: 1.5rem;
        }
    }

    @media (max-width: 480px) {
        .target-average-blocks {
            grid-template-columns: repeat(3, 1fr);
        }
    }
</style>

<!-- Level Selection Overlay (for guests) -->
<div class="level-overlay" id="levelOverlay">
    <div class="level-overlay-content">
        <h2 class="level-overlay-title"><?php _e('select_your_level', 'Select Your Educational Level'); ?></h2>
        <p class="level-overlay-subtitle"><?php _e('select_level_description', 'Please select your educational level to continue'); ?></p>
        <div class="levels-grid" id="levelsGrid">
            <?php foreach ($available_levels as $level): ?>
                <div class="level-card" data-level-id="<?php echo $level['id']; ?>" data-level-name="<?php echo htmlspecialchars($level['name']); ?>">
                    <div class="level-card-name"><?php echo htmlspecialchars($level['name']); ?></div>
                    <?php if (!empty($level['description'])): ?>
                        <div class="level-card-description"><?php echo htmlspecialchars($level['description']); ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="calculator-wrapper" id="calculatorWrapper" style="display: none;">
    <!-- Main Calculator Card -->
    <div class="calculator-card">
        <div class="card-header">
            <h2 class="card-title"><?php 
                $calc_title = __('branch_calculator', 'Calculator for %s');
                echo str_replace('%s', htmlspecialchars($selectedBranch['name']), $calc_title); 
            ?></h2>
        </div>

        <!-- Goal Simulator -->
        <div class="goal-simulator">
            <h3>
                <i class="fa-solid fa-bullseye" style="font-size: 1.5rem;"></i>
                <span><?php _e('goal_simulator', 'Goal Simulator'); ?></span>
            </h3>
            <div class="goal-controls">
                <label style="font-weight: 600; color: #475569; font-size: 1rem; width: 100%; margin-bottom: 1rem;">
                    <?php _e('target_average', 'Target Average'); ?>:
                </label>
                <div id="targetAverageBlocksReact"></div>
                <input type="hidden" id="targetAverage" value="">
                <button class="btn btn-primary" onclick="fillTargetAverage()" style="padding: 0.625rem 1.5rem; font-size: 0.95rem; margin-top: 1rem; width: 100%;">
                    <?php _e('auto_fill', 'Auto Fill'); ?>
                </button>
            </div>
            <p class="goal-note">
                <i class="fa-solid fa-lightbulb"></i> <?php _e('goal_simulator_note', 'Lock subjects you\'re sure about, then auto-fill the rest to reach your target'); ?>
            </p>
        </div>

        <!-- Subjects Grid -->
        <div class="subjects-grid" id="subjectsGrid"></div>
        
        <!-- Error Message -->
        <div class="error-message" id="errorMessage"></div>
        
        <!-- Action Buttons -->
        <div class="buttons-container">
            <button class="btn btn-primary" onclick="calculateAverage()"><?php _e('calculate_average', 'Calculate Average'); ?></button>
            <button class="btn btn-secondary" onclick="resetCalculator()"><?php _e('reset', 'Reset'); ?></button>
        </div>
    </div>

    <!-- Results Section -->
    <div class="results-section" id="resultsSection">
        <div class="card-header">
            <h2 class="card-title"><?php _e('results', 'Results'); ?></h2>
        </div>
        <div class="results-grid">
            <div class="result-item">
                <div class="result-label"><?php _e('total_points', 'Total Points'); ?></div>
                <div class="result-value" id="totalPoints">0</div>
            </div>
            <div class="result-item">
                <div class="result-label"><?php _e('total_coefficients', 'Total Coefficients'); ?></div>
                <div class="result-value" id="totalCoefficients">0</div>
            </div>
            <div class="result-item">
                <div class="result-label"><?php _e('final_average', 'Final Average'); ?></div>
                <div class="result-value" id="finalAverage">0.00</div>
            </div>
        </div>
        <div style="text-align: center;">
            <div style="display: flex; align-items: center; justify-content: center; gap: 1rem; flex-wrap: wrap;">
                <div class="status-badge" id="statusBadge"></div>
                <button id="showUniversityBtn" class="btn btn-primary" onclick="showUniversitySection()" style="display: none; align-items: center; gap: 0.5rem;">
                    <i class="fas fa-graduation-cap"></i>
                    <span><?php _e('show_university_options', 'Show University Options'); ?></span>
                </button>
            </div>
        </div>
    </div>

    <!-- University Options Section -->
    <div class="university-section" id="universitySection" style="display: none;">
        <div class="calculator-card">
            <div class="card-header">
                <h2 class="card-title">
                    <i class="fas fa-graduation-cap" style="margin-<?php echo $is_rtl ? 'left' : 'right'; ?>: 0.5rem;"></i>
                    <?php _e('university_options', 'University Options'); ?>
                </h2>
            </div>
            
            <div class="university-stats-row">
                <div class="university-stat-card">
                    <div class="university-stat-label"><?php _e('your_average', 'Your Average'); ?></div>
                    <div class="university-stat-value" id="universityAverage">0.00</div>
                </div>
                <div class="university-stat-card" id="universityScoreContainer" style="display: none;">
                    <div class="university-stat-label"><?php _e('your_score', 'Your Score'); ?></div>
                    <div class="university-stat-value" id="universityScore">0.00</div>
                </div>
                <div class="university-stat-card" id="universityScoreBonusContainer" style="display: none;">
                    <div class="university-stat-label"><?php _e('score_with_bonus', 'Score with Bonus'); ?></div>
                    <div class="university-stat-value" id="universityScoreBonus">0.00</div>
                </div>
                <div class="university-stat-card">
                    <div class="university-stat-label"><?php _e('your_branch', 'Your Branch'); ?></div>
                    <div class="university-stat-value" id="universityBranch" style="font-size: 1.25rem;">-</div>
                </div>
            </div>

            <div class="universities-grid-section" id="universitiesGridSection">
                <!-- Universities will be loaded here -->
            </div>
        </div>
    </div>

    <!-- Info Section -->
    <div class="info-section">
        <div class="info-title"><?php _e('distinctive_subjects', 'Distinctive Subjects'); ?></div>
        <div class="distinctive-subjects" id="distinctiveSubjects"></div>
        
        <div style="margin-top: 2rem;">
            <div class="info-title"><?php _e('success_conditions', 'Success Conditions'); ?></div>
            <div class="info-list">
                <p><i class="fa-solid fa-check-circle" style="color: #22c55e;"></i> <strong><?php _e('pass', 'Pass'); ?>:</strong> <?php _e('average_above_10', 'Average ≥ 10/20'); ?></p>
                <p><i class="fa-solid fa-triangle-exclamation" style="color: #f59e0b;"></i> <strong><?php _e('rescue', 'Rescue'); ?>:</strong> <?php _e('average_between_9_10', 'Average between 9.00 and 9.99 (with conditions)'); ?></p>
                <p><i class="fa-solid fa-hourglass-half" style="color: #eab308;"></i> <strong><?php _e('monitoring', 'Monitoring'); ?>:</strong> <?php _e('average_between_7_9', 'Average between 7.00 and 8.99'); ?></p>
                <p><i class="fa-solid fa-xmark-circle" style="color: #ef4444;"></i> <strong><?php _e('fail', 'Fail'); ?>:</strong> <?php _e('average_below_7', 'Average < 7.00'); ?></p>
            </div>
        </div>
    </div>
</div>

<script>
    const selectedBranch = <?php echo json_encode($selectedBranch); ?>;
    const isLoggedIn = <?php echo $is_logged_in ? 'true' : 'false'; ?>;
    const availableLevels = <?php echo json_encode($available_levels); ?>;
    const hasLevel = <?php echo ($educational_level_name !== null) ? 'true' : 'false'; ?>;
    
    // Level Selection Logic
    (function() {
        const levelOverlay = document.getElementById('levelOverlay');
        const calculatorWrapper = document.getElementById('calculatorWrapper');
        
        // Check if user needs to select a level
        // Always show overlay unless level_id is in URL (explicit selection)
        function checkLevelSelection() {
            const urlParams = new URLSearchParams(window.location.search);
            const hasLevelInUrl = urlParams.has('level_id');
            
            if (hasLevelInUrl && hasLevel) {
                // Level explicitly selected via GET parameter and PHP has it
                calculatorWrapper.style.display = 'block';
                levelOverlay.classList.remove('show');
            } else {
                // No level in URL or PHP doesn't have it - always show overlay
                levelOverlay.classList.add('show');
                calculatorWrapper.style.display = 'none';
            }
        }
        
        // Handle level card selection
        document.querySelectorAll('.level-card').forEach(card => {
            card.addEventListener('click', function() {
                const levelId = this.getAttribute('data-level-id');
                const levelName = this.getAttribute('data-level-name');
                
                // Remove selected class from all cards
                document.querySelectorAll('.level-card').forEach(c => c.classList.remove('selected'));
                // Add selected class to clicked card
                this.classList.add('selected');
                
                // Clear localStorage to prevent auto-selection on next visit
                localStorage.removeItem('guest_level_id');
                localStorage.removeItem('guest_level_name');
                
                // Always reload page with level_id parameter (for both logged-in and guests)
                // This ensures the level is explicitly selected via GET parameter
                const url = new URL(window.location.href);
                url.searchParams.set('level_id', levelId);
                window.location.href = url.toString();
            });
        });
        
        // Clear localStorage if no level_id in URL (to prevent auto-selection)
        const urlParams = new URLSearchParams(window.location.search);
        if (!urlParams.has('level_id')) {
            localStorage.removeItem('guest_level_id');
            localStorage.removeItem('guest_level_name');
        }
        
        // Initialize on page load
        checkLevelSelection();
    })();
    
    function initCalculator() {
        const subjectsGrid = document.getElementById('subjectsGrid');
        subjectsGrid.innerHTML = '';
        
        selectedBranch.subjects.forEach((subject, index) => {
            const subjectItem = document.createElement('div');
            subjectItem.className = 'subject-item';
            
            const isPE = subject.name === 'التربية البدنية';
            const isOption = subject.is_option === true;
            const placeholder = isPE ? '18-20' : (isOption ? '0-20 (إذا > 10: يتم طرح 10)' : '0-20');
            
            const lockTitle = <?php echo json_encode(__('lock_subject', 'Lock this subject')); ?>;
            const exemptLabel = <?php echo json_encode(__('exempt', 'Exempt')); ?>;
            const gradeLabel = <?php echo json_encode(__('grade', 'Grade')); ?>;
            const optionalLabel = <?php echo json_encode(__('optional', 'Optional')); ?>;
            const peLabel = <?php echo json_encode(__('physical_education', 'Physical Education')); ?>;
            
            let html = `
                <div class="subject-header">
                    <div class="subject-info">
                        <div class="subject-name">${subject.name}</div>
                        <div class="subject-meta">`;
            
            if (!isOption) {
                html += `
                            <div class="subject-coefficient">
                                <i class="fa-solid fa-xmark" style="font-size: 0.7rem;"></i>
                                <span>${subject.coefficient}</span>
                            </div>`;
            }
            
            if (isOption) {
                html += `<div class="subject-type-badge">${optionalLabel}</div>`;
            } else if (isPE) {
                html += `<div class="subject-type-badge">${peLabel}</div>`;
            }
            
            html += `
                        </div>
                    </div>
                    <div class="subject-actions">
                        <button class="lock-btn" id="lock-${index}" onclick="toggleLock(${index})" title="${lockTitle}">
                            <i class="fas fa-lock-open"></i>
                        </button>
                    </div>
                </div>
                <div class="subject-controls">
                    <div class="grade-input-wrapper">
                        <span class="grade-input-label">${gradeLabel}:</span>
                        <input type="number" 
                               class="grade-input ${isOption ? 'option-input' : ''}" 
                               id="grade-${index}" 
                               min="0" 
                               max="20" 
                               step="0.01" 
                               placeholder="${placeholder}"
                               data-is-option="${isOption ? 'true' : 'false'}"
                               data-is-pe="${isPE ? 'true' : 'false'}"
                               data-coefficient="${subject.coefficient}">
                    </div>`;
            
            if (isPE) {
                html += `
                    <div class="exempt-checkbox" onclick="document.getElementById('exempt-${index}').click()">
                        <input type="checkbox" id="exempt-${index}" onchange="toggleExempt(${index})">
                        <label for="exempt-${index}">${exemptLabel}</label>
                    </div>`;
            }
            
            html += `
                </div>
            `;
            
            subjectItem.innerHTML = html;
            subjectsGrid.appendChild(subjectItem);
        });
        
        // Show distinctive subjects
        const distinctiveSubjects = document.getElementById('distinctiveSubjects');
        distinctiveSubjects.innerHTML = '';
        selectedBranch.distinctive_subjects.forEach(subject => {
            const span = document.createElement('span');
            span.textContent = subject;
            distinctiveSubjects.appendChild(span);
        });
        
        // Add input event listeners
        document.querySelectorAll('.grade-input').forEach(input => {
            input.addEventListener('input', function() {
                const value = parseFloat(this.value);
                if (!isNaN(value) && value > 20) {
                    this.value = 20;
                }
            });
            
            input.addEventListener('blur', function() {
                const value = parseFloat(this.value);
                if (!isNaN(value)) {
                    if (value > 20) {
                        this.value = 20;
                    } else if (value < 0) {
                        this.value = 0;
                    }
                }
            });
        });
    }
    
    function toggleExempt(index) {
        const checkbox = document.getElementById(`exempt-${index}`);
        const input = document.getElementById(`grade-${index}`);
        
        if (checkbox.checked) {
            input.disabled = true;
            input.value = '';
        } else {
            input.disabled = false;
        }
    }
    
    function toggleLock(index) {
        const lockBtn = document.getElementById(`lock-${index}`);
        const input = document.getElementById(`grade-${index}`);
        const subjectItem = lockBtn.closest('.subject-item');
        const isLocked = lockBtn.classList.contains('locked');
        
        if (isLocked) {
            lockBtn.classList.remove('locked');
            lockBtn.innerHTML = '<i class="fas fa-lock-open"></i>';
            input.classList.remove('locked');
            if (subjectItem) {
                subjectItem.classList.remove('locked');
            }
        } else {
            lockBtn.classList.add('locked');
            lockBtn.innerHTML = '<i class="fas fa-lock"></i>';
            input.classList.add('locked');
            if (subjectItem) {
                subjectItem.classList.add('locked');
            }
        }
    }
    
    function isSubjectLocked(index) {
        const lockBtn = document.getElementById(`lock-${index}`);
        return lockBtn && lockBtn.classList.contains('locked');
    }
    
    function fillTargetAverage() {
        const targetAverageInput = document.getElementById('targetAverage');
        const targetAverage = parseFloat(targetAverageInput.value);
        
        if (isNaN(targetAverage) || targetAverage < 0 || targetAverage > 20) {
            const errorMessage = document.getElementById('errorMessage');
            errorMessage.textContent = <?php echo json_encode(__('invalid_target_average', 'Please enter a valid target average between 0 and 20')); ?>;
            errorMessage.classList.add('show');
            return;
        }
        
        const errorMessage = document.getElementById('errorMessage');
        errorMessage.classList.remove('show');
        
        const branchTotalCoeff = selectedBranch.total_coefficient || 16;
        const totalPointsNeeded = targetAverage * branchTotalCoeff;
        
        let lockedPoints = 0;
        let lockedCoefficients = 0;
        const unlockedIndices = [];
        
        selectedBranch.subjects.forEach((subject, index) => {
            const input = document.getElementById(`grade-${index}`);
            const exemptCheckbox = document.getElementById(`exempt-${index}`);
            const isExempt = exemptCheckbox && exemptCheckbox.checked;
            const isLocked = isSubjectLocked(index);
            const isPE = subject.name === 'التربية البدنية';
            const isOption = subject.is_option === true;
            
            if (isExempt && isPE) {
                lockedPoints += 10 * subject.coefficient;
                lockedCoefficients += subject.coefficient;
            } else if (isLocked && input.value.trim() !== '') {
                let grade = parseFloat(input.value);
                
                if (isOption) {
                    if (grade > 10) {
                        grade = grade - 10;
                    } else {
                        grade = 0;
                    }
                    lockedPoints += grade;
                } else {
                    lockedPoints += grade * subject.coefficient;
                    lockedCoefficients += subject.coefficient;
                }
            } else if (!isLocked && !isExempt) {
                unlockedIndices.push(index);
            }
        });
        
        const remainingPoints = totalPointsNeeded - lockedPoints;
        const remainingCoefficients = branchTotalCoeff - lockedCoefficients;
        
        if (remainingCoefficients <= 0) {
            errorMessage.textContent = <?php echo json_encode(__('too_many_locked', 'Too many subjects are locked. Unlock some to use auto-fill.')); ?>;
            errorMessage.classList.add('show');
            return;
        }
        
        let maxPossiblePoints = lockedPoints;
        unlockedIndices.forEach(index => {
            const subject = selectedBranch.subjects[index];
            const isPE = subject.name === 'التربية البدنية';
            const isOption = subject.is_option === true;
            const exemptCheckbox = document.getElementById(`exempt-${index}`);
            const isExempt = exemptCheckbox && exemptCheckbox.checked;
            
            if (isExempt && isPE) {
                maxPossiblePoints += 10 * subject.coefficient;
            } else if (isPE) {
                maxPossiblePoints += 20 * subject.coefficient;
            } else if (isOption) {
                maxPossiblePoints += 10;
            } else {
                maxPossiblePoints += 20 * subject.coefficient;
            }
        });
        
        const maxPossibleAverage = maxPossiblePoints / branchTotalCoeff;
        
        if (targetAverage > maxPossibleAverage) {
            const impossibleMsg = <?php echo json_encode(__('target_impossible', 'Target average %.2f is not achievable with locked materials. Maximum possible: %.2f')); ?>;
            errorMessage.textContent = impossibleMsg.replace('%.2f', targetAverage.toFixed(2)).replace('%.2f', maxPossibleAverage.toFixed(2));
            errorMessage.classList.add('show');
            errorMessage.style.color = '#ef4444';
            return;
        }
        
        const unlockedSubjects = unlockedIndices.map(index => ({
            index: index,
            subject: selectedBranch.subjects[index],
            coefficient: selectedBranch.subjects[index].coefficient
        })).sort((a, b) => b.coefficient - a.coefficient);
        
        const averageNeeded = remainingPoints / remainingCoefficients;
        
        let distributedPoints = 0;
        const grades = [];
        
        unlockedSubjects.forEach((item, idx) => {
            const subject = item.subject;
            const isPE = subject.name === 'التربية البدنية';
            const isOption = subject.is_option === true;
            
            let grade;
            
            if (isPE) {
                grade = Math.max(17, Math.min(20, averageNeeded + 2));
            } else if (isOption) {
                grade = Math.max(15, Math.min(20, averageNeeded + 3));
            } else {
                const boost = (subject.coefficient / 4) * 2;
                grade = averageNeeded + boost;
                grade = Math.max(8, Math.min(20, grade));
            }
            
            grades.push({ index: item.index, grade: grade });
            
            if (isOption) {
                const adjustedGrade = grade > 10 ? grade - 10 : 0;
                distributedPoints += adjustedGrade;
            } else {
                distributedPoints += grade * subject.coefficient;
            }
        });
        
        const diff = remainingPoints - distributedPoints;
        if (Math.abs(diff) > 0.1) {
            const adjustment = diff / remainingCoefficients;
            grades.forEach(grade => {
                const subject = selectedBranch.subjects[grade.index];
                const isPE = subject.name === 'التربية البدنية';
                const isOption = subject.is_option === true;
                
                if (isPE) {
                    grade.grade = Math.max(17, Math.min(20, grade.grade + adjustment));
                } else if (isOption) {
                    grade.grade = Math.max(15, Math.min(20, grade.grade + adjustment));
                } else {
                    grade.grade = Math.max(8, Math.min(20, grade.grade + adjustment));
                }
            });
        }
        
        grades.forEach(item => {
            const input = document.getElementById(`grade-${item.index}`);
            if (input && !isSubjectLocked(item.index)) {
                const finalGrade = Math.min(20, Math.max(0, parseFloat(item.grade.toFixed(2))));
                input.value = finalGrade;
            }
        });
        
        const successMsg = document.getElementById('errorMessage');
        successMsg.textContent = <?php echo json_encode(__('auto_fill_success', 'Grades filled! Adjust as needed and calculate.')); ?>;
        successMsg.style.color = '#16a34a';
        successMsg.classList.add('show');
        
        setTimeout(() => {
            successMsg.classList.remove('show');
            successMsg.style.color = '#ef4444';
        }, 2000);
        
        setTimeout(() => {
            calculateAverage();
        }, 500);
    }
    
    function validateGrade(value) {
        const num = parseFloat(value);
        return !isNaN(num) && num >= 0 && num <= 20;
    }
    
    function calculateAverage() {
        const errorMessage = document.getElementById('errorMessage');
        let hasError = false;
        let totalPoints = 0;
        let totalCoefficients = 0;
        
        document.querySelectorAll('.grade-input').forEach(input => {
            input.classList.remove('error');
        });
        errorMessage.classList.remove('show');
        
        const grades = {};
        
        selectedBranch.subjects.forEach((subject, index) => {
            const input = document.getElementById(`grade-${index}`);
            const exemptCheckbox = document.getElementById(`exempt-${index}`);
            const isExempt = exemptCheckbox && exemptCheckbox.checked;
            const isOption = subject.is_option === true;
            const isPE = subject.name === 'التربية البدنية';
            
            if (isExempt && isPE) {
                grades[subject.name] = 10;
                totalPoints += 10 * subject.coefficient;
                totalCoefficients += subject.coefficient;
                return;
            }
            
            if (isExempt) {
                return;
            }
            
            const value = input.value.trim();
            
            if (value === '') {
                input.classList.add('error');
                hasError = true;
                errorMessage.textContent = <?php echo json_encode(__('fill_all_fields', 'Please fill all fields or mark exempt')); ?>;
                errorMessage.classList.add('show');
            } else if (!validateGrade(value)) {
                input.classList.add('error');
                hasError = true;
                errorMessage.textContent = <?php echo json_encode(__('grades_between_0_20', 'Grades must be between 0 and 20')); ?>;
                errorMessage.classList.add('show');
            } else {
                let grade = parseFloat(value);
                
                if (isOption) {
                    if (grade > 10) {
                        grade = grade - 10;
                    } else {
                        grade = 0;
                    }
                    grades[subject.name] = grade;
                    totalPoints += grade;
                } else {
                    grades[subject.name] = grade;
                    totalPoints += grade * subject.coefficient;
                    totalCoefficients += subject.coefficient;
                }
            }
        });
        
        if (hasError) return;
        
        const branchTotalCoeff = selectedBranch.total_coefficient || totalCoefficients;
        const average = totalPoints / branchTotalCoeff;
        
        let score = null;
        let scoreWithBonus = null;
        
        if (selectedBranch.id === 'computer_science') {
            score = calculateBacInfoScore(average, grades);
            scoreWithBonus = score + (score * 0.07);
        } else if (selectedBranch.id === 'math') {
            score = calculateBacMathScore(average, grades);
            scoreWithBonus = score + (score * 0.07);
        } else if (selectedBranch.id === 'science_exp') {
            score = calculateBacScienceExpScore(average, grades);
            scoreWithBonus = score + (score * 0.07);
        } else if (selectedBranch.id === 'economy') {
            score = calculateBacEconomyScore(average, grades);
            scoreWithBonus = score + (score * 0.07);
        } else if (selectedBranch.id === 'letters') {
            score = calculateBacLettersScore(average, grades);
            scoreWithBonus = score + (score * 0.07);
        } else if (selectedBranch.id === 'tech') {
            score = calculateBacTechScore(average, grades);
            scoreWithBonus = score + (score * 0.07);
        }
        
        displayResults(totalPoints, branchTotalCoeff, average, score, scoreWithBonus);
    }
    
    function calculateBacInfoScore(average, grades) {
        const math = grades['الرياضيات'] || 0;
        const physique = grades['العلوم الفيزيائية'] || 0;
        const algo = grades['الخوارزميات والبرمجة'] || 0;
        const sti = grades['أنظمة وتكنولوجيات المعلوماتية'] || 0;
        const anglais = grades['الإنجليزية'] || 0;
        const français = grades['الفرنسية'] || 0;
        
        const fb = average * 4;
        const fs = (1.5 * math) + (0.5 * physique) + (1.5 * algo) + (0.5 * sti) + anglais + français;
        return fb + fs;
    }
    
    function calculateBacMathScore(average, grades) {
        const math = grades['الرياضيات'] || 0;
        const physique = grades['العلوم الفيزيائية'] || 0;
        const science = grades['علوم الحياة والأرض'] || 0;
        const anglais = grades['الإنجليزية'] || 0;
        const français = grades['الفرنسية'] || 0;
        
        const fb = average * 4;
        const fs = (2 * math) + (1.5 * physique) + (0.5 * science) + anglais + français;
        return fb + fs;
    }
    
    function calculateBacScienceExpScore(average, grades) {
        const math = grades['الرياضيات'] || 0;
        const physique = grades['العلوم الفيزيائية'] || 0;
        const science = grades['علوم الحياة والأرض'] || 0;
        const anglais = grades['الإنجليزية'] || 0;
        const français = grades['الفرنسية'] || 0;
        
        const fb = average * 4;
        const fs = (1 * math) + (1.5 * physique) + (1.5 * science) + anglais + français;
        return fb + fs;
    }
    
    function calculateBacEconomyScore(average, grades) {
        const math = grades['الرياضيات'] || 0;
        const economie = grades['الاقتصاد'] || 0;
        const gestion = grades['المحاسبة'] || 0;
        const hist_geo = grades['التاريخ والجغرافيا'] || 0;
        const anglais = grades['الإنجليزية'] || 0;
        const français = grades['الفرنسية'] || 0;
        
        const fb = average * 4;
        const fs = (0.5 * math) + (1.5 * economie) + (1.5 * gestion) + (0.5 * hist_geo) + anglais + français;
        return fb + fs;
    }
    
    function calculateBacLettersScore(average, grades) {
        const arabe = grades['العربية'] || 0;
        const philo = grades['الفلسفة'] || 0;
        const hist_geo = grades['التاريخ والجغرافيا'] || 0;
        const anglais = grades['الإنجليزية'] || 0;
        const français = grades['الفرنسية'] || 0;
        
        const fb = average * 4;
        const fs = (1.5 * arabe) + (1.5 * philo) + hist_geo + anglais + français;
        return fb + fs;
    }
    
    function calculateBacTechScore(average, grades) {
        const math = grades['الرياضيات'] || 0;
        const physique = grades['العلوم الفيزيائية'] || 0;
        const tech = grades['التكنولوجيا'] || 0;
        const anglais = grades['الإنجليزية'] || 0;
        const français = grades['الفرنسية'] || 0;
        
        const fb = average * 4;
        const fs = (1.5 * math) + (1 * physique) + (1 * tech) + anglais + français;
        return fb + fs;
    }
    
    function displayResults(totalPoints, totalCoefficients, average, score, scoreWithBonus) {
        document.getElementById('totalPoints').textContent = totalPoints.toFixed(2);
        document.getElementById('totalCoefficients').textContent = totalCoefficients;
        document.getElementById('finalAverage').textContent = average.toFixed(2);
        
        if (score !== null) {
            const scoreLabel = <?php echo json_encode(__('score', 'Score')); ?>;
            const scoreBonusLabel = <?php echo json_encode(__('score_with_bonus', 'Score with 7% Bonus')); ?>;
            
            if (document.getElementById('scoreResult')) {
                document.getElementById('scoreResult').textContent = score.toFixed(2);
            } else {
                const scoreItem = document.createElement('div');
                scoreItem.className = 'result-item';
                scoreItem.innerHTML = `
                    <div class="result-label">${scoreLabel}</div>
                    <div class="result-value" id="scoreResult">${score.toFixed(2)}</div>
                `;
                document.querySelector('.results-grid').appendChild(scoreItem);
            }
            
            if (scoreWithBonus !== null) {
                if (document.getElementById('scoreBonusResult')) {
                    document.getElementById('scoreBonusResult').textContent = scoreWithBonus.toFixed(2);
                } else {
                    const scoreBonusItem = document.createElement('div');
                    scoreBonusItem.className = 'result-item';
                    scoreBonusItem.innerHTML = `
                        <div class="result-label">${scoreBonusLabel}</div>
                        <div class="result-value" id="scoreBonusResult">${scoreWithBonus.toFixed(2)}</div>
                    `;
                    document.querySelector('.results-grid').appendChild(scoreBonusItem);
                }
            }
        }
        
        const statusBadge = document.getElementById('statusBadge');
        
        // Determine status based on average
        if (average >= 10) {
            statusBadge.textContent = <?php echo json_encode(__('pass', 'Pass')); ?>;
            statusBadge.className = 'status-badge status-pass';
            
            // Show university button for passing students
            const showUniversityBtn = document.getElementById('showUniversityBtn');
            if (showUniversityBtn) {
                showUniversityBtn.style.display = 'inline-flex';
            }
            
            // Store results for university section (but don't show it yet)
            window.calculatorResults = {
                average: average,
                score: score,
                scoreBonus: scoreWithBonus,
                branch: selectedBranch.id,
                branchName: selectedBranch.name
            };
        } else {
            statusBadge.textContent = average >= 9.00 ? <?php echo json_encode(__('rescue_possible', 'Rescue Possible')); ?> :
                                     average >= 7.00 ? <?php echo json_encode(__('monitoring', 'Monitoring')); ?> :
                                     <?php echo json_encode(__('fail', 'Fail')); ?>;
            statusBadge.className = average >= 9.00 ? 'status-badge status-rescue' :
                                   average >= 7.00 ? 'status-badge status-monitoring' :
                                   'status-badge status-fail';
            
            // Hide university button if not passing
            const showUniversityBtn = document.getElementById('showUniversityBtn');
            if (showUniversityBtn) {
                showUniversityBtn.style.display = 'none';
            }
            
            // Hide university section if not passing
            const universitySection = document.getElementById('universitySection');
            if (universitySection) {
                universitySection.style.display = 'none';
            }
        }
        
        document.getElementById('resultsSection').classList.add('active');
        
        // Smooth scroll to results with slower animation
        setTimeout(() => {
            smoothScrollToElement(document.getElementById('resultsSection'), 1000);
        }, 300);
    }
    
    function resetCalculator() {
        document.querySelectorAll('.grade-input').forEach(input => {
            input.value = '';
            input.classList.remove('error', 'locked');
            input.disabled = false;
        });
        
        document.querySelectorAll('input[type="checkbox"]').forEach(checkbox => {
            checkbox.checked = false;
        });
        
        document.querySelectorAll('.lock-btn').forEach(btn => {
            btn.classList.remove('locked');
            btn.innerHTML = '<i class="fas fa-lock-open"></i>';
        });
        
        const targetAverageInput = document.getElementById('targetAverage');
        if (targetAverageInput) {
            targetAverageInput.value = '';
        }
        
        const scoreResult = document.getElementById('scoreResult');
        const scoreBonusResult = document.getElementById('scoreBonusResult');
        if (scoreResult) {
            scoreResult.parentElement.remove();
        }
        if (scoreBonusResult) {
            scoreBonusResult.parentElement.remove();
        }
        
        document.getElementById('resultsSection').classList.remove('active');
        document.getElementById('errorMessage').classList.remove('show');
        
        // Hide university section and button on reset
        const universitySection = document.getElementById('universitySection');
        if (universitySection) {
            universitySection.style.display = 'none';
            universitySection.classList.remove('show');
        }
        
        const showUniversityBtn = document.getElementById('showUniversityBtn');
        if (showUniversityBtn) {
            showUniversityBtn.style.display = 'none';
        }
        
        // Clear stored results
        window.calculatorResults = null;
    }
    
    // Show University Section
    function showUniversitySection() {
        if (!window.calculatorResults) {
            return;
        }

        const { average, score, scoreBonus, branch, branchName } = window.calculatorResults;
        const universitySection = document.getElementById('universitySection');
        
        if (universitySection) {
            // Load university options
            loadUniversityOptions(average, score, scoreBonus, branch, branchName);
            
            // Show section with animation
            universitySection.style.display = 'block';
            universitySection.classList.add('show');
            
            // Smooth scroll to university section with slower animation
            setTimeout(() => {
                smoothScrollToElement(universitySection, 1000);
            }, 100);
        }
    }

    // University Options Section
    function loadUniversityOptions(average, score, scoreBonus, branch, branchName) {
        // Update stats
        document.getElementById('universityAverage').textContent = average.toFixed(2);
        if (score !== null) {
            document.getElementById('universityScore').textContent = score.toFixed(2);
            document.getElementById('universityScoreContainer').style.display = 'block';
        } else {
            document.getElementById('universityScoreContainer').style.display = 'none';
        }
        if (scoreBonus !== null) {
            document.getElementById('universityScoreBonus').textContent = scoreBonus.toFixed(2);
            document.getElementById('universityScoreBonusContainer').style.display = 'block';
        } else {
            document.getElementById('universityScoreBonusContainer').style.display = 'none';
        }
        document.getElementById('universityBranch').textContent = branchName;

        // Load universities based on branch and score
        const universities = getUniversitiesForBranch(branch, score || scoreBonus || 0);
        const universitiesGrid = document.getElementById('universitiesGridSection');
        universitiesGrid.innerHTML = '';

        if (universities.length === 0) {
            universitiesGrid.innerHTML = `
                <div style="grid-column: 1 / -1; text-align: center; padding: 3rem;">
                    <i class="fas fa-university" style="font-size: 3rem; color: #cbd5e1; margin-bottom: 1rem;"></i>
                    <p style="color: #6b7280;">${<?php echo json_encode(__('no_universities_found', 'No universities found for your profile')); ?>}</p>
                </div>
            `;
            return;
        }

        universities.forEach(uni => {
            const isEligible = (score !== null && score >= uni.minScore) || (scoreBonus !== null && scoreBonus >= uni.minScore);
            const isMaybe = (score !== null && score >= uni.minScore - 10) || (scoreBonus !== null && scoreBonus >= uni.minScore - 10);
            
            const eligibilityClass = isEligible ? 'eligible' : (isMaybe ? 'maybe' : 'not-eligible');
            const eligibilityText = isEligible ? <?php echo json_encode(__('eligible', 'Eligible')); ?> : 
                                   (isMaybe ? <?php echo json_encode(__('maybe_eligible', 'Maybe Eligible')); ?> : 
                                    <?php echo json_encode(__('not_eligible', 'Not Eligible')); ?>);

            const card = document.createElement('div');
            card.className = 'university-option-card';
            card.innerHTML = `
                <h4>${uni.name}</h4>
                <p><i class="fas fa-map-marker-alt"></i> ${uni.location}</p>
                <p><i class="fas fa-book"></i> ${uni.program}</p>
                <div style="margin-top: 0.75rem;">
                    <span class="min-score">${<?php echo json_encode(__('min_score', 'Min Score')); ?>}: ${uni.minScore.toFixed(2)}</span>
                    <span class="eligibility-indicator ${eligibilityClass}"></span>
                    <span class="eligibility-text">${eligibilityText}</span>
                </div>
            `;
            universitiesGrid.appendChild(card);
        });
    }

    function getUniversitiesForBranch(branch, score) {
        // Sample university data - Replace with actual data from the guide PDF
        // This structure can be populated with data from دليل_التوجيه_الموسع_178_تخصص
        const allUniversities = {
            'math': [
                { name: 'هندسة مدنية', location: 'تونس', program: 'الرياضيات', minScore: 120.00 },
                { name: 'هندسة معمارية', location: 'تونس', program: 'الرياضيات', minScore: 130.00 },
                { name: 'هندسة ميكانيكية', location: 'صفاقس', program: 'الرياضيات', minScore: 125.00 },
                { name: 'هندسة كهربائية', location: 'تونس', program: 'الرياضيات', minScore: 128.00 },
                { name: 'هندسة معلوماتية', location: 'تونس', program: 'الرياضيات', minScore: 135.00 },
            ],
            'science_exp': [
                { name: 'طب', location: 'تونس', program: 'العلوم التجريبية', minScore: 150.00 },
                { name: 'صيدلة', location: 'منوبة', program: 'العلوم التجريبية', minScore: 140.00 },
                { name: 'طب أسنان', location: 'منوبة', program: 'العلوم التجريبية', minScore: 145.00 },
                { name: 'علوم بيولوجية', location: 'تونس', program: 'العلوم التجريبية', minScore: 120.00 },
                { name: 'كيمياء', location: 'تونس', program: 'العلوم التجريبية', minScore: 115.00 },
            ],
            'computer_science': [
                { name: 'هندسة معلوماتية', location: 'تونس', program: 'علوم الإعلامية', minScore: 140.00 },
                { name: 'هندسة شبكات', location: 'صفاقس', program: 'علوم الإعلامية', minScore: 135.00 },
                { name: 'ذكاء اصطناعي', location: 'تونس', program: 'علوم الإعلامية', minScore: 145.00 },
                { name: 'أمن معلوماتي', location: 'سوسة', program: 'علوم الإعلامية', minScore: 138.00 },
                { name: 'تطوير برمجيات', location: 'تونس', program: 'علوم الإعلامية', minScore: 130.00 },
            ],
            'economy': [
                { name: 'اقتصاد', location: 'تونس', program: 'الاقتصاد والتصرف', minScore: 120.00 },
                { name: 'محاسبة', location: 'تونس', program: 'الاقتصاد والتصرف', minScore: 125.00 },
                { name: 'إدارة أعمال', location: 'سوسة', program: 'الاقتصاد والتصرف', minScore: 118.00 },
                { name: 'تجارة دولية', location: 'تونس', program: 'الاقتصاد والتصرف', minScore: 122.00 },
                { name: 'مالية', location: 'تونس', program: 'الاقتصاد والتصرف', minScore: 128.00 },
            ],
            'letters': [
                { name: 'آداب عربية', location: 'تونس', program: 'الآداب', minScore: 110.00 },
                { name: 'آداب فرنسية', location: 'تونس', program: 'الآداب', minScore: 115.00 },
                { name: 'فلسفة', location: 'تونس', program: 'الآداب', minScore: 112.00 },
                { name: 'تاريخ', location: 'تونس', program: 'الآداب', minScore: 108.00 },
                { name: 'جغرافيا', location: 'تونس', program: 'الآداب', minScore: 110.00 },
            ],
            'tech': [
                { name: 'هندسة صناعية', location: 'صفاقس', program: 'العلوم التقنية', minScore: 125.00 },
                { name: 'هندسة إنتاج', location: 'سوسة', program: 'العلوم التقنية', minScore: 120.00 },
                { name: 'هندسة طاقة', location: 'قابس', program: 'العلوم التقنية', minScore: 118.00 },
                { name: 'هندسة مواد', location: 'تونس', program: 'العلوم التقنية', minScore: 122.00 },
                { name: 'هندسة تصميم', location: 'منوبة', program: 'العلوم التقنية', minScore: 128.00 },
            ]
        };

        return allUniversities[branch] || [];
    }

    // Smooth scroll function with custom duration
    function smoothScrollToElement(element, duration = 1000) {
        if (!element) return;
        
        const targetPosition = element.getBoundingClientRect().top + window.pageYOffset - 100; // 100px offset from top
        const startPosition = window.pageYOffset;
        const distance = targetPosition - startPosition;
        let startTime = null;
        
        function easeInOutCubic(t) {
            return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
        }
        
        function animation(currentTime) {
            if (startTime === null) startTime = currentTime;
            const timeElapsed = currentTime - startTime;
            const progress = Math.min(timeElapsed / duration, 1);
            const ease = easeInOutCubic(progress);
            
            window.scrollTo(0, startPosition + distance * ease);
            
            if (timeElapsed < duration) {
                requestAnimationFrame(animation);
            }
        }
        
        requestAnimationFrame(animation);
    }

    // React Component for Target Average Blocks with Smooth Animations
    (async function() {
        const React = await import('https://esm.sh/react@18');
        const { useState } = React;
        const { createRoot } = await import('https://esm.sh/react-dom@18/client');
        const { motion } = await import('https://esm.sh/motion@11.11.17/react');

        const TargetAverageBlocks = () => {
            const [selectedValue, setSelectedValue] = useState(null);

            const averageColors = {
                10: 'rgba(239, 68, 68, 0.3)',
                11: 'rgba(245, 158, 11, 0.3)',
                12: 'rgba(234, 179, 8, 0.3)',
                13: 'rgba(34, 197, 94, 0.3)',
                14: 'rgba(34, 197, 94, 0.4)',
                15: 'rgba(59, 130, 246, 0.3)',
                16: 'rgba(59, 130, 246, 0.4)',
                17: 'rgba(139, 92, 246, 0.3)',
                18: 'rgba(139, 92, 246, 0.4)',
            };

            const averageBorders = {
                10: 'rgba(239, 68, 68, 0.6)',
                11: 'rgba(245, 158, 11, 0.6)',
                12: 'rgba(234, 179, 8, 0.6)',
                13: 'rgba(34, 197, 94, 0.6)',
                14: 'rgba(34, 197, 94, 0.7)',
                15: 'rgba(59, 130, 246, 0.6)',
                16: 'rgba(59, 130, 246, 0.7)',
                17: 'rgba(139, 92, 246, 0.6)',
                18: 'rgba(139, 92, 246, 0.7)',
            };

            const handleSelect = (value) => {
                setSelectedValue(value);
                const targetAverageInput = document.getElementById('targetAverage');
                if (targetAverageInput) {
                    targetAverageInput.value = value;
                }
            };

            return React.createElement('div', {
                className: 'target-average-blocks'
            }, Array.from({ length: 9 }, (_, i) => {
                const value = i + 10;
                const isSelected = selectedValue === value;

                return React.createElement(motion.div, {
                    key: value,
                    className: 'target-average-block',
                    style: {
                        background: averageColors[value],
                        borderColor: averageBorders[value],
                        borderWidth: isSelected ? '3px' : '2px',
                    },
                    onClick: () => handleSelect(value),
                    initial: { scale: 0.8, opacity: 0, y: 20 },
                    animate: {
                        scale: isSelected ? 1.1 : 1,
                        opacity: 1,
                        y: 0,
                        borderWidth: isSelected ? 3 : 2,
                    },
                    whileHover: {
                        scale: isSelected ? 1.2 : 1.08,
                        y: -6,
                        boxShadow: '0 8px 20px rgba(0, 0, 0, 0.15)',
                        transition: { duration: 0.2 }
                    },
                    whileTap: { scale: 0.95 },
                    transition: {
                        type: 'spring',
                        stiffness: 300,
                        damping: 20,
                        delay: i * 0.05
                    }
                }, [
                    React.createElement(motion.span, {
                        key: 'value',
                        className: 'block-value',
                        animate: {
                            fontSize: isSelected ? '1.75rem' : '1.5rem',
                            color: isSelected ? '#0f172a' : '#1e293b',
                        },
                        transition: { duration: 0.2 }
                    }, value),
                    isSelected && React.createElement(motion.div, {
                        key: 'ripple',
                        style: {
                            position: 'absolute',
                            top: 0,
                            left: 0,
                            right: 0,
                            bottom: 0,
                            background: 'rgba(255, 255, 255, 0.2)',
                            borderRadius: 'inherit',
                        },
                        initial: { scale: 0, opacity: 0 },
                        animate: { scale: 1, opacity: 1 },
                        exit: { scale: 1.2, opacity: 0 },
                        transition: { duration: 0.3 }
                    })
                ]);
            }));
        };

        // Render React component
        const container = document.getElementById('targetAverageBlocksReact');
        if (container) {
            const root = createRoot(container);
            root.render(React.createElement(TargetAverageBlocks));
        }
    })();

    // Initialize calculator only if level is explicitly selected via GET parameter
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('level_id') && hasLevel) {
        initCalculator();
    }
</script>

    </main>

<?php include 'includes/footer.php'; ?>

