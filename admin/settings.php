<?php
require_once '../config/config.php';
require_login('admin');

$page_title = 'Platform Settings';
$additional_css = [];

$error_message = '';
$success_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_general':
                $platform_name_en = sanitize_input($_POST['platform_name_en']);
                $platform_name_ar = sanitize_input($_POST['platform_name_ar']);
                $site_url = sanitize_input($_POST['site_url']);
                $admin_email = sanitize_input($_POST['admin_email']);
                $contact_phone = sanitize_input($_POST['contact_phone'] ?? '');
                $contact_email = sanitize_input($_POST['contact_email'] ?? '');
                
                if (empty($platform_name_en) || empty($site_url) || !filter_var($admin_email, FILTER_VALIDATE_EMAIL)) {
                    $error_message = 'Please fill in all required fields with valid data';
                } elseif (!empty($contact_email) && !filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
                    $error_message = 'Please enter a valid contact email address';
                } else {
                    try {
                        // Handle platform icon upload
                        $platform_icon_url = get_setting('platform_icon_url', ''); // Keep existing if no new upload
                        
                        if (isset($_FILES['platform_icon_file']) && $_FILES['platform_icon_file']['size'] > 0) {
                            $upload_dir = '../assets/images/';
                            
                            // Create directory if it doesn't exist
                            if (!is_dir($upload_dir)) {
                                mkdir($upload_dir, 0755, true);
                            }
                            
                            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/svg+xml', 'image/webp', 'image/x-icon', 'image/vnd.microsoft.icon'];
                            $file_type = $_FILES['platform_icon_file']['type'];
                            
                            if (!in_array($file_type, $allowed_types)) {
                                $error_message = 'Invalid file type. Please upload JPG, PNG, SVG, WebP, or ICO images only.';
                            } elseif ($_FILES['platform_icon_file']['size'] > 2 * 1024 * 1024) { // 2MB max for icons
                                $error_message = 'File too large. Maximum size is 2MB.';
                            } else {
                                $file_extension = strtolower(pathinfo($_FILES['platform_icon_file']['name'], PATHINFO_EXTENSION));
                                $new_filename = 'platform_icon_' . time() . '.' . $file_extension;
                                $upload_path = $upload_dir . $new_filename;
                                
                                if (move_uploaded_file($_FILES['platform_icon_file']['tmp_name'], $upload_path)) {
                                    // Delete old platform icon if exists
                                    $old_icon = get_setting('platform_icon_url', '');
                                    if ($old_icon && file_exists('../' . $old_icon) && strpos($old_icon, 'platform_icon_') !== false) {
                                        @unlink('../' . $old_icon);
                                    }
                                    
                                    $platform_icon_url = 'assets/images/' . $new_filename;
                                } else {
                                    $error_message = 'Failed to upload platform icon. Please check directory permissions.';
                                }
                            }
                        }
                        
                        if (empty($error_message)) {
                            update_or_insert_setting('platform_name_en', $platform_name_en);
                            update_or_insert_setting('platform_name_ar', $platform_name_ar);
                            // Keep old key for backward compatibility
                            update_or_insert_setting('platform_name', $platform_name_en);
                            update_or_insert_setting('site_url', $site_url);
                            update_or_insert_setting('admin_email', $admin_email);
                            update_or_insert_setting('contact_phone', $contact_phone);
                            update_or_insert_setting('contact_email', $contact_email);
                            update_or_insert_setting('platform_icon_url', $platform_icon_url);
                            
                            header('Location: settings.php?tab=general&message=updated');
                            exit;
                        }
                    } catch (Exception $e) {
                        $error_message = 'Failed to update settings';
                        error_log("Settings update error: " . $e->getMessage());
                    }
                }
                break;
                
            case 'update_appearance':
                $primary_color = sanitize_input($_POST['primary_color']);
                $secondary_color = sanitize_input($_POST['secondary_color']);
                $revision_sidebar_border_color = sanitize_input($_POST['revision_sidebar_border_color'] ?? $primary_color);
                
                try {
                    // Handle logo upload
                    $logo_url = get_setting('logo_url', ''); // Keep existing if no new upload
                    
                    if (isset($_FILES['logo_file']) && $_FILES['logo_file']['size'] > 0) {
                        $upload_dir = '../assets/images/';
                        
                        // Create directory if it doesn't exist
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/svg+xml', 'image/webp'];
                        $file_type = $_FILES['logo_file']['type'];
                        
                        if (!in_array($file_type, $allowed_types)) {
                            $error_message = 'Invalid file type. Please upload JPG, PNG, SVG, or WebP images only.';
                        } elseif ($_FILES['logo_file']['size'] > 5 * 1024 * 1024) { // 5MB max
                            $error_message = 'File too large. Maximum size is 5MB.';
                        } else {
                            $file_extension = strtolower(pathinfo($_FILES['logo_file']['name'], PATHINFO_EXTENSION));
                            $new_filename = 'logo_' . time() . '.' . $file_extension;
                            $upload_path = $upload_dir . $new_filename;
                            
                            if (move_uploaded_file($_FILES['logo_file']['tmp_name'], $upload_path)) {
                                // Delete old logo if exists
                                $old_logo = get_setting('logo_url', '');
                                if ($old_logo && file_exists('../' . $old_logo) && strpos($old_logo, 'logo_') !== false) {
                                    @unlink('../' . $old_logo);
                                }
                                
                                $logo_url = 'assets/images/' . $new_filename;
                            } else {
                                $error_message = 'Failed to upload logo. Please check directory permissions.';
                            }
                        }
                    }
                    
                    // Handle forum logo upload
                    $forum_logo_url = get_setting('forum_logo_url', ''); // Keep existing if no new upload
                    
                    if (isset($_FILES['forum_logo_file']) && $_FILES['forum_logo_file']['size'] > 0) {
                        $upload_dir = '../assets/images/';
                        
                        // Create directory if it doesn't exist
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/svg+xml', 'image/webp'];
                        $file_type = $_FILES['forum_logo_file']['type'];
                        
                        if (!in_array($file_type, $allowed_types)) {
                            $error_message = 'Invalid forum logo file type. Please upload JPG, PNG, SVG, or WebP images only.';
                        } elseif ($_FILES['forum_logo_file']['size'] > 5 * 1024 * 1024) { // 5MB max
                            $error_message = 'Forum logo file too large. Maximum size is 5MB.';
                        } else {
                            $file_extension = strtolower(pathinfo($_FILES['forum_logo_file']['name'], PATHINFO_EXTENSION));
                            $new_filename = 'forum_logo_' . time() . '.' . $file_extension;
                            $upload_path = $upload_dir . $new_filename;
                            
                            if (move_uploaded_file($_FILES['forum_logo_file']['tmp_name'], $upload_path)) {
                                // Delete old forum logo if exists
                                $old_forum_logo = get_setting('forum_logo_url', '');
                                if ($old_forum_logo && file_exists('../' . $old_forum_logo) && strpos($old_forum_logo, 'forum_logo_') !== false) {
                                    @unlink('../' . $old_forum_logo);
                                }
                                
                                $forum_logo_url = 'assets/images/' . $new_filename;
                            } else {
                                $error_message = 'Failed to upload forum logo. Please check directory permissions.';
                            }
                        }
                    }
                    
                    // Handle sidebar logo upload
                    $sidebar_logo_url = get_setting('sidebar_logo_url', ''); // Keep existing if no new upload
                    
                    if (isset($_FILES['sidebar_logo_file']) && $_FILES['sidebar_logo_file']['size'] > 0) {
                        $upload_dir = '../assets/images/';
                        
                        // Create directory if it doesn't exist
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/svg+xml', 'image/webp'];
                        $file_type = $_FILES['sidebar_logo_file']['type'];
                        
                        if (!in_array($file_type, $allowed_types)) {
                            $error_message = 'Invalid sidebar logo file type. Please upload JPG, PNG, SVG, or WebP images only.';
                        } elseif ($_FILES['sidebar_logo_file']['size'] > 5 * 1024 * 1024) { // 5MB max
                            $error_message = 'Sidebar logo file too large. Maximum size is 5MB.';
                        } else {
                            $file_extension = strtolower(pathinfo($_FILES['sidebar_logo_file']['name'], PATHINFO_EXTENSION));
                            $new_filename = 'sidebar_logo_' . time() . '.' . $file_extension;
                            $upload_path = $upload_dir . $new_filename;
                            
                            if (move_uploaded_file($_FILES['sidebar_logo_file']['tmp_name'], $upload_path)) {
                                // Delete old sidebar logo if exists
                                $old_sidebar_logo = get_setting('sidebar_logo_url', '');
                                if ($old_sidebar_logo && file_exists('../' . $old_sidebar_logo) && strpos($old_sidebar_logo, 'sidebar_logo_') !== false) {
                                    @unlink('../' . $old_sidebar_logo);
                                }
                                
                                $sidebar_logo_url = 'assets/images/' . $new_filename;
                            } else {
                                $error_message = 'Failed to upload sidebar logo. Please check directory permissions.';
                            }
                        }
                    }
                    
                    if (empty($error_message)) {
                        update_or_insert_setting('logo_url', $logo_url);
                        update_or_insert_setting('forum_logo_url', $forum_logo_url);
                        update_or_insert_setting('sidebar_logo_url', $sidebar_logo_url);
                        update_or_insert_setting('primary_color', $primary_color);
                        update_or_insert_setting('secondary_color', $secondary_color);
                        update_or_insert_setting('revision_sidebar_border_color', $revision_sidebar_border_color);
                        
                        header('Location: settings.php?tab=appearance&message=updated');
                        exit;
                    }
                } catch (Exception $e) {
                    $error_message = 'Failed to update appearance settings: ' . $e->getMessage();
                    error_log("Appearance settings error: " . $e->getMessage());
                }
                break;
                
            case 'update_homepage':
                try {
                    // English versions
                    update_or_insert_setting('hero_title_en', sanitize_input($_POST['hero_title_en']));
                    update_or_insert_setting('hero_subtitle_en', sanitize_input($_POST['hero_subtitle_en']));
                    update_or_insert_setting('hero_cta_text_en', sanitize_input($_POST['hero_cta_text_en']));
                    update_or_insert_setting('value_proposition_en', sanitize_input($_POST['value_proposition_en']));
                    update_or_insert_setting('footer_text_en', sanitize_input($_POST['footer_text_en']));
                    
                    // Arabic versions
                    update_or_insert_setting('hero_title_ar', sanitize_input($_POST['hero_title_ar']));
                    update_or_insert_setting('hero_subtitle_ar', sanitize_input($_POST['hero_subtitle_ar']));
                    update_or_insert_setting('hero_cta_text_ar', sanitize_input($_POST['hero_cta_text_ar']));
                    update_or_insert_setting('value_proposition_ar', sanitize_input($_POST['value_proposition_ar']));
                    update_or_insert_setting('footer_text_ar', sanitize_input($_POST['footer_text_ar']));
                    
                    // Keep old keys for backward compatibility
                    update_or_insert_setting('hero_title', sanitize_input($_POST['hero_title_en']));
                    update_or_insert_setting('hero_subtitle', sanitize_input($_POST['hero_subtitle_en']));
                    update_or_insert_setting('hero_cta_text', sanitize_input($_POST['hero_cta_text_en']));
                    update_or_insert_setting('value_proposition', sanitize_input($_POST['value_proposition_en']));
                    update_or_insert_setting('footer_text', sanitize_input($_POST['footer_text_en']));
                    
                    // Non-language specific
                    update_or_insert_setting('hero_cta_link', sanitize_input($_POST['hero_cta_link']));
                    update_or_insert_setting('stats_display', isset($_POST['stats_display']) ? '1' : '0');
                    
                    // Handle hero background upload
                    if (isset($_FILES['hero_background']) && $_FILES['hero_background']['size'] > 0) {
                        $upload_dir = '../assets/images/hero/';
                        
                        // Create directory if it doesn't exist
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/svg+xml', 'image/webp'];
                        $file_type = $_FILES['hero_background']['type'];
                        
                        if (!in_array($file_type, $allowed_types)) {
                            $error_message = 'Invalid file type. Please upload JPG, PNG, SVG, or WebP images only.';
                        } elseif ($_FILES['hero_background']['size'] > 10 * 1024 * 1024) { // 10MB max for hero images
                            $error_message = 'File too large. Maximum size is 10MB.';
                        } else {
                            $file_extension = strtolower(pathinfo($_FILES['hero_background']['name'], PATHINFO_EXTENSION));
                            $new_filename = 'hero_bg_' . time() . '.' . $file_extension;
                            $upload_path = $upload_dir . $new_filename;
                            
                            if (move_uploaded_file($_FILES['hero_background']['tmp_name'], $upload_path)) {
                                // Delete old hero background if exists
                                $old_hero = get_setting('hero_background_image', '');
                                if ($old_hero && file_exists('../' . $old_hero) && strpos($old_hero, 'hero_bg_') !== false) {
                                    @unlink('../' . $old_hero);
                                }
                                
                                $hero_bg_path = 'assets/images/hero/' . $new_filename;
                                update_or_insert_setting('hero_background_image', $hero_bg_path);
                            } else {
                                $error_message = 'Failed to upload hero background. Please check directory permissions.';
                            }
                        }
                    }
                    
                    // Handle hero phone image upload
                    if (isset($_FILES['hero_phone_image']) && $_FILES['hero_phone_image']['size'] > 0) {
                        $upload_dir = '../assets/images/hero/';
                        
                        // Create directory if it doesn't exist
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/svg+xml', 'image/webp'];
                        $file_type = $_FILES['hero_phone_image']['type'];
                        
                        if (!in_array($file_type, $allowed_types)) {
                            $error_message = 'Invalid file type for phone image. Please upload JPG, PNG, SVG, or WebP images only.';
                        } elseif ($_FILES['hero_phone_image']['size'] > 10 * 1024 * 1024) { // 10MB max for hero images
                            $error_message = 'Phone image file too large. Maximum size is 10MB.';
                        } else {
                            $file_extension = strtolower(pathinfo($_FILES['hero_phone_image']['name'], PATHINFO_EXTENSION));
                            $new_filename = 'hero_phone_' . time() . '.' . $file_extension;
                            $upload_path = $upload_dir . $new_filename;
                            
                            if (move_uploaded_file($_FILES['hero_phone_image']['tmp_name'], $upload_path)) {
                                // Delete old phone image if exists
                                $old_phone = get_setting('hero_phone_image', '');
                                if ($old_phone && file_exists('../' . $old_phone) && strpos($old_phone, 'hero_phone_') !== false) {
                                    @unlink('../' . $old_phone);
                                }
                                
                                $hero_phone_path = 'assets/images/hero/' . $new_filename;
                                update_or_insert_setting('hero_phone_image', $hero_phone_path);
                            } else {
                                $error_message = 'Failed to upload phone image. Please check directory permissions.';
                            }
                        }
                    }
                    
                    if (empty($error_message)) {
                        header('Location: settings.php?tab=homepage&message=updated');
                        exit;
                    }
                } catch (Exception $e) {
                    $error_message = 'Failed to update homepage settings';
                    error_log("Homepage settings error: " . $e->getMessage());
                }
                break;
                
            case 'update_features':
                try {
                    $upload_dir = '../assets/images/features/';
                    
                    // Create directory if it doesn't exist
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }
                    
                    // Process English features
                    $features_en = [];
                    if (isset($_POST['features_en']) && is_array($_POST['features_en'])) {
                        foreach ($_POST['features_en'] as $index => $feature) {
                            if (!empty($feature['title'])) {
                                $icon_path = $feature['icon_existing'] ?? '';
                                
                                // Handle new icon upload
                                if (isset($_FILES['feature_icon_en_' . $index]) && $_FILES['feature_icon_en_' . $index]['size'] > 0) {
                                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/svg+xml', 'image/webp'];
                                    $file_type = $_FILES['feature_icon_en_' . $index]['type'];
                                    
                                    if (!in_array($file_type, $allowed_types)) {
                                        $error_message = 'Invalid file type for feature icon. Please upload JPG, PNG, SVG, or WebP images only.';
                                        break;
                                    } elseif ($_FILES['feature_icon_en_' . $index]['size'] > 2 * 1024 * 1024) { // 2MB max
                                        $error_message = 'Feature icon file too large. Maximum size is 2MB.';
                                        break;
                                    } else {
                                        $file_extension = strtolower(pathinfo($_FILES['feature_icon_en_' . $index]['name'], PATHINFO_EXTENSION));
                                        $new_filename = 'feature_icon_en_' . $index . '_' . time() . '.' . $file_extension;
                                        $upload_path = $upload_dir . $new_filename;
                                        
                                        if (move_uploaded_file($_FILES['feature_icon_en_' . $index]['tmp_name'], $upload_path)) {
                                            // Delete old icon if exists
                                            if (!empty($icon_path) && file_exists('../' . $icon_path) && strpos($icon_path, 'feature_icon_') !== false) {
                                                @unlink('../' . $icon_path);
                                            }
                                            $icon_path = 'assets/images/features/' . $new_filename;
                                        } else {
                                            $error_message = 'Failed to upload feature icon. Please check directory permissions.';
                                            break;
                                        }
                                    }
                                }
                                
                                $features_en[] = [
                                    'icon' => $icon_path,
                                    'title' => sanitize_input($feature['title']),
                                    'description' => sanitize_input($feature['description'])
                                ];
                            }
                        }
                    }
                    
                    // Process Arabic features
                    $features_ar = [];
                    if (isset($_POST['features_ar']) && is_array($_POST['features_ar'])) {
                        foreach ($_POST['features_ar'] as $index => $feature) {
                            if (!empty($feature['title'])) {
                                $icon_path = $feature['icon_existing'] ?? '';
                                
                                // Handle new icon upload
                                if (isset($_FILES['feature_icon_ar_' . $index]) && $_FILES['feature_icon_ar_' . $index]['size'] > 0) {
                                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/svg+xml', 'image/webp'];
                                    $file_type = $_FILES['feature_icon_ar_' . $index]['type'];
                                    
                                    if (!in_array($file_type, $allowed_types)) {
                                        $error_message = 'Invalid file type for feature icon. Please upload JPG, PNG, SVG, or WebP images only.';
                                        break;
                                    } elseif ($_FILES['feature_icon_ar_' . $index]['size'] > 2 * 1024 * 1024) { // 2MB max
                                        $error_message = 'Feature icon file too large. Maximum size is 2MB.';
                                        break;
                                    } else {
                                        $file_extension = strtolower(pathinfo($_FILES['feature_icon_ar_' . $index]['name'], PATHINFO_EXTENSION));
                                        $new_filename = 'feature_icon_ar_' . $index . '_' . time() . '.' . $file_extension;
                                        $upload_path = $upload_dir . $new_filename;
                                        
                                        if (move_uploaded_file($_FILES['feature_icon_ar_' . $index]['tmp_name'], $upload_path)) {
                                            // Delete old icon if exists
                                            if (!empty($icon_path) && file_exists('../' . $icon_path) && strpos($icon_path, 'feature_icon_') !== false) {
                                                @unlink('../' . $icon_path);
                                            }
                                            $icon_path = 'assets/images/features/' . $new_filename;
                                        } else {
                                            $error_message = 'Failed to upload feature icon. Please check directory permissions.';
                                            break;
                                        }
                                    }
                                }
                                
                                $features_ar[] = [
                                    'icon' => $icon_path,
                                    'title' => sanitize_input($feature['title']),
                                    'description' => sanitize_input($feature['description'])
                                ];
                            }
                        }
                    }
                    
                    if (empty($error_message)) {
                        update_features($features_en, 'en');
                        update_features($features_ar, 'ar');
                        
                        header('Location: settings.php?tab=homepage&message=updated');
                        exit;
                    }
                } catch (Exception $e) {
                    $error_message = 'Failed to update features';
                    error_log("Features update error: " . $e->getMessage());
                }
                break;
                
            case 'update_testimonials':
                try {
                    // Process English testimonials
                    $testimonials_en = [];
                    if (isset($_POST['testimonials_en']) && is_array($_POST['testimonials_en'])) {
                        foreach ($_POST['testimonials_en'] as $index => $testimonial) {
                            if (!empty($testimonial['name'])) {
                                $avatar_path = $testimonial['avatar_existing'] ?? '';
                                
                                // Handle new avatar upload
                                if (isset($_FILES['testimonial_avatar_en_' . $index]) && $_FILES['testimonial_avatar_en_' . $index]['size'] > 0) {
                                    $upload_result = upload_testimonial_avatar($_FILES['testimonial_avatar_en_' . $index]);
                                    if ($upload_result['success']) {
                                        $avatar_path = $upload_result['path'];
                                    }
                                }
                                
                                $testimonials_en[] = [
                                    'name' => sanitize_input($testimonial['name']),
                                    'role' => sanitize_input($testimonial['role']),
                                    'text' => sanitize_input($testimonial['text']),
                                    'avatar' => $avatar_path
                                ];
                            }
                        }
                    }
                    
                    // Process Arabic testimonials
                    $testimonials_ar = [];
                    if (isset($_POST['testimonials_ar']) && is_array($_POST['testimonials_ar'])) {
                        foreach ($_POST['testimonials_ar'] as $index => $testimonial) {
                            if (!empty($testimonial['name'])) {
                                // Use same avatar as English version (by index)
                                $avatar_path = $testimonial['avatar_existing'] ?? '';
                                if (empty($avatar_path) && isset($testimonials_en[$index]['avatar'])) {
                                    $avatar_path = $testimonials_en[$index]['avatar'];
                                }
                                
                                $testimonials_ar[] = [
                                    'name' => sanitize_input($testimonial['name']),
                                    'role' => sanitize_input($testimonial['role']),
                                    'text' => sanitize_input($testimonial['text']),
                                    'avatar' => $avatar_path
                                ];
                            }
                        }
                    }
                    
                    update_testimonials($testimonials_en, 'en');
                    update_testimonials($testimonials_ar, 'ar');
                    
                    header('Location: settings.php?tab=homepage&message=updated');
                    exit;
                } catch (Exception $e) {
                    $error_message = 'Failed to update testimonials';
                    error_log("Testimonials update error: " . $e->getMessage());
                }
                break;
                
            case 'update_plugins':
                try {
                    $search_engine_verification = sanitize_input($_POST['search_engine_verification'] ?? '');
                    $meta_pixel_id = sanitize_input($_POST['meta_pixel_id'] ?? '');
                    
                    update_or_insert_setting('search_engine_verification', $search_engine_verification);
                    update_or_insert_setting('meta_pixel_id', $meta_pixel_id);
                    
                    header('Location: settings.php?tab=plugins&message=updated');
                    exit;
                } catch (Exception $e) {
                    $error_message = 'Failed to update plugin settings';
                    error_log("Plugins update error: " . $e->getMessage());
                }
                break;
        }
    }
}

// Get current settings
$platform_name_en = get_setting('platform_name_en', get_setting('platform_name', 'Educational Platform'));
$platform_name_ar = get_setting('platform_name_ar', 'منصة تاكي التعليمية');
$site_url = get_setting('site_url', SITE_URL);
$admin_email = get_setting('admin_email', 'admin@example.com');
$contact_phone = get_setting('contact_phone', '+1 (234) 567-890');
$contact_email = get_setting('contact_email', 'info@example.com');
$platform_icon_url = get_setting('platform_icon_url', '');
$logo_url = get_setting('logo_url', 'assets/images/logo.png');
$primary_color = get_setting('primary_color', '#3498db');
$secondary_color = get_setting('secondary_color', '#2c3e50');
$revision_sidebar_border_color = get_setting('revision_sidebar_border_color', $primary_color);
$revision_sidebar_border_color = get_setting('revision_sidebar_border_color', $primary_color);

// Homepage settings - English
$hero_title_en = get_setting('hero_title_en', get_setting('hero_title', 'Transform Your Future with Excellence'));
$hero_subtitle_en = get_setting('hero_subtitle_en', get_setting('hero_subtitle', 'Join a dynamic learning platform designed for ambitious students.'));
$hero_cta_text_en = get_setting('hero_cta_text_en', get_setting('hero_cta_text', 'Get Started Today'));
$value_proposition_en = get_setting('value_proposition_en', get_setting('value_proposition', 'Empowering students to achieve academic excellence'));
$footer_text_en = get_setting('footer_text_en', get_setting('footer_text', 'Dedicated to providing exceptional educational experiences.'));

// Homepage settings - Arabic
$hero_title_ar = get_setting('hero_title_ar', 'حول مستقبلك إلى التميز');
$hero_subtitle_ar = get_setting('hero_subtitle_ar', 'انضم إلى منصة تعليمية ديناميكية مصممة للطلاب الطموحين في المدارس الثانوية والجامعات.');
$hero_cta_text_ar = get_setting('hero_cta_text_ar', 'سجل الآن');
$value_proposition_ar = get_setting('value_proposition_ar', 'تمكين الطلاب لتحقيق التميز الأكاديمي');
$footer_text_ar = get_setting('footer_text_ar', 'ملتزمون بتوفير تجارب تعليمية استثنائية.');

// Non-language specific
$hero_cta_link = get_setting('hero_cta_link', 'register.php');
$hero_background = get_setting('hero_background_image', '');
$hero_phone_image = get_setting('hero_phone_image', '');
$stats_display = get_setting('stats_display', '1');

// Get features and testimonials for both languages
$features_en = get_features('en');
$features_ar = get_features('ar');
$testimonials_en = get_testimonials('en');
$testimonials_ar = get_testimonials('ar');

// Get plugin settings
$search_engine_verification = get_setting('search_engine_verification', '');
$meta_pixel_id = get_setting('meta_pixel_id', '');

// Active tab
$active_tab = $_GET['tab'] ?? 'general';

// Handle messages
if (isset($_GET['message']) && $_GET['message'] === 'updated') {
    $success_message = 'Settings updated successfully!';
}

include 'includes/admin-header.php';
?>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-6">
    <div>
        <h1 class="text-3xl font-bold text-gray-900 mb-2">Platform Settings</h1>
        <p class="text-muted">Configure and customize your educational platform</p>
    </div>
    <div class="d-flex gap-3">
        <span class="badge badge-success badge-lg">✓ All Systems Operational</span>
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

<!-- Tabs -->
<div class="card mb-6">
    <div class="card-header settings-tabs-header">
        <div class="d-flex settings-tabs-container">
            <button class="btn settings-tab-btn <?php echo $active_tab === 'general' ? 'btn-primary' : 'btn-ghost'; ?>" onclick="showTab('general')" id="tab-general">
                <?php echo icon('cog-6-tooth', 'sm'); ?> <span class="tab-text">General</span>
            </button>
            <button class="btn settings-tab-btn <?php echo $active_tab === 'appearance' ? 'btn-primary' : 'btn-ghost'; ?>" onclick="showTab('appearance')" id="tab-appearance">
                <?php echo icon('swatch', 'sm'); ?> <span class="tab-text">Appearance</span>
            </button>
            <button class="btn settings-tab-btn <?php echo $active_tab === 'homepage' ? 'btn-primary' : 'btn-ghost'; ?>" onclick="showTab('homepage')" id="tab-homepage">
                <?php echo icon('home', 'sm'); ?> <span class="tab-text">Homepage</span>
            </button>
            <button class="btn settings-tab-btn btn-ghost" onclick="showTab('features')" id="tab-features">
                <?php echo icon('sparkles', 'sm'); ?> <span class="tab-text">Features</span>
            </button>
            <button class="btn settings-tab-btn <?php echo $active_tab === 'plugins' ? 'btn-primary' : 'btn-ghost'; ?>" onclick="showTab('plugins')" id="tab-plugins">
                <?php echo icon('puzzle-piece', 'sm'); ?> <span class="tab-text">Plugins</span>
            </button>
            <button class="btn settings-tab-btn btn-ghost" onclick="showTab('advanced')" id="tab-advanced">
                <?php echo icon('cog-6-tooth', 'sm'); ?> <span class="tab-text">Advanced</span>
            </button>
            <button class="btn settings-tab-btn <?php echo $active_tab === 'pwa' ? 'btn-primary' : 'btn-ghost'; ?>" onclick="showTab('pwa')" id="tab-pwa">
                <?php echo icon('device-phone-mobile', 'sm'); ?> <span class="tab-text">PWA</span>
            </button>
        </div>
    </div>
</div>

<!-- General Settings -->
<div id="general-settings" class="settings-section" style="<?php echo $active_tab === 'general' ? '' : 'display: none;'; ?>">
    <div class="card slide-in-up">
        <div class="card-header">
            <h3 class="card-title">General Settings</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data" onsubmit="showLoading(event.submitter)">
                <input type="hidden" name="action" value="update_general">
                
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="platform_name_en" class="form-label required">Platform Name (English)</label>
                            <input type="text" id="platform_name_en" name="platform_name_en" class="form-control" value="<?php echo htmlspecialchars($platform_name_en); ?>" required>
                            <small class="form-hint">Platform name in English</small>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="platform_name_ar" class="form-label required">Platform Name (العربية)</label>
                            <input type="text" id="platform_name_ar" name="platform_name_ar" class="form-control" value="<?php echo htmlspecialchars($platform_name_ar); ?>" required dir="rtl">
                            <small class="form-hint">اسم المنصة بالعربية</small>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="platform_icon_file" class="form-label">Platform Icon (Favicon)</label>
                    <input type="file" id="platform_icon_file" name="platform_icon_file" class="form-control" accept="image/jpeg,image/jpg,image/png,image/svg+xml,image/webp,image/x-icon,image/vnd.microsoft.icon">
                    <small class="form-hint">Upload a platform icon/favicon (JPG, PNG, SVG, WebP, or ICO - Max 2MB). Recommended size: 32x32px or 64x64px. This icon will be used across all platforms (browser tabs, bookmarks, etc.)</small>
                </div>
                
                <?php 
                if ($platform_icon_url): ?>
                <div class="mb-6" style="text-align: center;">
                    <label class="form-label">Current Platform Icon</label>
                    <div style="padding: 2rem; background: var(--gray-50); border-radius: var(--radius-lg); display: inline-block;">
                        <img src="<?php echo htmlspecialchars(SITE_URL . '/' . $platform_icon_url); ?>" alt="Platform Icon" style="max-width: 64px; max-height: 64px; object-fit: contain;">
                    </div>
                    <div class="text-sm text-muted mt-2">
                        <?php echo htmlspecialchars($platform_icon_url); ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-info mb-4">
                    <?php echo icon('information-circle', 'sm'); ?> <strong>No platform icon uploaded yet.</strong> Upload an icon to display it in browser tabs and bookmarks across all platforms.
                </div>
                <?php endif; ?>
                
                <div class="form-group">
                    <label for="site_url" class="form-label required">Site URL</label>
                    <input type="url" id="site_url" name="site_url" class="form-control" value="<?php echo htmlspecialchars($site_url); ?>" required>
                    <small class="form-hint">The base URL of your platform</small>
                </div>
                
                <div class="form-group">
                    <label for="admin_email" class="form-label required">Admin Email</label>
                    <input type="email" id="admin_email" name="admin_email" class="form-control" value="<?php echo htmlspecialchars($admin_email); ?>" required>
                    <small class="form-hint">Email for system notifications and admin communications</small>
                </div>
                
                <div class="form-group">
                    <label for="contact_phone" class="form-label">Contact Phone</label>
                    <input type="text" id="contact_phone" name="contact_phone" class="form-control" value="<?php echo htmlspecialchars($contact_phone); ?>" placeholder="+1 (234) 567-890">
                    <small class="form-hint">Phone number displayed in the header (will be clickable on mobile devices)</small>
                </div>
                
                <div class="form-group">
                    <label for="contact_email" class="form-label">Contact Email</label>
                    <input type="email" id="contact_email" name="contact_email" class="form-control" value="<?php echo htmlspecialchars($contact_email); ?>" placeholder="info@example.com">
                    <small class="form-hint">Public contact email displayed in the header</small>
                </div>
                
                <div class="text-center">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <?php echo icon('check', 'md'); ?> Save General Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Appearance Settings -->
<div id="appearance-settings" class="settings-section" style="<?php echo $active_tab === 'appearance' ? '' : 'display: none;'; ?>">
    <div class="card slide-in-up">
        <div class="card-header">
            <h3 class="card-title">Appearance Settings</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data" onsubmit="showLoading(event.submitter)">
                <input type="hidden" name="action" value="update_appearance">
                
                <div class="form-group">
                    <label for="logo_file" class="form-label">Upload Logo</label>
                    <input type="file" id="logo_file" name="logo_file" class="form-control" accept="image/jpeg,image/jpg,image/png,image/svg+xml,image/webp">
                    <small class="form-hint">Upload a new logo (JPG, PNG, SVG, or WebP - Max 5MB). Recommended size: 200x80px</small>
                </div>
                
                <?php 
                $current_logo_url = get_logo_url();
                if ($current_logo_url): ?>
                <div class="mb-6" style="text-align: center;">
                    <label class="form-label">Current Logo</label>
                    <div style="padding: 2rem; background: var(--gray-50); border-radius: var(--radius-lg); display: inline-block;">
                        <img src="<?php echo htmlspecialchars($current_logo_url); ?>" alt="Logo" style="max-width: 200px; max-height: 100px; object-fit: contain;">
                    </div>
                    <div class="text-sm text-muted mt-2">
                        <?php echo htmlspecialchars($logo_url); ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-info mb-4">
                    <?php echo icon('information-circle', 'sm'); ?> <strong>No logo uploaded yet.</strong> Upload a logo to display it in the header.
                </div>
                <?php endif; ?>
                
                <div class="form-group mt-6">
                    <label for="forum_logo_file" class="form-label">Upload Forum Logo (Alternative)</label>
                    <input type="file" id="forum_logo_file" name="forum_logo_file" class="form-control" accept="image/jpeg,image/jpg,image/png,image/svg+xml,image/webp">
                    <small class="form-hint">Upload an alternative logo specifically for the forum (JPG, PNG, SVG, or WebP - Max 5MB). If not set, the main logo will be used.</small>
                </div>
                
                <?php 
                $current_forum_logo_url = get_setting('forum_logo_url', '');
                if ($current_forum_logo_url): ?>
                <div class="mb-6" style="text-align: center;">
                    <label class="form-label">Current Forum Logo</label>
                    <div style="padding: 2rem; background: var(--gray-50); border-radius: var(--radius-lg); display: inline-block;">
                        <img src="<?php echo htmlspecialchars(get_logo_url($current_forum_logo_url)); ?>" alt="Forum Logo" style="max-width: 200px; max-height: 100px; object-fit: contain;">
                    </div>
                    <div class="text-sm text-muted mt-2">
                        <?php echo htmlspecialchars($current_forum_logo_url); ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-info mb-4">
                    <?php echo icon('information-circle', 'sm'); ?> <strong>No forum logo uploaded yet.</strong> If you upload a forum logo, it will be used in the forum header instead of the main logo.
                </div>
                <?php endif; ?>
                
                <div class="form-group mt-6">
                    <label for="sidebar_logo_file" class="form-label">Upload Sidebar Logo</label>
                    <input type="file" id="sidebar_logo_file" name="sidebar_logo_file" class="form-control" accept="image/jpeg,image/jpg,image/png,image/svg+xml,image/webp">
                    <small class="form-hint">Upload a logo specifically for the sidebar in admin and student panels (JPG, PNG, SVG, or WebP - Max 5MB). If not set, the main logo will be used.</small>
                </div>
                
                <?php 
                $current_sidebar_logo_url = get_setting('sidebar_logo_url', '');
                if ($current_sidebar_logo_url): ?>
                <div class="mb-6" style="text-align: center;">
                    <label class="form-label">Current Sidebar Logo</label>
                    <div style="padding: 2rem; background: var(--gray-50); border-radius: var(--radius-lg); display: inline-block;">
                        <img src="<?php echo htmlspecialchars(get_logo_url($current_sidebar_logo_url)); ?>" alt="Sidebar Logo" style="max-width: 200px; max-height: 100px; object-fit: contain;">
                    </div>
                    <div class="text-sm text-muted mt-2">
                        <?php echo htmlspecialchars($current_sidebar_logo_url); ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-info mb-4">
                    <?php echo icon('information-circle', 'sm'); ?> <strong>No sidebar logo uploaded yet.</strong> If you upload a sidebar logo, it will be used in the admin and student panel sidebars instead of the main logo.
                </div>
                <?php endif; ?>
                
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="primary_color" class="form-label">Primary Color</label>
                            <input type="color" id="primary_color" name="primary_color" class="form-control" value="<?php echo htmlspecialchars($primary_color); ?>" style="height: 60px;">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="secondary_color" class="form-label">Secondary Color</label>
                            <input type="color" id="secondary_color" name="secondary_color" class="form-control" value="<?php echo htmlspecialchars($secondary_color); ?>" style="height: 60px;">
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="revision_sidebar_border_color" class="form-label">Revision Sidebar Border Color</label>
                            <input type="color" id="revision_sidebar_border_color" name="revision_sidebar_border_color" class="form-control" value="<?php echo htmlspecialchars($revision_sidebar_border_color); ?>" style="height: 60px;">
                            <small class="form-hint">Color for the revision templates sidebar border</small>
                        </div>
                    </div>
                </div>
                
                <div class="alert alert-info">
                    <?php echo icon('information-circle', 'sm'); ?> <strong>Note:</strong> Color changes will apply to the student and teacher interfaces. Admin panel uses a fixed modern design.
                </div>
                
                <div class="text-center">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <?php echo icon('check', 'md'); ?> Save Appearance Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Homepage Content Settings -->
<div id="homepage-settings" class="settings-section" style="<?php echo $active_tab === 'homepage' ? '' : 'display: none;'; ?>">
    <div class="card slide-in-up mb-6">
        <div class="card-header">
            <h3 class="card-title">Hero Section</h3>
        </div>
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data" onsubmit="showLoading(event.submitter)">
                <input type="hidden" name="action" value="update_homepage">
                
                <div class="form-group">
                    <label class="form-label required">Hero Title</label>
                    <div class="row">
                        <div class="col-6">
                            <input type="text" id="hero_title_en" name="hero_title_en" class="form-control" value="<?php echo htmlspecialchars($hero_title_en); ?>" required placeholder="English">
                            <small class="form-hint">Hero title in English</small>
                        </div>
                        <div class="col-6">
                            <input type="text" id="hero_title_ar" name="hero_title_ar" class="form-control" value="<?php echo htmlspecialchars($hero_title_ar); ?>" required placeholder="العربية" dir="rtl">
                            <small class="form-hint">عنوان البطل بالعربية</small>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Hero Subtitle</label>
                    <div class="row">
                        <div class="col-6">
                            <textarea id="hero_subtitle_en" name="hero_subtitle_en" class="form-control" rows="3" placeholder="English"><?php echo htmlspecialchars($hero_subtitle_en); ?></textarea>
                            <small class="form-hint">Hero subtitle in English</small>
                        </div>
                        <div class="col-6">
                            <textarea id="hero_subtitle_ar" name="hero_subtitle_ar" class="form-control" rows="3" placeholder="العربية" dir="rtl"><?php echo htmlspecialchars($hero_subtitle_ar); ?></textarea>
                            <small class="form-hint">العنوان الفرعي بالعربية</small>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Value Proposition</label>
                    <div class="row">
                        <div class="col-6">
                            <input type="text" id="value_proposition_en" name="value_proposition_en" class="form-control" value="<?php echo htmlspecialchars($value_proposition_en); ?>" placeholder="English">
                            <small class="form-hint">Value proposition in English</small>
                        </div>
                        <div class="col-6">
                            <input type="text" id="value_proposition_ar" name="value_proposition_ar" class="form-control" value="<?php echo htmlspecialchars($value_proposition_ar); ?>" placeholder="العربية" dir="rtl">
                            <small class="form-hint">القيمة المضافة بالعربية</small>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">CTA Button Text</label>
                    <div class="row">
                        <div class="col-6">
                            <input type="text" id="hero_cta_text_en" name="hero_cta_text_en" class="form-control" value="<?php echo htmlspecialchars($hero_cta_text_en); ?>" placeholder="English">
                            <small class="form-hint">CTA button text in English</small>
                        </div>
                        <div class="col-6">
                            <input type="text" id="hero_cta_text_ar" name="hero_cta_text_ar" class="form-control" value="<?php echo htmlspecialchars($hero_cta_text_ar); ?>" placeholder="العربية" dir="rtl">
                            <small class="form-hint">نص زر CTA بالعربية</small>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="hero_cta_link" class="form-label">CTA Button Link</label>
                    <input type="text" id="hero_cta_link" name="hero_cta_link" class="form-control" value="<?php echo htmlspecialchars($hero_cta_link); ?>">
                    <small class="form-hint">Link URL (same for all languages)</small>
                </div>
                
                <div class="form-group">
                    <label for="hero_background" class="form-label">Hero Background Image (PC/Desktop)</label>
                    <input type="file" id="hero_background" name="hero_background" class="form-control" accept="image/jpeg,image/jpg,image/png,image/svg+xml,image/webp">
                    <small class="form-hint">Upload a background image for desktop/PC screens (JPG, PNG, SVG, or WebP - Max 10MB). Recommended size: 1920x1080px. This image will be shown on desktop screens.</small>
                    <?php if ($hero_background): ?>
                        <div class="mt-3" style="padding: 1rem; background: var(--gray-50); border-radius: var(--radius-lg);">
                            <strong>Current Image:</strong> <?php echo htmlspecialchars($hero_background); ?>
                            <div class="mt-2">
                                <img src="<?php echo SITE_URL . '/' . $hero_background; ?>" alt="Hero Background Preview" style="max-width: 300px; max-height: 150px; object-fit: cover; border-radius: 4px;">
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mt-3">
                            <?php echo icon('information-circle', 'sm'); ?> <strong>No hero background uploaded yet.</strong> Upload an image to display as the hero section background.
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label for="hero_phone_image" class="form-label">Hero Phone Image (Mobile)</label>
                    <input type="file" id="hero_phone_image" name="hero_phone_image" class="form-control" accept="image/jpeg,image/jpg,image/png,image/svg+xml,image/webp">
                    <small class="form-hint">Upload a phone image for mobile screens (JPG, PNG, SVG, or WebP - Max 10MB). This image will be shown on mobile/phone screens (768px and below). Recommended size: optimized for mobile display (e.g., 750x1334px for iPhone)</small>
                    <?php if ($hero_phone_image): ?>
                        <div class="mt-3" style="padding: 1rem; background: var(--gray-50); border-radius: var(--radius-lg);">
                            <strong>Current Phone Image:</strong> <?php echo htmlspecialchars($hero_phone_image); ?>
                            <div class="mt-2">
                                <img src="<?php echo SITE_URL . '/' . $hero_phone_image; ?>" alt="Hero Phone Image Preview" style="max-width: 300px; max-height: 150px; object-fit: cover; border-radius: 4px;">
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info mt-3">
                            <?php echo icon('information-circle', 'sm'); ?> <strong>No phone image uploaded yet.</strong> Upload a phone image to display in the hero section. If uploaded, it will replace the hero background image.
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Footer Description</label>
                    <div class="row">
                        <div class="col-6">
                            <textarea id="footer_text_en" name="footer_text_en" class="form-control" rows="2" placeholder="English"><?php echo htmlspecialchars($footer_text_en); ?></textarea>
                            <small class="form-hint">Footer text in English</small>
                        </div>
                        <div class="col-6">
                            <textarea id="footer_text_ar" name="footer_text_ar" class="form-control" rows="2" placeholder="العربية" dir="rtl"><?php echo htmlspecialchars($footer_text_ar); ?></textarea>
                            <small class="form-hint">نص التذييل بالعربية</small>
                        </div>
                    </div>
                </div>
                
                <div class="form-check mb-4">
                    <input type="checkbox" id="stats_display" name="stats_display" class="form-check-input" <?php echo $stats_display == '1' ? 'checked' : ''; ?>>
                    <label for="stats_display" class="form-check-label">Display Statistics Section</label>
                </div>
                
                <div class="text-center">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <?php echo icon('check', 'md'); ?> Save Hero Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card slide-in-up mb-6">
        <div class="card-header">
            <h3 class="card-title">Feature Cards</h3>
            <p class="text-muted mb-0">Manage the feature cards displayed on the homepage (separate versions for English and Arabic)</p>
        </div>
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data" onsubmit="showLoading(event.submitter)">
                <input type="hidden" name="action" value="update_features">
                
                <!-- English Features -->
                <div class="mb-5">
                    <h4 class="mb-3" style="color: var(--corporate-primary); border-bottom: 2px solid var(--corporate-primary); padding-bottom: 0.5rem;">
                        English Features
                    </h4>
                    <div id="features-en-container">
                        <?php if (empty($features_en)): ?>
                            <div class="alert alert-info">No English features added yet. Click "Add Feature" below to create one.</div>
                        <?php else: ?>
                            <?php foreach ($features_en as $index => $feature): ?>
                                <div class="feature-item mb-4" style="padding: 1.5rem; background: var(--gray-50); border-radius: var(--radius-lg); border: 1px solid var(--gray-200);">
                                    <div class="d-flex justify-content-between mb-3">
                                        <strong>Feature #<?php echo $index + 1; ?> (English)</strong>
                                        <button type="button" class="btn btn-sm btn-danger" onclick="removeFeature(this, 'en')">Remove</button>
                                    </div>
                                    
                                    <input type="hidden" name="features_en[<?php echo $index; ?>][icon_existing]" value="<?php echo htmlspecialchars($feature['icon'] ?? ''); ?>">
                                    
                                    <div class="form-group">
                                        <label class="form-label">Icon Image</label>
                                        <input type="file" name="feature_icon_en_<?php echo $index; ?>" class="form-control" accept="image/jpeg,image/jpg,image/png,image/svg+xml,image/webp">
                                        <small class="form-hint">Upload an icon image (JPG, PNG, SVG, or WebP - Max 2MB). Recommended size: 64x64px or 128x128px</small>
                                        <?php if (!empty($feature['icon']) && strpos($feature['icon'], 'assets/images/') === 0): ?>
                                            <div class="mt-2" style="padding: 1rem; background: white; border-radius: var(--radius-lg); display: inline-block;">
                                                <strong>Current Icon:</strong>
                                                <div class="mt-2">
                                                    <img src="<?php echo SITE_URL . '/' . htmlspecialchars($feature['icon']); ?>" alt="Feature Icon" style="max-width: 64px; max-height: 64px; object-fit: contain;">
                                                </div>
                                                <div class="text-sm text-muted mt-1">
                                                    <?php echo htmlspecialchars($feature['icon']); ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Title (English)</label>
                                        <input type="text" name="features_en[<?php echo $index; ?>][title]" class="form-control" value="<?php echo htmlspecialchars($feature['title'] ?? ''); ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Description (English)</label>
                                        <textarea name="features_en[<?php echo $index; ?>][description]" class="form-control" rows="2"><?php echo htmlspecialchars($feature['description'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <button type="button" class="btn btn-outline mb-4" onclick="addFeature('en')">
                        <?php echo icon('plus', 'sm'); ?> Add English Feature
                    </button>
                </div>
                
                <!-- Arabic Features -->
                <div class="mb-5">
                    <h4 class="mb-3" style="color: var(--corporate-primary); border-bottom: 2px solid var(--corporate-primary); padding-bottom: 0.5rem;">
                        Arabic Features (المميزات)
                    </h4>
                    <div id="features-ar-container">
                        <?php if (empty($features_ar)): ?>
                            <div class="alert alert-info">No Arabic features added yet. Click "Add Feature" below to create one.</div>
                        <?php else: ?>
                            <?php foreach ($features_ar as $index => $feature): ?>
                                <div class="feature-item mb-4" style="padding: 1.5rem; background: var(--gray-50); border-radius: var(--radius-lg); border: 1px solid var(--gray-200);">
                                    <div class="d-flex justify-content-between mb-3">
                                        <strong>Feature #<?php echo $index + 1; ?> (العربية)</strong>
                                        <button type="button" class="btn btn-sm btn-danger" onclick="removeFeature(this, 'ar')">Remove</button>
                                    </div>
                                    
                                    <input type="hidden" name="features_ar[<?php echo $index; ?>][icon_existing]" value="<?php echo htmlspecialchars($feature['icon'] ?? ''); ?>">
                                    
                                    <div class="form-group">
                                        <label class="form-label">Icon Image</label>
                                        <input type="file" name="feature_icon_ar_<?php echo $index; ?>" class="form-control" accept="image/jpeg,image/jpg,image/png,image/svg+xml,image/webp">
                                        <small class="form-hint">Upload an icon image (JPG, PNG, SVG, or WebP - Max 2MB). Recommended size: 64x64px or 128x128px</small>
                                        <?php if (!empty($feature['icon']) && strpos($feature['icon'], 'assets/images/') === 0): ?>
                                            <div class="mt-2" style="padding: 1rem; background: white; border-radius: var(--radius-lg); display: inline-block;">
                                                <strong>Current Icon:</strong>
                                                <div class="mt-2">
                                                    <img src="<?php echo SITE_URL . '/' . htmlspecialchars($feature['icon']); ?>" alt="Feature Icon" style="max-width: 64px; max-height: 64px; object-fit: contain;">
                                                </div>
                                                <div class="text-sm text-muted mt-1">
                                                    <?php echo htmlspecialchars($feature['icon']); ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Title (العربية)</label>
                                        <input type="text" name="features_ar[<?php echo $index; ?>][title]" class="form-control" value="<?php echo htmlspecialchars($feature['title'] ?? ''); ?>" required dir="rtl">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Description (العربية)</label>
                                        <textarea name="features_ar[<?php echo $index; ?>][description]" class="form-control" rows="2" dir="rtl"><?php echo htmlspecialchars($feature['description'] ?? ''); ?></textarea>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <button type="button" class="btn btn-outline mb-4" onclick="addFeature('ar')">
                        <?php echo icon('plus', 'sm'); ?> Add Arabic Feature (إضافة ميزة)
                    </button>
                </div>
                
                <div class="text-center">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <?php echo icon('check', 'md'); ?> Save Features
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="card slide-in-up">
        <div class="card-header">
            <h3 class="card-title">Testimonials</h3>
            <p class="text-muted mb-0">Manage student testimonials (separate versions for English and Arabic)</p>
        </div>
        <div class="card-body">
            <form method="POST" action="" enctype="multipart/form-data" onsubmit="showLoading(event.submitter)">
                <input type="hidden" name="action" value="update_testimonials">
                
                <!-- English Testimonials -->
                <div class="mb-5">
                    <h4 class="mb-3" style="color: var(--corporate-primary); border-bottom: 2px solid var(--corporate-primary); padding-bottom: 0.5rem;">
                        English Testimonials
                    </h4>
                    <div id="testimonials-en-container">
                        <?php if (empty($testimonials_en)): ?>
                            <div class="alert alert-info">No English testimonials added yet. Click "Add Testimonial" below to create one.</div>
                        <?php else: ?>
                            <?php foreach ($testimonials_en as $index => $testimonial): ?>
                                <div class="testimonial-item mb-4" style="padding: 1.5rem; background: var(--gray-50); border-radius: var(--radius-lg); border: 1px solid var(--gray-200);">
                                    <div class="d-flex justify-content-between mb-3">
                                        <strong>Testimonial #<?php echo $index + 1; ?> (English)</strong>
                                        <button type="button" class="btn btn-sm btn-danger" onclick="removeTestimonial(this, 'en')">Remove</button>
                                    </div>
                                    
                                    <input type="hidden" name="testimonials_en[<?php echo $index; ?>][avatar_existing]" value="<?php echo htmlspecialchars($testimonial['avatar'] ?? ''); ?>">
                                    
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label class="form-label">Name</label>
                                                <input type="text" name="testimonials_en[<?php echo $index; ?>][name]" class="form-control" value="<?php echo htmlspecialchars($testimonial['name'] ?? ''); ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label class="form-label">Role</label>
                                                <input type="text" name="testimonials_en[<?php echo $index; ?>][role]" class="form-control" value="<?php echo htmlspecialchars($testimonial['role'] ?? ''); ?>" placeholder="e.g., University Student">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Testimonial Text (English)</label>
                                        <textarea name="testimonials_en[<?php echo $index; ?>][text]" class="form-control" rows="3"><?php echo htmlspecialchars($testimonial['text'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Avatar Image</label>
                                        <input type="file" name="testimonial_avatar_en_<?php echo $index; ?>" class="form-control" accept="image/*">
                                        <?php if (!empty($testimonial['avatar'])): ?>
                                            <small class="form-hint">Current: <?php echo htmlspecialchars($testimonial['avatar']); ?></small>
                                        <?php endif; ?>
                                        <small class="form-hint">Avatar is shared between English and Arabic versions</small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <button type="button" class="btn btn-outline mb-4" onclick="addTestimonial('en')">
                        <?php echo icon('plus', 'sm'); ?> Add English Testimonial
                    </button>
                </div>
                
                <!-- Arabic Testimonials -->
                <div class="mb-5">
                    <h4 class="mb-3" style="color: var(--corporate-primary); border-bottom: 2px solid var(--corporate-primary); padding-bottom: 0.5rem;">
                        Arabic Testimonials (شهادات الطلاب)
                    </h4>
                    <div id="testimonials-ar-container">
                        <?php if (empty($testimonials_ar)): ?>
                            <div class="alert alert-info">No Arabic testimonials added yet. Click "Add Testimonial" below to create one.</div>
                        <?php else: ?>
                            <?php foreach ($testimonials_ar as $index => $testimonial): ?>
                                <div class="testimonial-item mb-4" style="padding: 1.5rem; background: var(--gray-50); border-radius: var(--radius-lg); border: 1px solid var(--gray-200);">
                                    <div class="d-flex justify-content-between mb-3">
                                        <strong>Testimonial #<?php echo $index + 1; ?> (العربية)</strong>
                                        <button type="button" class="btn btn-sm btn-danger" onclick="removeTestimonial(this, 'ar')">Remove</button>
                                    </div>
                                    
                                    <input type="hidden" name="testimonials_ar[<?php echo $index; ?>][avatar_existing]" value="<?php echo htmlspecialchars($testimonial['avatar'] ?? ($testimonials_en[$index]['avatar'] ?? '')); ?>">
                                    
                                    <div class="row">
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label class="form-label">Name (الاسم)</label>
                                                <input type="text" name="testimonials_ar[<?php echo $index; ?>][name]" class="form-control" value="<?php echo htmlspecialchars($testimonial['name'] ?? ''); ?>" required dir="rtl">
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="form-group">
                                                <label class="form-label">Role (الدور)</label>
                                                <input type="text" name="testimonials_ar[<?php echo $index; ?>][role]" class="form-control" value="<?php echo htmlspecialchars($testimonial['role'] ?? ''); ?>" placeholder="مثل: طالب جامعي" dir="rtl">
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Testimonial Text (العربية)</label>
                                        <textarea name="testimonials_ar[<?php echo $index; ?>][text]" class="form-control" rows="3" dir="rtl"><?php echo htmlspecialchars($testimonial['text'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <div class="alert alert-info" style="margin-top: 0.5rem;">
                                        <small>Avatar is shared from English version (same avatar for both languages)</small>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <button type="button" class="btn btn-outline mb-4" onclick="addTestimonial('ar')">
                        <?php echo icon('plus', 'sm'); ?> Add Arabic Testimonial (إضافة شهادة)
                    </button>
                </div>
                
                <div class="text-center">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <?php echo icon('check', 'md'); ?> Save Testimonials
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Features Settings -->
<div id="features-settings" class="settings-section" style="display: none;">
    <div class="card slide-in-up">
        <div class="card-header">
            <h3 class="card-title">Feature Settings</h3>
        </div>
        <div class="card-body">
            <div class="alert alert-info">
                <?php echo icon('sparkles', 'sm'); ?> <strong>Coming Soon:</strong> Additional feature toggles and configurations will be available here.
            </div>
            
            <div class="form-check mb-4">
                <input type="checkbox" id="enable_registration" class="form-check-input" checked disabled>
                <label for="enable_registration" class="form-check-label">Enable User Registration</label>
            </div>
            
            <div class="form-check mb-4">
                <input type="checkbox" id="enable_lives" class="form-check-input" checked disabled>
                <label for="enable_lives" class="form-check-label">Enable Live Sessions</label>
            </div>
            
            <div class="form-check mb-4">
                <input type="checkbox" id="enable_packs" class="form-check-input" checked disabled>
                <label for="enable_packs" class="form-check-label">Enable Learning Packs</label>
            </div>
        </div>
    </div>
</div>

<!-- Plugins Settings -->
<div id="plugins-settings" class="settings-section" style="<?php echo $active_tab === 'plugins' ? '' : 'display: none;'; ?>">
    <div class="card slide-in-up">
        <div class="card-header">
            <h3 class="card-title">Plugins Settings</h3>
            <p class="text-muted mb-0">Configure third-party integrations and tracking scripts</p>
        </div>
        <div class="card-body">
            <form method="POST" action="" onsubmit="showLoading(event.submitter)">
                <input type="hidden" name="action" value="update_plugins">
                
                <div class="form-group">
                    <label for="search_engine_verification" class="form-label">Search Engine API (Google Search Console)</label>
                    <input type="text" id="search_engine_verification" name="search_engine_verification" class="form-control" value="<?php echo htmlspecialchars($search_engine_verification); ?>" placeholder="Enter Google Search Console verification code">
                    <small class="form-hint">
                        <strong>How to find this:</strong> Go to <a href="https://search.google.com/search-console" target="_blank">Google Search Console</a>, 
                        add your property, choose "HTML tag" verification method, and copy the content value from the meta tag. 
                        Example: If the meta tag is <code>&lt;meta name="google-site-verification" content="abc123..."&gt;</code>, 
                        enter only <code>abc123...</code>
                    </small>
                </div>
                
                <div class="form-group">
                    <label for="meta_pixel_id" class="form-label">Meta Pixel API (Facebook Pixel)</label>
                    <input type="text" id="meta_pixel_id" name="meta_pixel_id" class="form-control" value="<?php echo htmlspecialchars($meta_pixel_id); ?>" placeholder="Enter Facebook Pixel ID (e.g., 123456789012345)">
                    <small class="form-hint">
                        <strong>How to find this:</strong> Go to <a href="https://business.facebook.com/events_manager" target="_blank">Facebook Events Manager</a>, 
                        select your Pixel, and copy the Pixel ID (usually a 15-16 digit number). 
                        This will enable Facebook tracking across your entire platform.
                    </small>
                </div>
                
                <div class="alert alert-info">
                    <?php echo icon('information-circle', 'sm'); ?> <strong>Note:</strong> These scripts will be automatically added to all pages across the platform once configured. 
                    Leave fields empty to disable the respective plugin.
                </div>
                
                <div class="text-center">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <?php echo icon('check', 'md'); ?> Save Plugin Settings
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Advanced Settings -->
<div id="advanced-settings" class="settings-section" style="display: none;">
    <div class="card slide-in-up">
        <div class="card-header">
            <h3 class="card-title">Advanced Settings</h3>
        </div>
        <div class="card-body">
            <div class="alert alert-warning">
                <?php echo icon('exclamation-triangle', 'sm'); ?> <strong>Warning:</strong> Advanced settings should only be modified by technical administrators.
            </div>
            
            <div class="form-group">
                <label class="form-label">Database Status</label>
                <div style="padding: 1rem; background: var(--success-50); border-radius: var(--radius-lg); border-left: 4px solid var(--success-500);">
                    <strong style="color: var(--success-700);"><?php echo icon('check-circle', 'sm'); ?> Connected</strong>
                    <div class="text-sm text-muted">Database is operational and responding</div>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Platform Version</label>
                <div style="padding: 1rem; background: var(--gray-50); border-radius: var(--radius-lg);">
                    <strong>Version 1.0.0</strong>
                    <div class="text-sm text-muted">Latest version installed</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- PWA Settings -->
<div id="pwa-settings" class="settings-section" style="<?php echo $active_tab === 'pwa' ? '' : 'display: none;'; ?>">
    <div class="card slide-in-up">
        <div class="card-header">
            <h3 class="card-title">PWA (Progressive Web App) Settings</h3>
        </div>
        <div class="card-body">
            <div class="alert alert-info">
                <?php echo icon('information-circle', 'sm'); ?> <strong>About PWA:</strong> PWA allows students to install the platform on their phones like a native app, providing a faster and better user experience.
            </div>
            
            <!-- PWA Status -->
            <div class="form-group">
                <label class="form-label">PWA Status</label>
                <?php
                $manifest_exists = file_exists('../manifest.php');
                $sw_exists = file_exists('../sw.js');
                $icons_exist = file_exists('../assets/images/icon-192x192.png');
                $pwa_ready = $manifest_exists && $sw_exists && $icons_exist;
                ?>
                <div style="padding: 1rem; background: <?php echo $pwa_ready ? 'var(--success-50)' : 'var(--warning-50)'; ?>; border-radius: var(--radius-lg); border-left: 4px solid <?php echo $pwa_ready ? 'var(--success-500)' : 'var(--warning-500)'; ?>;">
                    <strong style="color: <?php echo $pwa_ready ? 'var(--success-700)' : 'var(--warning-700)'; ?>;">
                        <?php echo $pwa_ready ? icon('check-circle', 'sm') . ' PWA Enabled' : icon('exclamation-triangle', 'sm') . ' PWA Incomplete'; ?>
                    </strong>
                    <div class="text-sm text-muted">
                        <?php if ($pwa_ready): ?>
                            PWA is configured and ready to use. Students can install the app on their devices.
                        <?php else: ?>
                            Some PWA files are missing. Follow the setup instructions below.
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- PWA Components Status -->
            <div class="form-group">
                <label class="form-label">Components Status</label>
                <div style="display: grid; gap: 0.5rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; background: var(--gray-50); border-radius: var(--radius-md);">
                        <?php echo $manifest_exists ? '<span style="color: var(--success-600);">' . icon('check-circle', 'sm') . '</span>' : '<span style="color: var(--danger-600);">' . icon('x-circle', 'sm') . '</span>'; ?>
                        <span><strong>manifest.php</strong> - App configuration</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; background: var(--gray-50); border-radius: var(--radius-md);">
                        <?php echo $sw_exists ? '<span style="color: var(--success-600);">' . icon('check-circle', 'sm') . '</span>' : '<span style="color: var(--danger-600);">' . icon('x-circle', 'sm') . '</span>'; ?>
                        <span><strong>sw.js</strong> - Service Worker for caching</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 0.5rem; padding: 0.75rem; background: var(--gray-50); border-radius: var(--radius-md);">
                        <?php echo $icons_exist ? '<span style="color: var(--success-600);">' . icon('check-circle', 'sm') . '</span>' : '<span style="color: var(--danger-600);">' . icon('x-circle', 'sm') . '</span>'; ?>
                        <span><strong>App Icons</strong> - Various sizes for different devices</span>
                    </div>
                </div>
            </div>
            
            <!-- Generate Icons Button -->
            <?php if (!$icons_exist): ?>
            <div class="alert alert-warning">
                <?php echo icon('exclamation-triangle', 'sm'); ?> <strong>Missing Icons:</strong> PWA requires app icons in multiple sizes. Use the icon generator below.
            </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label class="form-label">Generate PWA Icons</label>
                <p class="form-hint">Generate all required app icon sizes from your platform icon or logo automatically.</p>
                <button type="button" class="btn btn-primary" onclick="generatePWAIcons()">
                    <?php echo icon('photo', 'sm'); ?> Generate Icons from Platform Icon
                </button>
                <div id="icon-generation-status" style="margin-top: 1rem;"></div>
            </div>
            
            <!-- PWA Settings Info -->
            <div class="form-group">
                <label class="form-label">Dynamic Configuration</label>
                <div style="padding: 1rem; background: var(--gray-50); border-radius: var(--radius-lg);">
                    <p style="margin-bottom: 0.5rem;"><strong>PWA automatically uses:</strong></p>
                    <ul style="margin: 0; padding-inline-start: 1.5rem;">
                        <li>Platform Name (English & Arabic)</li>
                        <li>Platform Icon</li>
                        <li>Primary Color as theme color</li>
                        <li>Site URL for start URL</li>
                    </ul>
                    <p style="margin-top: 0.5rem; margin-bottom: 0;" class="text-sm text-muted">
                        These settings are pulled from the General and Appearance tabs above.
                    </p>
                </div>
            </div>
            
            <!-- Installation Instructions -->
            <div class="form-group">
                <label class="form-label">Installation Instructions</label>
                <div style="padding: 1rem; background: var(--gray-50); border-radius: var(--radius-lg);">
                    <p><strong>For Students:</strong></p>
                    <ol style="margin: 0; padding-inline-start: 1.5rem;">
                        <li>On <strong>Android</strong>: Open in Chrome → Tap "Install App" button</li>
                        <li>On <strong>iPhone</strong>: Open in Safari → Share → "Add to Home Screen"</li>
                        <li>On <strong>Desktop</strong>: Look for install icon in address bar</li>
                    </ol>
                </div>
            </div>
            
            <!-- PWA Documentation Link -->
            <div class="form-group">
                <label class="form-label">Documentation</label>
                <a href="../PWA-SETUP.md" target="_blank" class="btn btn-ghost">
                    <?php echo icon('document-text', 'sm'); ?> View Full PWA Setup Guide
                </a>
            </div>
            
            <!-- Test PWA Button -->
            <div class="text-center">
                <a href="../manifest.php" target="_blank" class="btn btn-ghost">
                    <?php echo icon('code-bracket', 'sm'); ?> View Generated Manifest
                </a>
            </div>
        </div>
    </div>
</div>

<script>
async function generatePWAIcons() {
    const statusDiv = document.getElementById('icon-generation-status');
    statusDiv.innerHTML = '<div class="alert alert-info"><?php echo icon('arrow-path', 'sm'); ?> Generating icons...</div>';
    
    try {
        const response = await fetch('../generate-pwa-icons.php');
        const text = await response.text();
        
        if (response.ok) {
            statusDiv.innerHTML = '<div class="alert alert-success"><?php echo icon('check-circle', 'sm'); ?> Icons generated successfully! Refresh the page to see updated status.</div>';
            setTimeout(() => {
                window.location.reload();
            }, 2000);
        } else {
            statusDiv.innerHTML = '<div class="alert alert-danger"><?php echo icon('x-circle', 'sm'); ?> Error: ' + text + '</div>';
        }
    } catch (error) {
        statusDiv.innerHTML = '<div class="alert alert-danger"><?php echo icon('x-circle', 'sm'); ?> Error: ' + error.message + '</div>';
    }
}
</script>

<script>
function showTab(tab) {
    // Hide all sections
    document.querySelectorAll('.settings-section').forEach(section => section.style.display = 'none');
    
    // Remove active from all tabs
    document.querySelectorAll('[id^="tab-"]').forEach(btn => {
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-ghost');
    });
    
    // Show selected section
    document.getElementById(tab + '-settings').style.display = 'block';
    
    // Make tab active
    document.getElementById('tab-' + tab).classList.remove('btn-ghost');
    document.getElementById('tab-' + tab).classList.add('btn-primary');
    
    // Update URL
    const url = new URL(window.location);
    url.searchParams.set('tab', tab);
    window.history.pushState({}, '', url);
}

// Initialize active tab from URL
const urlParams = new URLSearchParams(window.location.search);
const activeTab = urlParams.get('tab') || 'general';
if (activeTab !== 'general') {
    showTab(activeTab);
}

// Feature management functions
let featureCounterEn = <?php echo count($features_en); ?>;
let featureCounterAr = <?php echo count($features_ar); ?>;

function addFeature(lang = 'en') {
    const container = document.getElementById('features-' + lang + '-container');
    const counter = lang === 'en' ? featureCounterEn : featureCounterAr;
    const langLabel = lang === 'en' ? 'English' : 'العربية';
    const dirAttr = lang === 'ar' ? ' dir="rtl"' : '';
    
    const featureHTML = `
        <div class="feature-item mb-4" style="padding: 1.5rem; background: var(--gray-50); border-radius: var(--radius-lg); border: 1px solid var(--gray-200);">
            <div class="d-flex justify-content-between mb-3">
                <strong>Feature #${counter + 1} (${langLabel})</strong>
                <button type="button" class="btn btn-sm btn-danger" onclick="removeFeature(this, '${lang}')">Remove</button>
            </div>
            
            <input type="hidden" name="features_${lang}[${counter}][icon_existing]" value="">
            
            <div class="form-group">
                <label class="form-label">Icon Image</label>
                <input type="file" name="feature_icon_${lang}_${counter}" class="form-control" accept="image/jpeg,image/jpg,image/png,image/svg+xml,image/webp">
                <small class="form-hint">Upload an icon image (JPG, PNG, SVG, or WebP - Max 2MB). Recommended size: 64x64px or 128x128px</small>
            </div>
            
            <div class="form-group">
                <label class="form-label">Title (${langLabel})</label>
                <input type="text" name="features_${lang}[${counter}][title]" class="form-control" required${dirAttr}>
            </div>
            
            <div class="form-group">
                <label class="form-label">Description (${langLabel})</label>
                <textarea name="features_${lang}[${counter}][description]" class="form-control" rows="2"${dirAttr}></textarea>
            </div>
        </div>
    `;
    
    // Remove "no features" message if it exists
    const noFeaturesMsg = container.querySelector('.alert-info');
    if (noFeaturesMsg) {
        noFeaturesMsg.remove();
    }
    
    container.insertAdjacentHTML('beforeend', featureHTML);
    
    if (lang === 'en') {
        featureCounterEn++;
    } else {
        featureCounterAr++;
    }
}

function removeFeature(btn, lang = 'en') {
    if (confirm('Are you sure you want to remove this feature?')) {
        btn.closest('.feature-item').remove();
    }
}

// Testimonial management functions
let testimonialCounterEn = <?php echo count($testimonials_en); ?>;
let testimonialCounterAr = <?php echo count($testimonials_ar); ?>;

function addTestimonial(lang = 'en') {
    const container = document.getElementById('testimonials-' + lang + '-container');
    const counter = lang === 'en' ? testimonialCounterEn : testimonialCounterAr;
    const langLabel = lang === 'en' ? 'English' : 'العربية';
    const dirAttr = lang === 'ar' ? ' dir="rtl"' : '';
    const namePlaceholder = lang === 'en' ? '' : 'الاسم';
    const rolePlaceholder = lang === 'en' ? 'e.g., University Student' : 'مثل: طالب جامعي';
    
    let avatarSection = '';
    if (lang === 'en') {
        avatarSection = `
            <div class="form-group">
                <label class="form-label">Avatar Image</label>
                <input type="file" name="testimonial_avatar_en_${counter}" class="form-control" accept="image/*">
                <small class="form-hint">Avatar is shared between English and Arabic versions</small>
            </div>
        `;
    } else {
        avatarSection = `
            <div class="alert alert-info" style="margin-top: 0.5rem;">
                <small>Avatar is shared from English version (same avatar for both languages)</small>
            </div>
        `;
    }
    
    const testimonialHTML = `
        <div class="testimonial-item mb-4" style="padding: 1.5rem; background: var(--gray-50); border-radius: var(--radius-lg); border: 1px solid var(--gray-200);">
            <div class="d-flex justify-content-between mb-3">
                <strong>Testimonial #${counter + 1} (${langLabel})</strong>
                <button type="button" class="btn btn-sm btn-danger" onclick="removeTestimonial(this, '${lang}')">Remove</button>
            </div>
            
            <input type="hidden" name="testimonials_${lang}[${counter}][avatar_existing]" value="">
            
            <div class="row">
                <div class="col-6">
                    <div class="form-group">
                        <label class="form-label">Name${lang === 'ar' ? ' (الاسم)' : ''}</label>
                        <input type="text" name="testimonials_${lang}[${counter}][name]" class="form-control" required${dirAttr} placeholder="${namePlaceholder}">
                    </div>
                </div>
                <div class="col-6">
                    <div class="form-group">
                        <label class="form-label">Role${lang === 'ar' ? ' (الدور)' : ''}</label>
                        <input type="text" name="testimonials_${lang}[${counter}][role]" class="form-control" placeholder="${rolePlaceholder}"${dirAttr}>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">Testimonial Text (${langLabel})</label>
                <textarea name="testimonials_${lang}[${counter}][text]" class="form-control" rows="3"${dirAttr}></textarea>
            </div>
            
            ${avatarSection}
        </div>
    `;
    
    // Remove "no testimonials" message if it exists
    const noTestimonialsMsg = container.querySelector('.alert-info');
    if (noTestimonialsMsg) {
        noTestimonialsMsg.remove();
    }
    
    container.insertAdjacentHTML('beforeend', testimonialHTML);
    
    if (lang === 'en') {
        testimonialCounterEn++;
    } else {
        testimonialCounterAr++;
    }
}

function removeTestimonial(btn, lang = 'en') {
    if (confirm('Are you sure you want to remove this testimonial?')) {
        btn.closest('.testimonial-item').remove();
    }
}
</script>

<style>
/* Settings Tabs Responsive */
.settings-tabs-header {
    padding: var(--space-4);
    overflow-x: hidden;
    width: 100%;
    max-width: 100%;
}

.settings-tabs-container {
    gap: var(--space-4);
    flex-wrap: wrap;
    overflow-x: hidden;
    width: 100%;
    max-width: 100%;
}

.settings-tab-btn {
    flex-shrink: 0;
    white-space: nowrap;
}

.settings-tab-btn .tab-text {
    display: inline;
}

/* Card Header Responsive */
.card-header {
    overflow-x: hidden;
    max-width: 100%;
    width: 100%;
    box-sizing: border-box;
}

/* Page Header Responsive */
@media (max-width: 768px) {
    .d-flex.justify-content-between.align-items-center {
        flex-direction: column;
        align-items: flex-start !important;
        gap: var(--space-4);
    }
    
    .settings-tabs-container {
        gap: var(--space-2);
        flex-wrap: wrap;
    }
    
    .settings-tab-btn {
        flex: 1 1 auto;
        min-width: 0;
        font-size: 0.875rem;
        padding: 0.5rem 0.75rem;
    }
    
    .card-header {
        padding: var(--space-3);
    }
}

@media (max-width: 480px) {
    .settings-tabs-container {
        gap: var(--space-2);
        flex-wrap: wrap;
    }
    
    .settings-tab-btn {
        flex: 1 1 calc(50% - var(--space-1));
        min-width: 0;
        font-size: 0.8125rem;
        padding: 0.5rem 0.625rem;
    }
    
    .settings-tab-btn .tab-text {
        font-size: 0.8125rem;
    }
    
    .settings-tab-btn svg {
        width: 14px;
        height: 14px;
    }
    
    .card-header {
        padding: var(--space-3);
    }
    
    /* Ensure other card headers are also responsive */
    .card-header h3.card-title {
        font-size: 1rem;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
    
    .card-header .text-muted {
        font-size: 0.75rem;
        word-wrap: break-word;
        overflow-wrap: break-word;
    }
}

/* Fix for card headers with flex layouts */
.card-header .d-flex {
    flex-wrap: wrap;
    gap: var(--space-2);
    width: 100%;
    max-width: 100%;
}

@media (max-width: 768px) {
    .card-header .d-flex.justify-content-between {
        flex-direction: column;
        align-items: flex-start !important;
        gap: var(--space-3);
    }
}
</style>

<?php include 'includes/admin-footer.php'; ?>
