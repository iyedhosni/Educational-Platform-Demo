<?php
/**
 * Dynamic PWA Manifest
 * Generates manifest.json from platform settings
 */

// Start session and load config
session_start();
require_once 'config/config.php';
require_once 'includes/functions.php';

// Set JSON header with caching
header('Content-Type: application/manifest+json; charset=UTF-8');
header('Cache-Control: public, max-age=3600'); // Cache for 1 hour
header('X-Content-Type-Options: nosniff');

// Get platform settings
$platform_name_en = get_setting('platform_name_en', 'Educational Platform');
$platform_name_ar = get_setting('platform_name_ar', 'منصة شاهد التعليمية');
$platform_description_en = get_setting('platform_description_en', 'Complete educational platform for students - courses, exams, and interactive forum');
$platform_description_ar = get_setting('platform_description_ar', 'منصة تعليمية متكاملة للطلاب - دورات، امتحانات، ومنتدى تفاعلي');
$site_url = rtrim(get_setting('site_url', SITE_URL), '/');
$primary_color = get_setting('primary_color', '#667eea');
$logo_url = get_setting('logo_url', 'assets/images/logo.png');
$platform_icon_url = get_setting('platform_icon_url', '');

// Determine if Arabic or English (based on most common language)
$current_lang = get_current_language();
$name = ($current_lang === 'ar') ? $platform_name_ar : $platform_name_en;
$short_name = ($current_lang === 'ar') ? 'شاهد' : 'Platform';
$description = ($current_lang === 'ar') ? $platform_description_ar : $platform_description_en;
$dir = ($current_lang === 'ar') ? 'rtl' : 'ltr';
$lang = ($current_lang === 'ar') ? 'ar' : 'en';

// Build icon path
$icon_base_path = $site_url . '/assets/images/';

// Generate manifest array
$manifest = [
    'name' => $name . ' - ' . ($current_lang === 'ar' ? 'منصة تعليمية' : 'Educational Platform'),
    'short_name' => $short_name,
    'description' => $description,
    'start_url' => $site_url . '/',
    'display' => 'standalone',
    'background_color' => '#ffffff',
    'theme_color' => $primary_color,
    'orientation' => 'portrait-primary',
    'scope' => $site_url . '/',
    'lang' => $lang,
    'dir' => $dir,
    'icons' => [
        [
            'src' => $icon_base_path . 'icon-72x72.png',
            'sizes' => '72x72',
            'type' => 'image/png',
            'purpose' => 'any maskable'
        ],
        [
            'src' => $icon_base_path . 'icon-96x96.png',
            'sizes' => '96x96',
            'type' => 'image/png',
            'purpose' => 'any maskable'
        ],
        [
            'src' => $icon_base_path . 'icon-128x128.png',
            'sizes' => '128x128',
            'type' => 'image/png',
            'purpose' => 'any maskable'
        ],
        [
            'src' => $icon_base_path . 'icon-144x144.png',
            'sizes' => '144x144',
            'type' => 'image/png',
            'purpose' => 'any maskable'
        ],
        [
            'src' => $icon_base_path . 'icon-152x152.png',
            'sizes' => '152x152',
            'type' => 'image/png',
            'purpose' => 'any maskable'
        ],
        [
            'src' => $icon_base_path . 'icon-192x192.png',
            'sizes' => '192x192',
            'type' => 'image/png',
            'purpose' => 'any maskable'
        ],
        [
            'src' => $icon_base_path . 'icon-384x384.png',
            'sizes' => '384x384',
            'type' => 'image/png',
            'purpose' => 'any maskable'
        ],
        [
            'src' => $icon_base_path . 'icon-512x512.png',
            'sizes' => '512x512',
            'type' => 'image/png',
            'purpose' => 'any maskable'
        ]
    ],
    'screenshots' => [
        [
            'src' => $site_url . '/assets/images/screenshot1.png',
            'sizes' => '540x720',
            'type' => 'image/png',
            'form_factor' => 'narrow'
        ],
        [
            'src' => $site_url . '/assets/images/screenshot2.png',
            'sizes' => '1280x720',
            'type' => 'image/png',
            'form_factor' => 'wide'
        ]
    ],
    'categories' => ['education', 'productivity'],
    'shortcuts' => [
        [
            'name' => ($current_lang === 'ar') ? 'لوحة التحكم' : 'Dashboard',
            'short_name' => 'Dashboard',
            'description' => ($current_lang === 'ar') ? 'الانتقال إلى لوحة التحكم' : 'Go to Dashboard',
            'url' => $site_url . '/dashboard.php',
            'icons' => [
                [
                    'src' => $icon_base_path . 'icon-96x96.png',
                    'sizes' => '96x96'
                ]
            ]
        ],
        [
            'name' => ($current_lang === 'ar') ? 'الدورات' : 'Courses',
            'short_name' => 'Courses',
            'description' => ($current_lang === 'ar') ? 'عرض جميع الدورات' : 'View all courses',
            'url' => $site_url . '/courses.php',
            'icons' => [
                [
                    'src' => $icon_base_path . 'icon-96x96.png',
                    'sizes' => '96x96'
                ]
            ]
        ],
        [
            'name' => ($current_lang === 'ar') ? 'المنتدى' : 'Forum',
            'short_name' => 'Forum',
            'description' => ($current_lang === 'ar') ? 'فتح المنتدى' : 'Open Forum',
            'url' => $site_url . '/ForumBeta/index.php',
            'icons' => [
                [
                    'src' => $icon_base_path . 'icon-96x96.png',
                    'sizes' => '96x96'
                ]
            ]
        ]
    ],
    'prefer_related_applications' => false
];

// Output JSON with pretty print
echo json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

