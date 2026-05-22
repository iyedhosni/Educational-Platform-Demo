<?php
require_once 'config/config.php';

$page_title = __('unauthorized_heading', 'Access Restricted');
$additional_css = ['assets/css/homepage-corporate.css'];

// Get platform settings
$platform_name = get_setting('platform_name', 'Educational Platform');
$primary_color = get_setting('primary_color', '#3498db');
$secondary_color = get_setting('secondary_color', '#2c3e50');

include 'includes/header.php';
?>

<style>
    .unauth-shell {
        min-height: 65vh;
        background: radial-gradient(circle at top, rgba(99,102,241,0.15), transparent 55%),
                    linear-gradient(120deg, rgba(15,23,42,0.02), rgba(99,102,241,0.08));
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 3rem 1rem;
    }

    .card {
        background: #fff;
        border-radius: 24px;
        border: 1px solid rgba(148, 163, 184, 0.25);
        box-shadow: 0 25px 60px rgba(15, 23, 42, 0.08);
        width: min(560px, 100%);
        padding: 2.5rem;
    }

    .card-header {
        display: flex;
        flex-direction: column;
        gap: 0.75rem;
        text-align: center;
    }

    .badge {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.35rem 1rem;
        border-radius: 999px;
        font-weight: 600;
        font-size: 0.85rem;
        background: rgba(239, 68, 68, 0.1);
        color: #b91c1c;
        border: 1px solid rgba(239, 68, 68, 0.2);
        margin: 0 auto;
    }

    .card-header h1 {
        margin: 0;
        font-size: 2.25rem;
        color: #0f172a;
        font-weight: 700;
    }

    .card-header p {
        margin: 0;
        color: #475569;
        font-size: 1rem;
        line-height: 1.6;
    }

    .card-content {
        margin: 2rem 0;
        display: grid;
        gap: 1rem;
    }

    .info-pill {
        padding: 0.75rem 1rem;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        color: #475569;
    }

    .info-pill i {
        color: <?php echo $primary_color; ?>;
    }

    .actions {
        display: grid;
        gap: 0.85rem;
        margin-top: 2rem;
    }

    .btn {
        display: inline-flex;
        gap: 0.6rem;
        align-items: center;
        justify-content: center;
        padding: 0.9rem 1.25rem;
        border-radius: 12px;
        font-weight: 600;
        border: 1px solid transparent;
        text-decoration: none;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        font-size: 0.95rem;
    }

    .btn-primary {
        background: <?php echo $primary_color; ?>;
        color: #fff;
        border-color: rgba(99,102,241,0.2);
        box-shadow: 0 10px 25px rgba(99,102,241,0.25);
    }

    .btn-secondary {
        background: #fff;
        color: #0f172a;
        border-color: #e2e8f0;
    }

    .btn:hover {
        transform: translateY(-1px);
    }

    .card-footer {
        margin-top: 2rem;
        text-align: center;
        font-size: 0.9rem;
        color: #94a3b8;
    }

    @media (min-width: 520px) {
        .actions {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .card {
            padding: 1.75rem;
            border-radius: 18px;
        }

        .card-header h1 {
            font-size: 1.75rem;
        }
    }
</style>

<section class="unauth-shell">
    <div class="card">
        <div class="card-header">
            <span class="badge">
                <i class="fas fa-shield-alt"></i> <?php echo __('security_alert', 'Security Alert'); ?>
            </span>
            <h1><?php echo __('unauthorized_heading', 'Access Restricted'); ?></h1>
            <p><?php echo __('unauthorized_message', 'You do not have permission to view this page. If you think this is a mistake, please reach out to the team.'); ?></p>
        </div>

        <div class="card-content">
            <div class="info-pill">
                <i class="fas fa-user-lock"></i>
                <div>
                    <strong><?php echo __('current_role', 'Current Role'); ?>:</strong>
                    <span><?php echo is_logged_in() ? ucfirst($_SESSION['user_role'] ?? 'student') : __('guest', 'Guest'); ?></span>
                </div>
            </div>
            <div class="info-pill">
                <i class="fas fa-clock"></i>
                <div>
                    <strong><?php echo __('timestamp', 'Timestamp'); ?>:</strong>
                    <span><?php echo format_local_datetime(date('Y-m-d H:i:s')); ?></span>
                </div>
            </div>
        </div>

        <div class="actions">
            <?php if (is_logged_in()): ?>
                <a href="dashboard.php" class="btn btn-primary">
                    <i class="fas fa-home"></i>
                    <?php echo __('go_to_dashboard', 'Go to Dashboard'); ?>
                </a>
            <?php else: ?>
                <a href="login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i>
                    <?php echo __('login', 'Login'); ?>
                </a>
            <?php endif; ?>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i>
                <?php echo __('back_to_home', 'Back to Home'); ?>
            </a>
        </div>

        <div class="card-footer">
            <?php echo __('need_help_contact', 'Need help? Contact support or your administrator.'); ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>

