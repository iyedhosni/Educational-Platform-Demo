<?php
require_once '../config/config.php';
require_login('admin');

$user_id = $_SESSION['user_id'];
$page_title = 'Google Meet Setup';
$additional_css = [];

$error_message = '';
$success_message = '';

// Handle OAuth callback
if (isset($_GET['code'])) {
    try {
        require_once '../includes/GoogleMeetService.php';
        
        $meetService = new GoogleMeetService();
        $authCode = $_GET['code'];
        
        if ($meetService->authenticate($authCode)) {
            $success_message = 'Google Meet integration has been successfully set up!';
        } else {
            $error_message = 'Failed to authenticate with Google. Please try again.';
        }
    } catch (Exception $e) {
        $error_message = 'Setup failed: ' . $e->getMessage();
    }
}

// Check if already authenticated
$isAuthenticated = false;
try {
    require_once '../includes/GoogleMeetService.php';
    $meetService = new GoogleMeetService();
    $isAuthenticated = $meetService->isAuthenticated();
} catch (Exception $e) {
    // Service not configured yet
}

include 'includes/admin-header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-6">
    <div>
        <h1 class="text-3xl font-bold text-gray-900 mb-2">Google Meet Integration</h1>
        <p class="text-muted">Setup Google Calendar and Meet integration for live sessions</p>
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
    <?php echo $success_message; ?>
    <button type="button" class="alert-close">×</button>
</div>
<?php endif; ?>

<div class="row">
    <div class="col-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title"><?php echo icon('video-camera', 'md'); ?> Google Meet Setup</h3>
            </div>
            <div class="card-body">
                <?php if ($isAuthenticated): ?>
                    <div class="text-center">
                        <div style="font-size: 4rem; color: #22c55e; margin-bottom: 1rem;">
                            <?php echo icon('check-circle', '2xl'); ?>
                        </div>
                        <h4 class="text-green-600 mb-3">Google Meet Integration Active</h4>
                        <p class="text-muted mb-4">
                            Your Google Calendar and Meet integration is properly configured. 
                            You can now create live sessions that automatically generate Google Meet links.
                        </p>
                        <div class="d-flex gap-3 justify-content-center">
                            <a href="lives.php" class="btn btn-primary">
                                <?php echo icon('video-camera', 'sm'); ?> Manage Live Sessions
                            </a>
                            <a href="dashboard.php" class="btn btn-outline">
                                <?php echo icon('arrow-left', 'sm'); ?> Back to Dashboard
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="mb-4">
                        <h4>Setup Instructions</h4>
                        <div class="alert alert-warning mb-4">
                            <strong>⚠️ Important:</strong> Before clicking "Authorize Google Account", you must configure the redirect URI in your Google Cloud Console.
                        </div>
                        
                        <div class="bg-gray-100 p-4 rounded-lg mb-4">
                            <h5 class="font-semibold mb-2">Step 1: Configure Google Cloud Console</h5>
                            <ol class="list-decimal list-inside space-y-1 text-sm">
                                <li>Go to <a href="https://console.cloud.google.com" target="_blank" class="text-blue-600">Google Cloud Console</a></li>
                                <li>Select your project: <code class="bg-gray-200 px-1 rounded">electric-autumn-474912-v8</code></li>
                                <li>Navigate to "APIs & Services" → "Credentials"</li>
                                <li>Find your OAuth 2.0 Client ID and click to edit</li>
                                <li>Add this redirect URI: <code class="bg-gray-200 px-1 rounded"><?php echo (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/admin/google-auth-setup.php'; ?></code></li>
                                <li>Click "Save"</li>
                            </ol>
                        </div>
                        
                        <div class="bg-gray-100 p-4 rounded-lg mb-4">
                            <h5 class="font-semibold mb-2">Step 2: Authorize Access</h5>
                            <ol class="list-decimal list-inside space-y-1 text-sm">
                                <li>Click the "Authorize Google Account" button below</li>
                                <li>You'll be redirected to Google to sign in and grant permissions</li>
                                <li>Allow access to Google Calendar for creating Meet events</li>
                                <li>You'll be redirected back here with the setup complete</li>
                            </ol>
                        </div>
                    </div>
                    
                    <div class="alert alert-info mb-4">
                        <strong>Required Permissions:</strong>
                        <ul class="mb-0 mt-2">
                            <li>Create Google Calendar events</li>
                            <li>Generate Google Meet links</li>
                            <li>Manage calendar events (update, cancel)</li>
                        </ul>
                    </div>
                    
                    <div class="text-center">
                        <?php
                        try {
                            $authUrl = $meetService->getAuthUrl();
                        ?>
                            <a href="<?php echo htmlspecialchars($authUrl); ?>" class="btn btn-primary btn-lg">
                                <?php echo icon('google', 'md'); ?> Authorize Google Account
                            </a>
                        <?php
                        } catch (Exception $e) {
                        ?>
                            <div class="alert alert-warning">
                                <strong>Setup Error:</strong> <?php echo htmlspecialchars($e->getMessage()); ?>
                            </div>
                        <?php
                        }
                        ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-4">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title"><?php echo icon('information-circle', 'sm'); ?> What This Enables</h4>
            </div>
            <div class="card-body">
                <ul class="space-y-3">
                    <li class="flex items-start gap-2">
                        <span class="text-green-500 mt-1"><?php echo icon('check', 'sm'); ?></span>
                        <div>
                            <strong>Automatic Meet Links</strong>
                            <p class="text-sm text-muted">Live sessions automatically get Google Meet links</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="text-green-500 mt-1"><?php echo icon('check', 'sm'); ?></span>
                        <div>
                            <strong>Calendar Integration</strong>
                            <p class="text-sm text-muted">Events are created in Google Calendar</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="text-green-500 mt-1"><?php echo icon('check', 'sm'); ?></span>
                        <div>
                            <strong>Access Control</strong>
                            <p class="text-sm text-muted">Only students with eligible packs can join</p>
                        </div>
                    </li>
                    <li class="flex items-start gap-2">
                        <span class="text-green-500 mt-1"><?php echo icon('check', 'sm'); ?></span>
                        <div>
                            <strong>Easy Management</strong>
                            <p class="text-sm text-muted">Update or cancel meetings from admin panel</p>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
        
        <div class="card mt-4">
            <div class="card-header">
                <h4 class="card-title"><?php echo icon('shield-check', 'sm'); ?> Security</h4>
            </div>
            <div class="card-body">
                <p class="text-sm text-muted">
                    Your Google credentials are stored securely and only used to create 
                    calendar events and Meet links. Students cannot access your Google account.
                </p>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/admin-footer.php'; ?>
