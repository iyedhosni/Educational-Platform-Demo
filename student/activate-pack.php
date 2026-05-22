<?php
require_once '../config/config.php';
require_login('student');
require_once '../includes/react-helper.php';

// Get current language
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$page_title = __('activate_pack', 'Activate Pack');
$additional_css = [];

$error_message = '';
$success_message = '';

// Handle pack activation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pack_code'])) {
    $pack_code = sanitize_input($_POST['pack_code']);
    
    if (empty($pack_code)) {
        $error_message = __('enter_pack_code', 'Please enter a pack code.');
    } else {
        $result = activate_pack_for_student($user_id, $pack_code);
        
        if ($result['success']) {
            $success_message = str_replace('{pack}', $result['pack']['pack_name'], __('pack_activated_success', 'Pack activated successfully! You now have access to all lessons in the {pack} pack.'));
            // Redirect after 3 seconds
            header("refresh:3;url=dashboard.php");
        } else {
            $error_message = $result['message'];
        }
    }
}

// Get student's current packs
try {
    $current_packs = $db->fetchAll("SELECT DISTINCT p.*, pc.used_at as activated_at 
                                   FROM packs p 
                                   JOIN pack_codes pc ON p.id = pc.pack_id 
                                   WHERE pc.used_by = ? AND pc.is_used = 1 
                                   ORDER BY pc.used_at DESC", [$user_id]);
} catch (Exception $e) {
    $current_packs = [];
}

// Get available packs (for display purposes - only displayed packs)
try {
    // Check if display column exists
    $display_column_exists = false;
    try {
        $db->query("SELECT display FROM packs LIMIT 1");
        $display_column_exists = true;
    } catch (Exception $e) {
        // Column doesn't exist, will use default behavior
    }
    
    $query = "SELECT p.*, l.name as level_name 
              FROM packs p 
              JOIN levels l ON p.level_id = l.id 
              WHERE p.is_active = 1";
    
    if ($display_column_exists) {
        $query .= " AND (p.display = 1 OR p.display IS NULL)";
    }
    
    $query .= " ORDER BY p.name";
    
    $available_packs = $db->fetchAll($query, []);
    
    // Get subjects, chapters, and lessons for each pack
    foreach ($available_packs as &$pack) {
        // Get subjects
        $subjects = [];
        if (!empty($pack['subjects_included'])) {
            $subject_ids = json_decode($pack['subjects_included'], true);
            if (is_array($subject_ids) && !empty($subject_ids)) {
                $placeholders = str_repeat('?,', count($subject_ids) - 1) . '?';
                $subjects = $db->fetchAll("SELECT id, name, color_code FROM subjects WHERE id IN ($placeholders)", $subject_ids);
            }
        }
        $pack['subjects'] = $subjects;
        
        // Get chapters count
        $chapters_count = 0;
        if (!empty($pack['chapters_included'])) {
            $chapter_ids = json_decode($pack['chapters_included'], true);
            if (is_array($chapter_ids)) {
                $chapters_count = count($chapter_ids);
            }
        }
        $pack['chapters_count'] = $chapters_count;
        
        // Get lessons count for this pack
        $lessons_count = 0;
        if (!empty($pack['chapters_included'])) {
            $chapter_ids = json_decode($pack['chapters_included'], true);
            if (is_array($chapter_ids) && !empty($chapter_ids)) {
                $placeholders = str_repeat('?,', count($chapter_ids) - 1) . '?';
                $result = $db->fetchOne("SELECT COUNT(*) as count FROM courses WHERE chapter_id IN ($placeholders)", $chapter_ids);
                $lessons_count = $result ? $result['count'] : 0;
            }
        }
        $pack['lessons_count'] = $lessons_count;
        
        // Format description using format_description function (same as packs-browse.php)
        if (!empty($pack['description']) && function_exists('format_description')) {
            $pack['description'] = format_description($pack['description']);
        }
    }
} catch (Exception $e) {
    $available_packs = [];
}

include 'includes/student_header.php';

// Include React CDN scripts
react_cdn_scripts();

// Get primary color from settings
$primary_color = get_setting('primary_color', '#667eea');
$site_url = get_setting('site_url', 'https://weult.com/educational-platform');
if (empty($site_url)) {
    $site_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname(dirname($_SERVER['SCRIPT_NAME']));
}

// Prepare data for React components
$page_data = [
    'available_packs' => $available_packs,
    'current_packs' => $current_packs,
    'error_message' => $error_message,
    'success_message' => $success_message,
    'is_rtl' => $is_rtl,
    'primary_color' => $primary_color,
    'site_url' => $site_url
];

// Prepare translations for React
$translations = [
    'activate_your_pack' => __('activate_your_pack', 'Activate Your Learning Pack'),
    'activate_pack_subtitle' => __('activate_pack_subtitle', 'Enter your unique pack code to unlock access to premium lessons and live sessions'),
    'enter_pack_code' => __('enter_pack_code', 'Enter Pack Code'),
    'pack_activation_code' => __('pack_activation_code', 'Pack Activation Code'),
    'pack_code_placeholder' => __('pack_code_placeholder', 'Enter your pack code (e.g., MATH001)'),
    'pack_code_help' => __('pack_code_help', 'Enter the code exactly as provided by your teacher or purchase receipt'),
    'activate_pack' => __('activate_pack', 'Activate Pack'),
    'available_learning_packs' => __('available_learning_packs', 'Available Learning Packs'),
    'popular' => __('popular', 'Popular'),
    'interactive_video_lessons' => __('interactive_video_lessons', 'Interactive video lessons'),
    'live_session_access' => __('live_session_access', 'Live session access'),
    'progress_tracking' => __('progress_tracking', 'Progress tracking'),
    'downloadable_materials' => __('downloadable_materials', 'Downloadable materials'),
    'completion_certificate' => __('completion_certificate', 'Completion certificate'),
    'months' => __('months', 'months'),
    'month' => __('month', 'month'),
    'level' => __('level', 'Level'),
    'your_active_packs' => __('your_active_packs', 'Your Active Packs'),
    'activated_on' => __('activated_on', 'Activated on'),
    'duration' => __('duration', 'duration'),
    'active' => __('active', 'Active'),
    'view_my_lessons' => __('view_my_lessons', 'View My Lessons'),
    'no_active_packs_yet' => __('no_active_packs_yet', 'No Active Packs Yet'),
    'activate_first_pack_start' => __('activate_first_pack_start', 'Activate your first learning pack to start your educational journey!'),
    'please_enter_pack_code' => __('enter_pack_code', 'Please enter a pack code.'),
    'pack_code_too_short' => __('pack_code_too_short', 'Pack code seems too short. Please check and try again.'),
    'activating' => __('activating', 'Activating...'),
    'subjects' => __('subjects', 'Subjects'),
    'chapters' => __('chapters', 'Chapters'),
    'lessons' => __('lessons', 'Lessons'),
    'more' => __('more', 'more'),
    'live' => __('live', 'Live')
];
?>

<style>
    /* RTL Support for Arabic */
    <?php if ($is_rtl): ?>
    .react-component {
        direction: rtl;
    }
    <?php endif; ?>
    
    /* Activate Pack Page Styles */
    
    /* React Component Containers */
    .react-activation-form,
    .react-pack-showcase,
    .react-current-packs {
        margin-bottom: 2rem;
    }

    .rich-text h2,
    .rich-text h3 {
        font-size: 1rem;
        font-weight: 600;
        color: #1f2937;
        margin-top: 1rem;
        margin-bottom: 0.5rem;
    }

    .rich-text svg {
        width: 1.05rem;
        height: 1.05rem;
        margin-right: 0.35rem;
        vertical-align: middle;
        color: inherit;
    }

    .rich-text ul {
        padding-left: 1.25rem;
        margin: 0.5rem 0 0.5rem 0;
    }

    .rich-text li {
        margin-bottom: 0.25rem;
    }
    
    /* Pack Description Styles (matching packs-browse.php) */
    .pack-description {
        color: #6b7280;
        font-size: 0.95rem;
        line-height: 1.7;
    }
    
    .pack-description h4 {
        color: #111827;
        font-size: 1.05rem;
        font-weight: 600;
        margin: 0.75rem 0 0.5rem 0;
    }
    
    .pack-description h4:first-child {
        margin-top: 0;
    }
    
    .pack-description ul {
        margin: 0.5rem 0;
        padding-left: 1.5rem;
        list-style-type: disc;
    }
    
    .pack-description li {
        margin: 0.25rem 0;
        line-height: 1.5;
    }
    
    .pack-description strong {
        font-weight: 600;
        color: #111827;
    }
    
    .pack-description em {
        font-style: italic;
    }
    
    .pack-description hr {
        border: none;
        border-top: 1px solid #e5e7eb;
        margin: 0.75rem 0;
    }
    
    .pack-description p {
        margin: 0.5rem 0;
    }
    
    .pack-description p:first-child {
        margin-top: 0;
    }
    
    .pack-description p:last-child {
        margin-bottom: 0;
    }
    
    /* SVG Icon Styles in Description */
    .pack-description svg {
        display: inline-block;
        vertical-align: middle;
        width: 1em;
        height: 1em;
        margin: 0 0.25rem;
        color: var(--primary-color, #667eea);
    }
    
    .pack-description svg.icon-sm {
        width: 1.2em;
        height: 1.2em;
    }
    
    .pack-description p svg,
    .pack-description li svg {
        margin-left: 0;
        margin-right: 0.5rem;
    }
    
    /* Mobile Responsive Design */
</style>

<!-- React Components Containers -->
<?php react_root_container('react-activation-form', 'react-activation-form'); ?>
<?php react_root_container('react-pack-showcase', 'react-pack-showcase'); ?>
<?php react_root_container('react-current-packs', 'react-current-packs'); ?>

<!-- Pass PHP data to React -->
<script>
    window.pageData = <?php echo json_encode($page_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    window.translations = <?php echo json_encode($translations, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
</script>

<!-- React Components -->
<script>
    const { useState, useEffect, useRef } = React;

    // Helper function to format date
    function formatDate(dateString) {
        if (!dateString) return '';
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
    }

    // Helper function to convert hex to rgb
    function hexToRgb(hex) {
        const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
        return result ? {
            r: parseInt(result[1], 16),
            g: parseInt(result[2], 16),
            b: parseInt(result[3], 16)
        } : { r: 102, g: 126, b: 234 };
    }

    // Helper function to create darker variant for gradients
    function darkenColor(hex, percent = 15) {
        const rgb = hexToRgb(hex);
        const r = Math.max(0, Math.floor(rgb.r * (1 - percent / 100)));
        const g = Math.max(0, Math.floor(rgb.g * (1 - percent / 100)));
        const b = Math.max(0, Math.floor(rgb.b * (1 - percent / 100)));
        return `rgb(${r}, ${g}, ${b})`;
    }

    // Basic sanitization for rich text (remove script tags & inline handlers)
    function sanitizeRichText(content) {
        if (!content) return '';
        let sanitized = content.replace(/<script[\s\S]*?>[\s\S]*?<\/script>/gi, '');
        sanitized = sanitized.replace(/on\w+="[^"]*"/gi, '');
        sanitized = sanitized.replace(/on\w+='[^']*'/gi, '');
        return sanitized;
    }

    function formatRichText(content) {
        if (!content) return '';
        // If content is already HTML (from PHP format_description), just sanitize it
        const sanitized = sanitizeRichText(content);
        const hasHtml = /<[a-z][\s\S]*>/i.test(sanitized);
        if (hasHtml) {
            return sanitized;
        }
        // Otherwise, convert newlines to breaks
        return sanitized.replace(/\n/g, '<br>');
    }

    // ActivationForm Component
    const ActivationForm = ({ errorMessage, successMessage, isRtl, translations, primaryColor }) => {
        const [packCode, setPackCode] = useState('');
        const [isSubmitting, setIsSubmitting] = useState(false);
        const [error, setError] = useState(errorMessage || '');
        const [success, setSuccess] = useState(successMessage || '');
        const inputRef = useRef(null);
        const formRef = useRef(null);
        const errorRef = useRef(null);
        const successRef = useRef(null);

        useEffect(() => {
            if (inputRef.current) {
                // Animate input on mount
                gsap.fromTo(inputRef.current,
                    { opacity: 0, y: 20 },
                    { opacity: 1, y: 0, duration: 0.6, ease: 'power2.out' }
                );
                
                // Auto-focus
                inputRef.current.focus();
            }
        }, []);

        useEffect(() => {
            if (error && errorRef.current) {
                // Shake animation for error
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

        const handleInputChange = (e) => {
            let value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
            setPackCode(value);
            setError('');
        };

        const handleInputFocus = () => {
            if (inputRef.current) {
                const hex = primaryColor || '#667eea';
                const rgb = hexToRgb(hex);
                gsap.to(inputRef.current, {
                    scale: 1.02,
                    borderColor: hex,
                    boxShadow: `0 0 0 3px rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.2)`,
                    duration: 0.3,
                    ease: 'power2.out'
                });
            }
        };

        const handleInputBlur = () => {
            if (inputRef.current) {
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
            
            if (!packCode.trim()) {
                setError(translations.please_enter_pack_code);
                return;
            }
            
            if (packCode.length < 3) {
                setError(translations.pack_code_too_short);
                return;
            }

            setIsSubmitting(true);
            formRef.current.submit();
        };

        return React.createElement('div', {
            className: 'activation-form',
            style: {
                background: 'white',
                padding: '2rem',
                borderRadius: '16px',
                boxShadow: '0 4px 6px rgba(0, 0, 0, 0.05)',
                border: '1px solid #f1f5f9',
                marginBottom: '2rem'
            }
        }, [
            React.createElement('h3', {
                key: 'title',
                style: {
                    textAlign: 'center',
                    marginBottom: '1.5rem',
                    color: '#1f2937',
                    fontSize: '1.5rem'
                }
            }, translations.enter_pack_code),
            
            React.createElement('form', {
                key: 'form',
                ref: formRef,
                method: 'POST',
                action: '',
                onSubmit: handleSubmit
            }, [
                React.createElement('div', {
                    key: 'form-group',
                    className: 'form-group',
                    style: { marginBottom: '1.5rem' }
                }, [
                    React.createElement('label', {
                        key: 'label',
                        htmlFor: 'pack_code',
                        className: 'form-label',
                        style: {
                            display: 'block',
                            fontWeight: '600',
                            color: '#374151',
                            marginBottom: '0.5rem'
                        }
                    }, translations.pack_activation_code),
                    
                    React.createElement('input', {
                        key: 'input',
                        ref: inputRef,
                        type: 'text',
                        id: 'pack_code',
                        name: 'pack_code',
                        value: packCode,
                        onChange: handleInputChange,
                        onFocus: handleInputFocus,
                        onBlur: handleInputBlur,
                        placeholder: translations.pack_code_placeholder,
                        required: true,
                        dir: isRtl ? 'rtl' : 'ltr',
                        style: {
                            width: '100%',
                            padding: '1rem',
                            fontSize: '1.2rem',
                            textAlign: 'center',
                            letterSpacing: '2px',
                            fontWeight: 'bold',
                            textTransform: 'uppercase',
                            border: '2px solid #e5e7eb',
                            borderRadius: '12px',
                            transition: 'all 0.3s ease',
                            background: '#f8fafc',
                            outline: 'none'
                        }
                    }),
                    
                    React.createElement('div', {
                        key: 'help',
                        className: 'form-help',
                        style: {
                            fontSize: '0.875rem',
                            color: '#6b7280',
                            marginTop: '0.5rem'
                        }
                    }, translations.pack_code_help),
                    
                    error && React.createElement('div', {
                        key: 'error',
                        ref: errorRef,
                        style: {
                            marginTop: '0.5rem',
                            padding: '0.75rem',
                            background: '#fef2f2',
                            border: '1px solid #fecaca',
                            borderRadius: '8px',
                            color: '#dc2626',
                            fontSize: '0.875rem'
                        }
                    }, error),
                    
                    success && React.createElement('div', {
                        key: 'success',
                        ref: successRef,
                        style: {
                            marginTop: '0.5rem',
                            padding: '0.75rem',
                            background: '#f0fdf4',
                            border: '1px solid #bbf7d0',
                            borderRadius: '8px',
                            color: '#16a34a',
                            fontSize: '0.875rem'
                        }
                    }, success)
                ]),
                
                React.createElement('div', {
                    key: 'submit-container',
                    style: { textAlign: 'center' }
                },                 React.createElement(AnimatedButton, {
                    type: 'submit',
                    disabled: isSubmitting,
                    variant: 'primary',
                    primaryColor: primaryColor,
                    children: isSubmitting ? [
                        React.createElement('i', {
                            key: 'spinner',
                            className: 'fas fa-spinner fa-spin',
                            style: { marginRight: '0.5rem' }
                        }),
                        translations.activating
                    ] : [
                        React.createElement('i', {
                            key: 'icon',
                            className: 'fas fa-key',
                            style: { marginRight: '0.5rem' }
                        }),
                        translations.activate_pack
                    ]
                }))
            ])
        ]);
    };

    // AnimatedButton Component
    const AnimatedButton = ({ children, onClick, variant = 'primary', type = 'button', disabled = false, primaryColor, ...props }) => {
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
                gsap.to(buttonRef.current, { scale: 1.05, duration: 0.2 });
            }
        };
        
        const handleMouseLeave = () => {
            if (buttonRef.current && !disabled) {
                gsap.to(buttonRef.current, { scale: 1, duration: 0.2 });
            }
        };
        
        const handleClick = (e) => {
            if (disabled) return;
            if (buttonRef.current) {
                gsap.to(buttonRef.current, { scale: 0.95, duration: 0.1, yoyo: true, repeat: 1 });
            }
            if (onClick) onClick(e);
        };
        
        const colors = {
            primary: primaryColor || '#667eea',
            success: '#10b981',
            danger: '#ef4444'
        };
        
        return React.createElement('button', {
            ref: buttonRef,
            type: type,
            onClick: handleClick,
            onMouseEnter: handleMouseEnter,
            onMouseLeave: handleMouseLeave,
            disabled: disabled,
            ...props,
            style: {
                padding: '1rem 2rem',
                fontSize: '1.1rem',
                fontWeight: '600',
                border: 'none',
                borderRadius: '8px',
                cursor: disabled ? 'not-allowed' : 'pointer',
                backgroundColor: colors[variant] || colors.primary,
                color: 'white',
                margin: '0.5rem',
                boxShadow: '0 2px 4px rgba(0,0,0,0.1)',
                opacity: disabled ? 0.6 : 1,
                ...props.style
            }
        }, children);
    };

    // PackShowcase Component
    const PackShowcase = ({ packs, isRtl, translations, primaryColor }) => {
        const containerRef = useRef(null);
        const cardRefs = useRef([]);

        useEffect(() => {
            if (containerRef.current && cardRefs.current.length > 0) {
                // Stagger animation for cards
                gsap.fromTo(cardRefs.current,
                    { y: 30, opacity: 0 },
                    {
                        y: 0,
                        opacity: 1,
                        duration: 0.6,
                        stagger: 0.1,
                        ease: 'power2.out'
                    }
                );
            }
        }, [packs]);

        if (!packs || packs.length === 0) {
            return null;
        }

        return React.createElement('div', {
            className: 'pack-showcase',
            style: { marginBottom: '2rem' }
        }, [
            React.createElement('h2', {
                key: 'title',
                className: 'section-title',
                style: {
                    fontSize: '1.5rem',
                    fontWeight: '600',
                    color: '#1f2937',
                    marginBottom: '1.5rem',
                    textAlign: 'center'
                }
            }, translations.available_learning_packs),
            
            React.createElement('div', {
                key: 'grid',
                ref: containerRef,
                className: 'pack-grid',
                style: {
                    display: 'grid',
                    gridTemplateColumns: 'repeat(auto-fill, minmax(320px, 1fr))',
                    gap: '2.5rem',
                    marginBottom: '4rem',
                    padding: 0
                }
            }, packs.map((pack, index) => {
                const cardRef = (el) => {
                    if (el) cardRefs.current[index] = el;
                };
                
                return React.createElement(PackCard, {
                    key: pack.id || index,
                    ref: cardRef,
                    pack: pack,
                    index: index,
                    isRtl: isRtl,
                    translations: translations,
                    primaryColor: primaryColor
                });
            }))
        ]);
    };

    // PackCard Component
    const PackCard = React.forwardRef(({ pack, index, isRtl, translations, primaryColor }, ref) => {
        const imageRef = useRef(null);

        useEffect(() => {
            if (imageRef.current) {
                const img = imageRef.current;
                if (img.complete) {
                    img.style.opacity = '1';
                } else {
                    img.style.opacity = '0';
                    img.style.transition = 'opacity 0.3s ease';
                    img.addEventListener('load', function() {
                        this.style.opacity = '1';
                    });
                }
            }
        }, []);

        const handleMouseEnter = () => {
            if (ref?.current) {
                gsap.to(ref.current, {
                    y: -8,
                    boxShadow: '0 12px 40px rgba(0, 0, 0, 0.15)',
                    borderColor: primaryColor || '#667eea',
                    duration: 0.4
                });
            }
            if (imageRef.current) {
                gsap.to(imageRef.current, {
                    scale: 1.1,
                    duration: 0.5
                });
            }
        };

        const handleMouseLeave = () => {
            if (ref?.current) {
                gsap.to(ref.current, {
                    y: 0,
                    boxShadow: '0 2px 8px rgba(0, 0, 0, 0.08)',
                    borderColor: '#f0f0f0',
                    duration: 0.4
                });
            }
            if (imageRef.current) {
                gsap.to(imageRef.current, {
                    scale: 1,
                    duration: 0.5
                });
            }
        };

        const hex = primaryColor || '#667eea';
        const rgb = hexToRgb(hex);
        const imageUrl = pack.image_url || '';
        const siteUrl = window.pageData?.site_url || window.location.origin;
        let fullImageUrl = '';
        if (imageUrl) {
            if (imageUrl.startsWith('http')) {
                fullImageUrl = imageUrl;
            } else if (imageUrl.startsWith('assets/')) {
                fullImageUrl = siteUrl + '/' + imageUrl;
            } else {
                fullImageUrl = siteUrl + '/' + imageUrl;
            }
        }
        
        const subjects = pack.subjects || [];
        const subjectsCount = subjects.length;
        const chaptersCount = pack.chapters_count || 0;
        const lessonsCount = pack.lessons_count || 0;

        return React.createElement('div', {
            ref: ref,
            className: 'pack-card',
            onMouseEnter: handleMouseEnter,
            onMouseLeave: handleMouseLeave,
            style: {
                background: 'white',
                borderRadius: '8px',
                boxShadow: '0 2px 8px rgba(0, 0, 0, 0.08)',
                overflow: 'hidden',
                transition: 'all 0.4s cubic-bezier(0.4, 0, 0.2, 1)',
                border: '1px solid #f0f0f0',
                position: 'relative',
                display: 'flex',
                flexDirection: 'column',
                height: '100%'
            }
        }, [
            // Pack Image
            React.createElement('div', {
                key: 'image-wrapper',
                style: {
                    position: 'relative',
                    width: '100%',
                    aspectRatio: '3 / 2',
                overflow: 'hidden',
                    background: `linear-gradient(135deg, rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.1), rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, 0.15))`
                }
            }, [
                fullImageUrl ? React.createElement('img', {
                    key: 'image',
                    ref: imageRef,
                    src: fullImageUrl,
                    alt: pack.name || '',
                    style: {
                        width: '100%',
                        height: '100%',
                        objectFit: 'cover',
                        transition: 'transform 0.5s ease'
                    },
                    onError: function(e) {
                        e.target.style.display = 'none';
                        if (e.target.nextSibling) {
                            e.target.nextSibling.style.display = 'flex';
            }
                    }
                }) : null,
            React.createElement('div', {
                    key: 'placeholder',
                style: {
                        width: '100%',
                        height: '100%',
                        display: fullImageUrl ? 'none' : 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        color: hex,
                        fontSize: '3rem'
                    }
                }, React.createElement('i', { className: 'fas fa-graduation-cap' })),
                
                // Badges Overlay
                React.createElement('div', {
                    key: 'badges',
                style: {
                    position: 'absolute',
                    top: '1rem',
                        left: '1rem',
                    right: '1rem',
                        display: 'flex',
                        justifyContent: 'space-between',
                        alignItems: 'flex-start',
                        zIndex: 2
                    }
                }, [
                    React.createElement('div', {
                        key: 'level-badge',
                        style: {
                            background: 'rgba(255, 255, 255, 0.95)',
                            backdropFilter: 'blur(10px)',
                            color: hex,
                    padding: '0.5rem 1rem',
                    borderRadius: '20px',
                            fontSize: '0.75rem',
                            fontWeight: '700',
                    textTransform: 'uppercase',
                            letterSpacing: '0.5px',
                            boxShadow: '0 2px 8px rgba(0, 0, 0, 0.15)',
                            border: '1px solid rgba(255, 255, 255, 0.8)'
                }
                    }, pack.level_name || ''),
                    pack.enable_live_session && React.createElement('div', {
                        key: 'live-badge',
                        style: {
                            background: 'linear-gradient(135deg, #22c55e 0%, #16a34a 100%)',
                            color: 'white',
                            padding: '0.5rem 0.9rem',
                            borderRadius: '20px',
                            fontSize: '0.75rem',
                            fontWeight: '700',
                            display: 'flex',
                            alignItems: 'center',
                            gap: '0.4rem',
                            boxShadow: '0 2px 8px rgba(34, 197, 94, 0.3)'
                        }
                    }, [
                        React.createElement('i', { key: 'icon', className: 'fas fa-video' }),
                        translations.live || 'Live'
                    ])
                ])
            ]),
            
            // Pack Header
            React.createElement('div', {
                key: 'header',
                style: {
                    padding: '1.75rem 1.75rem 1.25rem',
                    flexGrow: 1,
                    display: 'flex',
                    flexDirection: 'column'
                }
            }, [
            React.createElement('h3', {
                key: 'title',
                style: {
                        fontSize: '1.5rem',
                        fontWeight: '800',
                        color: '#111827',
                        margin: '0 0 0.75rem 0',
                        lineHeight: '1.3',
                        letterSpacing: '-0.01em'
                }
            }, pack.name || ''),
            
            pack.description && React.createElement('div', {
                key: 'description',
                    className: 'pack-description',
                style: {
                        color: '#6b7280',
                    fontSize: '0.95rem',
                        lineHeight: '1.7',
                        margin: '0 0 1.25rem 0',
                        display: '-webkit-box',
                        WebkitLineClamp: 3,
                        lineClamp: 3,
                        WebkitBoxOrient: 'vertical',
                        overflow: 'hidden'
                },
                dangerouslySetInnerHTML: { __html: formatRichText(pack.description) }
            }),
            
                // Stats
            React.createElement('div', {
                    key: 'stats',
                    style: {
                        display: 'grid',
                        gridTemplateColumns: 'repeat(3, 1fr)',
                        gap: '0.5rem',
                        margin: '1rem 0 1.25rem',
                        padding: '1rem',
                        background: '#f9fafb',
                        borderRadius: '8px'
                    }
                }, [
                    React.createElement('div', {
                        key: 'subjects',
                        style: {
                            textAlign: 'center',
                            padding: '0.5rem'
                        }
                    }, [
                        React.createElement('span', {
                            key: 'number',
                            style: {
                                fontSize: '1.25rem',
                                fontWeight: '800',
                                color: hex,
                                display: 'block',
                                lineHeight: '1.2'
                            }
                        }, subjectsCount),
                        React.createElement('span', {
                            key: 'label',
                            style: {
                                fontSize: '0.7rem',
                                color: '#6b7280',
                                marginTop: '0.3rem',
                                fontWeight: '500',
                                textTransform: 'uppercase',
                                letterSpacing: '0.3px',
                                display: 'block'
                            }
                        }, translations.subjects || 'Subjects')
                    ]),
                    React.createElement('div', {
                        key: 'chapters',
                        style: {
                            textAlign: 'center',
                            padding: '0.5rem'
                        }
                    }, [
                        React.createElement('span', {
                            key: 'number',
                            style: {
                                fontSize: '1.25rem',
                                fontWeight: '800',
                                color: hex,
                                display: 'block',
                                lineHeight: '1.2'
                        }
                        }, chaptersCount),
                        React.createElement('span', {
                            key: 'label',
                            style: {
                                fontSize: '0.7rem',
                                color: '#6b7280',
                                marginTop: '0.3rem',
                                fontWeight: '500',
                                textTransform: 'uppercase',
                                letterSpacing: '0.3px',
                                display: 'block'
                            }
                        }, translations.chapters || 'Chapters')
                    ]),
            React.createElement('div', {
                        key: 'lessons',
                        style: {
                            textAlign: 'center',
                            padding: '0.5rem'
                        }
                    }, [
                        React.createElement('span', {
                            key: 'number',
                            style: {
                                fontSize: '1.25rem',
                                fontWeight: '800',
                                color: hex,
                                display: 'block',
                                lineHeight: '1.2'
                            }
                        }, lessonsCount),
                        React.createElement('span', {
                            key: 'label',
                            style: {
                                fontSize: '0.7rem',
                                color: '#6b7280',
                                marginTop: '0.3rem',
                                fontWeight: '500',
                                textTransform: 'uppercase',
                                letterSpacing: '0.3px',
                                display: 'block'
                            }
                        }, translations.lessons || 'Lessons')
                    ])
                ]),
                
                // Subjects Preview
                subjects.length > 0 && React.createElement('div', {
                    key: 'subjects',
                    style: {
                        margin: '1rem 0'
                    }
                }, React.createElement('div', {
                style: {
                    display: 'flex',
                        flexWrap: 'wrap',
                        gap: '0.5rem'
                    }
                }, subjects.slice(0, 3).map((subject, idx) => 
                    React.createElement('span', {
                        key: idx,
                        style: {
                            background: 'white',
                            border: `2px solid ${subject.color_code || '#6b7280'}`,
                            padding: '0.4rem 0.8rem',
                            borderRadius: '20px',
                            fontSize: '0.8rem',
                            fontWeight: '500',
                            display: 'flex',
                    alignItems: 'center',
                            gap: '0.4rem',
                            color: subject.color_code || '#6b7280'
                        }
                    }, [
                        React.createElement('i', { key: 'icon', className: 'fas fa-book' }),
                        subject.name
                    ])
                ).concat(subjects.length > 3 ? [
                    React.createElement('span', {
                        key: 'more',
                        style: {
                            background: 'white',
                            border: '2px solid #6b7280',
                            padding: '0.4rem 0.8rem',
                            borderRadius: '20px',
                            fontSize: '0.8rem',
                            fontWeight: '500',
                            color: '#6b7280'
                        }
                    }, `+${subjects.length - 3} ${translations.more || 'more'}`)
                ] : [])))
            ]),
            
            // Pack Footer
                React.createElement('div', {
                key: 'footer',
                style: {
                    padding: '1.5rem 1.75rem',
                    borderTop: '1px solid #f3f4f6',
                    background: '#fafbfc',
                    marginTop: 'auto'
                }
            }, React.createElement('div', {
                    style: {
                        display: 'flex',
                    justifyContent: 'space-between',
                        alignItems: 'center',
                    marginBottom: '1.25rem',
                    flexDirection: isRtl ? 'row-reverse' : 'row'
                    }
                }, [
                React.createElement('div', {
                    key: 'price',
                    style: {
                        fontSize: '1.25rem',
                        fontWeight: '700',
                        color: hex,
                        letterSpacing: '-0.01em',
                        direction: 'ltr',
                        textAlign: 'left'
                    }
                }, `${parseFloat(pack.price || 0).toFixed(2)} DTN`),
            React.createElement('div', {
                    key: 'duration',
                style: {
                    color: '#6b7280',
                        fontSize: '0.9rem',
                        display: 'flex',
                        alignItems: 'center',
                        gap: '0.4rem',
                        fontWeight: '500'
                }
                }, [
                    React.createElement('i', { key: 'icon', className: 'fas fa-clock' }),
                    `${pack.duration_months || 0} ${(pack.duration_months || 0) > 1 ? translations.months : translations.month}`
                ])
            ]))
        ]);
    });

    // CurrentPacksList Component
    const CurrentPacksList = ({ packs, isRtl, translations, primaryColor }) => {
        const containerRef = useRef(null);
        const itemRefs = useRef([]);

        useEffect(() => {
            if (containerRef.current && itemRefs.current.length > 0) {
                // Smooth entry animations
                gsap.fromTo(itemRefs.current,
                    { x: isRtl ? 30 : -30, opacity: 0 },
                    {
                        x: 0,
                        opacity: 1,
                        duration: 0.5,
                        stagger: 0.1,
                        ease: 'power2.out'
                    }
                );
            }
        }, [packs, isRtl]);

        if (!packs || packs.length === 0) {
            return React.createElement('div', {
                className: 'empty-state',
                style: {
                    textAlign: 'center',
                    padding: '3rem 1rem',
                    color: '#6b7280'
                }
            }, [
                React.createElement('i', {
                    key: 'icon',
                    className: 'fas fa-box-open',
                    style: {
                        fontSize: '3rem',
                        marginBottom: '1rem',
                        opacity: 0.5
                    }
                }),
                React.createElement('h3', {
                    key: 'title',
                    style: {
                        marginBottom: '0.5rem',
                        color: '#374151'
                    }
                }, translations.no_active_packs_yet),
                React.createElement('p', {
                    key: 'text',
                    style: { marginBottom: '1.5rem' }
                }, translations.activate_first_pack_start)
            ]);
        }

        return React.createElement('div', {
            className: 'current-packs',
            style: {
                background: 'white',
                borderRadius: '16px',
                padding: '1.5rem',
                boxShadow: '0 4px 6px rgba(0, 0, 0, 0.05)',
                border: '1px solid #f1f5f9'
            }
        }, [
            React.createElement('h2', {
                key: 'title',
                className: 'section-title',
                style: {
                    fontSize: '1.5rem',
                    fontWeight: '600',
                    color: '#1f2937',
                    marginBottom: '1.5rem',
                    textAlign: 'center'
                }
            }, translations.your_active_packs),
            
            React.createElement('div', {
                key: 'list',
                ref: containerRef
            }, packs.map((pack, index) => {
                const itemRef = (el) => {
                    if (el) itemRefs.current[index] = el;
                };
                
                return React.createElement(CurrentPackItem, {
                    key: pack.id || index,
                    ref: itemRef,
                    pack: pack,
                    isRtl: isRtl,
                    translations: translations,
                    primaryColor: primaryColor
                });
            })),
            
            React.createElement('div', {
                key: 'action',
                style: { textAlign: 'center', marginTop: '1.5rem' }
            }, React.createElement('a', {
                href: 'courses.php',
                className: 'btn btn-primary',
                style: {
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '0.5rem',
                    padding: '0.75rem 1.5rem',
                    backgroundColor: primaryColor || '#667eea',
                    color: 'white',
                    textDecoration: 'none',
                    borderRadius: '8px',
                    fontWeight: '600'
                }
            }, [
                React.createElement('i', { key: 'icon', className: 'fas fa-book' }),
                translations.view_my_lessons
            ]))
        ]);
    };

    // CurrentPackItem Component
    const CurrentPackItem = React.forwardRef(({ pack, isRtl, translations, primaryColor }, ref) => {
        const statusRef = useRef(null);

        useEffect(() => {
            if (statusRef.current) {
                // Pulse animation for status badge
                gsap.fromTo(statusRef.current,
                    { scale: 0.8, opacity: 0 },
                    { scale: 1, opacity: 1, duration: 0.5, ease: 'back.out(1.7)' }
                );
            }
        }, []);

        const handleMouseEnter = () => {
            if (ref?.current) {
                // Convert hex to rgba for shadow
                const hex = primaryColor || '#667eea';
                const r = parseInt(hex.slice(1, 3), 16);
                const g = parseInt(hex.slice(3, 5), 16);
                const b = parseInt(hex.slice(5, 7), 16);
                
                gsap.to(ref.current, {
                    borderColor: hex,
                    boxShadow: `0 4px 8px rgba(${r}, ${g}, ${b}, 0.1)`,
                    duration: 0.3
                });
            }
        };

        const handleMouseLeave = () => {
            if (ref?.current) {
                gsap.to(ref.current, {
                    borderColor: '#f1f5f9',
                    boxShadow: 'none',
                    duration: 0.3
                });
            }
        };

        return React.createElement('div', {
            ref: ref,
            className: 'current-pack-item',
            onMouseEnter: handleMouseEnter,
            onMouseLeave: handleMouseLeave,
            style: {
                display: 'flex',
                justifyContent: 'space-between',
                alignItems: 'center',
                padding: '1rem',
                border: '1px solid #f1f5f9',
                borderRadius: '12px',
                marginBottom: '1rem',
                transition: 'all 0.3s ease',
                flexDirection: isRtl ? 'row-reverse' : 'row'
            }
        }, [
            React.createElement('div', {
                key: 'info',
                className: 'current-pack-info',
                style: { flex: 1 }
            }, [
                React.createElement('h4', {
                    key: 'name',
                    style: {
                        margin: '0 0 0.5rem 0',
                        color: '#1f2937',
                        fontSize: '1.1rem'
                    }
                }, pack.name || ''),
                React.createElement('p', {
                    key: 'meta',
                    style: {
                        margin: 0,
                        color: '#6b7280',
                        fontSize: '0.875rem'
                    }
                }, `${translations.activated_on} ${formatDate(pack.activated_at)} • ${pack.duration_months || 0} ${(pack.duration_months || 0) > 1 ? translations.months : translations.month} ${translations.duration}`)
            ]),
            React.createElement('div', {
                key: 'status',
                ref: statusRef,
                className: 'pack-status',
                style: {
                    display: 'inline-flex',
                    alignItems: 'center',
                    gap: '0.5rem',
                    padding: '0.5rem 1rem',
                    borderRadius: '20px',
                    fontSize: '0.8rem',
                    fontWeight: '600',
                    background: '#dcfce7',
                    color: '#166534'
                }
            }, [
                React.createElement('i', { key: 'icon', className: 'fas fa-check-circle' }),
                translations.active
            ])
        ]);
    });

    // Main App Component
    const ActivatePackApp = () => {
        const data = window.pageData || {};
        const translations = window.translations || {};

        return React.createElement('div', null, [
            React.createElement(ActivationForm, {
                key: 'form',
                errorMessage: data.error_message || '',
                successMessage: data.success_message || '',
                isRtl: data.is_rtl || false,
                translations: translations
            }),
            React.createElement(PackShowcase, {
                key: 'showcase',
                packs: data.available_packs || [],
                isRtl: data.is_rtl || false,
                translations: translations
            }),
            React.createElement(CurrentPacksList, {
                key: 'current',
                packs: data.current_packs || [],
                isRtl: data.is_rtl || false,
                translations: translations
            })
        ]);
    };

    // Render components
    const primaryColor = window.pageData?.primary_color || '#667eea';
    
    const formRoot = ReactDOM.createRoot(document.getElementById('react-activation-form'));
    formRoot.render(React.createElement(ActivationForm, {
        errorMessage: window.pageData?.error_message || '',
        successMessage: window.pageData?.success_message || '',
        isRtl: window.pageData?.is_rtl || false,
        translations: window.translations || {},
        primaryColor: primaryColor
    }));

    const showcaseRoot = ReactDOM.createRoot(document.getElementById('react-pack-showcase'));
    showcaseRoot.render(React.createElement(PackShowcase, {
        packs: window.pageData?.available_packs || [],
        isRtl: window.pageData?.is_rtl || false,
        translations: window.translations || {},
        primaryColor: primaryColor
    }));

    const currentRoot = ReactDOM.createRoot(document.getElementById('react-current-packs'));
    currentRoot.render(React.createElement(CurrentPacksList, {
        packs: window.pageData?.current_packs || [],
        isRtl: window.pageData?.is_rtl || false,
        translations: window.translations || {},
        primaryColor: primaryColor
    }));
</script>

<?php include 'includes/student_footer.php'; ?>
