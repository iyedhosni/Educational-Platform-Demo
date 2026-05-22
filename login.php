<?php
require_once 'config/config.php';
require_once 'includes/react-helper.php';

if (!is_logged_in()) {
    attempt_remember_me_login();
}

// Redirect if already logged in
if (is_logged_in()) {
    $user_role = $_SESSION['user_role'] ?? 'student';
    switch ($user_role) {
        case 'admin':
            header('Location: admin/dashboard.php');
            exit();
        case 'teacher':
            header('Location: teacher/dashboard.php');
            exit();
        case 'forum_moderator':
            header('Location: admin/forum-moderator.php');
            exit();
        case 'student':
        default:
            header('Location: student/dashboard.php');
            exit();
    }
}

// Get current language and set direction
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$error_message = '';
$success_message = '';
$remember_me = false;
$email = '';

// Check for registration success message
if (isset($_SESSION['registration_success'])) {
    $success_message = $_SESSION['registration_success'];
    unset($_SESSION['registration_success']); // Clear the message after displaying
} else {
    // Check if it's a language-specific success message
    $success_message = '';
}

// Check for logout reason (single device restriction)
if (isset($_GET['logout_reason'])) {
    $error_message = $_GET['logout_reason'];
} elseif (isset($_GET['message']) && $_GET['message'] === 'suspended') {
    $error_message = $current_lang === 'ar' ? 'تم تعليق حسابك. يرجى الاتصال بالدعم.' : 'Your account has been suspended. Please contact support.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember_me = isset($_POST['remember_me']);
    
    if (empty($email) || empty($password)) {
        $error_message = $current_lang === 'ar' ? 'يرجى ملء جميع الحقول.' : 'Please fill in all fields.';
    } elseif (!validate_email($email)) {
        $error_message = $current_lang === 'ar' ? 'يرجى إدخال عنوان بريد إلكتروني صحيح.' : 'Please enter a valid email address.';
    } else {
        try {
            $user = $db->fetchOne("SELECT * FROM users WHERE email = ? AND is_active = 1", [$email]);
            
            // Check if user is suspended
            $user_status = $user['status'] ?? 'active';
            if ($user_status === 'suspended') {
                $error_message = $current_lang === 'ar' ? 'تم تعليق حسابك. يرجى الاتصال بالدعم.' : 'Your account has been suspended. Please contact support.';
            } elseif ($user && password_verify($password, $user['password'])) {
                // Check if password matches a pack code (for security warning)
                if ($user['role'] === 'student') {
                    $password_matches_pack_code = password_matches_pack_code($password);
                    if ($password_matches_pack_code) {
                        $_SESSION['password_matches_pack_code'] = true;
                    }
                }
                
                // Regenerate session ID for security
                session_regenerate_id(true);
                $session_id = session_id();
                
                // For students, invalidate existing sessions before creating new one
                if ($user['role'] === 'student') {
                    invalidate_user_sessions($user['id']);
                }
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['session_token'] = $session_id;
                
                // Load saved language preference from database
                try {
                    ensure_language_column();
                    $user_lang = $db->fetchOne("SELECT language FROM users WHERE id = ?", [$user['id']]);
                    if ($user_lang && !empty($user_lang['language']) && in_array($user_lang['language'], ['en', 'ar'])) {
                        $_SESSION['language'] = $user_lang['language'];
                    } else {
                        // Default to Arabic if no preference saved
                        $_SESSION['language'] = 'ar';
                    }
                } catch (Exception $e) {
                    // Default to Arabic if error
                    $_SESSION['language'] = 'ar';
                    error_log("Failed to load user language: " . $e->getMessage());
                }
                
                // Create session record for students
                if ($user['role'] === 'student') {
                    create_user_session($user['id'], $session_id);
                }
                
                if ($remember_me) {
                    set_remember_me_cookie($user['id']);
                } else {
                    clear_remember_me_cookie($user['id']);
                }
                
                // Update last login time (ensure column exists first)
                try {
                    // Check if last_login_at column exists, create it if it doesn't
                    $columns = $db->fetchAll("SHOW COLUMNS FROM users LIKE 'last_login_at'");
                    if (empty($columns)) {
                        // Column doesn't exist, create it
                        try {
                            $db->query("ALTER TABLE users ADD COLUMN last_login_at TIMESTAMP NULL AFTER approved_by");
                        } catch (Exception $e) {
                            // If approved_by doesn't exist, try adding after is_active
                            try {
                                $db->query("ALTER TABLE users ADD COLUMN last_login_at TIMESTAMP NULL AFTER is_active");
                            } catch (Exception $e2) {
                                // Last resort: add at the end
                                $db->query("ALTER TABLE users ADD COLUMN last_login_at TIMESTAMP NULL");
                            }
                        }
                    }
                    // Now update last login time
                    $db->query("UPDATE users SET last_login_at = NOW(), updated_at = NOW() WHERE id = ?", [$user['id']]);
                } catch (Exception $e) {
                    // If update fails, just log it but don't fail the login
                    error_log("Failed to update last_login_at: " . $e->getMessage());
                    // Still update updated_at as fallback
                    try {
                        $db->query("UPDATE users SET updated_at = NOW() WHERE id = ?", [$user['id']]);
                    } catch (Exception $e2) {
                        error_log("Failed to update updated_at: " . $e2->getMessage());
                    }
                }
                
                // Log activity
                log_activity($user['id'], 'login', 'User logged in successfully');
                
                // Redirect based on user role
                switch ($user['role']) {
                    case 'admin':
                        header('Location: admin/dashboard.php');
                        exit();
                    case 'teacher':
                        header('Location: teacher/dashboard.php');
                        exit();
                    case 'forum_moderator':
                        header('Location: admin/forum-moderator.php');
                        exit();
                    case 'student':
                    default:
                        header('Location: student/dashboard.php');
                        exit();
                }
            } else {
                $error_message = $current_lang === 'ar' ? 'البريد الإلكتروني أو كلمة المرور غير صحيحة.' : 'Invalid email or password.';
            }
        } catch (Exception $e) {
            $error_message = $current_lang === 'ar' ? 'فشل تسجيل الدخول. يرجى المحاولة مرة أخرى.' : 'Login failed. Please try again.';
            error_log("Login error: " . $e->getMessage());
        }
    }
}

// Get primary color, platform name, and logo
$primary_color = get_setting('primary_color', '#667eea');
$secondary_color = get_setting('secondary_color', '#2c3e50');
$platform_name = get_setting('platform_name', 'Educational Platform');
$logo_url = get_logo_url();

// Prepare data for React components
$login_data = [
    'error_message' => $error_message,
    'success_message' => $success_message,
    'primary_color' => $primary_color,
    'secondary_color' => $secondary_color,
    'platform_name' => $platform_name,
    'logo_url' => $logo_url,
    'email' => $email ?? '',
    'remember_me' => $remember_me,
    'language' => $current_lang,
    'is_rtl' => $is_rtl
];
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" <?php echo $is_rtl ? 'dir="rtl"' : 'dir="ltr"'; ?>>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - <?php echo htmlspecialchars($platform_name); ?></title>
    
    <?php
    // Platform Icon (Favicon)
    $platform_icon_url = get_setting('platform_icon_url', '');
    if (!empty($platform_icon_url)): ?>
        <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars(SITE_URL . '/' . $platform_icon_url, ENT_QUOTES, 'UTF-8'); ?>">
        <link rel="shortcut icon" type="image/x-icon" href="<?php echo htmlspecialchars(SITE_URL . '/' . $platform_icon_url, ENT_QUOTES, 'UTF-8'); ?>">
        <link rel="apple-touch-icon" href="<?php echo htmlspecialchars(SITE_URL . '/' . $platform_icon_url, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Include React CDN scripts -->
    <?php react_cdn_scripts(); ?>
    
    <style>
        * {
            box-sizing: border-box;
        }
        
        body {
            background: linear-gradient(135deg, <?php echo htmlspecialchars($primary_color); ?>, <?php echo htmlspecialchars($secondary_color); ?>);
            min-height: 100vh;
            height: 100vh;
            display: flex;
            align-items: stretch;
            justify-content: center;
            margin: 0;
            padding: 0;
            position: relative;
            overflow: hidden;
            direction: <?php echo $is_rtl ? 'rtl' : 'ltr'; ?>;
        }
        
        /* Animated background shapes */
        .bg-shapes {
            position: fixed;
            top: 0;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100%;
            height: 100%;
            z-index: 0;
            pointer-events: none;
            overflow: hidden;
        }
        
        .shape {
            position: absolute;
            border-radius: 50%;
            opacity: 0.1;
            filter: blur(40px);
        }
        
        .shape-1 {
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.3);
            top: -100px;
            left: -100px;
        }
        
        .shape-2 {
            width: 200px;
            height: 200px;
            background: rgba(255, 255, 255, 0.2);
            bottom: -50px;
            right: -50px;
        }
        
        .shape-3 {
            width: 150px;
            height: 150px;
            background: rgba(255, 255, 255, 0.15);
            top: 50%;
            right: 10%;
        }
        
        .react-component {
            width: 100%;
            max-width: 450px;
            position: relative;
            z-index: 1;
            display: flex;
            align-items: stretch;
            height: 100vh;
            top: 0;
            bottom: 0;
        }
        
        #react-login-form {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: stretch;
        }
        
        /* No scrolling - fit exactly in 100vh */
        .login-container {
            scrollbar-width: none; /* Firefox */
            -ms-overflow-style: none; /* IE and Edge */
            direction: <?php echo $is_rtl ? 'rtl' : 'ltr'; ?>;
            overflow: hidden;
            height: 100vh;
            max-height: 100vh;
        }
        
        .login-container::-webkit-scrollbar {
            display: none; /* Chrome, Safari, Opera */
        }
        
        .login-container .login-header {
            flex-shrink: 0;
        }
        
        .login-container form {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
            overflow: hidden;
        }
        
        .login-container .form-group {
            flex-shrink: 0;
        }
        
        .login-container .login-footer {
            flex-shrink: 0;
            margin-top: auto;
        }
        
        .login-container input,
        .login-container select,
        .login-container textarea {
            direction: <?php echo $is_rtl ? 'rtl' : 'ltr'; ?>;
            text-align: <?php echo $is_rtl ? 'right' : 'left'; ?>;
        }
        
        @media (max-width: 768px) {
            body {
                padding: 0;
            }
            
            .react-component {
                max-width: 100%;
                border-radius: 0;
            }
            
            .login-container {
                border-radius: 0 !important;
            }
        }
    </style>
</head>
<body>
    <!-- Animated Background Shapes -->
    <div class="bg-shapes">
        <div class="shape shape-1"></div>
        <div class="shape shape-2"></div>
        <div class="shape shape-3"></div>
        </div>
        
    <!-- React Root Container -->
    <?php react_root_container('react-login-form', 'react-component'); ?>
    
    <!-- Pass PHP data to React -->
    <script>
        window.loginData = <?php echo json_encode($login_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    </script>
    
    <!-- React Components -->
    <script>
        const { useState, useEffect, useRef } = React;

        // Helper function to convert hex to rgb
        function hexToRgb(hex) {
            const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
            return result ? {
                r: parseInt(result[1], 16),
                g: parseInt(result[2], 16),
                b: parseInt(result[3], 16)
            } : { r: 102, g: 126, b: 234 };
        }

        // Animate background shapes (run once on page load)
        (function() {
            setTimeout(() => {
                const shapes = document.querySelectorAll('.shape');
                shapes.forEach((shape, index) => {
                    gsap.to(shape, {
                        x: Math.random() * 100 - 50,
                        y: Math.random() * 100 - 50,
                        duration: 10 + Math.random() * 10,
                        repeat: -1,
                        yoyo: true,
                        ease: 'sine.inOut',
                        delay: index * 0.5
                    });
                });
            }, 100);
        })();

        // LoginForm Component
        const LoginForm = ({ errorMessage, successMessage, primaryColor, secondaryColor, platformName, logoUrl, initialEmail, initialRemember, language, isRtl }) => {
            const isArabic = language === 'ar';
            const [email, setEmail] = useState(initialEmail || '');
            const [password, setPassword] = useState('');
            const [showPassword, setShowPassword] = useState(false);
            const [rememberMe, setRememberMe] = useState(!!initialRemember);
            const [isSubmitting, setIsSubmitting] = useState(false);
            const [error, setError] = useState(errorMessage || '');
            const [success, setSuccess] = useState(successMessage || '');
            
            const containerRef = useRef(null);
            const headerRef = useRef(null);
            const logoRef = useRef(null);
            const formRef = useRef(null);
            const emailInputRef = useRef(null);
            const passwordInputRef = useRef(null);
            const errorRef = useRef(null);
            const successRef = useRef(null);

            // Update error/success when props change
            useEffect(() => {
                if (errorMessage) {
                    setError(errorMessage);
                    setSuccess('');
                }
            }, [errorMessage]);

            useEffect(() => {
                if (successMessage) {
                    setSuccess(successMessage);
                    setError('');
                }
            }, [successMessage]);

            useEffect(() => {
                // Animate container on mount
                if (containerRef.current) {
                    gsap.fromTo(containerRef.current,
                        { opacity: 0, y: 50, scale: 0.95 },
                        { opacity: 1, y: 0, scale: 1, duration: 0.8, ease: 'power3.out' }
                    );
                }

                // Animate logo with bounce
                if (logoRef.current) {
                    gsap.fromTo(logoRef.current,
                        { opacity: 0, scale: 0.5, rotation: -10 },
                        { opacity: 1, scale: 1, rotation: 0, duration: 0.6, delay: 0.2, ease: 'back.out(1.7)' }
                    );
                }

                // Animate header with delay
                if (headerRef.current) {
                    gsap.fromTo(headerRef.current,
                        { opacity: 0, y: -20 },
                        { opacity: 1, y: 0, duration: 0.8, delay: 0.4, ease: 'power2.out' }
                    );
                }

                // Stagger form elements
                const formElements = formRef.current?.querySelectorAll('.form-group, button, .login-footer');
                if (formElements) {
                    gsap.fromTo(formElements,
                        { opacity: 0, y: 20 },
                        { opacity: 1, y: 0, duration: 0.5, stagger: 0.1, delay: 0.6, ease: 'power2.out' }
                    );
                }

                // Auto-focus email input
                if (emailInputRef.current) {
                    setTimeout(() => {
                        emailInputRef.current.focus();
                    }, 1000);
                }
            }, []);

            useEffect(() => {
                if (error && errorRef.current) {
                    // Shake animation for error
                    gsap.fromTo(errorRef.current,
                        { opacity: 0, y: -10, scale: 0.95 },
                        { 
                            opacity: 1,
                            y: 0,
                            scale: 1,
                            duration: 0.3,
                            ease: 'power2.out'
                        }
                    );
                    gsap.fromTo(errorRef.current,
                        { x: 0 },
                        { 
                            x: [-10, 10, -10, 10, 0],
                            duration: 0.5,
                            ease: 'power2.out'
                        }
                    );
                }
            }, [error]);

            useEffect(() => {
                if (success && successRef.current) {
                    // Green glow pulse for success
                    gsap.fromTo(successRef.current,
                        { opacity: 0, y: -10, scale: 0.95 },
                        { 
                            opacity: 1,
                            y: 0,
                            scale: 1,
                            duration: 0.3,
                            ease: 'power2.out'
                        }
                    );
                    gsap.fromTo(successRef.current,
                        { boxShadow: '0 0 0 0 rgba(16, 185, 129, 0.4)' },
                        { 
                            boxShadow: '0 0 0 10px rgba(16, 185, 129, 0)',
                            duration: 1,
                            repeat: 2,
                            ease: 'power2.out'
                        }
                    );
                }
            }, [success]);

            const handleEmailChange = (e) => {
                setEmail(e.target.value);
                setError('');
            };

            const handlePasswordChange = (e) => {
                setPassword(e.target.value);
                setError('');
            };

            const handleEmailFocus = () => {
                if (emailInputRef.current) {
                    const hex = primaryColor || '#667eea';
                    const rgb = hexToRgb(hex);
                    gsap.to(emailInputRef.current, {
                        borderColor: hex,
                        boxShadow: `0 0 0 4px rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.15)`,
                        duration: 0.3,
                        ease: 'power2.out'
                    });
                }
            };

            const handleEmailBlur = () => {
                if (emailInputRef.current) {
                    gsap.to(emailInputRef.current, {
                        borderColor: '#e5e7eb',
                        boxShadow: '0 0 0 0 rgba(0, 0, 0, 0)',
                        duration: 0.3,
                        ease: 'power2.out'
                    });
                }
            };

            const handlePasswordFocus = () => {
                if (passwordInputRef.current) {
                    const hex = primaryColor || '#667eea';
                    const rgb = hexToRgb(hex);
                    gsap.to(passwordInputRef.current, {
                        borderColor: hex,
                        boxShadow: `0 0 0 4px rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.15)`,
                        duration: 0.3,
                        ease: 'power2.out'
                    });
                }
            };

            const handlePasswordBlur = () => {
                if (passwordInputRef.current) {
                    gsap.to(passwordInputRef.current, {
                        borderColor: '#e5e7eb',
                        boxShadow: '0 0 0 0 rgba(0, 0, 0, 0)',
                        duration: 0.3,
                        ease: 'power2.out'
                    });
                }
            };

            const togglePasswordVisibility = () => {
                setShowPassword(!showPassword);
                if (passwordInputRef.current) {
                    gsap.to(passwordInputRef.current.querySelector('i') || passwordInputRef.current, {
                        scale: 1.2,
                        duration: 0.2,
                        yoyo: true,
                        repeat: 1
                    });
                }
            };

            const handleSubmit = (e) => {
                e.preventDefault();
                
                if (!email.trim() || !password) {
                    setError(isArabic ? 'يرجى ملء جميع الحقول.' : 'Please fill in all fields.');
                    if (!email.trim() && emailInputRef.current) {
                        gsap.fromTo(emailInputRef.current,
                            { x: 0 },
                            { x: [-5, 5, -5, 5, 0], duration: 0.4, ease: 'power2.out' }
                        );
                    }
                    if (!password && passwordInputRef.current) {
                        gsap.fromTo(passwordInputRef.current,
                            { x: 0 },
                            { x: [-5, 5, -5, 5, 0], duration: 0.4, ease: 'power2.out' }
                        );
                    }
                    return;
                }

                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                    setError(isArabic ? 'يرجى إدخال عنوان بريد إلكتروني صحيح.' : 'Please enter a valid email address.');
                    if (emailInputRef.current) {
                        gsap.fromTo(emailInputRef.current,
                            { x: 0 },
                            { x: [-5, 5, -5, 5, 0], duration: 0.4, ease: 'power2.out' }
                        );
                    }
                return;
            }
            
                setIsSubmitting(true);
                formRef.current.submit();
            };

            const hex = primaryColor || '#667eea';
            const rgb = hexToRgb(hex);

            return React.createElement('div', {
                ref: containerRef,
                className: 'login-container',
                style: {
                    background: 'white',
                    borderRadius: '0',
                    boxShadow: '0 20px 60px rgba(0, 0, 0, 0.3)',
                    padding: window.innerWidth <= 768 ? '1rem' : '1.5rem',
                    width: '100%',
                    maxWidth: '450px',
                    margin: '0 auto',
                    position: 'relative',
                    overflow: 'hidden',
                    height: '100vh',
                    maxHeight: '100vh',
                    display: 'flex',
                    flexDirection: 'column'
                }
            }, [
                // Header
                React.createElement('div', {
                    key: 'header',
                    ref: headerRef,
                    className: 'login-header',
                    style: {
                        textAlign: 'center',
                        marginBottom: window.innerWidth <= 768 ? '1rem' : '1.5rem',
                        position: 'relative',
                        flexShrink: 0
                    }
                }, [
                    logoUrl ? React.createElement('img', {
                        key: 'logo-icon',
                        ref: logoRef,
                        src: logoUrl,
                        alt: platformName || 'Educational Platform',
                        style: {
                            height: window.innerWidth <= 768 ? '50px' : '60px',
                            width: 'auto',
                            margin: '0 auto ' + (window.innerWidth <= 768 ? '0.5rem' : '0.75rem'),
                            display: 'block',
                            objectFit: 'contain'
                        }
                    }) : React.createElement('div', {
                        key: 'logo-icon',
                        ref: logoRef,
                        style: {
                            width: '70px',
                            height: '70px',
                            margin: '0 auto 1rem',
                            background: `linear-gradient(135deg, ${hex}, ${secondaryColor || '#2c3e50'})`,
                            borderRadius: '20px',
                            display: 'flex',
                            alignItems: 'center',
                            justifyContent: 'center',
                            boxShadow: `0 10px 30px rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.3)`,
                            position: 'relative',
                            overflow: 'hidden'
                        }
                    }, [
                        React.createElement('i', {
                            key: 'icon',
                            className: 'fas fa-graduation-cap',
                            style: {
                                fontSize: '2rem',
                                color: 'white',
                                zIndex: 1,
                                position: 'relative'
                            }
                        }),
                        React.createElement('div', {
                            key: 'shine',
                            style: {
                                position: 'absolute',
                                top: '-50%',
                                left: '-50%',
                                width: '200%',
                                height: '200%',
                                background: 'linear-gradient(45deg, transparent, rgba(255,255,255,0.3), transparent)',
                                transform: 'rotate(45deg)',
                                animation: 'shine 3s infinite'
                            }
                        })
                    ]),
                    React.createElement('div', {
                        key: 'logo',
                        className: 'login-logo',
                        style: {
                            fontSize: window.innerWidth <= 768 ? '1.5rem' : '2rem',
                            fontWeight: 'bold',
                            background: `linear-gradient(135deg, ${hex}, ${secondaryColor || '#2c3e50'})`,
                            WebkitBackgroundClip: 'text',
                            WebkitTextFillColor: 'transparent',
                            backgroundClip: 'text',
                            marginBottom: '0.5rem'
                        }
                    }, platformName || 'Educational Platform'),
                    React.createElement('div', {
                        key: 'subtitle',
                        className: 'login-subtitle',
                        style: {
                            color: '#6b7280',
                            fontSize: window.innerWidth <= 768 ? '0.8rem' : '0.9rem',
                            fontWeight: '500'
                        }
                    }, isArabic ? 'مرحباً بعودتك! قم بتسجيل الدخول للمتابعة' : 'Welcome back! Sign in to continue')
                ]),

                // Error Message
                error && React.createElement('div', {
                    key: 'error',
                    ref: errorRef,
                    className: 'alert alert-danger',
                    style: {
                        padding: window.innerWidth <= 768 ? '0.75rem' : '0.875rem',
                        background: 'linear-gradient(135deg, #fef2f2, #fee2e2)',
                        border: '2px solid #fecaca',
                        borderRadius: '12px',
                        color: '#dc2626',
                        fontSize: window.innerWidth <= 768 ? '0.8rem' : '0.875rem',
                        marginBottom: window.innerWidth <= 768 ? '0.75rem' : '0.875rem',
                        padding: window.innerWidth <= 768 ? '0.75rem' : '0.875rem',
                        display: 'flex',
                        alignItems: 'center',
                        gap: '0.75rem',
                        fontWeight: '500'
                    }
                }, [
                    React.createElement('i', {
                        key: 'icon',
                        className: 'fas fa-exclamation-circle',
                        style: { fontSize: '1.1rem' }
                    }),
                    React.createElement('span', { key: 'text' }, error)
                ]),

                // Success Message
                success && React.createElement('div', {
                    key: 'success',
                    ref: successRef,
                    className: 'alert alert-success',
                    style: {
                        padding: '1rem',
                        background: 'linear-gradient(135deg, #f0fdf4, #dcfce7)',
                        border: '2px solid #bbf7d0',
                        borderRadius: '12px',
                        color: '#16a34a',
                        fontSize: window.innerWidth <= 768 ? '0.8rem' : '0.875rem',
                        marginBottom: window.innerWidth <= 768 ? '0.75rem' : '0.875rem',
                        padding: window.innerWidth <= 768 ? '0.75rem' : '0.875rem',
                        display: 'flex',
                        alignItems: 'center',
                        gap: '0.75rem',
                        fontWeight: '500'
                    }
                }, [
                    React.createElement('i', {
                        key: 'icon',
                        className: 'fas fa-check-circle',
                        style: { fontSize: '1.1rem' }
                    }),
                    React.createElement('span', { key: 'text' }, success)
                ]),

                // Form
                React.createElement('form', {
                    key: 'form',
                    ref: formRef,
                    method: 'POST',
                    action: '',
                    onSubmit: handleSubmit,
                    style: {
                        flex: 1,
                        display: 'flex',
                        flexDirection: 'column',
                        minHeight: 0,
                        overflow: 'hidden'
                    }
                }, [
                    // Email Input
                    React.createElement('div', {
                        key: 'email-group',
                        className: 'form-group',
                        style: { marginBottom: window.innerWidth <= 768 ? '0.875rem' : '1rem', flexShrink: 0 }
                    }, [
                        React.createElement('label', {
                            key: 'email-label',
                            htmlFor: 'email',
                            className: 'form-label',
                            style: {
                                display: 'flex',
                                alignItems: 'center',
                                gap: '0.5rem',
                                fontWeight: '600',
                                color: '#374151',
                                marginBottom: '0.75rem',
                                fontSize: '0.875rem'
                            }
                        }, [
                            React.createElement('i', {
                                key: 'icon',
                                className: 'fas fa-envelope',
                                style: { color: hex, fontSize: '0.9rem' }
                            }),
                            isArabic ? 'عنوان البريد الإلكتروني' : 'Email Address'
                        ]),
                        React.createElement('div', {
                            key: 'email-wrapper',
                            style: { position: 'relative' }
                        }, [
                            React.createElement('i', {
                                key: 'input-icon',
                                className: 'fas fa-envelope',
                                style: {
                                    position: 'absolute',
                                    [isRtl ? 'right' : 'left']: '1rem',
                                    top: '50%',
                                    transform: 'translateY(-50%)',
                                    color: '#9ca3af',
                                    pointerEvents: 'none',
                                    zIndex: 1
                                }
                            }),
                            React.createElement('input', {
                                key: 'email-input',
                                ref: emailInputRef,
                                type: 'email',
                                id: 'email',
                                name: 'email',
                                value: email,
                                onChange: handleEmailChange,
                                onFocus: handleEmailFocus,
                                onBlur: handleEmailBlur,
                                placeholder: isArabic ? 'أدخل عنوان بريدك الإلكتروني' : 'Enter your email address',
                                required: true,
                                dir: isRtl ? 'rtl' : 'ltr',
                                style: {
                                    width: '100%',
                                    padding: isRtl ? '1rem 3rem 1rem 1rem' : '1rem 1rem 1rem 3rem',
                                    fontSize: '1rem',
                                    border: '2px solid #e5e7eb',
                                    borderRadius: '12px',
                                    transition: 'all 0.3s ease',
                                    background: '#f8fafc',
                                    outline: 'none',
                                    boxSizing: 'border-box',
                                    textAlign: isRtl ? 'right' : 'left'
                                }
                            })
                        ])
                    ]),

                    // Password Input
                    React.createElement('div', {
                        key: 'password-group',
                        className: 'form-group',
                        style: { marginBottom: '1.5rem', position: 'relative' }
                    }, [
                        React.createElement('label', {
                            key: 'password-label',
                            htmlFor: 'password',
                            className: 'form-label',
                            style: {
                                display: 'flex',
                                alignItems: 'center',
                                gap: '0.5rem',
                                fontWeight: '600',
                                color: '#374151',
                                marginBottom: '0.75rem',
                                fontSize: '0.875rem'
                            }
                        }, [
                            React.createElement('i', {
                                key: 'icon',
                                className: 'fas fa-lock',
                                style: { color: hex, fontSize: '0.9rem' }
                            }),
                            isArabic ? 'كلمة المرور' : 'Password'
                        ]),
                        React.createElement('div', {
                            key: 'password-wrapper',
                            style: { position: 'relative' }
                        }, [
                            React.createElement('i', {
                                key: 'input-icon',
                                className: 'fas fa-lock',
                                style: {
                                    position: 'absolute',
                                    [isRtl ? 'right' : 'left']: '1rem',
                                    top: '50%',
                                    transform: 'translateY(-50%)',
                                    color: '#9ca3af',
                                    pointerEvents: 'none',
                                    zIndex: 1
                                }
                            }),
                            React.createElement('input', {
                                key: 'password-input',
                                ref: passwordInputRef,
                                type: showPassword ? 'text' : 'password',
                                id: 'password',
                                name: 'password',
                                value: password,
                                onChange: handlePasswordChange,
                                onFocus: handlePasswordFocus,
                                onBlur: handlePasswordBlur,
                                placeholder: isArabic ? 'أدخل كلمة المرور' : 'Enter your password',
                                required: true,
                                dir: isRtl ? 'rtl' : 'ltr',
                                style: {
                                    width: '100%',
                                    padding: '1rem 3rem 1rem 3rem',
                                    fontSize: '1rem',
                                    border: '2px solid #e5e7eb',
                                    borderRadius: '12px',
                                    transition: 'all 0.3s ease',
                                    background: '#f8fafc',
                                    outline: 'none',
                                    boxSizing: 'border-box',
                                    textAlign: isRtl ? 'right' : 'left'
                                }
                            }),
                            React.createElement('button', {
                                key: 'toggle-password',
                                type: 'button',
                                onClick: togglePasswordVisibility,
                                style: {
                                    position: 'absolute',
                                    [isRtl ? 'left' : 'right']: '0.75rem',
                                    top: '50%',
                                    transform: 'translateY(-50%)',
                                    background: 'none',
                                    border: 'none',
                                    color: '#6b7280',
                                    cursor: 'pointer',
                                    padding: '0.5rem',
                                    fontSize: '1rem',
                                    display: 'flex',
                                    alignItems: 'center',
                                    justifyContent: 'center',
                                    transition: 'color 0.2s ease',
                                    zIndex: 1
                                },
                                onMouseEnter: (e) => {
                                    gsap.to(e.target, { color: hex, scale: 1.1, duration: 0.2 });
                                },
                                onMouseLeave: (e) => {
                                    gsap.to(e.target, { color: '#6b7280', scale: 1, duration: 0.2 });
                                }
                            }, React.createElement('i', {
                                className: showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'
                            }))
                        ])
                    ]),

                    // Remember Me & Forgot Password
                    React.createElement('div', {
                        key: 'options',
                        style: {
                            display: 'flex',
                            justifyContent: 'space-between',
                            alignItems: 'center',
                            marginBottom: window.innerWidth <= 768 ? '1rem' : '1.25rem',
                            flexWrap: 'wrap',
                            gap: '0.5rem'
                        }
                    }, [
                        React.createElement('label', {
                            key: 'remember',
                            style: {
                                display: 'flex',
                                alignItems: 'center',
                                gap: '0.5rem',
                                cursor: 'pointer',
                                fontSize: '0.875rem',
                                color: '#6b7280',
                                userSelect: 'none'
                            }
                        }, [
                            React.createElement('input', {
                                key: 'checkbox',
                                type: 'checkbox',
                                name: 'remember_me',
                                checked: rememberMe,
                                onChange: (e) => setRememberMe(e.target.checked),
                                style: {
                                    width: '18px',
                                    height: '18px',
                                    cursor: 'pointer',
                                    accentColor: hex
                                }
                            }),
                            isArabic ? 'تذكرني' : 'Remember me'
                        ]),
                        React.createElement('a', {
                            key: 'forgot',
                            href: '#',
                            style: {
                                color: hex,
                                textDecoration: 'none',
                                fontSize: '0.875rem',
                                fontWeight: '500',
                                transition: 'all 0.2s ease'
                            },
                            onMouseEnter: (e) => {
                                gsap.to(e.target, { textDecoration: 'underline', duration: 0.2 });
                            },
                            onMouseLeave: (e) => {
                                gsap.to(e.target, { textDecoration: 'none', duration: 0.2 });
                            }
                        }, isArabic ? 'نسيت كلمة المرور؟' : 'Forgot password?')
                    ]),

                    // Submit Button
                    React.createElement(AnimatedButton, {
                        key: 'submit',
                        type: 'submit',
                        disabled: isSubmitting,
                        primaryColor: hex,
                        style: {
                            width: '100%',
                            padding: window.innerWidth <= 768 ? '0.875rem' : '1rem',
                            fontSize: window.innerWidth <= 768 ? '1rem' : '1.05rem',
                            marginBottom: window.innerWidth <= 768 ? '1rem' : '1.25rem',
                            boxShadow: `0 4px 15px rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.4)`
                        },
                        children: isSubmitting ? [
                            isArabic ? 'جارٍ تسجيل الدخول...' : 'Signing in...',
                            React.createElement('i', {
                                key: 'spinner',
                                className: 'fas fa-spinner fa-spin',
                                style: { [isRtl ? 'marginRight' : 'marginLeft']: '0.5rem' }
                            })
                        ] : [
                            React.createElement('span', { key: 'text' }, isArabic ? 'تسجيل الدخول' : 'Sign In'),
                            React.createElement('i', {
                                key: 'arrow',
                                className: isRtl ? 'fas fa-arrow-left' : 'fas fa-arrow-right',
                                style: { [isRtl ? 'marginLeft' : 'marginRight']: '0.5rem' }
                            })
                        ]
                    })
                ]),

                // Footer
                React.createElement('div', {
                    key: 'footer',
                    className: 'login-footer',
                    style: {
                        textAlign: 'center',
                        marginTop: 'auto',
                        paddingTop: window.innerWidth <= 768 ? '0.75rem' : '1rem',
                        borderTop: '1px solid #e5e7eb',
                        flexShrink: 0
                    }
                }, [
                    React.createElement('p', {
                        key: 'register-link',
                        style: { margin: '0.5rem 0', fontSize: '0.875rem', color: '#6b7280' }
                    }, [
                        (isArabic ? "ليس لديك حساب؟ " : "Don't have an account? "),
                        React.createElement('a', {
                            href: 'register.php',
                            style: {
                                color: hex,
                                textDecoration: 'none',
                                fontWeight: '600',
                                transition: 'all 0.2s ease'
                            },
                            onMouseEnter: (e) => {
                                gsap.to(e.target, { textDecoration: 'underline', scale: 1.05, duration: 0.2 });
                            },
                            onMouseLeave: (e) => {
                                gsap.to(e.target, { textDecoration: 'none', scale: 1, duration: 0.2 });
                            }
                        }, isArabic ? 'سجل هنا' : 'Sign up here')
                    ]),
                    React.createElement('p', {
                        key: 'home-link',
                        style: { margin: '0.5rem 0', fontSize: '0.875rem', color: '#6b7280' }
                    }, React.createElement('a', {
                        href: 'index.php',
                        style: {
                            color: hex,
                            textDecoration: 'none',
                            fontWeight: '600',
                            transition: 'all 0.2s ease',
                            display: 'inline-flex',
                            alignItems: 'center',
                            gap: '0.5rem'
                        },
                        onMouseEnter: (e) => {
                            gsap.to(e.target, { textDecoration: 'underline', scale: 1.05, duration: 0.2 });
                        },
                        onMouseLeave: (e) => {
                            gsap.to(e.target, { textDecoration: 'none', scale: 1, duration: 0.2 });
                        }
                    }, [
                        React.createElement('i', { key: 'icon', className: isRtl ? 'fas fa-arrow-right' : 'fas fa-arrow-left' }),
                        isArabic ? 'العودة إلى الصفحة الرئيسية' : 'Back to Homepage'
                    ]))
                ])
            ]);
        };

        // AnimatedButton Component
        const AnimatedButton = ({ children, onClick, type = 'button', disabled = false, primaryColor, ...props }) => {
            const buttonRef = useRef(null);
            
            useEffect(() => {
                if (buttonRef.current) {
                    gsap.fromTo(buttonRef.current,
                        { scale: 0.9, opacity: 0 },
                        { scale: 1, opacity: 1, duration: 0.5, ease: 'back.out(1.7)' }
                    );
                }
            }, []);
            
            const handleMouseEnter = () => {
                if (buttonRef.current && !disabled) {
                    const hex = primaryColor || '#667eea';
                    const rgb = hexToRgb(hex);
                    gsap.to(buttonRef.current, { 
                        scale: 1.05, 
                        boxShadow: `0 6px 20px rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.5)`,
                        duration: 0.2 
                    });
                }
            };
            
            const handleMouseLeave = () => {
                if (buttonRef.current && !disabled) {
                    const hex = primaryColor || '#667eea';
                    const rgb = hexToRgb(hex);
                    gsap.to(buttonRef.current, { 
                        scale: 1, 
                        boxShadow: `0 4px 15px rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.4)`,
                        duration: 0.2 
                    });
                }
            };
            
            const handleClick = (e) => {
                if (disabled) return;
                if (buttonRef.current) {
                    gsap.to(buttonRef.current, { scale: 0.95, duration: 0.1, yoyo: true, repeat: 1 });
                }
                if (onClick) onClick(e);
            };
            
            const hex = primaryColor || '#667eea';
            const rgb = hexToRgb(hex);
            
            return React.createElement('button', {
                ref: buttonRef,
                type: type,
                onClick: handleClick,
                onMouseEnter: handleMouseEnter,
                onMouseLeave: handleMouseLeave,
                disabled: disabled,
                ...props,
                style: {
                    padding: '1rem',
                    fontSize: '1.1rem',
                    fontWeight: '600',
                    border: 'none',
                    borderRadius: '12px',
                    cursor: disabled ? 'not-allowed' : 'pointer',
                    background: `linear-gradient(135deg, ${hex}, ${hex}dd)`,
                    color: 'white',
                    boxShadow: `0 4px 15px rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.4)`,
                    opacity: disabled ? 0.6 : 1,
                    transition: 'all 0.2s ease',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    gap: '0.5rem',
                    ...props.style
                }
            }, children);
        };

        // Add shine animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes shine {
                0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
                100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
            }
        `;
        document.head.appendChild(style);

        // Render component
        const loginRoot = ReactDOM.createRoot(document.getElementById('react-login-form'));
        loginRoot.render(React.createElement(LoginForm, {
            errorMessage: window.loginData?.error_message || '',
            successMessage: window.loginData?.success_message || '',
            primaryColor: window.loginData?.primary_color || '#667eea',
            secondaryColor: window.loginData?.secondary_color || '#2c3e50',
            platformName: window.loginData?.platform_name || 'Educational Platform',
            logoUrl: window.loginData?.logo_url || '',
            initialEmail: window.loginData?.email || '',
            initialRemember: window.loginData?.remember_me || false,
            language: window.loginData?.language || 'ar',
            isRtl: window.loginData?.is_rtl !== false
        }));
    </script>
</body>
</html>
