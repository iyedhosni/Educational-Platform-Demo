<?php
require_once '../config/config.php';
require_once '../includes/heroicons.php';

// Check if user is logged in and is admin or forum_moderator
if (!is_logged_in() || !in_array($_SESSION['user_role'] ?? '', ['admin', 'forum_moderator'], true)) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_email = $_SESSION['user_email'];
$user_role = $_SESSION['user_role'] ?? 'admin';
$is_admin = ($user_role === 'admin');
$is_forum_moderator = ($user_role === 'forum_moderator');

// Get current page for active navigation
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?><?php echo get_setting('platform_name', 'Educational Platform'); ?></title>
    
    <?php
    // Platform Icon (Favicon)
    $platform_icon_url = get_setting('platform_icon_url', '');
    if (!empty($platform_icon_url)): ?>
        <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars(get_setting('site_url', SITE_URL) . '/' . $platform_icon_url, ENT_QUOTES, 'UTF-8'); ?>">
        <link rel="shortcut icon" type="image/x-icon" href="<?php echo htmlspecialchars(get_setting('site_url', SITE_URL) . '/' . $platform_icon_url, ENT_QUOTES, 'UTF-8'); ?>">
        <link rel="apple-touch-icon" href="<?php echo htmlspecialchars(get_setting('site_url', SITE_URL) . '/' . $platform_icon_url, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    
    <!-- Stylesheets -->
    <link rel="stylesheet" href="<?php echo get_setting('site_url', SITE_URL); ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?php echo get_setting('site_url', SITE_URL); ?>/assets/css/admin-modern.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <?php if (isset($additional_css)): ?>
        <?php foreach ($additional_css as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Almarai:wght@300;400;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* Inline critical styles for instant load */
        * { box-sizing: border-box; }
        body { margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        html[dir="rtl"] body, html[dir="rtl"] { font-family: 'Almarai', sans-serif; }
        
        /* Hide sidebar on mobile immediately to prevent flash */
        @media (max-width: 768px) {
            .admin-sidebar {
                display: none !important;
            }
            .admin-sidebar.show {
                display: flex !important;
            }
            .admin-sidebar.collapsed {
                display: none !important;
            }
        }
        
        /* Prevent sidebar animation on initial load if collapsed state is saved */
        html.sidebar-state-loading .admin-sidebar,
        html.sidebar-state-loading .admin-main {
            transition: none !important;
        }
        
        /* Use primary color from database for active nav links */
        <?php
        $primary_color = get_setting('primary_color', '#3b82f6');
        // Ensure color has # prefix
        if (substr($primary_color, 0, 1) !== '#') {
            $primary_color = '#' . $primary_color;
        }
        // Convert hex to RGB for rgba
        $hex = ltrim($primary_color, '#');
        // Handle 3-digit hex codes
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        // Ensure we have 6 digits
        if (strlen($hex) === 6) {
            $r = hexdec(substr($hex, 0, 2));
            $g = hexdec(substr($hex, 2, 2));
            $b = hexdec(substr($hex, 4, 2));
        } else {
            // Fallback to default blue
            $r = 59;
            $g = 130;
            $b = 246;
            $primary_color = '#3b82f6';
        }
        ?>
        .nav-link.active {
            background-color: rgba(<?php echo $r; ?>, <?php echo $g; ?>, <?php echo $b; ?>, 0.15);
            border-left-color: <?php echo $primary_color; ?>;
        }
        .nav-link:hover {
            border-left-color: <?php echo $primary_color; ?>;
        }
    </style>
    <script>
        // Apply collapsed state before body renders
        (function() {
            // On mobile, immediately remove collapsed class to prevent flash
            // Check immediately and also when DOM is ready
            function removeCollapsedOnMobile() {
                if (window.innerWidth <= 768) {
                    const sidebar = document.getElementById('adminSidebar');
                    if (sidebar && sidebar.classList.contains('collapsed')) {
                        sidebar.classList.remove('collapsed');
                    }
                    const main = document.getElementById('adminMain');
                    if (main && main.classList.contains('sidebar-collapsed')) {
                        main.classList.remove('sidebar-collapsed');
                    }
                }
            }
            
            // Run immediately if possible
            if (document.body) {
                removeCollapsedOnMobile();
            }
            
            // Also run when DOM is ready
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', removeCollapsedOnMobile);
            } else {
                removeCollapsedOnMobile();
            }
            
            // Also check after a tiny delay to catch any late additions
            setTimeout(removeCollapsedOnMobile, 10);
            
            if (typeof Storage !== 'undefined' && window.innerWidth > 768) {
                const isCollapsed = localStorage.getItem('admin_sidebar_collapsed') === 'true';
                if (isCollapsed) {
                    // Add class to body to prevent transitions
                    document.documentElement.classList.add('sidebar-state-loading');
                    // Store state for later application
                    window.__adminSidebarShouldBeCollapsed = true;
                }
            }
        })();
    </script>
</head>
<body class="admin-layout">
    <!-- Admin Sidebar -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <?php 
                // Check for sidebar logo first, fallback to main logo
                $sidebar_logo_url = get_setting('sidebar_logo_url', '');
                if ($sidebar_logo_url) {
                    $logo_url = get_logo_url($sidebar_logo_url);
                } else {
                    $logo_url = get_logo_url();
                }
                if ($logo_url): ?>
                    <img src="<?php echo htmlspecialchars($logo_url); ?>" alt="Logo" style="max-width: 200px; width: auto;">
                <?php endif; ?>
            </div>
            <button class="sidebar-toggle" aria-label="Toggle Sidebar">
                <?php echo icon('bars-3', 'md'); ?>
            </button>
        </div>
        
        <nav class="sidebar-nav">
            <?php if ($is_admin): ?>
            <!-- Dashboard Section -->
            <div class="nav-section">
                <h6 class="nav-section-title">Dashboard</h6>
                <a href="dashboard.php" class="nav-link <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><?php echo icon('chart-bar', 'md'); ?></span>
                    <span class="nav-text">Dashboard</span>
                </a>
            </div>
            <?php endif; ?>
            
            <?php if ($is_admin): ?>
            <!-- Content Management Section -->
            <div class="nav-section">
                <h6 class="nav-section-title">Content Management</h6>
                <a href="levels.php" class="nav-link <?php echo $current_page === 'levels.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><?php echo icon('academic-cap', 'md'); ?></span>
                    <span class="nav-text">Educational Levels</span>
                </a>
                <a href="subjects-lessons.php" class="nav-link <?php echo $current_page === 'subjects-lessons.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><?php echo icon('book-open', 'md'); ?></span>
                    <span class="nav-text">Subjects & Lessons</span>
                </a>
                <a href="lessons-upload-simple.php" class="nav-link <?php echo $current_page === 'lessons-upload-simple.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><?php echo icon('bolt', 'md'); ?></span>
                    <span class="nav-text">Quick Upload</span>
                </a>
                <a href="lessons-by-teacher.php" class="nav-link <?php echo $current_page === 'lessons-by-teacher.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><?php echo icon('user-group', 'md'); ?></span>
                    <span class="nav-text">Lessons by Teacher</span>
                </a>
            </div>
            
            <!-- Bank Management Section -->
            <div class="nav-section">
                <h6 class="nav-section-title">Bank Management</h6>
                <a href="material-bank.php" class="nav-link <?php echo $current_page === 'material-bank.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-folder-open"></i></span>
                    <span class="nav-text">Material Bank</span>
                </a>
                <a href="material-bank-ads.php" class="nav-link <?php echo $current_page === 'material-bank-ads.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-bullhorn"></i></span>
                    <span class="nav-text">Material Ads</span>
                </a>
                <?php
                // Check if we're on material-bank-files.php page
                if ($current_page === 'material-bank-files.php'): ?>
                    <a href="material-bank-files.php" class="nav-link active" style="padding-left: 3rem;">
                        <span class="nav-icon"><i class="fas fa-file"></i></span>
                        <span class="nav-text">Material Files</span>
                    </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <!-- Forum Section -->
            <div class="nav-section">
                <h6 class="nav-section-title">Forum Management</h6>
                <a href="forum-moderator.php" class="nav-link <?php echo $current_page === 'forum-moderator.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-shield-alt"></i></span>
                    <span class="nav-text">Moderator Panel</span>
                </a>
                <?php if ($is_admin): ?>
                <a href="forum-posts.php" class="nav-link <?php echo $current_page === 'forum-posts.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-comments"></i></span>
                    <span class="nav-text">Forum Moderation</span>
                    <?php
                    // Show pending posts count badge
                    try {
                        $pending_count = $db->fetchOne("SELECT COUNT(*) as count FROM forum_posts WHERE status = 'pending'")['count'];
                        if ($pending_count > 0): ?>
                            <span class="nav-badge" style="background: #ff4500; color: white; border-radius: 10px; padding: 2px 6px; font-size: 11px; font-weight: 600; margin-left: auto;">
                                <?php echo $pending_count; ?>
                            </span>
                        <?php endif;
                    } catch (Exception $e) {
                        // Ignore errors
                    }
                    ?>
                </a>
                <a href="forum-moderators.php" class="nav-link <?php echo $current_page === 'forum-moderators.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-user-shield"></i></span>
                    <span class="nav-text">Forum Moderators</span>
                </a>
                <a href="forum-chat.php" class="nav-link <?php echo $current_page === 'forum-chat.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-comment-dots"></i></span>
                    <span class="nav-text">احنا معاك - Chat</span>
                    <?php
                    // Show unread messages count badge
                    try {
                        $unread_count = $db->fetchOne("SELECT COUNT(DISTINCT student_id) as count FROM forum_anonymous_messages WHERE is_read = 0 AND is_from_student = 1")['count'];
                        if ($unread_count > 0): ?>
                            <span class="nav-badge" style="background: #25d366; color: white; border-radius: 10px; padding: 2px 6px; font-size: 11px; font-weight: 600; margin-left: auto;">
                                <?php echo $unread_count; ?>
                            </span>
                        <?php endif;
                    } catch (Exception $e) {
                        // Ignore errors
                    }
                    ?>
                </a>
                <?php endif; ?>
                <a href="forum-visitor-stats.php" class="nav-link <?php echo $current_page === 'forum-visitor-stats.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-chart-line"></i></span>
                    <span class="nav-text">Forum Visitor Stats</span>
                </a>
            </div>
            
            <?php if ($is_admin): ?>
            <!-- Pack Management Section -->
            <div class="nav-section">
                <h6 class="nav-section-title">Pack Management</h6>
                <a href="packs.php" class="nav-link <?php echo $current_page === 'packs.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><?php echo icon('cube', 'md'); ?></span>
                    <span class="nav-text">Learning Packs</span>
                </a>
                <a href="generate-codes.php" class="nav-link <?php echo $current_page === 'generate-codes.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><?php echo icon('key', 'md'); ?></span>
                    <span class="nav-text">Generate Codes</span>
                </a>
            </div>
            
            <!-- Live Sessions Section -->
            <div class="nav-section">
                <h6 class="nav-section-title">Live Sessions</h6>
                <a class="nav-link disabled" style="opacity: 0.5; cursor: not-allowed; pointer-events: none;">
                    <span class="nav-icon"><?php echo icon('video-camera', 'md'); ?></span>
                    <span class="nav-text">Live Sessions</span>
                    <i class="fas fa-lock" style="margin-left: auto; opacity: 0.6; font-size: 0.9rem;"></i>
                </a>
            </div>
            
            <!-- User Management Section -->
            <div class="nav-section">
                <h6 class="nav-section-title">User Management</h6>
                <a href="students.php" class="nav-link <?php echo $current_page === 'students.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><?php echo icon('academic-cap', 'md'); ?></span>
                    <span class="nav-text">Students</span>
                </a>
                <a href="teachers.php" class="nav-link <?php echo $current_page === 'teachers.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><?php echo icon('user-group', 'md'); ?></span>
                    <span class="nav-text">Teachers</span>
                </a>
                <a href="managers.php" class="nav-link <?php echo $current_page === 'managers.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><?php echo icon('users', 'md'); ?></span>
                    <span class="nav-text">Managers</span>
                </a>
            </div>
            
            <!-- Settings Section -->
            <div class="nav-section">
                <h6 class="nav-section-title">Settings</h6>
                <a href="settings.php" class="nav-link <?php echo $current_page === 'settings.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><?php echo icon('cog-6-tooth', 'md'); ?></span>
                    <span class="nav-text">Platform Settings</span>
                </a>
                <a href="revision-templates.php" class="nav-link <?php echo $current_page === 'revision-templates.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><i class="fas fa-video"></i></span>
                    <span class="nav-text">Revision Templates</span>
                </a>
                <a href="error-log.php" class="nav-link <?php echo $current_page === 'error-log.php' ? 'active' : ''; ?>">
                    <span class="nav-icon"><?php echo icon('shield-exclamation', 'md'); ?></span>
                    <span class="nav-text">Error Log</span>
                </a>
            </div>
            <?php endif; ?>
        </nav>
        
        <div class="sidebar-footer">
            <a href="../logout.php" class="logout-btn">
                <span class="nav-icon"><?php echo icon('arrow-right-on-rectangle', 'md'); ?></span>
                <span class="nav-text">Logout</span>
            </a>
        </div>
    </aside>
    
    <!-- Apply sidebar state immediately after sidebar element exists -->
    <script>
        (function() {
            function applySidebarStateNow() {
                if (window.__adminSidebarShouldBeCollapsed) {
                    const sidebar = document.getElementById('adminSidebar');
                    const main = document.getElementById('adminMain');
                    
                    if (sidebar && main) {
                        // Apply state immediately without transition
                        sidebar.classList.add('no-transition', 'collapsed');
                        main.classList.add('no-transition', 'sidebar-collapsed');
                        
                        // Remove loading class from html
                        document.documentElement.classList.remove('sidebar-state-loading');
                        
                        // Re-enable transitions after a delay
                        setTimeout(function() {
                            sidebar.classList.remove('no-transition');
                            main.classList.remove('no-transition');
                        }, 300);
                        
                        return true;
                    }
                }
                return false;
            }
            
            // Try immediately (elements should exist now)
            if (!applySidebarStateNow()) {
                // If not ready, try on DOMContentLoaded
                document.addEventListener('DOMContentLoaded', function() {
                    applySidebarStateNow();
                });
            }
        })();
    </script>
    
    <!-- Admin Main Content -->
    <div class="admin-main" id="adminMain">
        <!-- Top Bar -->
        <header class="admin-topbar">
            <div class="topbar-left">
                <button class="sidebar-toggle-mobile" aria-label="Toggle Menu">
                    <?php echo icon('bars-3', 'md'); ?>
                </button>
                <nav class="breadcrumb" aria-label="Breadcrumb">
                    <span class="breadcrumb-item">
                        <a href="dashboard.php">Admin</a>
                    </span>
                    <?php if (isset($page_title)): ?>
                        <span class="breadcrumb-separator">›</span>
                        <span class="breadcrumb-item current"><?php echo $page_title; ?></span>
                    <?php endif; ?>
                </nav>
            </div>
            
            <div class="topbar-right">
                <div class="topbar-actions">
                    <a href="../index.php" class="btn btn-outline btn-sm" target="_blank" title="View Site">
                        <?php echo icon('home', 'sm'); ?>
                        <span>View Site</span>
                    </a>
                    <div class="user-menu">
                        <button class="user-menu-toggle" aria-label="User Menu" aria-expanded="false">
                            <span class="user-avatar-small">
                                <?php echo strtoupper(substr($user_name, 0, 1)); ?>
                            </span>
                            <span><?php echo htmlspecialchars($user_name); ?></span>
                        </button>
                        <div class="user-dropdown" id="userDropdown" role="menu">
                            <a href="profile.php" role="menuitem">
                                <?php echo icon('user', 'sm'); ?>
                                My Profile
                            </a>
                            <a href="settings.php" role="menuitem">
                                <?php echo icon('cog-6-tooth', 'sm'); ?>
                                Settings
                            </a>
                            <hr>
                            <a href="../logout.php" role="menuitem">
                                <?php echo icon('arrow-right-on-rectangle', 'sm'); ?>
                                Logout
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Main Content Area -->
        <main class="admin-content">
            <?php if (isset($_GET['message'])): ?>
                <?php
                $messages = [
                    'logged_out' => ['type' => 'success', 'text' => 'You have been logged out successfully.'],
                    'login_required' => ['type' => 'warning', 'text' => 'Please login to access this page.'],
                    'unauthorized' => ['type' => 'danger', 'text' => 'You do not have permission to access this page.'],
                    'settings_updated' => ['type' => 'success', 'text' => 'Settings updated successfully.'],
                    'level_created' => ['type' => 'success', 'text' => 'Educational level created successfully.'],
                    'level_updated' => ['type' => 'success', 'text' => 'Educational level updated successfully.'],
                    'level_deleted' => ['type' => 'success', 'text' => 'Educational level deleted successfully.'],
                    'pack_created' => ['type' => 'success', 'text' => 'Learning pack created successfully.'],
                    'codes_generated' => ['type' => 'success', 'text' => 'Pack codes generated successfully.'],
                    'subject_created' => ['type' => 'success', 'text' => 'Subject created successfully.'],
                    'subject_updated' => ['type' => 'success', 'text' => 'Subject updated successfully.'],
                    'material_created' => ['type' => 'success', 'text' => 'Material created successfully.'],
                    'material_updated' => ['type' => 'success', 'text' => 'Material updated successfully.'],
                    'material_deleted' => ['type' => 'success', 'text' => 'Material deleted successfully.'],
                    'file_created' => ['type' => 'success', 'text' => 'File created successfully.'],
                    'file_updated' => ['type' => 'success', 'text' => 'File updated successfully.'],
                    'file_deleted' => ['type' => 'success', 'text' => 'File deleted successfully.'],
                ];
                
                $message = $_GET['message'];
                if (isset($messages[$message])): ?>
                    <div class="alert alert-<?php echo $messages[$message]['type']; ?> alert-dismissible fade-in" role="alert">
                        <?php echo $messages[$message]['text']; ?>
                        <button type="button" class="alert-close" aria-label="Close">×</button>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
