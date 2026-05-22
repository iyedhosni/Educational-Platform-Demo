<?php
require_once 'config/config.php';

// Get current language
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$page_title = __('home', 'Home');
$additional_css = ['assets/css/homepage-corporate.css'];

// Get platform settings
$platform_name = get_setting_lang('platform_name', 'Educational Platform');
$primary_color = get_setting('primary_color', '#3498db');
$secondary_color = get_setting('secondary_color', '#2c3e50');

// Get testimonials
$testimonials = get_testimonials();

// Helper function to convert absolute URLs to localhost-friendly paths
function make_localhost_path($url) {
    if (empty($url)) return $url;
    
    // If it's already a root-relative path (starts with /), return as is
    if (strpos($url, '/') === 0) {
        return $url;
    }
    
    // If it's already a relative path without domain, make it root-relative with /platform/
    if (!preg_match('/^https?:\/\//', $url)) {
        $url = ltrim($url, '/');
        // If it doesn't already start with platform, add it
        if (strpos($url, 'platform/') !== 0) {
            return '/platform/' . $url;
        }
        return '/' . $url;
    }
    
    // Convert absolute URLs to root-relative paths
    $url = str_replace('https://weult.com/educational-platform/', '/platform/', $url);
    $url = str_replace('http://weult.com/educational-platform/', '/platform/', $url);
    $url = preg_replace('/^https?:\/\/[^\/]+/', '', $url);
    
    // Ensure it starts with /
    if (strpos($url, '/') !== 0) {
        $url = '/' . $url;
    }
    
    return $url;
}

// Convert testimonial avatar paths to localhost-friendly paths
if (!empty($testimonials)) {
    foreach ($testimonials as &$testimonial) {
        if (!empty($testimonial['avatar'])) {
            $testimonial['avatar'] = make_localhost_path($testimonial['avatar']);
        }
    }
    unset($testimonial); // Break reference
}

include 'includes/header.php';
?>

<style>
    :root {
        --Platform-blue: #0066cc;
        --Platform-light-blue: #40a9ff;
        --Platform-green: #28a745;
        --Platform-red: #ff4d4f;
        --Platform-bg-light: #f5f7fa;
        --Platform-text: #333;
        --Platform-white: #ffffff;
    }

    body {
        font-family: 'Almarai', 'Inter', sans-serif;
        color: var(--Platform-text);
        background-color: var(--Platform-white);
        position: relative;
        overflow-x: hidden;
        width: 100%;
    }

    html {
        overflow-x: hidden;
        width: 100%;
    }

    /* Ensure header and sub-header are above bubbles */
    .sub-header {
        position: relative;
        z-index: 1000;
        background-color: var(--corporate-secondary, #2c3e50) !important;
    }

    .header {
        position: relative;
        z-index: 999;
    }

    /* Global Floating Bubbles Background - Spans entire page */
    .bubbles-container {
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        overflow: hidden;
        z-index: 0;
        pointer-events: none;
    }

    .bubble {
        position: absolute;
        border-radius: 50%;
        background: radial-gradient(circle at 30% 30%, rgba(0, 102, 204, 0.35), rgba(64, 169, 255, 0.2));
        opacity: 0.8;
        animation: floatBubble linear infinite;
        box-shadow: 0 4px 15px rgba(0, 102, 204, 0.2);
    }

    .bubble::before {
        content: '';
        position: absolute;
        top: 20%;
        left: 20%;
        width: 35%;
        height: 35%;
        background: rgba(255, 255, 255, 0.5);
        border-radius: 50%;
    }

    /* Multiple bubbles with different sizes and positions */
    .bubble:nth-child(1) {
        width: 80px;
        height: 80px;
        left: 5%;
        animation-duration: 20s;
        animation-delay: 0s;
    }

    .bubble:nth-child(2) {
        width: 120px;
        height: 120px;
        left: 15%;
        animation-duration: 25s;
        animation-delay: 2s;
    }

    .bubble:nth-child(3) {
        width: 60px;
        height: 60px;
        left: 28%;
        animation-duration: 18s;
        animation-delay: 4s;
    }

    .bubble:nth-child(4) {
        width: 100px;
        height: 100px;
        left: 42%;
        animation-duration: 22s;
        animation-delay: 1s;
    }

    .bubble:nth-child(5) {
        width: 90px;
        height: 90px;
        left: 55%;
        animation-duration: 24s;
        animation-delay: 3s;
    }

    .bubble:nth-child(6) {
        width: 70px;
        height: 70px;
        left: 68%;
        animation-duration: 19s;
        animation-delay: 5s;
    }

    .bubble:nth-child(7) {
        width: 110px;
        height: 110px;
        left: 80%;
        animation-duration: 26s;
        animation-delay: 6s;
    }

    .bubble:nth-child(8) {
        width: 85px;
        height: 85px;
        left: 10%;
        animation-duration: 21s;
        animation-delay: 8s;
    }

    .bubble:nth-child(9) {
        width: 95px;
        height: 95px;
        left: 35%;
        animation-duration: 23s;
        animation-delay: 7s;
    }

    .bubble:nth-child(10) {
        width: 65px;
        height: 65px;
        left: 60%;
        animation-duration: 17s;
        animation-delay: 9s;
    }

    .bubble:nth-child(11) {
        width: 75px;
        height: 75px;
        left: 75%;
        animation-duration: 20s;
        animation-delay: 10s;
    }

    .bubble:nth-child(12) {
        width: 105px;
        height: 105px;
        left: 22%;
        animation-duration: 27s;
        animation-delay: 11s;
    }

    .bubble:nth-child(13) {
        width: 55px;
        height: 55px;
        left: 48%;
        animation-duration: 16s;
        animation-delay: 12s;
    }

    .bubble:nth-child(14) {
        width: 88px;
        height: 88px;
        left: 72%;
        animation-duration: 22s;
        animation-delay: 13s;
    }

    .bubble:nth-child(15) {
        width: 115px;
        height: 115px;
        left: 88%;
        animation-duration: 28s;
        animation-delay: 14s;
    }

    @keyframes floatBubble {
        0% {
            transform: translateY(100vh) translateX(0);
            opacity: 0;
        }
        5% {
            opacity: 0.8;
        }
        95% {
            opacity: 0.8;
        }
        100% {
            transform: translateY(-150px) translateX(30px);
            opacity: 0;
        }
    }

    /* Hero Section */
    .hero-section {
        border-radius: 30px;
        position: relative;
        background: linear-gradient(135deg, #0066cc 0%, #004499 50%, #0066cc 100%);
        background-size: 200% 200%;
        animation: gradientShift 8s ease infinite;
        min-height: 500px;
        display: flex;
        align-items: center;
        color: white;
        padding: 4rem 0;
        margin: 0 auto;
        max-width: 1280px;
        margin-top: 20px;
        z-index: 1;
        overflow: hidden;
    }

    @keyframes gradientShift {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }

    .hero-animated-shapes {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        overflow: hidden;
        z-index: 1;
    }

    .hero-shape {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.1);
        animation: floatShape 20s ease-in-out infinite;
    }

    .hero-shape:nth-child(1) {
        width: 300px;
        height: 300px;
        top: -100px;
        <?php echo $is_rtl ? 'left: 10%;' : 'right: 10%;'; ?>
        animation-delay: 0s;
    }

    .hero-shape:nth-child(2) {
        width: 200px;
        height: 200px;
        bottom: -50px;
        <?php echo $is_rtl ? 'right: 15%;' : 'left: 15%;'; ?>
        animation-delay: 2s;
    }

    .hero-shape:nth-child(3) {
        width: 150px;
        height: 150px;
        top: 50%;
        <?php echo $is_rtl ? 'left: 5%;' : 'right: 5%;'; ?>
        animation-delay: 4s;
    }

    @keyframes floatShape {
        0%, 100% { transform: translate(0, 0) scale(1); }
        33% { transform: translate(30px, -30px) scale(1.1); }
        66% { transform: translate(-20px, 20px) scale(0.9); }
    }

    .hero-container {
        position: relative;
        z-index: 2;
        display: grid;
        grid-template-columns: <?php echo $is_rtl ? '1fr 400px' : '400px 1fr'; ?>;
        gap: 3rem;
        align-items: center;
        width: 100%;
    }

    .hero-avatar {
        position: relative;
        <?php echo $is_rtl ? '' : 'margin-left: -2rem;'; ?>
    }

    .hero-avatar img {
        width: 100%;
        max-width: 400px;
        height: auto;
        object-fit: cover;
        display: block;
    }

    .hero-content {
        position: relative;
        z-index: 2;
        <?php echo $is_rtl ? 'text-align: right;' : 'text-align: left;'; ?>
        animation: fadeInUp 1s ease-out;
    }

    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .hero-title {
        font-size: 3rem;
        font-weight: 800;
        margin-bottom: 1.5rem;
        line-height: 1.2;
        color: white;
    }

    .hero-logo-inline {
        height: 2em;
        width: auto;
        vertical-align: middle;
        display: inline-block;
    }

    .hero-subtitle-logo {
        height: 5.8em;
        width: 5.8em;
        vertical-align: middle;
        display: inline-block;
        cursor: pointer;
        transition: transform 0.3s ease;
    }
    .hero-subtitle-logo:hover {
        transform: scale(1.1);
    }

    .hero-subtitle {
        font-size: 1.25rem;
        margin-bottom: 2rem;
        line-height: 1.6;
        opacity: 0.9;
        color: white;
    }

    .hero-btns {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
    }

    .btn-Platform-green {
        background-color: var(--Platform-green);
        color: white;
        padding: 0.75rem 2rem;
        border-radius: 30px;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .btn-Platform-white {
        background-color: white;
        color: var(--Platform-text);
        padding: 0.75rem 2rem;
        border-radius: 30px;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.3s ease;
    }

    /* About Section */
    .about-section {
        padding: 6rem 0;
        text-align: center;
        position: relative;
        background: radial-gradient(circle at center, rgba(255, 255, 255, 0.55) 0%, rgba(240, 247, 255, 0.45) 100%);
        z-index: 1;
    }

    .about-section .container {
        position: relative;
        z-index: 1;
    }

    .section-title {
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 3rem;
        color: var(--Platform-blue);
    }

    .video-wrapper {
        position: relative;
        width: 100%;
        max-width: 1000px; /* Adjusted for 16:9 */
        margin: 0 auto 3rem;
        border-radius: 24px;
        overflow: hidden;
        box-shadow: 0 30px 60px rgba(0, 102, 204, 0.25);
        background: #000;
        aspect-ratio: 16 / 9; /* Standard 1080p rectangle */
        transition: transform 0.5s cubic-bezier(0.165, 0.84, 0.44, 1);
        z-index: 2;
    }

    .video-glow {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 120%;
        height: 120%;
        background: radial-gradient(circle, rgba(0, 102, 204, 0.08) 0%, transparent 70%);
        z-index: 1;
        pointer-events: none;
    }

    .video-wrapper:hover {
        transform: translateY(-10px) scale(1.02);
    }

    .video-container {
        width: 100%;
        height: 100%;
    }

    .video-container iframe {
        width: 100%;
        height: 100%;
        border: none;
    }

    .video-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: url('https://img.youtube.com/vi/NtfTbLk6Ccg/maxresdefault.jpg') no-repeat center center;
        background-size: cover;
        display: none;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        transition: all 0.4s ease;
        z-index: 2;
    }

    .video-overlay::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.2);
        transition: background 0.3s ease;
    }

    .video-overlay:hover::before {
        background: rgba(0, 0, 0, 0.1);
    }

    .play-button {
        width: 100px;
        height: 100px;
        background: var(--Platform-white);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        z-index: 3;
        box-shadow: 0 0 30px rgba(255, 255, 255, 0.3);
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    }

    .play-button i {
        color: var(--Platform-blue);
        font-size: 2.5rem;
        margin-left: 8px; /* Offset for triangle centering */
    }

    .video-overlay:hover .play-button {
        transform: scale(1.1);
        background: var(--Platform-blue);
        box-shadow: 0 0 50px rgba(0, 102, 204, 0.4);
    }

    .video-overlay:hover .play-button i {
        color: var(--Platform-white);
    }

    .play-button::after {
        content: '';
        position: absolute;
        width: 100%;
        height: 100%;
        border: 2px solid white;
        border-radius: 50%;
        animation: pulse-border 2s infinite;
    }

    @keyframes pulse-border {
        0% { transform: scale(1); opacity: 1; }
        100% { transform: scale(1.5); opacity: 0; }
    }

    .about-text {
        max-width: 900px;
        margin: 0 auto;
        line-height: 1.8;
        font-size: 1.1rem;
        color: #555;
    }

    /* Feature Cards Section */
    .feature-cards-section {
        padding: 4rem 0;
        background-color: var(--Platform-white);
        position: relative;
        z-index: 1;
    }

    .feature-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
    }

    .feature-card {
        padding: 2.5rem;
        border-radius: 20px;
        color: white;
        position: relative;
        overflow: hidden;
        min-height: 350px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }

    .card-selka {
        background: linear-gradient(135deg, #0066cc 0%, #0099ff 100%);
        overflow: visible;
    }

    .card-with-you {
        background: linear-gradient(135deg, #40a9ff 0%, #80d1ff 100%);
        overflow: visible;
    }

    .card-border-image {
        position: absolute;
        top: 0;
        right: 30px;
        transform: translateY(-50%);
        z-index: 10;
        height: auto;
        max-width: 150px;
    }

    .card-icon-top {
        position: absolute;
        top: 20px;
        <?php echo $is_rtl ? 'left: 20px;' : 'right: 20px;'; ?>
        width: 60px;
        height: auto;
    }

    .card-title {
        font-size: 1.75rem;
        font-weight: 800;
        margin-bottom: 1rem;
    }

    .card-description {
        line-height: 1.6;
        font-size: 1.25rem;
        opacity: 0.95;
        padding-top: 3rem;
        letter-spacing: 0.5px;
    }

    /* Promo Banner Section */
    .promo-banner {
        margin: 5rem 0;
        background: linear-gradient(135deg, #0066cc 0%, #004499 50%, #0066cc 100%);
        background-size: 200% 200%;
        animation: gradientShift 8s ease infinite;
        border-radius: 30px;
        overflow: visible;
        display: flex;
        align-items: center;
        color: white;
        padding: 0;
        position: relative;
        z-index: 1;
        box-shadow: 
            0 20px 60px rgba(0, 102, 204, 0.3),
            inset 0 1px 0 rgba(255, 255, 255, 0.2);
        transition: transform 0.4s ease, box-shadow 0.4s ease;
        border: 1px solid rgba(255, 255, 255, 0.1);
    }

    .promo-border-image-left {
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateX(-50%) translateY(-50%);
        z-index: 10;
        height: auto;
        max-width: 200px;
    }

    .promo-banner:hover {
        transform: translateY(-5px);
        box-shadow: 0 25px 70px rgba(0, 102, 204, 0.4);
    }

    .promo-banner::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: 
            radial-gradient(circle at 20% 30%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
            radial-gradient(circle at 80% 70%, rgba(255, 255, 255, 0.08) 0%, transparent 50%);
        pointer-events: none;
        z-index: 1;
    }

    .promo-banner::after {
        content: '';
        position: absolute;
        top: -50%;
        right: -10%;
        width: 400px;
        height: 400px;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
        border-radius: 50%;
        animation: floatCircle 15s ease-in-out infinite;
        pointer-events: none;
        z-index: 1;
    }

    .promo-decorative-elements {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        pointer-events: none;
        z-index: 1;
        overflow: hidden;
    }

    .promo-decorative-elements::before,
    .promo-decorative-elements::after {
        content: '🎓';
        position: absolute;
        font-size: 2rem;
        opacity: 0.2;
        animation: floatDecorative 8s ease-in-out infinite;
    }

    .promo-decorative-elements::before {
        top: 20%;
        left: 10%;
        animation-delay: 0s;
    }

    .promo-decorative-elements::after {
        bottom: 20%;
        right: 15%;
        animation-delay: 2s;
    }

    @keyframes floatDecorative {
        0%, 100% {
            transform: translateY(0) rotate(0deg);
            opacity: 0.2;
        }
        50% {
            transform: translateY(-20px) rotate(15deg);
            opacity: 0.3;
        }
    }

    @keyframes floatCircle {
        0%, 100% {
            transform: translate(0, 0) scale(1);
        }
        50% {
            transform: translate(-30px, 30px) scale(1.1);
        }
    }

    .promo-img-container {
        flex: 1;
        max-width: 350px;
        display: flex;
        align-items: flex-end;
        position: relative;
        z-index: 2;
        padding: 2rem 1rem 0 2rem;
    }

    .promo-img-container::before {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        height: 60%;
        background: linear-gradient(to top, rgba(0, 102, 204, 0.3), transparent);
        border-radius: 20px 20px 0 0;
        z-index: -1;
    }

    .promo-img-container::after {
        content: '';
        position: absolute;
        top: 10%;
        left: -10%;
        width: 120%;
        height: 80%;
        background: radial-gradient(ellipse, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
        border-radius: 50%;
        z-index: -1;
        animation: pulseGlow 4s ease-in-out infinite;
    }

    @keyframes pulseGlow {
        0%, 100% {
            opacity: 0.5;
            transform: scale(1);
        }
        50% {
            opacity: 0.8;
            transform: scale(1.1);
        }
    }

    .promo-img-container img {
        width: 100%;
        height: auto;
        display: block;
        filter: drop-shadow(0 10px 30px rgba(0, 0, 0, 0.3));
        transition: transform 0.4s ease;
        position: relative;
        z-index: 1;
    }

    .promo-banner:hover .promo-img-container img {
        transform: translateY(-10px) scale(1.05);
    }

    .promo-content {
        flex: 2;
        padding: 3.5rem 3rem;
        text-align: center;
        position: relative;
        z-index: 2;
    }

    .promo-content::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 0;
        transform: translateY(-50%);
        width: 3px;
        height: 60%;
        background: linear-gradient(to bottom, transparent, rgba(255, 255, 255, 0.3), transparent);
        border-radius: 2px;
    }

    .promo-title-image {
        max-width: 300px;
        height: auto;
        margin-bottom: 1.5rem;
        display: block;
        margin-left: auto;
        margin-right: auto;
    }

    .promo-title {
        font-size: 2rem;
        font-weight: 800;
        margin-bottom: 2rem;
        line-height: 1.5;
        color: #ffffff;
        text-shadow: 0 2px 15px rgba(0, 0, 0, 0.3), 0 4px 20px rgba(0, 0, 0, 0.2);
        position: relative;
        font-family: 'Almarai', 'Cairo', 'Tajawal', 'Inter', sans-serif;
        letter-spacing: 0.5px;
    }

    .promo-title::before {
        content: '✨';
        position: absolute;
        top: -15px;
        right: -30px;
        font-size: 1.5rem;
        opacity: 0.8;
        animation: sparkleRotate 3s ease-in-out infinite;
    }

    .promo-title::after {
        content: '✨';
        position: absolute;
        bottom: -15px;
        left: -30px;
        font-size: 1.5rem;
        opacity: 0.8;
        animation: sparkleRotate 3s ease-in-out infinite 1.5s;
    }

    @keyframes sparkleRotate {
        0%, 100% {
            transform: rotate(0deg) scale(1);
            opacity: 0.8;
        }
        50% {
            transform: rotate(180deg) scale(1.2);
            opacity: 1;
        }
    }

    .promo-banner .btn-Platform-green {
        position: relative;
        overflow: hidden;
        box-shadow: 0 8px 25px rgba(40, 167, 69, 0.4);
        transition: all 0.3s ease;
    }

    .promo-banner .btn-Platform-green::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.3);
        transform: translate(-50%, -50%);
        transition: width 0.6s ease, height 0.6s ease;
    }

    .promo-banner .btn-Platform-green:hover::before {
        width: 300px;
        height: 300px;
    }

    .promo-banner .btn-Platform-green:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 35px rgba(40, 167, 69, 0.5);
    }

    .promo-banner .btn-Platform-green span {
        position: relative;
        z-index: 1;
    }

    /* Offers Section */
    .offers-section {
        padding: 4rem 0;
        text-align: center;
        position: relative;
        z-index: 1;
        overflow: hidden;
    }

    .offers-section .container {
        overflow: hidden;
    }

    .offers-scanner-container {
        position: relative;
        width: 100vw;
        left: 50%;
        right: 50%;
        margin-left: -50vw;
        margin-right: -50vw;
        height: 400px;
        margin-top: 3rem;
        margin-bottom: 3rem;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
    }

    .offers-animation-container {
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 2rem;
        margin-top: 3rem;
        position: relative;
        min-height: 400px;
        max-width: 1200px;
        margin-left: auto;
        margin-right: auto;
        padding: 2rem 0;
    }

    .offers-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
        margin-top: 2rem;
        max-width: 1200px;
        margin-left: auto;
        margin-right: auto;
    }

    /* Card Stream */
    .card-stream {
        position: absolute;
        width: 100vw;
        left: 0;
        height: 300px;
        display: flex;
        align-items: center;
        overflow: hidden;
        z-index: 2;
    }

    .card-line {
        display: flex;
        align-items: center;
        gap: 80px;
        white-space: nowrap;
        cursor: default;
        user-select: none;
        will-change: transform;
        transform: translate3d(0, 0, 0);
        backface-visibility: hidden;
        perspective: 1000px;
        width: fit-content;
        pointer-events: none;
    }

    .card-wrapper {
        position: relative;
        width: 300px;
        height: 250px;
        flex-shrink: 0;
        transform: translateZ(0);
        will-change: transform;
    }

    .scanner-card {
        position: absolute;
        left: 50vw;
        top: 50%;
        transform: translate(-50%, -50%);
        z-index: 10;
        width: 300px;
        min-height: 350px;
        pointer-events: none;
        
    }

    .scanner-card::before {
        content: '';
        position: absolute;
        left: 50%;
        top: 0;
        transform: translateX(-50%);
        width: 4px;
        height: 100%;
        background: linear-gradient(
            to bottom,
            transparent,
            rgba(0, 255, 255, 0.8),
            rgba(0, 255, 255, 1),
            rgba(0, 255, 255, 0.8),
            transparent
        );
        box-shadow: 0 0 20px rgba(0, 255, 255, 0.8), 0 0 40px rgba(0, 255, 255, 0.4);
        animation: scanPulse 2s ease-in-out infinite alternate;
        z-index: 11;
        display: none;
    }

    @keyframes scanPulse {
        0% {
            opacity: 0.8;
            transform: translateX(-50%) scaleY(1);
        }
        100% {
            opacity: 1;
            transform: translateX(-50%) scaleY(1.1);
        }
    }

    /* Subject Cards in Stream */
    .subject-card {
        position: relative;
        width: 300px;
        height: 250px;
        border-radius: 20px;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        transform: translateZ(0);
        backface-visibility: hidden;
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.3s ease;
        
    }

    .subject-card::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
        animation: rotateBg 20s linear infinite;
        z-index: 0;
    }

    @keyframes rotateBg {
        0% {
            transform: rotate(0deg);
        }
        100% {
            transform: rotate(360deg);
        }
    }

    .subject-card-content {
        position: relative;
        z-index: 1;
    }

    .subject-card-content i {
        transition: transform 0.3s ease, opacity 0.3s ease;
    }

    /* Main icon styling */
    .card-main-icon {
        filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.3));
    }

    /* Animate decorative icons */
    .card-decorative-icon {
        animation: floatIcon 3s ease-in-out infinite;
    }

    .card-decorative-icon:nth-of-type(1) {
        animation-delay: 0s;
    }

    .card-decorative-icon:nth-of-type(2) {
        animation-delay: 0.5s;
    }

    .card-decorative-icon:nth-of-type(3) {
        animation-delay: 1s;
    }

    @keyframes floatIcon {
        0%, 100% {
            transform: translateY(0) scale(1) rotate(0deg);
            opacity: 0.6;
        }
        50% {
            transform: translateY(-8px) scale(1.15) rotate(5deg);
            opacity: 0.9;
        }
    }

    .card-wrapper:hover .subject-card {
        transform: translateZ(0) scale(1.02);
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5);
    }

    .card-wrapper:hover .card-decorative-icon {
        animation-duration: 1.5s;
        opacity: 0.8;
    }

    .card-wrapper:hover .card-main-icon {
        transform: scale(1.1);
    }

    .subject-card-normal {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        clip-path: inset(0 0 0 var(--clip-right, 0%));
        transition: clip-path 0.15s cubic-bezier(0.4, 0, 0.2, 1);
        will-change: clip-path;
    }

    .subject-card-coming-soon {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.85);
        clip-path: inset(0 calc(100% - var(--clip-left, 0%)) 0 0);
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        transition: clip-path 0.15s cubic-bezier(0.4, 0, 0.2, 1);
        will-change: clip-path;
        backdrop-filter: blur(8px);
        border-radius: 20px;
        box-shadow: inset 0 0 30px rgba(255, 255, 255, 0.05);
    }

    .coming-soon-content {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 1rem;
        padding: 1.25rem;
        text-align: center;
        color: white;
        width: 100%;
        height: 100%;
        box-sizing: border-box;
    }

    .coming-soon-icon-wrapper {
        width: 75px;
        height: 75px;
        background: rgba(255, 255, 255, 0.15);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(5px);
        border: 2px solid rgba(255, 255, 255, 0.25);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        animation: pulseIcon 2s ease-in-out infinite;
        flex-shrink: 0;
    }

    .coming-soon-icon-wrapper i {
        font-size: 2rem;
        color: white;
        animation: rotateClock 3s linear infinite;
    }

    @keyframes pulseIcon {
        0%, 100% {
            transform: scale(1);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }
        50% {
            transform: scale(1.03);
            box-shadow: 0 10px 25px rgba(255, 255, 255, 0.2);
        }
    }

    @keyframes rotateClock {
        0% {
            transform: rotate(0deg);
        }
        100% {
            transform: rotate(360deg);
        }
    }

    .coming-soon-title {
        font-size: 1.8rem;
        font-weight: 800;
        margin: 0;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.5);
        letter-spacing: 1px;
        line-height: 1.2;
        color: white;
        flex-shrink: 0;
    }

    .coming-soon-text {
        font-size: 0.9rem;
        font-weight: 500;
        margin: 0;
        opacity: 0.9;
        line-height: 1.5;
        color: rgba(255, 255, 255, 0.9);
        flex-shrink: 0;
    }

    .coming-soon-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        background: rgba(255, 255, 255, 0.2);
        padding: 0.5rem 1rem;
        border-radius: 25px;
        font-weight: 700;
        font-size: 0.85rem;
        backdrop-filter: blur(5px);
        border: 1.5px solid rgba(255, 255, 255, 0.3);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        color: white;
        flex-shrink: 0;
        white-space: nowrap;
    }

    .coming-soon-badge i {
        font-size: 0.9rem;
        animation: sparkle 1.5s ease-in-out infinite;
        color: white;
    }

    @keyframes sparkle {
        0%, 100% {
            opacity: 1;
            transform: scale(1);
        }
        50% {
            opacity: 0.8;
            transform: scale(1.15);
        }
    }

    .subject-card-content {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 0.75rem;
        font-weight: 700;
        font-size: 1.1rem;
    }

    .subject-card-content i {
        font-size: 2.5rem;
    }

    .subject-card.slide-in {
        opacity: 1;
        transform: translateY(-50%);
        left: var(--target-left, 0) !important;
        top: var(--target-top, 50%) !important;
    }

    .subject-card.vanish {
        opacity: 0;
        transform: translateY(-50%) scale(0.2);
        pointer-events: none;
    }

    /* Subject card backgrounds (fallback - inline styles override these) */
    .subject-math { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
    .subject-history { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
    .subject-sciences { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
    .subject-arabic { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
    .subject-english { background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); }
    .subject-computer { background: linear-gradient(135deg, #30cfd0 0%, #330867 100%); }
    .subject-physics { background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%); }
    .subject-chemistry { background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%); }

    #particleCanvas {
        position: absolute;
        top: 50%;
        left: 0;
        transform: translateY(-50%);
        width: 100vw;
        height: 300px;
        z-index: 1;
        pointer-events: none;
        display: none;
    }

    #scannerCanvas {
        position: absolute;
        top: 50%;
        left: 0;
        transform: translateY(-50%);
        width: 100vw;
        height: 350px;
        z-index: 5;
        pointer-events: none;
        display: none;
    }


    @keyframes scanEffect {
        0% {
            transform: translateX(-100%);
            opacity: 0;
        }
        30% {
            opacity: 1;
        }
        70% {
            opacity: 1;
        }
        100% {
            transform: translateX(100%);
            opacity: 0;
        }
    }

    .offer-card {
        border-radius: 24px;
        padding: 0;
        color: white;
        position: relative;
        overflow: hidden;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        box-shadow: 0 10px 30px rgba(0, 102, 204, 0.2);
        width: 300px;
        min-height: 350px;
    }

    .offer-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 40px rgba(0, 102, 204, 0.3);
    }

    .offer-card-featured {
        background: linear-gradient(135deg, #0066cc 0%, #40a9ff 50%, #0066cc 100%);
        background-size: 200% 200%;
        animation: gradientShift 8s ease infinite;
        order: 2;
        z-index: 5;
    }

    .offer-card-content {
        padding: 3rem 2.5rem;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        position: relative;
        z-index: 2;
        color: white;
    }

    .offer-icon-wrapper {
        width: 80px;
        height: 80px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 1.5rem;
        backdrop-filter: blur(10px);
        border: 2px solid rgba(255, 255, 255, 0.3);
    }

    .offer-icon-wrapper i {
        font-size: 2.5rem;
        color: white;
    }

    .offer-card-title {
        font-size: 1.75rem;
        font-weight: 800;
        margin-bottom: 1rem;
        line-height: 1.3;
        color: white;
    }

    .offer-text {
        font-size: 1.1rem;
        font-weight: 500;
        line-height: 1.7;
        margin-bottom: 1.5rem;
        opacity: 0.95;
        color: white;
    }

    .offer-status {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: rgba(255, 255, 255, 0.2);
        padding: 0.5rem 1.25rem;
        border-radius: 25px;
        font-weight: 600;
        font-size: 0.95rem;
        backdrop-filter: blur(10px);
        color: white;
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .offer-status i {
        font-size: 1rem;
        color: white;
    }

    /* Locked Placeholder Cards */
    .offer-card-locked {
        background: linear-gradient(135deg, rgba(200, 200, 200, 0.3) 0%, rgba(180, 180, 180, 0.2) 100%);
        opacity: 0.6;
        cursor: not-allowed;
        position: relative;
        filter: grayscale(40%);
        order: 1;
    }

    .offer-card-locked:last-of-type {
        order: 3;
    }

    .offer-card-locked::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: repeating-linear-gradient(
            45deg,
            transparent,
            transparent 10px,
            rgba(0, 0, 0, 0.03) 10px,
            rgba(0, 0, 0, 0.03) 20px
        );
        pointer-events: none;
        z-index: 1;
    }

    .offer-card-locked:hover {
        transform: none;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
    }

    .offer-card-locked .offer-icon-wrapper.locked {
        background: rgba(150, 150, 150, 0.3);
        border-color: rgba(150, 150, 150, 0.4);
    }

    .offer-card-locked .offer-icon-wrapper.locked i {
        color: rgba(100, 100, 100, 0.8);
    }

    .offer-card-locked .locked-title {
        color: rgba(100, 100, 100, 0.9);
        font-size: 1.5rem;
    }

    .offer-card-locked .locked-text {
        color: rgba(120, 120, 120, 0.8);
        opacity: 0.8;
    }

    .offer-card-locked .locked-status {
        background: rgba(150, 150, 150, 0.3);
        border-color: rgba(150, 150, 150, 0.4);
        color: rgba(100, 100, 100, 0.9);
    }

    .offer-card-locked .locked-status i {
        color: rgba(100, 100, 100, 0.9);
    }

    /* Testimonials Section */
    .testimonials-section {
        padding: 5rem 0;
        background: linear-gradient(180deg, #f8f9fa 0%, #ffffff 100%);
        text-align: center;
        position: relative;
        z-index: 1;
    }

    .testimonials-section::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(0, 102, 204, 0.2), transparent);
    }

    .testimonials-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 2rem;
        margin-top: 3rem;
    }

    .testimonial-card {
        background: white;
        padding: 2rem 1.75rem;
        border-radius: 20px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
        text-align: center;
        position: relative;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid rgba(0, 102, 204, 0.05);
        overflow: hidden;
    }

    .testimonial-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, #0066cc, #40a9ff);
        transform: scaleX(0);
        transform-origin: left;
        transition: transform 0.4s ease;
    }

    .testimonial-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 15px 35px rgba(0, 102, 204, 0.15);
        border-color: rgba(0, 102, 204, 0.2);
    }

    .testimonial-card:hover::before {
        transform: scaleX(1);
    }

    .testimonial-card::after {
        content: '"';
        position: absolute;
        top: 15px;
        right: 20px;
        font-size: 4rem;
        color: rgba(0, 102, 204, 0.1);
        font-family: Georgia, serif;
        line-height: 1;
        font-weight: bold;
    }

    .testimonial-avatar {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        margin: 0 auto 1.25rem;
        object-fit: cover;
        border: 4px solid rgba(0, 102, 204, 0.1);
        box-shadow: 0 4px 15px rgba(0, 102, 204, 0.15);
        transition: all 0.4s ease;
        position: relative;
        z-index: 2;
    }

    .testimonial-avatar-fallback {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        border: 4px solid rgba(0, 102, 204, 0.1);
        box-shadow: 0 4px 15px rgba(0, 102, 204, 0.15);
        transition: all 0.4s ease;
        position: relative;
        z-index: 2;
    }

    .testimonial-card:hover .testimonial-avatar,
    .testimonial-card:hover .testimonial-avatar-fallback {
        transform: scale(1.1);
        border-color: rgba(0, 102, 204, 0.3);
        box-shadow: 0 6px 20px rgba(0, 102, 204, 0.25);
    }

    .testimonial-name {
        font-weight: 800;
        margin-bottom: 0.5rem;
        font-size: 1.1rem;
        color: #333;
        position: relative;
        z-index: 2;
    }

    .testimonial-stars {
        color: #ffc107;
        margin-bottom: 1rem;
        font-size: 1rem;
        display: flex;
        justify-content: center;
        gap: 0.2rem;
        position: relative;
        z-index: 2;
    }

    .testimonial-stars i {
        filter: drop-shadow(0 1px 2px rgba(255, 193, 7, 0.3));
        transition: transform 0.3s ease;
    }

    .testimonial-card:hover .testimonial-stars i {
        animation: starPulse 0.6s ease-in-out;
    }

    .testimonial-card:hover .testimonial-stars i:nth-child(1) { animation-delay: 0s; }
    .testimonial-card:hover .testimonial-stars i:nth-child(2) { animation-delay: 0.1s; }
    .testimonial-card:hover .testimonial-stars i:nth-child(3) { animation-delay: 0.2s; }
    .testimonial-card:hover .testimonial-stars i:nth-child(4) { animation-delay: 0.3s; }
    .testimonial-card:hover .testimonial-stars i:nth-child(5) { animation-delay: 0.4s; }

    @keyframes starPulse {
        0%, 100% {
            transform: scale(1);
        }
        50% {
            transform: scale(1.3) rotate(10deg);
        }
    }

    .testimonial-text {
        font-size: 0.95rem;
        line-height: 1.7;
        color: #555;
        font-style: italic;
        position: relative;
        z-index: 2;
        margin: 0;
    }

    .testimonials-pagination {
        display: flex;
        gap: 0.5rem;
        justify-content: center;
        margin-top: 3rem;
        align-items: center;
    }

    .pagination-dot {
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #ddd;
        cursor: pointer;
        transition: all 0.3s ease;
        position: relative;
    }

    .pagination-dot:hover {
        background: #bbb;
        transform: scale(1.2);
    }

    .pagination-dot.active {
        background: var(--Platform-light-blue);
        width: 32px;
        border-radius: 6px;
        box-shadow: 0 2px 8px rgba(64, 169, 255, 0.4);
    }

    .pagination-dot.active::after {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        width: 6px;
        height: 6px;
        background: white;
        border-radius: 50%;
    }

    /* Contact Section */
    .contact-info-section {
        padding: 4rem 0;
        display: flex;
        justify-content: center;
        position: relative;
        z-index: 1;
    }

    .contact-card {
        background: white;
        border-radius: 30px;
        padding: 2.5rem;
        box-shadow: 0 10px 40px rgba(0,0,0,0.1);
        width: 100%;
        max-width: 800px;
        border: 1px solid #eef;
    }

    .contact-row {
        display: flex;
        justify-content: space-around;
        margin-bottom: 2rem;
        flex-wrap: wrap;
        gap: 2rem;
    }

    .contact-item {
        text-align: center;
    }

    .contact-item-title {
        font-weight: 700;
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        font-size: 1.1rem;
    }

    .contact-item-title i {
        font-size: 1.2rem;
    }

    .contact-phones {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .phone-link {
        color: #ff4d4f; /* Matches red in image */
        text-decoration: none;
        font-weight: 700;
        font-size: 1.1rem;
    }

    .social-icons {
        display: flex;
        gap: 0.75rem;
        justify-content: center;
        margin-top: 0.5rem;
    }

    .social-icon {
        width: 35px;
        height: 35px;
        border-radius: 4px; /* More square in image */
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        text-decoration: none;
        font-size: 1.1rem;
        transition: transform 0.2s ease;
    }

    .icon-fb { background-color: #1877f2; }
    .icon-ms { background-color: #0084ff; }
    .icon-wa { background-color: #25d366; }
    .icon-tg { background-color: #0088cc; }
    .icon-ig { background: radial-gradient(circle at 30% 107%, #fdf497 0%, #fdf497 5%, #fd5949 45%, #d6249f 60%, #285aeb 90%); }
    .icon-yt { background-color: #ff0000; }
    .icon-tk { background-color: #000000; }

    .email-row {
        display: flex;
        justify-content: center;
        gap: 2rem;
        flex-wrap: wrap;
    }

    .email-link {
        color: #ffb800;
        text-decoration: none;
        font-weight: 700;
        padding: 0.5rem 1.5rem;
        border: 1px solid #ddd;
        border-radius: 10px;
    }

    /* Responsive */
    @media (max-width: 768px) {
        .feature-grid { grid-template-columns: 1fr; }
        .hero-section { min-height: auto; padding: 3rem 0; }
        .hero-container { 
            grid-template-columns: 1fr; 
            gap: 2rem;
            display: flex;
            flex-direction: column;
        }
        .hero-content {
            display: contents;
            text-align: center !important;
        }
        .hero-title {
            order: 1;
            font-size: 2rem;
            margin-bottom: 1.5rem;
        }
        .hero-logo-inline {
            height: 3em;
        }
        .hero-avatar { 
            order: 2;
            text-align: center; 
            margin: 1rem 0;
            margin-left: 0 !important;
            margin-right: 0 !important;
        }
        .hero-avatar img { max-width: 250px; }
        .hero-subtitle {
            order: 3;
            margin-top: 1rem;
        }
        .hero-subtitle-logo {
            height: 4em;
            width: 4em;
        }
        .hero-btns {
            order: 4;
            justify-content: center;
            margin-top: 1.5rem;
        }
        .hero-btns .btn-Platform-green,
        .hero-btns .btn-Platform-white {
            padding: 1rem 2.5rem;
            font-size: 1.1rem;
        }
        .card-border-image {
            max-width: 140px;
            right: 30px;
        }
        .offers-grid { grid-template-columns: 1fr; max-width: 100%; }
        .offers-scanner-container {
            height: 300px;
        }
        .card-stream {
            height: 250px;
            display: none;
        }
        #scannerCanvas {
            display: none;
        }
        .card-wrapper {
            width: 250px;
            height: 200px;
        }
        .scanner-card {
            width: 250px;
        }
        .subject-card {
            width: 250px;
            height: 200px;
        }
        .coming-soon-icon-wrapper {
            width: 60px;
            height: 60px;
        }
        .coming-soon-icon-wrapper i {
            font-size: 1.6rem;
        }
        .coming-soon-title {
            font-size: 1.5rem;
        }
        .coming-soon-text {
            font-size: 0.85rem;
        }
        .coming-soon-content {
            gap: 0.85rem;
            padding: 1rem;
        }
        .coming-soon-badge {
            padding: 0.45rem 0.9rem;
            font-size: 0.8rem;
        }
        .coming-soon-badge i {
            font-size: 0.85rem;
        }
        .offer-card-content { padding: 2rem 1.5rem; }
        .offer-card-title { font-size: 1.3rem; }
        .offer-text { font-size: 0.9rem; }
        .testimonials-grid { 
            grid-template-columns: 1fr 1fr; 
            gap: 1.5rem;
        }
        .testimonial-card {
            padding: 1.75rem 1.5rem;
        }
        .testimonial-avatar,
        .testimonial-avatar-fallback {
            width: 70px;
            height: 70px;
        }
        .testimonial-name {
            font-size: 1rem;
        }
        .testimonial-text {
            font-size: 0.9rem;
        }
        .promo-banner { 
            flex-direction: column; 
            text-align: center;
            margin: 3rem 0;
            padding: 2rem 0;
        }
        .promo-border-image-left {
            display: none;
        }
        .promo-title-image {
            max-width: 200px;
        }
        .promo-img-container { 
            order: 2; 
            margin-top: 1.5rem;
            max-width: 280px;
            padding: 1rem;
        }
        .promo-content {
            padding: 2.5rem 2rem;
        }
        .promo-title {
            font-size: 1.6rem;
            margin-bottom: 1.5rem;
        }
        .promo-title::before,
        .promo-title::after {
            display: none;
        }
    }

    @media (max-width: 480px) {
        .hero-section { padding: 2rem 0; }
        .hero-avatar img { max-width: 200px; }
        .hero-title { font-size: 1.75rem; }
        .hero-logo-inline {
            height: 3.5em;
        }
        .hero-subtitle { font-size: 1rem; }
        .hero-subtitle-logo {
            height: 5.5em;
            width: 5.5em;
        }
        .hero-btns {
            flex-direction: row;
            flex-wrap: wrap;
            gap: 0.75rem;
        }
        .hero-btns .btn-Platform-green,
        .hero-btns .btn-Platform-white {
            padding: 1.2rem 3rem;
            font-size: 1.2rem;
        }
        .promo-border-image-left {
            display: none;
        }
        .promo-title-image {
            max-width: 150px;
        }
        .card-border-image {
            max-width: 120px;
            right: 25px;
        }
        .hero-shape:nth-child(1) { width: 200px; height: 200px; }
        .hero-shape:nth-child(2) { width: 150px; height: 150px; }
        .hero-shape:nth-child(3) { width: 100px; height: 100px; }
        .offers-grid { grid-template-columns: 1fr; }
        .offers-animation-container {
            flex-direction: column;
            gap: 1rem;
        }
        .subject-card {
            width: 200px;
            height: 130px;
            font-size: 0.9rem;
        }
        .subject-card-content i {
            font-size: 2rem;
        }
        .offer-card-content { padding: 2rem 1.5rem; }
        .offer-icon-wrapper { width: 70px; height: 70px; }
        .offer-icon-wrapper i { font-size: 2rem; }
        .offer-card-title { font-size: 1.35rem; }
        .testimonials-grid { 
            grid-template-columns: 1fr; 
            gap: 1.5rem;
        }
        .testimonial-card {
            padding: 1.5rem 1.25rem;
        }
        .testimonial-avatar,
        .testimonial-avatar-fallback {
            width: 65px;
            height: 65px;
            font-size: 1.5rem !important;
        }
        .testimonial-name {
            font-size: 0.95rem;
        }
        .testimonial-text {
            font-size: 0.85rem;
        }
        .testimonial-stars {
            font-size: 0.9rem;
        }
    }
</style>

<!-- Global Floating Bubbles Background - Spans entire page -->
<div class="bubbles-container">
    <div class="bubble"></div>
    <div class="bubble"></div>
    <div class="bubble"></div>
    <div class="bubble"></div>
    <div class="bubble"></div>
    <div class="bubble"></div>
    <div class="bubble"></div>
    <div class="bubble"></div>
    <div class="bubble"></div>
    <div class="bubble"></div>
    <div class="bubble"></div>
    <div class="bubble"></div>
    <div class="bubble"></div>
    <div class="bubble"></div>
    <div class="bubble"></div>
</div>

<!-- Hero Section -->
<section class="hero-section">
    <!-- Animated Background Shapes -->
    <div class="hero-animated-shapes">
        <div class="hero-shape"></div>
        <div class="hero-shape"></div>
        <div class="hero-shape"></div>
    </div>
    
    <div class="container">
        <div class="hero-container">
            <?php if (!$is_rtl): ?>
            <!-- Avatar on Left (LTR) -->
            <div class="hero-avatar">
                <img src="/assets/images/avatars/avatar1.png" alt="Educational Platform">
            </div>
            <?php endif; ?>
            
            <!-- Content -->
            <div class="hero-content">
                <h1 class="hero-title">
                    <?php _e('hero_title_with', 'مع'); ?> <img src="assets/images/educational-platform.png" alt="شاهد أكاديمي" class="hero-logo-inline"><br>
                    <?php _e('hero_title_learn', 'اسأل، تعلم، حدد مستقبلك...'); ?>
                </h1>
                <p class="hero-subtitle">
                    <?php _e('hero_subtitle_full', 'شاهد أكاديمي هي المنصة الأولى التي تقدم الدعم المجاني للتلاميذ عن طريق منتدى'); ?> <a href="ForumBeta/index.php" style="display: inline-block;"><img src="assets/images/salekha.png" alt="سلكها" class="hero-subtitle-logo"></a>
                </p>
                <div class="hero-btns">
                    <a href="register.php" class="btn-Platform-green"><?php _e('register_free_now', 'سجل مجانا الآن'); ?></a>
                    <a href="#contact" class="btn-Platform-white"><?php _e('contact_us_btn', 'تواصل مع'); ?></a>
                </div>
            </div>
            
            <?php if ($is_rtl): ?>
            <!-- Avatar on Left (RTL) -->
            <div class="hero-avatar">
                <img src="/assets/images/avatars/avatar1.png" alt="Educational Platform">
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- About Us Section -->
<section class="about-section">
    <div class="container" style="position: relative;">
        <div class="video-glow"></div>
        <h2 class="section-title"><?php _e('about_us_title', 'من نحن'); ?></h2>
        <div class="video-wrapper" onclick="this.querySelector('.video-overlay').style.display='none'; this.querySelector('iframe').src += '&autoplay=1';">
            <div class="video-overlay">
                <div class="play-button">
                    <i class="fa-solid fa-play"></i>
                </div>
            </div>
            <div class="video-container">
                <iframe src="https://www.youtube.com/embed/NtfTbLk6Ccg?rel=0&showinfo=0&controls=1&autoplay=1&loop=1&playlist=NtfTbLk6Ccg&mute=1" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
            </div>
        </div>
        <p class="about-text">
            <?php _e('about_us_text', 'شاهد أكاديمي هي رفيقك الذكي في رحلة البكالوريا. نحن نؤمن بأن النجاح لا يأتي بكثرة "الحشو"، بل بجودة "التركيز". مهمتنا هي تحويل المناهج الدراسية الطويلة والمعقدة إلى "عصارة" صافية: ملخصات دقيقة، منهجيات واضحة، وأدوات ذكية توفر عليك الوقت والجهد. نحن هنا لنضمن لك أن كل دقيقة دراسة تقربك خطوة حقيقية نحو التميز.'); ?>
        </p>
    </div>
</section>

<!-- Feature Cards Section -->
<section class="feature-cards-section">
    <div class="container">
        <div class="feature-grid">
            <!-- Selka Card -->
            <div class="feature-card card-selka">
                <img src="assets/images/salekha.png" alt="Salekha" class="card-border-image">
                <div class="card-content">
                    <p class="card-description">
                        <?php _e('selka_description', 'سلكها ليست مجرد منتدى، بل هي خط دفاعك الأول ضد "الحيرة". عندما تجد نفسك عائقا ("واحل") أمام تمرين صعب أو درس غامض، "سلكها" هي المكان الذي تجد فيه الحل. اطرح سؤالك، واحصل على إجابات سريعة ومضمونة من نخبة المتفوقين والأساتذة. شعارنا: ما تبقاش واحل.. إيجي سلكها وكمل ثنيتك.'); ?>
                    </p>
                </div>
            </div>
            <!-- I'm With You Card -->
            <div class="feature-card card-with-you">
                <img src="assets/images/ahnamaak.png" alt="Ahnamaak" class="card-border-image">
                <div class="card-content">
                    <p class="card-description">
                        <?php _e('im_with_you_description', 'احنا معاك هي مساحتك الآمنة والخاصة جدا داخل منصة "سلكها". لأننا ندرك أن ضغط البكالوريا ليس دراسيا فقط بل نفسيا أيضا، أتحنا لك هذه القناة لتتحدث بحرية عن مخاوفك قلقك، أو أي مشكلة تعيق تركيزك. راسل الإدارة واشرح ما بداخلك بسرية تامة وخاصية إخفاء الهوية (Anonymous). لا أحد سيعرف من أنت، لكننا سنكون هنا لنسمعك، ندعمك، ونوجهك.'); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Middle Promo Banner -->
<section class="container" style="position: relative; z-index: 1;">
    <div class="promo-banner">
        <img src="assets/images/fkboy.png" alt="Fkboy" class="promo-border-image-left">
        <div class="promo-decorative-elements"></div>
        <div class="promo-content">
            <img src="assets/images/educational-platform.png" alt="Educational Platform" class="promo-title-image">
            <h2 class="promo-title">لأن طموحك لا سقف له..<br>نحن هنا لنحلق معك.</h2>
            <a href="register.php" class="btn-Platform-green"><span><?php _e('register_free_now', 'سجل مجانا الآن'); ?></span></a>
        </div>
    </div>
</section>

<!-- Our Offers Section -->
<section class="offers-section">
    <div>
        <h2 class="section-title"><?php _e('offers_title', 'عروضنا'); ?></h2>
        <div class="offers-scanner-container">
            <canvas id="particleCanvas"></canvas>
            <canvas id="scannerCanvas"></canvas>
            
            <div class="card-stream" id="cardStream">
                <div class="card-line" id="cardLine"></div>
            </div>
            
            <!-- Featured Blue Card in the Middle (Scanner) -->
            <div class="scanner-card offer-card-featured">
                <div class="offer-card-content">
                    <div class="offer-icon-wrapper">
                        <i class="fa-solid fa-graduation-cap"></i>
            </div>
                    <h3 class="offer-card-title"><?php _e('offers_featured_title', 'دروس متميزة قريباً'); ?></h3>
                <p class="offer-text"><?php _e('offers_featured_text', 'نحن بصدد تسجيل الدروس مع نخبة من أفضل الأساتذة في تونس.. انتظرونا!'); ?></p>
                    <div class="offer-status">
                        <i class="fa-solid fa-clock"></i>
                        <span><?php _e('coming_soon', 'قريباً'); ?></span>
            </div>
                </div>
            </div>
        </div>
    </div>
</section>


<!-- Contact Info Card -->
<section id="contact" class="contact-info-section">
    <div class="container" style="display: flex; justify-content: center;">
        <div class="contact-card">
            <div class="contact-row">
                <div class="contact-item">
                    <div class="contact-item-title">
                        <i class="fa-solid fa-phone" style="color: var(--Platform-blue);"></i>
                        Téléphone
                    </div>
                    <div class="contact-phones">
                        <a href="tel:24111400" class="phone-link">24111400</a>
                    </div>
                </div>
                <div class="contact-item">
                    <div class="contact-item-title">
                        <i class="fa-solid fa-share-nodes" style="color: var(--Platform-blue);"></i>
                        Réseaux sociaux
                    </div>
                    <div class="social-icons">
                        <a href="#" class="social-icon icon-fb"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#" class="social-icon icon-ms"><i class="fa-brands fa-facebook-messenger"></i></a>
                        <a href="#" class="social-icon icon-wa"><i class="fa-brands fa-whatsapp"></i></a>
                        <a href="#" class="social-icon icon-tg"><i class="fa-brands fa-telegram"></i></a>
                        <a href="#" class="social-icon icon-ig"><i class="fa-brands fa-instagram"></i></a>
                        <a href="#" class="social-icon icon-yt"><i class="fa-brands fa-youtube"></i></a>
                        <a href="#" class="social-icon icon-tk"><i class="fa-brands fa-tiktok"></i></a>
                    </div>
                </div>
            </div>
            <div class="email-row">
                <div class="contact-item">
                    <div class="contact-item-title">
                        <i class="fa-solid fa-envelope" style="color: var(--Platform-blue);"></i>
                        Email
                    </div>
                    <div style="display: flex; gap: 1rem; flex-wrap: wrap; justify-content: center; margin-top: 1rem;">
                        <a href="mailto:Contact@educational-platform.com" class="email-link">Contact@educational-platform.com</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
// Subject cards data
const subjects = [
    { 
        name: 'الرياضيات', 
        icon: 'fa-calculator', 
        class: 'subject-math',
        icons: ['fa-calculator', 'fa-divide', 'fa-equals', 'fa-square-root-variable'],
        gradient: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)'
    },
    { 
        name: 'التاريخ', 
        icon: 'fa-book', 
        class: 'subject-history',
        icons: ['fa-book', 'fa-scroll', 'fa-landmark', 'fa-clock-rotate-left'],
        gradient: 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)'
    },
    { 
        name: 'العلوم', 
        icon: 'fa-flask', 
        class: 'subject-sciences',
        icons: ['fa-flask', 'fa-microscope', 'fa-dna', 'fa-atom'],
        gradient: 'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)'
    },
    { 
        name: 'العربية', 
        icon: 'fa-language', 
        class: 'subject-arabic',
        icons: ['fa-language', 'fa-book-open', 'fa-pen-nib', 'fa-quote-left'],
        gradient: 'linear-gradient(135deg, #43e97b 0%, #38f9d7 100%)'
    },
    { 
        name: 'الإنجليزية', 
        icon: 'fa-globe', 
        class: 'subject-english',
        icons: ['fa-globe', 'fa-book-reader', 'fa-spell-check', 'fa-comments'],
        gradient: 'linear-gradient(135deg, #fa709a 0%, #fee140 100%)'
    },
    { 
        name:' علوم اعلامية', 
        icon: 'fa-laptop-code', 
        class: 'subject-computer',
        icons: ['fa-laptop-code', 'fa-code', 'fa-terminal', 'fa-microchip'],
        gradient: 'linear-gradient(135deg, #30cfd0 0%, #330867 100%)'
    },
    { 
        name: 'الفيزياء', 
        icon: 'fa-atom', 
        class: 'subject-physics',
        icons: ['fa-atom', 'fa-rocket', 'fa-lightbulb', 'fa-wave-square'],
        gradient: 'linear-gradient(135deg, #a8edea 0%, #fed6e3 100%)'
    },
    { 
        name: 'الكيمياء', 
        icon: 'fa-vial', 
        class: 'subject-chemistry',
        icons: ['fa-vial', 'fa-flask-vial', 'fa-fire', 'fa-shapes'],
        gradient: 'linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%)'
    }
];

// Generate ASCII-like code for scanning effect
function generateCode(width, height) {
    const chars = '0123456789ABCDEF(){}[];:,.+-*/=<>!@#$%^&*|\\/';
    const patterns = ['const', 'function', 'return', 'let', 'var', 'if', 'else', 'for', 'while'];
    let code = '';
    for (let i = 0; i < height; i++) {
        // Occasionally add pattern-like text for realism
        if (Math.random() < 0.1 && i > 2 && i < height - 2) {
            const pattern = patterns[Math.floor(Math.random() * patterns.length)];
            code += pattern + ' '.repeat(Math.max(0, width - pattern.length));
        } else {
            for (let j = 0; j < width; j++) {
                code += chars[Math.floor(Math.random() * chars.length)];
            }
        }
        if (i < height - 1) code += '\n';
    }
    return code;
}

// Card Stream Controller
class CardStreamController {
    constructor() {
        this.container = document.getElementById('cardStream');
        this.cardLine = document.getElementById('cardLine');
        this.viewportWidth = window.innerWidth;
        this.position = this.viewportWidth; // Start at right edge - first card's left edge at viewportWidth
        this.velocity = 35; // Slower velocity
        this.direction = -1;
        this.isAnimating = true;
        this.isDragging = false;
        this.lastMouseX = 0;
        this.lastTime = performance.now();
        this.cardWidth = 300;
        this.cardGap = 80;
        this.cardIndex = 0; // Track which card index we're on
        this.cards = []; // Track card wrappers
        this.init();
    }

    init() {
        this.setupInitialCards();
        this.setupEventListeners();
        this.animate();
        this.startPeriodicUpdates();
    }

    createCardWrapper(index) {
        const wrapper = document.createElement('div');
        wrapper.className = 'card-wrapper';
        
        const subject = subjects[index % subjects.length];
        
        // Create main icon (centered)
        const mainIcon = `<i class="fa-solid ${subject.icons[0]} card-main-icon" style="font-size: 3rem; opacity: 1; position: relative; z-index: 2;"></i>`;
        
        // Create decorative icons (corners)
        const decorativeIcons = subject.icons.slice(1).map((icon, i) => {
            const positions = [
                { top: '15px', right: '15px' },
                { bottom: '15px', left: '15px' },
                { bottom: '15px', right: '15px' }
            ];
            const pos = positions[i] || positions[0];
            return `<i class="fa-solid ${icon} card-decorative-icon" style="font-size: 1.4rem; opacity: 0.6; position: absolute; top: ${pos.top || 'auto'}; bottom: ${pos.bottom || 'auto'}; left: ${pos.left || 'auto'}; right: ${pos.right || 'auto'}; z-index: 1;"></i>`;
        }).join('');
        
        // Normal card with unique design
        const normalCard = document.createElement('div');
        normalCard.className = 'subject-card subject-card-normal ' + subject.class;
        normalCard.style.background = subject.gradient;
        normalCard.innerHTML = `
            <div class="subject-card-content" style="display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; gap: 1rem; position: relative; padding: 1.5rem;">
                ${decorativeIcons}
                ${mainIcon}
                <span style="font-size: 1.5rem; font-weight: 700; z-index: 2; text-shadow: 0 2px 10px rgba(0,0,0,0.3); position: relative;">${subject.name}</span>
            </div>
        `;
        
        // Coming Soon card (revealed when scanned)
        const comingSoonCard = document.createElement('div');
        comingSoonCard.className = 'subject-card-coming-soon';
        comingSoonCard.innerHTML = `
            <div class="coming-soon-content">
                <div class="coming-soon-icon-wrapper">
                    <i class="fa-solid fa-clock"></i>
                </div>
                <h3 class="coming-soon-title"><?php echo htmlspecialchars(__('coming_soon_title', 'قريباً')); ?></h3>
                <p class="coming-soon-text"><?php echo htmlspecialchars(__('coming_soon_text', 'دروس جديدة قادمة')); ?></p>
                <div class="coming-soon-badge">
                    <i class="fa-solid fa-sparkles"></i>
                    <span><?php echo htmlspecialchars(__('coming_soon', 'قريباً')); ?></span>
                </div>
            </div>
        `;
        
        wrapper.appendChild(normalCard);
        wrapper.appendChild(comingSoonCard);
        
        return wrapper;
    }

    setupInitialCards() {
        this.cardLine.innerHTML = '';
        this.cards = [];
        this.cardIndex = 0;
        // Position = viewportWidth means first card's LEFT edge starts at viewportWidth (right edge of screen)
        // Create enough cards to fill viewport + buffer
        const cardsNeeded = Math.ceil((this.viewportWidth * 1.5) / (this.cardWidth + this.cardGap)) + 4;
        for (let i = 0; i < cardsNeeded; i++) {
            this.addCardToRight();
        }
        // Start position at viewportWidth so first card appears exactly at right edge
        this.position = this.viewportWidth;
    }

    addCardToRight() {
        const cardWrapper = this.createCardWrapper(this.cardIndex++);
        this.cardLine.appendChild(cardWrapper);
        this.cards.push(cardWrapper);
        return cardWrapper;
    }

    removeCardFromLeft() {
        if (this.cards.length > 0) {
            const cardToRemove = this.cards.shift();
            if (cardToRemove && cardToRemove.parentNode) {
                cardToRemove.parentNode.removeChild(cardToRemove);
            }
        }
    }

    setupEventListeners() {
        // Prevent text selection and drag (but don't allow user control)
        this.cardLine.addEventListener('selectstart', (e) => e.preventDefault());
        this.cardLine.addEventListener('dragstart', (e) => e.preventDefault());
        
        // Resize handler
        window.addEventListener('resize', () => this.onResize());
    }

    startDrag(e) {
        e.preventDefault();
        e.stopPropagation();
        this.isDragging = true;
        this.isAnimating = false;
        this.lastMouseX = e.clientX;
        const transform = window.getComputedStyle(this.cardLine).transform;
        if (transform !== 'none') {
            const matrix = new DOMMatrix(transform);
            this.position = matrix.m41;
        }
        this.cardLine.classList.add('dragging');
        document.body.style.overflowX = 'hidden';
        return false;
    }

    onDrag(e) {
        if (!this.isDragging) return;
        e.preventDefault();
        e.stopPropagation();
        const deltaX = e.clientX - this.lastMouseX;
        this.position += deltaX;
        this.lastMouseX = e.clientX;
        this.cardLine.style.transform = `translate3d(${this.position}px, 0, 0)`;
        this.updateCardPosition(); // This will handle recycling
        return false;
    }

    endDrag() {
        if (!this.isDragging) return;
        this.isDragging = false;
        this.cardLine.classList.remove('dragging');
        this.isAnimating = true;
        document.body.style.overflowX = '';
    }

    onWheel(e) {
        e.preventDefault();
        e.stopPropagation();
        const scrollSpeed = 15; // Slower scroll
        const delta = e.deltaY > 0 ? scrollSpeed : -scrollSpeed;
        this.position += delta;
        this.updateCardPosition();
        // Clipping will be updated in next frame
        return false;
    }

    onResize() {
        const oldViewportWidth = this.viewportWidth;
        this.viewportWidth = window.innerWidth;
        // Maintain relative position - scale position proportionally
        // If we're close to right edge, reset to new right edge
        const ratio = this.viewportWidth / oldViewportWidth;
        if (Math.abs(this.position - oldViewportWidth) < 50) {
            // Was at right edge, reset to new right edge
            this.position = this.viewportWidth;
        } else {
            // Scale position proportionally
            this.position = this.position * ratio;
        }
        this.updateCardPosition();
    }

    animate() {
        const currentTime = performance.now();
        const deltaTime = Math.min((currentTime - this.lastTime) / 1000, 0.1); // Cap at 100ms
        this.lastTime = currentTime;

        // Always animate automatically - no user control
        const targetVelocity = this.velocity;
        this.position += targetVelocity * this.direction * deltaTime;
        this.updateCardPosition();
        
        requestAnimationFrame(() => this.animate());
    }

    updateCardPosition() {
        // Card-line transform: translateX(position)
        // First card's left edge relative to viewport = position (since card-stream starts at 0)
        // To start at right edge: position = viewportWidth (first card's left edge at right edge)
        // As position decreases, cards move left
        // When first card's right edge reaches 0: position + cardWidth = 0, so position = -cardWidth
        
        // Remove cards that have completely passed the left edge (0)
        // A card is removed when its RIGHT edge passes 0 (left edge of screen)
        while (this.cards.length > 0) {
            const firstCardLeftEdge = this.position;
            const firstCardRightEdge = firstCardLeftEdge + this.cardWidth;
            
            // Remove when right edge passes left screen edge (0)
            if (firstCardRightEdge < 0) {
                this.removeCardFromLeft();
                // Adjust position to account for removed card
                this.position += (this.cardWidth + this.cardGap);
            } else {
                break;
            }
        }

        // Add cards on the right if needed
        // Cards should start appearing exactly at right edge (viewportWidth)
        if (this.cards.length > 0) {
            const rightEdge = this.viewportWidth;
            const buffer = (this.cardWidth + this.cardGap) * 3;
            
            // Keep adding cards until we have enough buffer
            while (true) {
                const firstCardLeftEdge = this.position;
                const lastCardIndex = this.cards.length - 1;
                const lastCardLeftEdge = firstCardLeftEdge + lastCardIndex * (this.cardWidth + this.cardGap);
                const lastCardRightEdge = lastCardLeftEdge + this.cardWidth;
                
                // Add card if last card's right edge is not far enough past right screen edge
                if (lastCardRightEdge < rightEdge + buffer) {
                    this.addCardToRight();
                } else {
                    break;
                }
            }
        } else {
            // If no cards, add one to start exactly at right edge
            this.addCardToRight();
        }
        
        // Keep position bounded to prevent infinite growth
        // With proper recycling, position should stay between -cardWidth and viewportWidth + buffer
        // If it gets too negative, reset (shouldn't happen but safety check)
        const maxNegativePosition = -(this.cardWidth + this.cardGap) * 20;
        if (this.position < maxNegativePosition) {
            // Reset to prevent issues - start from right edge
            this.position = this.viewportWidth;
            this.setupInitialCards();
        }
        
        // Also prevent position from growing too positive (when dragging right)
        // Max should be viewportWidth + some buffer
        const maxPositivePosition = this.viewportWidth + (this.cardWidth + this.cardGap) * 5;
        if (this.position > maxPositivePosition) {
            // Adjust position and recycle cards
            this.position = maxPositivePosition;
        }
        
        // Use transform3d for GPU acceleration
        this.cardLine.style.transform = `translate3d(${this.position}px, 0, 0)`;
        this.updateCardClipping();
    }

    updateCardClipping() {
        // Scanner is at viewport center, not container center
        const scannerX = this.viewportWidth / 2;
        const scannerWidth = 10; // Slightly wider scanner for smoother effect
        const scannerLeft = scannerX - scannerWidth / 2;
        const scannerRight = scannerX + scannerWidth / 2;
        let anyScanningActive = false;

        // Use requestAnimationFrame for smoother updates
        const wrappers = document.querySelectorAll('.card-wrapper');
        const wrapperCount = wrappers.length;
        
        for (let i = 0; i < wrapperCount; i++) {
            const wrapper = wrappers[i];
            const rect = wrapper.getBoundingClientRect();
            const cardLeft = rect.left;
            const cardRight = rect.right;
            const cardWidth = rect.width;

            const normalCard = wrapper.querySelector('.subject-card-normal');
            const comingSoonCard = wrapper.querySelector('.subject-card-coming-soon');

            if (cardLeft < scannerRight && cardRight > scannerLeft) {
                anyScanningActive = true;
                const scannerIntersectLeft = Math.max(scannerLeft - cardLeft, 0);
                const scannerIntersectRight = Math.min(scannerRight - cardLeft, cardWidth);

                // Smooth clipping with slight blur zone
                const normalClipRight = Math.min((scannerIntersectLeft / cardWidth) * 100, 100);
                const comingSoonClipLeft = Math.max((scannerIntersectRight / cardWidth) * 100, 0);

                normalCard.style.setProperty('--clip-right', `${normalClipRight}%`);
                comingSoonCard.style.setProperty('--clip-left', `${comingSoonClipLeft}%`);

                if (!wrapper.hasAttribute('data-scanned') && scannerIntersectLeft > cardWidth * 0.1) {
                    wrapper.setAttribute('data-scanned', 'true');
                    const scanEffect = document.createElement('div');
                    scanEffect.className = 'scan-effect';
                    wrapper.appendChild(scanEffect);
                    setTimeout(() => {
                        if (scanEffect.parentNode) {
                            scanEffect.parentNode.removeChild(scanEffect);
                        }
                    }, 800);
                }
            } else {
                // Reset clips smoothly when outside scanner
                if (cardRight < scannerLeft) {
                    normalCard.style.setProperty('--clip-right', '100%');
                    comingSoonCard.style.setProperty('--clip-left', '100%');
                } else if (cardLeft > scannerRight) {
                    normalCard.style.setProperty('--clip-right', '0%');
                    comingSoonCard.style.setProperty('--clip-left', '0%');
                }
                if (wrapper.hasAttribute('data-scanned')) {
                    wrapper.removeAttribute('data-scanned');
                }
            }
        }

        if (window.setScannerScanning) {
            window.setScannerScanning(anyScanningActive);
        }
    }

    startPeriodicUpdates() {
        // Update clipping in sync with animation for smoother performance
        const updateClipping = () => {
            if (!this.isDragging) {
                this.updateCardClipping();
            }
            requestAnimationFrame(updateClipping);
        };
        updateClipping();
    }
}

// Particle Scanner
class ParticleScanner {
    constructor() {
        this.canvas = document.getElementById('scannerCanvas');
        this.ctx = this.canvas.getContext('2d', { alpha: true, antialias: true });
        this.w = window.innerWidth;
        this.h = 350;
        this.particles = [];
        this.count = 0;
        this.maxParticles = 400; // More particles for richer effect
        this.scanningActive = false;
        this.lastTime = performance.now();
        this.targetIntensity = 0.8;
        this.currentIntensity = 0.8;
        this.setupCanvas();
        this.createGradientCache();
        this.initParticles();
        this.animate();
        window.addEventListener('resize', () => this.onResize());
    }

    setupCanvas() {
        this.canvas.width = this.w;
        this.canvas.height = this.h;
        this.canvas.style.width = this.w + 'px';
        this.canvas.style.height = this.h + 'px';
    }

    onResize() {
        this.w = window.innerWidth;
        this.setupCanvas();
    }

    createGradientCache() {
        this.gradientCanvas = document.createElement('canvas');
        this.gradientCtx = this.gradientCanvas.getContext('2d');
        this.gradientCanvas.width = 16;
        this.gradientCanvas.height = 16;
        const half = this.gradientCanvas.width / 2;
        const gradient = this.gradientCtx.createRadialGradient(half, half, 0, half, half, half);
        gradient.addColorStop(0, 'rgba(255, 255, 255, 1)');
        gradient.addColorStop(0.3, 'rgba(196, 181, 253, 0.8)');
        gradient.addColorStop(0.7, 'rgba(139, 92, 246, 0.4)');
        gradient.addColorStop(1, 'transparent');
        this.gradientCtx.fillStyle = gradient;
        this.gradientCtx.beginPath();
        this.gradientCtx.arc(half, half, half, 0, Math.PI * 2);
        this.gradientCtx.fill();
    }

    createParticle() {
        const lightBarX = this.w / 2;
        const intensityMultiplier = this.scanningActive ? 1.5 : 1.0;
        return {
            x: lightBarX + (Math.random() - 0.5) * 6,
            y: Math.random() * this.h,
            vx: (Math.random() * 0.6 + 0.15) * intensityMultiplier,
            vy: (Math.random() - 0.5) * 0.25,
            radius: Math.random() * 0.8 + 0.3,
            alpha: Math.random() * 0.5 + 0.5,
            decay: Math.random() * 0.015 + 0.003,
            life: 1.0,
            twinkle: Math.random() * Math.PI * 2 // For smooth twinkling
        };
    }

    initParticles() {
        for (let i = 0; i < this.maxParticles; i++) {
            this.particles[++this.count] = this.createParticle();
        }
    }

    updateParticle(particle, deltaTime) {
        particle.x += particle.vx * deltaTime * 60; // Normalize to 60fps
        particle.y += particle.vy * deltaTime * 60;
        particle.life -= particle.decay * deltaTime * 60;
        particle.twinkle += deltaTime * 2; // Smooth twinkling
        
        if (particle.x > this.w + 20 || particle.life <= 0) {
            const newP = this.createParticle();
            Object.assign(particle, newP);
        }
    }

    drawParticle(particle) {
        if (particle.life <= 0) return;
        const fadeZone = 70;
        let fadeAlpha = 1;
        if (particle.y < fadeZone) {
            fadeAlpha = Math.pow(particle.y / fadeZone, 0.5); // Smooth fade
        } else if (particle.y > this.h - fadeZone) {
            fadeAlpha = Math.pow((this.h - particle.y) / fadeZone, 0.5);
        }
        
        // Add subtle twinkling effect
        const twinkle = (Math.sin(particle.twinkle) * 0.1 + 1);
        this.ctx.globalAlpha = particle.alpha * fadeAlpha * particle.life * twinkle;
        
        this.ctx.drawImage(
            this.gradientCanvas,
            particle.x - particle.radius,
            particle.y - particle.radius,
            particle.radius * 2,
            particle.radius * 2
        );
    }

    drawLightBar() {
        const lightBarX = this.w / 2;
        const lineWidth = 4;
        
        // Smooth intensity transition
        this.currentIntensity += (this.targetIntensity - this.currentIntensity) * 0.1;
        const glowIntensity = this.scanningActive ? 4.0 : this.currentIntensity;

        // Core line with smooth gradient
        const coreGradient = this.ctx.createLinearGradient(
            lightBarX - lineWidth / 2, 0,
            lightBarX + lineWidth / 2, 0
        );
        coreGradient.addColorStop(0, 'rgba(255, 255, 255, 0)');
        coreGradient.addColorStop(0.3, `rgba(255, 255, 255, ${0.7 * glowIntensity})`);
        coreGradient.addColorStop(0.5, `rgba(255, 255, 255, ${1 * glowIntensity})`);
        coreGradient.addColorStop(0.7, `rgba(255, 255, 255, ${0.7 * glowIntensity})`);
        coreGradient.addColorStop(1, 'rgba(255, 255, 255, 0)');
        
        this.ctx.globalAlpha = 1;
        this.ctx.globalCompositeOperation = 'source-over';
        this.ctx.fillStyle = coreGradient;
        this.ctx.fillRect(lightBarX - lineWidth / 2, 0, lineWidth, this.h);

        // Glow layers with smooth transitions
        this.ctx.globalCompositeOperation = 'lighter';
        
        // Inner glow
        const glow1Gradient = this.ctx.createLinearGradient(
            lightBarX - lineWidth * 2.5, 0,
            lightBarX + lineWidth * 2.5, 0
        );
        glow1Gradient.addColorStop(0, 'rgba(139, 92, 246, 0)');
        glow1Gradient.addColorStop(0.5, `rgba(196, 181, 253, ${0.9 * glowIntensity})`);
        glow1Gradient.addColorStop(1, 'rgba(139, 92, 246, 0)');
        this.ctx.globalAlpha = this.scanningActive ? 1.0 : 0.85;
        this.ctx.fillStyle = glow1Gradient;
        this.ctx.fillRect(lightBarX - lineWidth * 2.5, 0, lineWidth * 5, this.h);
        
        // Outer glow (only when scanning)
        if (this.scanningActive) {
            const glow2Gradient = this.ctx.createLinearGradient(
                lightBarX - lineWidth * 5, 0,
                lightBarX + lineWidth * 5, 0
            );
            glow2Gradient.addColorStop(0, 'rgba(139, 92, 246, 0)');
            glow2Gradient.addColorStop(0.5, `rgba(139, 92, 246, ${0.4 * glowIntensity})`);
            glow2Gradient.addColorStop(1, 'rgba(139, 92, 246, 0)');
            this.ctx.globalAlpha = 0.6;
            this.ctx.fillStyle = glow2Gradient;
            this.ctx.fillRect(lightBarX - lineWidth * 5, 0, lineWidth * 10, this.h);
        }
    }

    render(deltaTime) {
        this.ctx.globalCompositeOperation = 'source-over';
        this.ctx.clearRect(0, 0, this.w, this.h);
        this.drawLightBar();
        this.ctx.globalCompositeOperation = 'lighter';
        
        // Update and draw particles with deltaTime
        for (let i = 1; i <= this.count; i++) {
            if (this.particles[i]) {
                this.updateParticle(this.particles[i], deltaTime);
                this.drawParticle(this.particles[i]);
            }
        }
        
        // Spawn particles smoothly
        const spawnRate = this.scanningActive ? 1.2 : 0.6;
        if (Math.random() < spawnRate && this.count < this.maxParticles) {
            this.particles[++this.count] = this.createParticle();
        }
    }

    animate() {
        const currentTime = performance.now();
        const deltaTime = Math.min((currentTime - this.lastTime) / 1000, 0.1);
        this.lastTime = currentTime;
        
        this.render(deltaTime);
        requestAnimationFrame(() => this.animate());
    }

    setScanningActive(active) {
        this.scanningActive = active;
        this.targetIntensity = active ? 1.5 : 0.8;
    }
}

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', () => {
    const cardStream = new CardStreamController();
    const particleScanner = new ParticleScanner();
    window.setScannerScanning = (active) => {
        particleScanner.setScanningActive(active);
    };
});
</script>

<?php include 'includes/footer.php'; ?>
