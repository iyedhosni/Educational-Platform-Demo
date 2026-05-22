<?php
require_once '../config/config.php';
require_login('student');

// Get current language
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$page_title = $is_rtl ? 'تغيير كلمة المرور' : 'Change Password';
$additional_css = [];

include 'includes/student_header.php';
?>

<style>
    <?php if ($is_rtl): ?>
    .change-password-wrapper { direction: rtl; }
    <?php endif; ?>

    .change-password-wrapper {
        max-width: 600px;
        margin: 0 auto;
        padding: 2rem;
    }

    .password-form-card {
        background: #fff;
        border-radius: 20px;
        border: 1px solid #eef2f7;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
        padding: 2rem;
    }

    .form-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #111827;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .form-subtitle {
        color: #6b7280;
        font-size: 0.95rem;
        margin-bottom: 2rem;
    }

    .form-group {
        margin-bottom: 1.5rem;
    }

    .form-label {
        display: block;
        font-weight: 600;
        color: #374151;
        margin-bottom: 0.75rem;
        font-size: 0.95rem;
    }

    .form-input {
        width: 100%;
        padding: 0.875rem 1rem;
        font-size: 1rem;
        border: 2px solid #e5e7eb;
        border-radius: 12px;
        background: #f8fafc;
        outline: none;
        transition: all 0.3s ease;
        box-sizing: border-box;
    }

    .form-input:focus {
        border-color: var(--primary-color, #667eea);
        background: #fff;
        box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
    }

    .form-input-wrapper {
        position: relative;
    }

    .password-toggle {
        position: absolute;
        <?php echo $is_rtl ? 'left' : 'right'; ?>: 1rem;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        color: #6b7280;
        cursor: pointer;
        padding: 0.5rem;
        font-size: 1rem;
        z-index: 1;
    }

    .password-toggle:hover {
        color: #374151;
    }

    .btn-primary {
        background: var(--primary-color, #667eea);
        color: #fff;
        border: none;
        padding: 1rem 2rem;
        font-size: 1rem;
        font-weight: 600;
        border-radius: 12px;
        cursor: pointer;
        width: 100%;
        transition: all 0.2s ease;
    }

    .btn-primary:hover {
        opacity: 0.9;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
    }

    .btn-primary:disabled {
        opacity: 0.6;
        cursor: not-allowed;
        transform: none;
    }

    .alert {
        padding: 1rem;
        border-radius: 12px;
        margin-bottom: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .alert-error {
        background: #fef2f2;
        border: 2px solid #fecaca;
        color: #dc2626;
    }

    .alert-success {
        background: #f0fdf4;
        border: 2px solid #bbf7d0;
        color: #16a34a;
    }

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        color: var(--primary-color, #667eea);
        text-decoration: none;
        margin-bottom: 1.5rem;
        font-weight: 600;
        font-size: 0.95rem;
    }

    .back-link:hover {
        text-decoration: underline;
    }
</style>

<div class="change-password-wrapper">
    <a href="dashboard.php" class="back-link">
        <i class="fas fa-arrow-<?php echo $is_rtl ? 'right' : 'left'; ?>"></i>
        <?php echo $is_rtl ? 'العودة إلى لوحة التحكم' : 'Back to Dashboard'; ?>
    </a>

    <div class="password-form-card">
        <h1 class="form-title">
            <i class="fas fa-lock"></i>
            <?php echo $is_rtl ? 'تغيير كلمة المرور' : 'Change Password'; ?>
        </h1>
        <p class="form-subtitle">
            <?php echo $is_rtl 
                ? 'قم بتغيير كلمة المرور الخاصة بك للحفاظ على أمان حسابك.' 
                : 'Change your password to keep your account secure.'; ?>
        </p>

        <div id="alert-container"></div>

        <form id="change-password-form">
            <div class="form-group">
                <label for="current_password" class="form-label">
                    <?php echo $is_rtl ? 'كلمة المرور الحالية' : 'Current Password'; ?>
                </label>
                <div class="form-input-wrapper">
                    <input type="password" id="current_password" name="current_password" class="form-input" required>
                    <button type="button" class="password-toggle" onclick="togglePassword('current_password', this)">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <div class="form-group">
                <label for="new_password" class="form-label">
                    <?php echo $is_rtl ? 'كلمة المرور الجديدة' : 'New Password'; ?>
                </label>
                <div class="form-input-wrapper">
                    <input type="password" id="new_password" name="new_password" class="form-input" required minlength="<?php echo PASSWORD_MIN_LENGTH; ?>">
                    <button type="button" class="password-toggle" onclick="togglePassword('new_password', this)">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
                <small style="color: #6b7280; font-size: 0.85rem; margin-top: 0.5rem; display: block;">
                    <?php echo $is_rtl 
                        ? 'يجب أن تكون كلمة المرور على الأقل ' . PASSWORD_MIN_LENGTH . ' أحرف.' 
                        : 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.'; ?>
                </small>
            </div>

            <div class="form-group">
                <label for="confirm_password" class="form-label">
                    <?php echo $is_rtl ? 'تأكيد كلمة المرور' : 'Confirm New Password'; ?>
                </label>
                <div class="form-input-wrapper">
                    <input type="password" id="confirm_password" name="confirm_password" class="form-input" required>
                    <button type="button" class="password-toggle" onclick="togglePassword('confirm_password', this)">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-primary" id="submit-btn">
                <?php echo $is_rtl ? 'تغيير كلمة المرور' : 'Change Password'; ?>
            </button>
        </form>
    </div>
</div>

<script>
    function togglePassword(inputId, button) {
        const input = document.getElementById(inputId);
        const icon = button.querySelector('i');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }

    function showAlert(message, type = 'error') {
        const container = document.getElementById('alert-container');
        container.innerHTML = `
            <div class="alert alert-${type}">
                <i class="fas fa-${type === 'error' ? 'exclamation-circle' : 'check-circle'}"></i>
                <span>${message}</span>
            </div>
        `;
        container.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    document.getElementById('change-password-form').addEventListener('submit', async function(e) {
        e.preventDefault();
        
        const submitBtn = document.getElementById('submit-btn');
        const originalText = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<?php echo $is_rtl ? 'جارٍ التحديث...' : 'Updating...'; ?>';

        const formData = {
            current_password: document.getElementById('current_password').value,
            new_password: document.getElementById('new_password').value,
            confirm_password: document.getElementById('confirm_password').value
        };

        try {
            const response = await fetch('api/change-password.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(formData)
            });

            const data = await response.json();

            if (data.success) {
                showAlert(data.message, 'success');
                document.getElementById('change-password-form').reset();
                
                // Redirect to dashboard after 2 seconds
                setTimeout(() => {
                    window.location.href = 'dashboard.php';
                }, 2000);
            } else {
                showAlert(data.message, 'error');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        } catch (error) {
            showAlert('<?php echo $is_rtl ? 'حدث خطأ. يرجى المحاولة مرة أخرى.' : 'An error occurred. Please try again.'; ?>', 'error');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    });
</script>

<?php include 'includes/student_footer.php'; ?>



