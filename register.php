<?php
require_once 'config/config.php';
require_once 'includes/react-helper.php';

// Redirect if already logged in
if (is_logged_in()) {
    header('Location: dashboard.php');
    exit();
}

// Get current language and set direction
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$error_message = '';
$success_message = '';

// Get educational levels for the dropdown
try {
    $educational_levels = $db->fetchAll("SELECT id, name FROM levels WHERE is_active = 1 ORDER BY order_index, name");
} catch (Exception $e) {
    $educational_levels = [];
}

// Function to generate username from email, fullname, and random number
function generate_username($email, $full_name) {
    global $db;
    
    // Extract email prefix (part before @)
    $email_parts = explode('@', $email);
    $email_prefix = preg_replace('/[^a-zA-Z0-9]/', '', $email_parts[0]); // Remove non-alphanumeric
    
    // Extract name parts and clean them
    $name_parts = preg_split('/\s+/', trim($full_name));
    $name_prefix = '';
    if (!empty($name_parts)) {
        // Take first letter of first name and first few letters of last name (or all if only one name)
        if (count($name_parts) > 1) {
            $name_prefix = strtolower(substr($name_parts[0], 0, 1) . substr($name_parts[count($name_parts) - 1], 0, 3));
        } else {
            $name_prefix = strtolower(substr($name_parts[0], 0, 4));
        }
        $name_prefix = preg_replace('/[^a-zA-Z0-9]/', '', $name_prefix); // Remove non-alphanumeric
    }
    
    // Generate username with random number
    $max_attempts = 10;
    for ($attempt = 0; $attempt < $max_attempts; $attempt++) {
        $random_num = rand(1000, 9999); // 4-digit random number
        $username = strtolower($email_prefix . $name_prefix . $random_num);
        
        // Ensure username is within valid length (3-20 chars)
        if (strlen($username) > 20) {
            $username = substr($username, 0, 17) . $random_num;
        }
        if (strlen($username) < 3) {
            $username = $username . $random_num;
        }
        
        // Check if username already exists
        $existing = $db->fetchOne("SELECT id FROM users WHERE username = ?", [$username]);
        if (!$existing) {
            return $username;
        }
    }
    
    // If all attempts failed, use timestamp-based username (with additional random number for uniqueness)
    $timestamp = time();
    $final_random = rand(100, 999);
    $fallback_username = strtolower($email_prefix . $name_prefix . substr($timestamp, -6) . $final_random);
    
    // Ensure it's within valid length
    if (strlen($fallback_username) > 20) {
        $fallback_username = substr($fallback_username, 0, 20);
    }
    
    return $fallback_username;
}

// Initialize form variables
$full_name = '';
$email = '';
$phone = '';
$school_address = '';
$educational_level_id = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitize_input($_POST['full_name'] ?? '');
    $email = sanitize_input($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $phone = sanitize_input($_POST['phone'] ?? '');
    $school_address = sanitize_input($_POST['school_address'] ?? '');
    $educational_level_id = sanitize_input($_POST['educational_level_id'] ?? '');
    
    // Validation (removed username validation since it's auto-generated)
    if (empty($full_name) || empty($email) || empty($password) || empty($confirm_password) || empty($educational_level_id)) {
        $error_message = $current_lang === 'ar' ? 'يرجى ملء جميع الحقول المطلوبة.' : 'Please fill in all required fields.';
    } elseif (!validate_email($email)) {
        $error_message = $current_lang === 'ar' ? 'يرجى إدخال عنوان بريد إلكتروني صحيح.' : 'Please enter a valid email address.';
    } elseif (strlen($password) < PASSWORD_MIN_LENGTH) {
        $error_message = $current_lang === 'ar' 
            ? 'يجب أن تكون كلمة المرور على الأقل ' . PASSWORD_MIN_LENGTH . ' أحرف.' 
            : 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.';
    } elseif ($password !== $confirm_password) {
        $error_message = $current_lang === 'ar' ? 'كلمات المرور غير متطابقة.' : 'Passwords do not match.';
    } else {
        try {
            // Check if email already exists (full_name can be duplicate, username is auto-generated)
            $existing_user = $db->fetchOne("SELECT id FROM users WHERE email = ?", [$email]);
            
            if ($existing_user) {
                $error_message = $current_lang === 'ar' ? 'عنوان البريد الإلكتروني موجود بالفعل.' : 'Email address already exists.';
            } else {
                // Auto-generate username
                $username = generate_username($email, $full_name);
                
                // Check if password matches a pack code (for security warning)
                $password_matches_pack_code = password_matches_pack_code($password);
                
                // Create new user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                $db->query("INSERT INTO users (full_name, email, username, password, phone, school_address, educational_level_id, role) VALUES (?, ?, ?, ?, ?, ?, ?, 'student')", 
                           [$full_name, $email, $username, $hashed_password, $phone, $school_address, $educational_level_id]);
                
                $user_id = $db->lastInsertId();
                
                // Log activity
                log_activity($user_id, 'register', 'New user registered');
                
                // Store flag if password matches pack code (will show warning on first login)
                if ($password_matches_pack_code) {
                    $_SESSION['password_matches_pack_code'] = true;
                }
                
                // Redirect to login page with success message
                $_SESSION['registration_success'] = $current_lang === 'ar' 
                    ? 'تم التسجيل بنجاح! يمكنك الآن تسجيل الدخول باستخدام بياناتك.' 
                    : 'Registration successful! You can now login with your credentials.';
                header('Location: login.php');
                exit();
            }
        } catch (Exception $e) {
            $error_message = $current_lang === 'ar' ? 'فشل التسجيل. يرجى المحاولة مرة أخرى.' : 'Registration failed. Please try again.';
            error_log("Registration error: " . $e->getMessage());
        }
    }
}

// Get primary color, platform name, and logo
$primary_color = get_setting('primary_color', '#667eea');
$secondary_color = get_setting('secondary_color', '#2c3e50');
$platform_name = get_setting('platform_name', 'Educational Platform');
$logo_url = get_logo_url();

// Prepare data for React components
$register_data = [
    'error_message' => $error_message,
    'success_message' => $success_message,
    'primary_color' => $primary_color,
    'secondary_color' => $secondary_color,
    'platform_name' => $platform_name,
    'logo_url' => $logo_url,
    'educational_levels' => $educational_levels,
    'form_data' => [
        'full_name' => $full_name,
        'email' => $email,
        'phone' => $phone,
        'school_address' => $school_address,
        'educational_level_id' => $educational_level_id
    ],
    'password_min_length' => PASSWORD_MIN_LENGTH,
    'language' => $current_lang,
    'is_rtl' => $is_rtl
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التسجيل - <?php echo htmlspecialchars($platform_name); ?></title>
    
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
            max-width: 600px;
            position: relative;
            z-index: 1;
            display: flex;
            align-items: stretch;
            height: 100vh;
            top: 0;
            bottom: 0;
        }
        
        #react-register-form {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: stretch;
        }
        
        /* Hide scrollbar */
        .register-container {
            scrollbar-width: none; /* Firefox */
            -ms-overflow-style: none; /* IE and Edge */
            direction: <?php echo $is_rtl ? 'rtl' : 'ltr'; ?>;
        }
        
        .register-container::-webkit-scrollbar {
            display: none; /* Chrome, Safari, Opera */
        }
        
        .register-container input,
        .register-container select,
        .register-container textarea {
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
            
            .register-container {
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
    <?php react_root_container('react-register-form', 'react-component'); ?>
    
    <!-- Pass PHP data to React -->
    <script>
        window.registerData = <?php echo json_encode($register_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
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

        // RegisterForm Component
        const RegisterForm = ({ errorMessage, successMessage, primaryColor, secondaryColor, platformName, logoUrl, educationalLevels, formData, passwordMinLength, language, isRtl }) => {
            const isArabic = language === 'ar';
            const [fullName, setFullName] = useState(formData?.full_name || '');
            const [email, setEmail] = useState(formData?.email || '');
            const [phone, setPhone] = useState(formData?.phone || '');
            const [schoolAddress, setSchoolAddress] = useState(formData?.school_address || '');
            const [educationalLevelId, setEducationalLevelId] = useState(formData?.educational_level_id || '');
            const [password, setPassword] = useState('');
            const [confirmPassword, setConfirmPassword] = useState('');
            const [showPassword, setShowPassword] = useState(false);
            const [showConfirmPassword, setShowConfirmPassword] = useState(false);
            const [passwordStrength, setPasswordStrength] = useState({ level: 0, text: '', color: '' });
            const [passwordMatch, setPasswordMatch] = useState({ match: null, text: '', color: '' });
            const [isSubmitting, setIsSubmitting] = useState(false);
            const [error, setError] = useState(errorMessage || '');
            const [success, setSuccess] = useState(successMessage || '');
            
            const containerRef = useRef(null);
            const headerRef = useRef(null);
            const logoRef = useRef(null);
            const formRef = useRef(null);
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

        // Password strength checker
            useEffect(() => {
                if (!password) {
                    setPasswordStrength({ level: 0, text: '', color: '' });
                    return;
                }
            
            let strength = 0;
                let text = '';
                let color = '';
            
                if (password.length >= passwordMinLength) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            if (strength < 2) {
                    text = 'Weak password';
                    color = '#dc2626';
            } else if (strength < 4) {
                    text = 'Medium strength';
                    color = '#f59e0b';
            } else {
                    text = 'Strong password';
                    color = '#16a34a';
            }
            
                setPasswordStrength({ level: strength, text, color });
            }, [password, passwordMinLength]);
        
        // Password match checker
            useEffect(() => {
                if (!confirmPassword) {
                    setPasswordMatch({ match: null, text: '', color: '' });
                    return;
                }
                
                if (password === confirmPassword) {
                    setPasswordMatch({ match: true, text: isArabic ? 'كلمات المرور متطابقة' : 'Passwords match', color: '#16a34a' });
            } else {
                    setPasswordMatch({ match: false, text: isArabic ? 'كلمات المرور غير متطابقة' : 'Passwords do not match', color: '#dc2626' });
                }
            }, [password, confirmPassword]);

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
                setTimeout(() => {
                    const formElements = formRef.current?.querySelectorAll('.form-group, button, .register-footer');
                    if (formElements) {
                        gsap.fromTo(formElements,
                            { opacity: 0, y: 20 },
                            { opacity: 1, y: 0, duration: 0.5, stagger: 0.05, delay: 0.6, ease: 'power2.out' }
                        );
                    }
                }, 100);

                // Auto-focus first field
                setTimeout(() => {
                    const firstInput = formRef.current?.querySelector('input[type="text"]');
                    if (firstInput) firstInput.focus();
                }, 1000);
            }, []);

            useEffect(() => {
                if (error && errorRef.current) {
                    gsap.fromTo(errorRef.current,
                        { opacity: 0, y: -10, scale: 0.95 },
                        { opacity: 1, y: 0, scale: 1, duration: 0.3, ease: 'power2.out' }
                    );
                    gsap.fromTo(errorRef.current,
                        { x: 0 },
                        { x: [-10, 10, -10, 10, 0], duration: 0.5, ease: 'power2.out' }
                    );
                }
            }, [error]);

            useEffect(() => {
                if (success && successRef.current) {
                    gsap.fromTo(successRef.current,
                        { opacity: 0, y: -10, scale: 0.95 },
                        { opacity: 1, y: 0, scale: 1, duration: 0.3, ease: 'power2.out' }
                    );
                    gsap.fromTo(successRef.current,
                        { boxShadow: '0 0 0 0 rgba(16, 185, 129, 0.4)' },
                        { boxShadow: '0 0 0 10px rgba(16, 185, 129, 0)', duration: 1, repeat: 2, ease: 'power2.out' }
                    );
                }
            }, [success]);

            const handleInputFocus = (inputRef) => {
                if (inputRef?.current) {
                    const hex = primaryColor || '#667eea';
                    const rgb = hexToRgb(hex);
                    gsap.to(inputRef.current, {
                        scale: 1.01,
                        borderColor: hex,
                        boxShadow: `0 0 0 4px rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.15)`,
                        duration: 0.3,
                        ease: 'power2.out'
                    });
                }
            };

            const handleInputBlur = (inputRef) => {
                if (inputRef?.current) {
                    gsap.to(inputRef.current, {
                        scale: 1,
                        borderColor: '#e5e7eb',
                        boxShadow: '0 0 0 0 rgba(0, 0, 0, 0)',
                        duration: 0.3,
                        ease: 'power2.out'
                    });
                }
            };

            const handleSubmit = (e) => {
                e.preventDefault();
                setError('');
                
                if (!fullName.trim() || !email.trim() || !password || !confirmPassword || !educationalLevelId) {
                    setError(isArabic ? 'يرجى ملء جميع الحقول المطلوبة.' : 'Please fill in all required fields.');
                    return;
                }

                if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                    setError(isArabic ? 'يرجى إدخال عنوان بريد إلكتروني صحيح.' : 'Please enter a valid email address.');
                    return;
                }

                if (password.length < passwordMinLength) {
                    setError(isArabic ? `يجب أن تكون كلمة المرور على الأقل ${passwordMinLength} أحرف.` : `Password must be at least ${passwordMinLength} characters long.`);
                return;
            }
            
            if (password !== confirmPassword) {
                    setError(isArabic ? 'كلمات المرور غير متطابقة.' : 'Passwords do not match.');
                return;
            }

                setIsSubmitting(true);
                formRef.current.submit();
            };

            const hex = primaryColor || '#667eea';
            const rgb = hexToRgb(hex);
            const isMobile = window.innerWidth <= 768;

            // Create input component
            const createInput = (key, label, icon, type, value, onChange, placeholder, required = false, ref = null, showToggle = false, onToggle = null) => {
                const inputIconPosition = isRtl ? 'right' : 'left';
                const toggleButtonPosition = isRtl ? 'left' : 'right';
                return React.createElement('div', {
                    key: key,
                    className: 'form-group',
                    style: { marginBottom: '1.5rem', position: 'relative' }
                }, [
                    React.createElement('label', {
                        key: 'label',
                        htmlFor: key,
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
                            className: icon,
                            style: { color: hex, fontSize: '0.9rem' }
                        }),
                        label + (required ? ' *' : '')
                    ]),
                    React.createElement('div', {
                        key: 'wrapper',
                        style: { position: 'relative' }
                    }, [
                        icon && React.createElement('i', {
                            key: 'input-icon',
                            className: icon,
                            style: {
                                position: 'absolute',
                                [inputIconPosition]: '1rem',
                                top: '50%',
                                transform: 'translateY(-50%)',
                                color: '#9ca3af',
                                pointerEvents: 'none',
                                zIndex: 1
                            }
                        }),
                        React.createElement('input', {
                            key: 'input',
                            ref: ref,
                            type: type,
                            id: key,
                            name: key,
                            value: value,
                            onChange: onChange,
                            onFocus: () => handleInputFocus(ref),
                            onBlur: () => handleInputBlur(ref),
                            placeholder: placeholder,
                            required: required,
                            dir: isRtl ? 'rtl' : 'ltr',
                            style: {
                                width: '100%',
                                padding: isRtl 
                                    ? '1rem ' + (icon ? '3rem' : '1rem') + ' 1rem ' + (showToggle ? '3rem' : '1rem')  // RTL: right padding for icon, left padding for toggle
                                    : '1rem ' + (showToggle ? '3rem' : '1rem') + ' 1rem ' + (icon ? '3rem' : '1rem'),  // LTR: right padding for toggle, left padding for icon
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
                        showToggle && React.createElement('button', {
                            key: 'toggle',
                            type: 'button',
                            onClick: onToggle,
                            style: {
                                position: 'absolute',
                                [toggleButtonPosition]: '0.75rem',
                                top: '50%',
                                transform: 'translateY(-50%)',
                                background: 'none',
                                border: 'none',
                                color: '#6b7280',
                                cursor: 'pointer',
                                padding: '0.5rem',
                                fontSize: '1rem',
                                zIndex: 1
                            }
                        }, React.createElement('i', {
                            className: (type === 'password' && !showPassword) || (type === 'text' && showToggle && !showConfirmPassword) ? 'fas fa-eye' : 'fas fa-eye-slash'
                        }))
                    ])
                ]);
            };

            return React.createElement('div', {
                ref: containerRef,
                className: 'register-container',
                style: {
                    background: 'white',
                    borderRadius: '0',
                    boxShadow: '0 20px 60px rgba(0, 0, 0, 0.3)',
                    padding: isMobile ? '1.5rem' : '2.5rem',
                    width: '100%',
                    maxWidth: '600px',
                    margin: '0 auto',
                    position: 'relative',
                    overflow: 'hidden',
                    height: '100%',
                    overflowY: 'auto',
                    display: 'flex',
                    flexDirection: 'column'
                }
            }, [
                // Header
                React.createElement('div', {
                    key: 'header',
                    ref: headerRef,
                    style: {
                        textAlign: 'center',
                        marginBottom: '2rem',
                        position: 'relative'
                    }
                }, [
                    logoUrl ? React.createElement('img', {
                        key: 'logo-icon',
                        ref: logoRef,
                        src: logoUrl,
                        alt: platformName || 'Educational Platform',
                        style: {
                            height: '70px',
                            width: 'auto',
                            margin: '0 auto 1rem',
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
                            boxShadow: `0 10px 30px rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.3)`
                        }
                    }, React.createElement('i', {
                        className: 'fas fa-user-plus',
                        style: { fontSize: '2rem', color: 'white' }
                    })),
                    React.createElement('div', {
                        key: 'logo',
                        style: {
                            fontSize: isMobile ? '1.75rem' : '2.25rem',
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
                        style: {
                            color: '#6b7280',
                            fontSize: isMobile ? '0.85rem' : '0.95rem',
                            fontWeight: '500'
                        }
                    }, isArabic ? 'أنشئ حسابك الطلابي وابدأ التعلم' : 'Create your student account and start learning')
                ]),

                // Error Message
                error && React.createElement('div', {
                    key: 'error',
                    ref: errorRef,
                    style: {
                        padding: '1rem',
                        background: 'linear-gradient(135deg, #fef2f2, #fee2e2)',
                        border: '2px solid #fecaca',
                        borderRadius: '12px',
                        color: '#dc2626',
                        fontSize: '0.875rem',
                        marginBottom: '1rem',
                        display: 'flex',
                        alignItems: 'center',
                        gap: '0.75rem',
                        fontWeight: '500'
                    }
                }, [
                    React.createElement('i', { key: 'icon', className: 'fas fa-exclamation-circle', style: { fontSize: '1.1rem' } }),
                    React.createElement('span', { key: 'text' }, error)
                ]),

                // Success Message
                success && React.createElement('div', {
                    key: 'success',
                    ref: successRef,
                    style: {
                        padding: '1rem',
                        background: 'linear-gradient(135deg, #f0fdf4, #dcfce7)',
                        border: '2px solid #bbf7d0',
                        borderRadius: '12px',
                        color: '#16a34a',
                        fontSize: '0.875rem',
                        marginBottom: '1rem',
                        display: 'flex',
                        alignItems: 'center',
                        gap: '0.75rem',
                        fontWeight: '500'
                    }
                }, [
                    React.createElement('i', { key: 'icon', className: 'fas fa-check-circle', style: { fontSize: '1.1rem' } }),
                    React.createElement('span', { key: 'text' }, success)
                ]),

                // Form
                React.createElement('form', {
                    key: 'form',
                    ref: formRef,
                    method: 'POST',
                    action: '',
                    onSubmit: handleSubmit
                }, [
                    // Full Name
                    createInput('full_name', isArabic ? 'الاسم الكامل' : 'Full Name', 'fas fa-user', 'text', fullName, (e) => setFullName(e.target.value), isArabic ? 'أدخل اسمك الكامل' : 'Enter your full name', true),

                    // Email and Phone Row
                    React.createElement('div', {
                        key: 'row-1',
                        style: {
                            display: 'grid',
                            gridTemplateColumns: isMobile ? '1fr' : '1fr 1fr',
                            gap: '1rem',
                            marginBottom: '1.5rem'
                        }
                    }, [
                        createInput('email', isArabic ? 'عنوان البريد الإلكتروني' : 'Email Address', 'fas fa-envelope', 'email', email, (e) => setEmail(e.target.value), isArabic ? 'أدخل عنوان بريدك الإلكتروني' : 'Enter your email address', true),
                        createInput('phone', isArabic ? 'رقم الهاتف' : 'Phone Number', 'fas fa-phone', 'tel', phone, (e) => setPhone(e.target.value), isArabic ? 'اختياري' : 'Optional', false)
                    ]),

                    // Educational Level
                    React.createElement('div', {
                        key: 'educational_level_id',
                        className: 'form-group',
                        style: { marginBottom: '1.5rem', position: 'relative' }
                    }, [
                        React.createElement('label', {
                            key: 'label',
                            htmlFor: 'educational_level_id',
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
                            React.createElement('i', { key: 'icon', className: 'fas fa-graduation-cap', style: { color: hex, fontSize: '0.9rem' } }),
                            (isArabic ? 'المستوى التعليمي *' : 'Educational Level *')
                        ]),
                        React.createElement('select', {
                            key: 'select',
                            id: 'educational_level_id',
                            name: 'educational_level_id',
                            value: educationalLevelId,
                            onChange: (e) => setEducationalLevelId(e.target.value),
                            required: true,
                            dir: isRtl ? 'rtl' : 'ltr',
                            onFocus: (e) => handleInputFocus({ current: e.target }),
                            onBlur: (e) => handleInputBlur({ current: e.target }),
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
                                appearance: 'none',
                                backgroundImage: `url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e")`,
                                backgroundPosition: isRtl ? 'left 0.5rem center' : 'right 0.5rem center',
                                backgroundRepeat: 'no-repeat',
                                backgroundSize: '1.5em 1.5em',
                                textAlign: isRtl ? 'right' : 'left'
                            }
                        }, [
                            React.createElement('option', { key: 'empty', value: '' }, isArabic ? 'اختر مستواك التعليمي' : 'Select your educational level'),
                            ...(educationalLevels || []).map(level => 
                                React.createElement('option', { key: level.id, value: level.id }, level.name)
                            )
                        ]),
                        React.createElement('i', {
                            key: 'icon',
                            className: 'fas fa-graduation-cap',
                            style: {
                                position: 'absolute',
                                [isRtl ? 'right' : 'left']: '1rem',
                                top: '50%',
                                transform: 'translateY(-50%)',
                                marginTop: '0.75rem',
                                color: '#9ca3af',
                                pointerEvents: 'none',
                                zIndex: 1
                            }
                        })
                    ]),

                    // School Address
                    React.createElement('div', {
                        key: 'school_address',
                        className: 'form-group',
                        style: { marginBottom: '1.5rem' }
                    }, [
                        React.createElement('label', {
                            key: 'label',
                            htmlFor: 'school_address',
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
                            React.createElement('i', { key: 'icon', className: 'fas fa-school', style: { color: hex, fontSize: '0.9rem' } }),
                            (isArabic ? 'عنوان المدرسة' : 'School Address')
                        ]),
                        React.createElement('textarea', {
                            key: 'textarea',
                            id: 'school_address',
                            name: 'school_address',
                            value: schoolAddress,
                            onChange: (e) => setSchoolAddress(e.target.value),
                            placeholder: isArabic ? 'أدخل اسم وعنوان مدرستك (اختياري)' : 'Enter your school name and address (optional)',
                            rows: 3,
                            dir: 'rtl',
                            onFocus: (e) => handleInputFocus({ current: e.target }),
                            onBlur: (e) => handleInputBlur({ current: e.target }),
                            style: {
                                width: '100%',
                                padding: '1rem',
                                fontSize: '1rem',
                                border: '2px solid #e5e7eb',
                                borderRadius: '12px',
                                transition: 'all 0.3s ease',
                                background: '#f8fafc',
                                outline: 'none',
                                boxSizing: 'border-box',
                                resize: 'vertical',
                                fontFamily: 'inherit',
                                textAlign: 'right'
                            }
                        })
                    ]),

                    // Password Row
                    React.createElement('div', {
                        key: 'row-2',
                        style: {
                            display: 'grid',
                            gridTemplateColumns: isMobile ? '1fr' : '1fr 1fr',
                            gap: '1rem',
                            marginBottom: '1.5rem'
                        }
                    }, [
                        React.createElement('div', {
                            key: 'password-group',
                            className: 'form-group',
                            style: { marginBottom: 0, position: 'relative' }
                        }, [
                            React.createElement('label', {
                                key: 'label',
                                htmlFor: 'password',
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
                                React.createElement('i', { key: 'icon', className: 'fas fa-lock', style: { color: hex, fontSize: '0.9rem' } }),
                                (isArabic ? 'كلمة المرور *' : 'Password *')
                            ]),
                            React.createElement('div', {
                                key: 'wrapper',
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
                                    key: 'input',
                                    type: showPassword ? 'text' : 'password',
                                    id: 'password',
                                    name: 'password',
                                    value: password,
                                    onChange: (e) => setPassword(e.target.value),
                                    onFocus: (e) => handleInputFocus({ current: e.target }),
                                    onBlur: (e) => handleInputBlur({ current: e.target }),
                                    placeholder: isArabic ? 'أدخل كلمة المرور' : 'Enter password',
                                    required: true,
                                    dir: isRtl ? 'rtl' : 'ltr',
                                    style: {
                                        width: '100%',
                                        padding: isRtl ? '1rem 3rem 1rem 3rem' : '1rem 3rem 1rem 3rem',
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
                                    key: 'toggle',
                                    type: 'button',
                                    onClick: () => setShowPassword(!showPassword),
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
                                        zIndex: 1
                                    }
                                }, React.createElement('i', {
                                    className: showPassword ? 'fas fa-eye-slash' : 'fas fa-eye'
                                }))
                            ]),
                            passwordStrength.text && React.createElement('div', {
                                key: 'strength',
                                style: {
                                    marginTop: '0.5rem',
                                    fontSize: '0.75rem',
                                    color: passwordStrength.color,
                                    fontWeight: '500'
                                }
                            }, passwordStrength.text)
                        ]),
                        React.createElement('div', {
                            key: 'confirm-password-group',
                            className: 'form-group',
                            style: { marginBottom: 0, position: 'relative' }
                        }, [
                            React.createElement('label', {
                                key: 'label',
                                htmlFor: 'confirm_password',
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
                                React.createElement('i', { key: 'icon', className: 'fas fa-lock', style: { color: hex, fontSize: '0.9rem' } }),
                                (isArabic ? 'تأكيد كلمة المرور *' : 'Confirm Password *')
                            ]),
                            React.createElement('div', {
                                key: 'wrapper',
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
                                    key: 'input',
                                    type: showConfirmPassword ? 'text' : 'password',
                                    id: 'confirm_password',
                                    name: 'confirm_password',
                                    value: confirmPassword,
                                    onChange: (e) => setConfirmPassword(e.target.value),
                                    onFocus: (e) => handleInputFocus({ current: e.target }),
                                    onBlur: (e) => handleInputBlur({ current: e.target }),
                                    placeholder: isArabic ? 'أكد كلمة المرور' : 'Confirm password',
                                    required: true,
                                    dir: isRtl ? 'rtl' : 'ltr',
                                    style: {
                                        width: '100%',
                                        padding: isRtl ? '1rem 3rem 1rem 3rem' : '1rem 3rem 1rem 3rem',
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
                                    key: 'toggle',
                                    type: 'button',
                                    onClick: () => setShowConfirmPassword(!showConfirmPassword),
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
                                        zIndex: 1
                                    }
                                }, React.createElement('i', {
                                    className: showConfirmPassword ? 'fas fa-eye-slash' : 'fas fa-eye'
                                }))
                            ]),
                            passwordMatch.text && React.createElement('div', {
                                key: 'match',
                                style: {
                                    marginTop: '0.5rem',
                                    fontSize: '0.75rem',
                                    color: passwordMatch.color,
                                    fontWeight: '500'
                                }
                            }, passwordMatch.text)
                        ])
                    ]),

                    // Submit Button
                    React.createElement(AnimatedButton, {
                        key: 'submit',
                        type: 'submit',
                        disabled: isSubmitting,
                        primaryColor: hex,
                        style: {
                            width: '100%',
                            padding: '1.1rem',
                            fontSize: '1.1rem',
                            marginBottom: '1.5rem',
                            boxShadow: `0 4px 15px rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.4)`
                        },
                        children: isSubmitting ? [
                            (isArabic ? 'جارٍ إنشاء الحساب...' : 'Creating Account...'),
                            React.createElement('i', { key: 'spinner', className: 'fas fa-spinner fa-spin', style: { [isRtl ? 'marginRight' : 'marginLeft']: '0.5rem' } })
                        ] : [
                            React.createElement('span', { key: 'text' }, isArabic ? 'إنشاء حساب' : 'Create Account'),
                            React.createElement('i', { key: 'arrow', className: isRtl ? 'fas fa-arrow-left' : 'fas fa-arrow-right', style: { [isRtl ? 'marginLeft' : 'marginRight']: '0.5rem' } })
                        ]
                    })
                ]),

                // Footer
                React.createElement('div', {
                    key: 'footer',
                    className: 'register-footer',
                    style: {
                        textAlign: 'center',
                        marginTop: '1.5rem',
                        paddingTop: '1.5rem',
                        borderTop: '1px solid #e5e7eb'
                    }
                }, [
                    React.createElement('p', {
                        key: 'login-link',
                        style: { margin: '0.5rem 0', fontSize: '0.875rem', color: '#6b7280' }
                    }, [
                        (isArabic ? 'لديك حساب بالفعل؟ ' : 'Already have an account? '),
                        React.createElement('a', {
                            href: 'login.php',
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
                        }, isArabic ? 'سجل الدخول هنا' : 'Sign in here')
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

        // Render component
        const registerRoot = ReactDOM.createRoot(document.getElementById('react-register-form'));
        registerRoot.render(React.createElement(RegisterForm, {
            errorMessage: window.registerData?.error_message || '',
            successMessage: window.registerData?.success_message || '',
            primaryColor: window.registerData?.primary_color || '#667eea',
            secondaryColor: window.registerData?.secondary_color || '#2c3e50',
            platformName: window.registerData?.platform_name || 'Educational Platform',
            logoUrl: window.registerData?.logo_url || '',
            educationalLevels: window.registerData?.educational_levels || [],
            formData: window.registerData?.form_data || {},
            passwordMinLength: window.registerData?.password_min_length || 6,
            language: window.registerData?.language || 'ar',
            isRtl: window.registerData?.is_rtl !== false
        }));
    </script>
</body>
</html>
