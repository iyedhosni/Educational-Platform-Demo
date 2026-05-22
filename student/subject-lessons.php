<?php
require_once '../config/config.php';
require_once __DIR__ . '/includes/subject_helpers.php';
require_login('student');

// Get current language
$current_lang = get_current_language();
$is_rtl = ($current_lang === 'ar');

$user_id = (int)$_SESSION['user_id'];
$subject_id = isset($_GET['subject']) ? (int)$_GET['subject'] : 0;
$chapter_id = isset($_GET['chapter']) ? (int)$_GET['chapter'] : 0;

if (!$subject_id || !$chapter_id) {
    header('Location: subject.php?id=' . ($subject_id ?: 0));
    exit();
}

$subject = get_subject_details($db, $subject_id);
if (!$subject) {
    header('Location: materials.php');
    exit();
}

$chapters = get_subject_chapters($db, $subject_id, $user_id);
$chapter = get_chapter_details($chapters, $chapter_id);
if (!$chapter) {
    header('Location: subject.php?id=' . $subject_id);
    exit();
}

$lessons = get_chapter_lessons($db, $subject_id, $chapter_id, $user_id);
$grouped = group_lessons_by_structure($lessons);
$has_access = student_has_chapter_access($chapter);

$page_title = sprintf('%s – %s', $subject['name'], $chapter['name']);

include 'includes/student_header.php';
?>

<style>
    .lessons-breadcrumb {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.95rem;
        color: #64748b;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
    }

    .lessons-breadcrumb a {
        color: var(--primary-color);
        text-decoration: none;
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        transition: background 0.2s ease, color 0.2s ease;
    }

    .lessons-breadcrumb a:hover {
        background: rgba(99, 102, 241, 0.12);
        color: #4338ca;
    }

    .lesson-layout {
        display: grid;
        gap: 1.75rem;
        grid-template-columns: minmax(0, 1fr);
        position: relative;
        padding-bottom: 2.5rem;
    }

    .lesson-layout.panel-only {
        grid-template-columns: minmax(0, 1fr);
    }

    .lesson-layout.panel-hidden {
        grid-template-columns: minmax(0, 1fr);
    }

    .lesson-content {
        position: relative;
        background: linear-gradient(135deg, #111827, #1f2937);
        color: #e2e8f0;
        border-radius: 20px;
        padding: 1.75rem;
        box-shadow: 0 24px 45px -28px rgba(15, 23, 42, 0.6);
        display: grid;
        gap: 1.25rem;
        min-height: 420px;
    }

    .lesson-content[hidden] {
        display: none !important;
    }

    .content-body {
        display: grid;
        gap: 1.25rem;
    }

    .content-header h2 {
        margin: 0;
        font-size: 1.6rem;
        color: #f8fafc;
    }

    .content-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.75rem;
        font-size: 0.95rem;
        color: #cbd5f5;
    }

    .content-meta span {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }

    .lesson-description-text {
        margin: 0;
        color: #e2e8f0;
        line-height: 1.6;
    }

    .sr-only {
        position: absolute;
        width: 1px;
        height: 1px;
        padding: 0;
        margin: -1px;
        overflow: hidden;
        clip: rect(0, 0, 0, 0);
        white-space: nowrap;
        border: 0;
    }

    .lesson-content.blurred::before {
        content: '';
        position: absolute;
        inset: 0;
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
        background: rgba(15, 23, 42, 0.85);
        border-radius: inherit;
        z-index: 9999;
        pointer-events: none;
    }

    .lesson-content.blurred::after {
        content: 'Content hidden while inactive';
        position: absolute;
        inset: 0;
        display: grid;
        place-items: center;
        font-size: 1.125rem;
        font-weight: 600;
        color: #e2e8f0;
        z-index: 10000;
        text-align: center;
        pointer-events: none;
    }

    .lesson-content.blurred > * {
        position: relative;
        z-index: 1;
        filter: blur(2px);
        opacity: 0.3;
    }
    
    .lesson-content.blurred iframe {
        pointer-events: none;
    }

    .lesson-media {
        border-radius: 16px;
        overflow: visible;
        background: #0f172a;
        width: 100%;
        aspect-ratio: 16 / 9;
    }

    .lesson-media.has-pdf-book {
        aspect-ratio: auto;
        min-height: 80vh;
    }

    .lesson-media .pdf-book-container {
        aspect-ratio: auto;
        min-height: 80vh;
        width: 100%;
        max-width: 100%;
    }
    
    @media (max-width: 768px) {
        .lesson-media .pdf-book-container {
            min-height: 60vh;
            padding: 1rem;
        }
        
        .lesson-media.has-pdf-book {
            min-height: 60vh;
        }
    }

    .lesson-media iframe,
    .lesson-media video {
        width: 100%;
        height: 100%;
        border: none;
        display: block;
        background: #000;
    }
    
    /* Video Protection Wrapper - from video-protection.css */
    .video-protection-wrapper {
        position: relative;
        width: 100%;
        height: 100%;
        -webkit-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
        user-select: none;
        -webkit-touch-callout: none;
        -webkit-tap-highlight-color: transparent;
    }
    
    /* Disable drag and drop on video elements */
    .video-protection-wrapper img,
    .video-protection-wrapper video,
    .video-protection-wrapper iframe,
    .video-protection-wrapper * {
        -webkit-user-drag: none;
        -khtml-user-drag: none;
        -moz-user-drag: none;
        -o-user-drag: none;
        user-drag: none;
        -webkit-touch-callout: none;
    }
    
    /* Plyr poster - used to block right-clicks on iframe */
    .plyr__poster {
        -webkit-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
        user-select: none;
        pointer-events: auto !important;
        z-index: 10 !important;
    }
    
    /* Keep poster blocking right-clicks even when video is paused/stopped (visually hidden but still functional) */
    .plyr--paused .plyr__poster,
    .plyr--stopped .plyr__poster {
        display: block !important;
        opacity: 0 !important;
        visibility: visible !important;
        pointer-events: auto !important;
        z-index: 10 !important;
    }
    
    /* When video is playing, poster should still block right-clicks but allow left-clicks */
    .plyr--playing .plyr__poster {
        pointer-events: auto !important;
        z-index: 10 !important;
    }
    
    /* Plyr controls - ensure they appear above the poster */
    .plyr__controls {
        z-index: 20 !important;
        position: relative;
    }
    
    /* Plyr specific protection */
    .plyr__video-embed,
    .plyr__video-wrapper {
        position: relative;
    }
    
    /* Disable text selection on iframe */
    .plyr__video-embed iframe {
        -webkit-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
        user-select: none;
        pointer-events: auto; /* Keep auto so video can play */
    }
    
    /* Prevent text selection and right-click on video area */
    .lesson-media {
        user-select: none;
        -webkit-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
        position: relative;
    }
    
    .lesson-media * {
        -webkit-touch-callout: none;
        -webkit-user-select: none;
        -khtml-user-select: none;
        -moz-user-select: none;
        -webkit-user-drag: none;
        -khtml-user-drag: none;
        -moz-user-drag: none;
        -o-user-drag: none;
        user-drag: none;
    }
    
    /* Video protection overlay */
    .video-protection-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 10000;
        background: transparent;
        pointer-events: auto;
    }
    
    /* Prevent video download */
    .lesson-media video {
        -webkit-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
        user-select: none;
        pointer-events: auto;
    }
    
    /* Hide video controls context menu */
    .lesson-media video::-webkit-media-controls {
        -webkit-user-select: none;
    }
    
    .lesson-media video::-webkit-media-controls-enclosure {
        -webkit-user-select: none;
        -ms-user-select: none;
        user-select: none;
    }

    /* Book-style PDF Reader */
    .pdf-book-container {
        width: 100%;
        min-height: 80vh;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 2rem;
        background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        border-radius: 16px;
        position: relative;
        box-sizing: border-box;
    }
    
    @media (max-width: 768px) {
        .pdf-book-container {
            min-height: 60vh;
            padding: 1rem;
            border-radius: 12px;
        }
    }
    
    @media (max-width: 480px) {
        .pdf-book-container {
            padding: 0.75rem;
            border-radius: 8px;
        }
    }

    .pdf-book-viewer {
        display: flex;
        gap: 0;
        perspective: 2000px;
        position: relative;
        width: 100%;
        max-width: 1400px;
        margin: 0 auto;
    }

    .pdf-book-spread {
        display: flex;
        gap: 0;
        width: 100%;
        justify-content: center;
        align-items: center;
        position: relative;
    }

    .pdf-book-spread.pdf-single-page {
        justify-content: center;
    }

    .pdf-page-wrapper {
        position: relative;
        flex: 1;
        max-width: 50%;
        display: flex;
        justify-content: center;
        align-items: center;
        overflow-x: auto;
        overflow-y: visible;
        box-sizing: border-box;
    }

    .pdf-page-wrapper.pdf-single-wrapper {
        max-width: 100%;
        width: 100%;
        display: flex;
        justify-content: center;
        align-items: flex-start;
        padding: 0;
    }
    
    @media (max-width: 768px) {
        .pdf-page-wrapper.pdf-single-wrapper {
            padding: 0;
        }
    }

    .pdf-page {
        width: 100%;
        max-width: 100%;
        height: auto;
        background: #fff;
        box-shadow: 
            0 0 0 1px rgba(0, 0, 0, 0.1),
            0 8px 16px rgba(0, 0, 0, 0.15),
            0 0 0 1px rgba(255, 255, 255, 0.05) inset;
        border-radius: 2px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        position: relative;
        overflow: visible;
    }

    .pdf-single-wrapper .pdf-page {
        max-width: 800px;
        margin: 0 auto;
        border-radius: 4px;
    }

    .pdf-page.left-page {
        border-top-right-radius: 0;
        border-bottom-right-radius: 0;
        margin-right: -1px;
    }

    .pdf-page.right-page {
        border-top-left-radius: 0;
        border-bottom-left-radius: 0;
        margin-left: -1px;
    }

    .pdf-page canvas {
        height: auto;
        display: block;
        background: #fff;
        max-height: none !important;
        width: 100% !important;
        max-width: 100% !important;
        box-sizing: border-box;
    }
    
    .pdf-page > * {
        width: 100%;
        max-width: 100%;
        max-height: none !important;
        box-sizing: border-box;
    }
    
    @media (max-width: 768px) {
        .pdf-page canvas {
            width: 100% !important;
            max-width: 100% !important;
            height: auto !important;
        }
    }

    .pdf-book-binding {
        position: absolute;
        left: 50%;
        top: 0;
        bottom: 0;
        width: 8px;
        background: linear-gradient(to right, 
            rgba(139, 69, 19, 0.3) 0%,
            rgba(101, 67, 33, 0.5) 50%,
            rgba(139, 69, 19, 0.3) 100%);
        transform: translateX(-50%);
        z-index: 2;
        box-shadow: 
            inset -2px 0 4px rgba(0, 0, 0, 0.3),
            inset 2px 0 4px rgba(0, 0, 0, 0.3);
    }

    .pdf-book-controls {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 1rem;
        margin-top: 2rem;
        padding: 1.25rem 2rem;
        background: rgba(15, 23, 42, 0.8);
        border-radius: 16px;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(99, 102, 241, 0.2);
        flex-wrap: wrap;
        width: 100%;
        box-sizing: border-box;
    }

    .pdf-book-controls button {
        background: rgba(99, 102, 241, 0.3);
        border: 1px solid rgba(99, 102, 241, 0.4);
        color: #e2e8f0;
        padding: 0.75rem 1.25rem;
        border-radius: 10px;
        cursor: pointer;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        white-space: nowrap;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }
    
    @media (max-width: 768px) {
        .pdf-book-controls {
            padding: 1rem;
            margin-top: 1rem;
            gap: 0.75rem;
            border-radius: 12px;
        }
        
        .pdf-book-controls button {
            padding: 0.65rem 1rem;
            font-size: 0.85rem;
            min-height: 44px; /* Better touch target */
        }
    }
    
    @media (max-width: 480px) {
        .pdf-book-controls {
            padding: 0.75rem;
            gap: 0.5rem;
            flex-direction: column;
        }
        
        .pdf-book-controls button {
            width: 100%;
            justify-content: center;
            padding: 0.75rem 1rem;
        }
    }

    .pdf-book-controls button:hover:not(:disabled) {
        background: rgba(99, 102, 241, 0.5);
        border-color: rgba(99, 102, 241, 0.6);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
    }

    .pdf-book-controls button:active:not(:disabled) {
        transform: translateY(0);
    }

    .pdf-book-controls button:disabled {
        opacity: 0.3;
        cursor: not-allowed;
    }

    .pdf-page-info {
        color: #cbd5e1;
        font-size: 0.95rem;
        font-weight: 600;
        min-width: 140px;
        text-align: center;
        padding: 0.5rem 1rem;
        background: rgba(99, 102, 241, 0.15);
        border-radius: 8px;
        border: 1px solid rgba(99, 102, 241, 0.2);
    }
    
    @media (max-width: 480px) {
        .pdf-page-info {
            min-width: auto;
            width: 100%;
            font-size: 0.85rem;
            padding: 0.5rem;
        }
    }

    .pdf-page-jump {
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .pdf-page-jump input {
        width: 60px;
        padding: 0.5rem;
        background: rgba(15, 23, 42, 0.8);
        border: 1px solid rgba(99, 102, 241, 0.3);
        border-radius: 6px;
        color: #e2e8f0;
        text-align: center;
        font-weight: 600;
        font-size: 0.9rem;
    }

    .pdf-page-jump input:focus {
        outline: none;
        border-color: rgba(99, 102, 241, 0.6);
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
    }


    .pdf-fullscreen-btn {
        background: rgba(16, 185, 129, 0.2) !important;
        border-color: rgba(16, 185, 129, 0.3) !important;
    }

    .pdf-fullscreen-btn:hover:not(:disabled) {
        background: rgba(16, 185, 129, 0.4) !important;
        border-color: rgba(16, 185, 129, 0.5) !important;
    }

    /* Hide all scrollbars when PDF is in fullscreen */
    body.pdf-fullscreen-active,
    html.pdf-fullscreen-active {
        overflow: hidden !important;
        scrollbar-width: none !important; /* Firefox */
        -ms-overflow-style: none !important; /* IE and Edge */
        position: fixed;
        width: 100%;
        height: 100%;
    }
    
    body.pdf-fullscreen-active::-webkit-scrollbar,
    html.pdf-fullscreen-active::-webkit-scrollbar {
        display: none !important; /* Chrome, Safari, Opera */
        width: 0 !important;
        height: 0 !important;
    }

    .pdf-book-container.fullscreen {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 9999;
        border-radius: 0;
        padding: 0;
        overflow: hidden;
        background: #0f172a;
        display: flex;
        flex-direction: column;
    }

    .pdf-book-container.fullscreen .pdf-book-viewer {
        width: 100%;
        max-width: 100%;
        height: 100vh;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 0;
        box-sizing: border-box;
        /* Hide scrollbars but keep scrolling functionality */
        scrollbar-width: none; /* Firefox */
        -ms-overflow-style: none; /* IE and Edge */
    }
    
    .pdf-book-container.fullscreen .pdf-book-viewer::-webkit-scrollbar {
        display: none; /* Chrome, Safari, Opera */
    }
    
    .pdf-book-container.fullscreen .pdf-book-spread {
        min-height: 100%;
        padding: 2rem;
        padding-bottom: 4rem;
        display: flex;
        align-items: flex-start;
        justify-content: center;
    }
    
    @media (max-width: 768px) {
        .pdf-book-container.fullscreen .pdf-book-spread {
            padding: 1rem;
            padding-bottom: 3rem;
        }
    }
    
    @media (max-width: 480px) {
        .pdf-book-container.fullscreen .pdf-book-spread {
            padding: 0.75rem;
            padding-bottom: 2.5rem;
        }
    }

    .pdf-book-container.fullscreen .pdf-page-wrapper {
        width: 100%;
        max-width: 100%;
        align-items: flex-start;
    }

    .pdf-book-container.fullscreen .pdf-page {
        width: 100%;
        max-width: 100%;
        margin: 0 auto;
    }

    .pdf-book-container.fullscreen .pdf-page canvas {
        width: 100% !important;
        max-width: 100% !important;
        max-height: none !important;
        height: auto !important;
    }

    .pdf-book-container.fullscreen .pdf-book-controls {
        position: fixed;
        bottom: 20px;
        left: 50%;
        transform: translateX(-50%);
        margin: 0;
        z-index: 10001;
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4);
    }
    
    @media (max-width: 768px) {
        .pdf-book-container.fullscreen .pdf-book-controls {
            bottom: 15px;
            padding: 0.75rem 1rem;
            width: calc(100% - 2rem);
            max-width: 500px;
        }
    }
    
    @media (max-width: 480px) {
        .pdf-book-container.fullscreen .pdf-book-controls {
            bottom: 10px;
            padding: 0.75rem;
            width: calc(100% - 1.5rem);
        }
    }

    .pdf-progress-bar {
        width: 100%;
        height: 4px;
        background: rgba(99, 102, 241, 0.2);
        border-radius: 2px;
        margin-top: 1rem;
        overflow: hidden;
    }

    .pdf-progress-fill {
        height: 100%;
        background: linear-gradient(90deg, #6366f1, #8b5cf6);
        border-radius: 2px;
        transition: width 0.3s ease;
        width: 0%;
    }

    .pdf-book-loading {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 500px;
        color: #cbd5e1;
        gap: 1.5rem;
    }

    .pdf-book-loading i {
        font-size: 4rem;
        animation: pulse 2s ease-in-out infinite;
        color: #6366f1;
    }

    .pdf-book-loading p {
        font-size: 1.1rem;
        font-weight: 500;
        margin: 0;
    }

    .pdf-loading-spinner {
        width: 50px;
        height: 50px;
        border: 4px solid rgba(99, 102, 241, 0.2);
        border-top-color: #6366f1;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }

    @keyframes pulse {
        0%, 100% { opacity: 0.6; transform: scale(1); }
        50% { opacity: 1; transform: scale(1.05); }
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    .pdf-page-transition {
        animation: fadeIn 0.3s ease-in;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    @media (max-width: 768px) {
        .pdf-book-container {
            padding: 1rem;
        }

        .pdf-book-spread {
            flex-direction: column;
        }

        .pdf-page-wrapper {
            max-width: 100%;
            margin-bottom: 1rem;
        }

        .pdf-page.left-page,
        .pdf-page.right-page {
            border-radius: 2px;
            margin: 0;
        }

        .pdf-book-binding {
            display: none;
        }

    }

    .lesson-actions {
        display: flex;
        gap: 0.75rem;
        flex-wrap: wrap;
    }

    .lesson-actions a {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.7rem 1.2rem;
        border-radius: 12px;
        font-weight: 600;
        text-decoration: none;
        background: #4f46e5;
        color: white;
        transition: filter 0.2s ease;
    }

    .lesson-actions a:hover {
        filter: brightness(1.05);
    }

    .content-placeholder {
        text-align: center;
        padding: 2rem 1rem;
        border-radius: 16px;
        background: rgba(15, 23, 42, 0.45);
        border: 1px dashed rgba(148, 163, 184, 0.4);
    }

    .content-placeholder h3 {
        margin-bottom: 0.75rem;
        font-size: 1.35rem;
        color: #e2e8f0;
    }

    .content-placeholder p {
        margin: 0;
        color: #cbd5f5;
    }

    .lessons-panel {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 1.75rem;
        display: grid;
        gap: 1.5rem;
        box-shadow: 0 16px 40px -28px rgba(99, 102, 241, 0.35);
        transition: transform 0.3s ease, opacity 0.3s ease;
        position: relative;
        right: auto;
        top: auto;
        width: 100%;
        max-height: none;
        overflow: visible;
        opacity: 1;
    }

    .lesson-layout.panel-hidden .lessons-panel {
        transform: translateX(110%);
        opacity: 0;
        pointer-events: none;
    }

    .lesson-layout.content-active .lessons-panel {
        position: fixed;
        top: 6rem;
        right: 2rem;
        width: min(380px, 90vw);
        max-height: calc(100vh - 7rem);
        overflow-y: auto;
        z-index: 30;
        transform: translateX(0);
        opacity: 1;
        pointer-events: auto;
    }

    .lesson-layout.content-active.panel-hidden .lessons-panel {
        transform: translateX(110%);
        pointer-events: none;
        opacity: 0;
    }

    .panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }

    .panel-actions {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .panel-header h2 {
        margin: 0;
        font-size: 1.1rem;
        color: #1f2937;
    }

    .panel-hide-btn,
    .lessons-toggle-btn {
        border: none;
        background: #f1f5f9;
        color: #475569;
        padding: 0.5rem 0.9rem;
        border-radius: 999px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        transition: background 0.2s ease, color 0.2s ease;
    }

    .panel-hide-btn:hover,
    .lessons-toggle-btn:hover {
        background: #e2e8f0;
        color: #0f172a;
    }

    .lessons-toggle-btn {
        gap: 0.45rem;
    }

    .lessons-toggle-btn i {
        margin: 0;
        font-size: 1rem;
    }

    .lessons-toggle-btn.floating-toggle {
        position: fixed;
        right: 1.25rem;
        top: 50%;
        transform: translateY(-50%);
        width: 48px;
        height: 48px;
        padding: 0;
        justify-content: center;
        box-shadow: 0 24px 45px -22px rgba(15, 23, 42, 0.45);
        background: #4338ca;
        color: #ffffff;
        z-index: 1100;
    }

    .lessons-toggle-btn.floating-toggle:hover {
        background: #3730a3;
        color: #ffffff;
    }

    .lessons-tabs {
        display: inline-flex;
        background: #f8fafc;
        padding: 0.4rem;
        border-radius: 999px;
        border: 1px solid #e2e8f0;
        gap: 0.35rem;
    }

    .lessons-tabs button {
        border: none;
        background: transparent;
        padding: 0.55rem 1.2rem;
        border-radius: 999px;
        font-size: 0.92rem;
        font-weight: 600;
        color: #475569;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .lessons-tabs button.active {
        background: #4338ca;
        color: white;
        box-shadow: 0 10px 24px -16px rgba(67, 56, 202, 0.65);
    }

    .lessons-list {
        display: grid;
        gap: 1rem;
    }

    .lesson-row {
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 1.25rem;
        transition: border 0.2s ease, box-shadow 0.2s ease;
        cursor: pointer;
        background: #ffffff;
        text-align: left;
    }

    .lesson-row:hover {
        border-color: rgba(99, 102, 241, 0.45);
        box-shadow: 0 14px 38px -28px rgba(99, 102, 241, 0.6);
    }

    .lesson-row.active {
        border-color: #4338ca;
        box-shadow: 0 18px 42px -30px rgba(67, 56, 202, 0.65);
    }

    .lesson-row.locked {
        cursor: default;
        background: #fffbeb;
        border-color: #fcd34d;
    }

    .lesson-row.locked:hover {
        box-shadow: none;
        border-color: #fcd34d;
    }

    .lesson-header {
        display: flex;
        justify-content: space-between;
        gap: 1rem;
        align-items: flex-start;
    }

    .lesson-header h3 {
        margin: 0;
        font-size: 1.05rem;
        color: #1f2937;
    }

    .lesson-duration {
        font-weight: 600;
        font-size: 0.9rem;
        color: #6366f1;
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
    }

    .lesson-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 0.6rem;
        color: #64748b;
        font-size: 0.9rem;
    }

    .lesson-description {
        margin: 0;
        color: #4b5563;
        font-size: 0.92rem;
        line-height: 1.5;
    }

    .lesson-row.locked .lesson-description,
    .lesson-row.locked .lesson-meta {
        color: #b45309;
    }

    .empty-lessons {
        text-align: center;
        padding: 3rem 1rem;
        color: #6b7280;
        border: 1px dashed #dbeafe;
        border-radius: 16px;
    }

    .empty-lessons i {
        font-size: 2.5rem;
        color: #cbd5f5;
        margin-bottom: 1rem;
    }

    @media (min-width: 1024px) {
        .lesson-layout {
            grid-template-columns: minmax(0, 1.2fr) minmax(280px, 0.8fr);
        }

        .lesson-layout.panel-hidden {
            grid-template-columns: minmax(0, 1fr);
        }

        .lesson-layout.content-active {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    @media (min-width: 1024px) {
        .lesson-layout {
            grid-template-columns: minmax(0, 1.15fr) minmax(320px, 0.85fr);
        }

        .lesson-layout.panel-only {
            grid-template-columns: minmax(0, 1fr);
        }
    }

    @media (max-width: 1024px) {
        .lesson-layout.content-active .lessons-panel {
            top: 5.5rem;
            right: 1.5rem;
            width: min(360px, 92vw);
            max-height: calc(100vh - 6rem);
        }
    }

    @media (max-width: 768px) {
        .lesson-layout {
            display: flex;
            flex-direction: column;
            gap: 1.4rem;
            padding-bottom: calc(90px + env(safe-area-inset-bottom, 0px));
        }

    .lessons-panel,
    .lesson-layout.content-active .lessons-panel {
        position: static;
        width: 100%;
        max-height: none;
        transform: none;
        box-shadow: 0 18px 38px -24px rgba(99, 102, 241, 0.35);
        border-radius: 18px;
    }

        .lesson-content {
            padding: 1.5rem;
            border-radius: 16px;
            min-height: 0;
        }

        .lessons-toggle-btn.floating-toggle {
            right: 1rem;
            top: auto;
            bottom: calc(1.4rem + env(safe-area-inset-bottom, 0px));
            transform: none;
        }

        /* Hide toggle buttons on mobile */
        .lessons-toggle-btn {
            display: none !important;
        }

        .panel-hide-btn {
            display: none !important;
        }

        .lesson-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 0.5rem;
        }

        .lesson-meta {
            gap: 0.55rem;
        }

        .lesson-meta span {
            padding: 0.3rem 0.65rem;
        }
    }

    @media (max-width: 480px) {
        .lesson-layout {
            padding-bottom: calc(110px + env(safe-area-inset-bottom, 0px));
        }

        .lesson-content {
            padding: 1.15rem;
        }

        .lessons-panel {
            padding: 1.15rem;
        }

        .lesson-media {
            border-radius: 12px;
        }

        .lessons-list {
            gap: 0.85rem;
        }
    }
    
    /* RTL Support for Lessons Panel */
    <?php if ($is_rtl): ?>
    .lesson-layout.content-active .lessons-panel {
        right: auto;
        left: 2rem;
    }
    
    .lesson-layout.panel-hidden .lessons-panel {
        transform: translateX(-110%);
    }
    
    .lesson-layout.content-active.panel-hidden .lessons-panel {
        transform: translateX(-110%);
    }
    
    .lessons-toggle-btn.floating-toggle {
        right: auto;
        left: 1.25rem;
    }
    
    @media (max-width: 1024px) {
        .lesson-layout.content-active .lessons-panel {
            right: auto;
            left: 1.5rem;
        }
    }
    
    @media (max-width: 768px) {
        .lessons-toggle-btn.floating-toggle {
            right: auto;
            left: 1rem;
        }
    }
    <?php endif; ?>
</style>

<nav class="lessons-breadcrumb">
    <a href="materials.php"><i class="fas fa-home"></i> <?php _e('materials', 'Materials'); ?></a>
    <i class="fas fa-chevron-<?php echo $is_rtl ? 'left' : 'right'; ?>"></i>
    <a href="subject.php?id=<?php echo $subject_id; ?>"><?php echo htmlspecialchars($subject['name']); ?></a>
    <i class="fas fa-chevron-<?php echo $is_rtl ? 'left' : 'right'; ?>"></i>
    <span><?php echo htmlspecialchars($chapter['name']); ?></span>
</nav>

<section class="lesson-layout panel-only" id="lesson-layout" data-access="<?php echo $has_access ? 'unlocked' : 'locked'; ?>">
    <main class="lesson-content" id="lesson-content" hidden>
        <div class="content-placeholder" id="lesson-placeholder">
            <h3><?php _e('pick_lesson_to_start', 'Pick a lesson to start'); ?></h3>
            <p><?php _e('select_lesson_description', 'Select a lesson from the list of courses or exercises to view the content here.'); ?></p>
        </div>

        <article class="content-body" id="lesson-body" hidden>
            <header class="content-header">
                <h2 id="lesson-title"></h2>
                <div class="content-meta" id="lesson-meta"></div>
            </header>
            <p class="lesson-description-text" id="lesson-description" hidden></p>
            <div class="lesson-media" id="lesson-media"></div>
        </article>
    </main>

    <aside class="lessons-panel" id="lessons-panel">
        <div class="panel-header">
            <h2><?php _e('lessons', 'Lessons'); ?></h2>
            <div class="panel-actions">
                <button type="button" class="panel-hide-btn" id="hide-lessons-button" aria-controls="lessons-panel">
                    <i class="fas fa-angle-<?php echo $is_rtl ? 'left' : 'right'; ?>"></i> <?php _e('hide', 'Hide'); ?>
                </button>
            </div>
        </div>
        <div class="lessons-tabs" role="tablist">
            <button type="button" class="active" data-structure="course" aria-selected="true"><?php _e('courses', 'Courses'); ?></button>
            <button type="button" data-structure="exercise" aria-selected="false"><?php _e('exercises', 'Exercises'); ?></button>
        </div>
        <div class="lessons-list" id="lessons-list"></div>
    </aside>
    <button type="button" class="lessons-toggle-btn" id="show-lessons-button" aria-controls="lessons-panel" aria-expanded="true" style="display:none;">
        <i class="fas fa-list-ul" aria-hidden="true"></i>
        <span class="sr-only"><?php _e('show_lessons', 'Show lessons'); ?></span>
    </button>
</section>

<!-- PDF.js Library for Book-style PDF Reader -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script>
    // Configure PDF.js worker
    if (typeof pdfjsLib !== 'undefined') {
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    }
</script>

<script>
    const lessonsData = {
        course: <?php echo json_encode(array_values($grouped['course'])); ?>,
        exercise: <?php echo json_encode(array_values($grouped['exercise'])); ?>
    };
    const lessonProgressCache = {};
    Object.values(lessonsData).forEach(list => {
        (list || []).forEach(lesson => {
            lessonProgressCache[lesson.id] = {
                percentage: Number(lesson.progress_percentage ?? 0) || 0,
                status: lesson.progress_status || 'not_started',
                timeSpent: Number(lesson.time_spent_minutes ?? 0) || 0
            };
        });
    });
    function getLessonProgressData(lessonId) {
        if (!lessonProgressCache[lessonId]) {
            lessonProgressCache[lessonId] = {
                percentage: 0,
                status: 'not_started',
                timeSpent: 0
            };
        }
        return lessonProgressCache[lessonId];
    }
    const hasAccess = <?php echo $has_access ? 'true' : 'false'; ?>;
    
    // Translation strings
    const translations = {
        lesson: <?php echo json_encode(__('lesson', 'Lesson')); ?>,
        previewLessons: <?php echo json_encode(__('preview_lessons', 'Preview lessons')); ?>
    };

    const lessonLayout = document.getElementById('lesson-layout');
    const lessonsPanel = document.getElementById('lessons-panel');
    const lessonsList = document.getElementById('lessons-list');
    const tabButtons = document.querySelectorAll('.lessons-tabs button');
    const hideLessonsButton = document.getElementById('hide-lessons-button');
    const showLessonsButton = document.getElementById('show-lessons-button');

    const lessonContent = document.getElementById('lesson-content');
    const lessonPlaceholder = document.getElementById('lesson-placeholder');
    const lessonBody = document.getElementById('lesson-body');
    const lessonTitle = document.getElementById('lesson-title');
    const lessonMeta = document.getElementById('lesson-meta');
    const lessonDescription = document.getElementById('lesson-description');
    const lessonMedia = document.getElementById('lesson-media');

    const defaultPlaceholderHTML = lessonPlaceholder.innerHTML;

    let activeStructure = 'course';
    let activeLessonId = null;

    const mobileThreshold = 768;

    let blurTimeout = null;

    function clearBlurTimer(reason = '') {
        if (blurTimeout) {
            clearTimeout(blurTimeout);
            blurTimeout = null;
        }
    }

    function applyBlur(reason) {
        if (!lessonContent || lessonContent.hidden) {
            return;
        }
        if (!lessonContent.classList.contains('blurred')) {
            lessonContent.classList.add('blurred');
        }
    }

    function removeBlur(reason) {
        if (!lessonContent) return;
        if (lessonContent.classList.contains('blurred')) {
            lessonContent.classList.remove('blurred');
        }
    }

    function scheduleBlur(delay, reason) {
        clearBlurTimer(reason);
        blurTimeout = setTimeout(() => {
            blurTimeout = null;
            const stillHidden = document.hidden || document.visibilityState === 'hidden' || !document.hasFocus();
            if (stillHidden) {
                applyBlur(reason);
            }
        }, delay);
    }

    function disableLessonsToggle() {
        showLessonsButton.classList.remove('floating-toggle');
        showLessonsButton.style.display = 'none';
        showLessonsButton.setAttribute('aria-expanded', 'true');
    }

    function enableLessonsToggle() {
        // Don't show toggle button on mobile (CSS will hide it anyway, but this prevents inline style)
        if (window.innerWidth <= mobileThreshold) {
            showLessonsButton.style.display = 'none';
        } else {
            showLessonsButton.style.display = 'inline-flex';
        }
        showLessonsButton.classList.add('floating-toggle');
        showLessonsButton.setAttribute('aria-expanded', 'false');
    }

    function shouldUseFloatingToggle() {
        return window.innerWidth > mobileThreshold;
    }

    function updateToggleVisibility() {
        const panelIsHidden = lessonLayout.classList.contains('panel-hidden');

        if (shouldUseFloatingToggle()) {
            if (panelIsHidden) {
                enableLessonsToggle();
            } else {
                disableLessonsToggle();
            }
        } else {
            if (panelIsHidden) {
                enableLessonsToggle();
            } else {
                disableLessonsToggle();
            }
        }
    }

    updateToggleVisibility();

    window.addEventListener('resize', () => {
        updateToggleVisibility();
        if (window.innerWidth <= mobileThreshold) {
            lessonLayout.classList.remove('panel-hidden');
        }
    });

    tabButtons.forEach(button => {
        button.addEventListener('click', () => {
            if (button.dataset.structure === activeStructure) return;
            tabButtons.forEach(btn => {
                btn.classList.remove('active');
                btn.setAttribute('aria-selected', 'false');
            });
            button.classList.add('active');
            button.setAttribute('aria-selected', 'true');
            activeStructure = button.dataset.structure;
            activeLessonId = null;
            renderLessons();
            expandLessonsPanel();
        });
    });

    hideLessonsButton.addEventListener('click', () => {
        collapseLessonsPanel();
        showLessonsButton.focus();
    });

    showLessonsButton.addEventListener('click', () => {
        expandLessonsPanel();
        hideLessonsButton.focus();
    });

    function collapseLessonsPanel() {
        lessonLayout.classList.add('panel-hidden');
        if (document.activeElement && lessonsPanel.contains(document.activeElement)) {
            document.activeElement.blur();
        }
        updateToggleVisibility();
        if (window.innerWidth <= mobileThreshold) {
            lessonLayout.classList.remove('panel-hidden');
        }
    }

    function expandLessonsPanel() {
        lessonLayout.classList.remove('panel-hidden');
        updateToggleVisibility();
        if (lessonLayout.classList.contains('content-active')) {
            lessonLayout.classList.remove('panel-only');
        } else {
            lessonLayout.classList.add('panel-only');
        }
    }

    function collapseSidebarForLesson() {
        const sidebar = document.getElementById('sidebar');
        const mainContent = document.getElementById('mainContent');
        if (!sidebar || !mainContent) return;

        if (window.innerWidth <= 768) {
            sidebar.classList.remove('mobile-open');
            return;
        }

        if (!sidebar.classList.contains('collapsed')) {
            sidebar.classList.add('collapsed');
        }
        if (!mainContent.classList.contains('sidebar-collapsed')) {
            mainContent.classList.add('sidebar-collapsed');
        }
        try {
            localStorage.setItem('sidebarCollapsed', 'true');
        } catch (error) {
            // Ignore storage errors (private mode, etc.)
        }
    }

    function renderLessons() {
        const current = lessonsData[activeStructure] || [];
        lessonsList.innerHTML = '';

        if (!current.length) {
            lessonsList.innerHTML = `
                <div class="empty-lessons">
                    <i class="fas fa-info-circle"></i>
                    <p>No ${activeStructure === 'course' ? 'courses' : 'exercises'} available for this chapter yet.</p>
                </div>
            `;
            resetContent();
            return;
        }

        current.forEach(lesson => {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'lesson-row' + (hasAccess ? '' : ' locked');
            item.dataset.lessonId = lesson.id;
            item.innerHTML = `
                <div class="lesson-header">
                    <h3>${escapeHtml(lesson.title)}</h3>
                    <span class="lesson-duration"><i class="far fa-clock"></i>${formatDuration(lesson.duration_minutes)}</span>
                </div>
                <div class="lesson-meta">
                    <span><i class="fas ${getTypeIcon(lesson.content_type)}"></i>${formatLessonType(lesson.content_type)}</span>
                    ${lesson.order_index ? `<span><i class="fas fa-hashtag"></i>${translations.lesson} ${lesson.order_index}</span>` : ''}
                    ${lesson.is_preview ? `<span><i class="fas fa-eye"></i>${translations.previewLessons}</span>` : ''}
                </div>
            `;

            if (lesson.id === activeLessonId) {
                item.classList.add('active');
            }

            if (hasAccess) {
                item.addEventListener('click', () => selectLesson(lesson, item));
            } else {
                item.addEventListener('click', () => showLockedMessage());
            }

            lessonsList.appendChild(item);
        });

        if (!hasAccess) {
            showLockedMessage();
        } else if (!activeLessonId) {
            resetContent();
        }
    }

    let progressTrackingInterval = null;
    let lessonStartTime = null;
    let currentLessonId = null;
    let lastUpdateTime = null;
    let currentLessonProgress = 0;
    let pendingTimeMs = 0;

    function selectLesson(lesson, element) {
        // Stop tracking previous lesson
        if (currentLessonId && progressTrackingInterval) {
            stopProgressTracking();
        }

        activeLessonId = lesson.id;
        currentLessonId = lesson.id;
        currentLessonProgress = getLessonProgressData(lesson.id).percentage;
        document.querySelectorAll('.lesson-row').forEach(row => row.classList.remove('active'));
        element.classList.add('active');
        lessonLayout.classList.remove('panel-only');
        lessonLayout.classList.add('content-active');
        lessonContent.hidden = false;
        renderLessonContent(lesson);
        collapseLessonsPanel();
        
        // Start tracking progress for this lesson
        startProgressTracking(lesson.id);
    }

    function startProgressTracking(courseId) {
        lessonStartTime = Date.now();
        lastUpdateTime = Date.now();
        pendingTimeMs = 0;
        const cache = getLessonProgressData(courseId);
        currentLessonProgress = cache.percentage;
        
        // Update progress immediately when lesson is opened
        const initialProgress = Math.max(currentLessonProgress, 5);
        updateProgress(courseId, initialProgress, 0);
        
        // Update progress every 30 seconds
        progressTrackingInterval = setInterval(() => {
            const now = Date.now();
            const deltaMs = now - lastUpdateTime;
            pendingTimeMs += deltaMs;
            const totalTimeSpentMinutes = (now - lessonStartTime) / 60000;
            
            // Estimate progress based on time spent (assuming average lesson is 30 minutes)
            const estimatedProgress = Math.min(95, Math.round((totalTimeSpentMinutes / 30) * 100));
            const cacheData = getLessonProgressData(courseId);
            const nextProgress = Math.max(cacheData.percentage, estimatedProgress);
            
            let incrementalMinutes = 0;
            if (pendingTimeMs >= 60000) {
                incrementalMinutes = Math.floor(pendingTimeMs / 60000);
                pendingTimeMs -= incrementalMinutes * 60000;
            }
            
            if (nextProgress > cacheData.percentage || incrementalMinutes > 0) {
                updateProgress(courseId, nextProgress, incrementalMinutes);
            }
            
            lastUpdateTime = now;
        }, 30000); // Every 30 seconds
    }

    function stopProgressTracking() {
        if (progressTrackingInterval) {
            clearInterval(progressTrackingInterval);
            progressTrackingInterval = null;
        }
        
        if (currentLessonId && lessonStartTime && lastUpdateTime) {
            const now = Date.now();
            pendingTimeMs += now - lastUpdateTime;
            let remainingMinutes = 0;
            if (pendingTimeMs > 0) {
                remainingMinutes = Math.ceil(pendingTimeMs / 60000);
                pendingTimeMs = 0;
            }
            if (remainingMinutes > 0) {
                updateProgress(currentLessonId, null, remainingMinutes);
            }
        }
        
        lessonStartTime = null;
        lastUpdateTime = null;
        currentLessonId = null;
    }

    function updateProgress(courseId, progressPercentage, timeSpentMinutes = 0) {
        // If progressPercentage is null, use current progress from the lesson
        const cache = getLessonProgressData(courseId);
        if (progressPercentage === null || typeof progressPercentage === 'undefined') {
            progressPercentage = cache.percentage;
        }
        progressPercentage = Math.max(progressPercentage, cache.percentage);

        const payload = {
            course_id: courseId,
            progress_percentage: progressPercentage,
            time_spent_minutes: timeSpentMinutes
        };
        console.debug('[Progress] Sending update', payload);

        fetch('api/update-progress.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(payload)
        })
        .then(response => response.json())
        .then(data => {
            console.debug('[Progress] Response', data);
            
            // Check if session was invalidated (single device restriction)
            if (data.logout === true) {
                // Session was invalidated, redirect to login
                const logoutReason = data.logout_reason || 'You have been logged out because you logged in from another device';
                alert(logoutReason);
                window.location.href = '../../login.php?logout_reason=' + encodeURIComponent(logoutReason);
                return;
            }
            
            if (data.success) {
                const updatedPercentage = typeof data.progress_percentage === 'number'
                    ? data.progress_percentage
                    : progressPercentage;
                lessonProgressCache[courseId] = {
                    percentage: updatedPercentage,
                    status: data.status || cache.status,
                    timeSpent: (cache.timeSpent || 0) + (timeSpentMinutes || 0)
                };
                currentLessonProgress = lessonProgressCache[courseId].percentage;
                if (data.status === 'completed') {
                    // Lesson completed - stop tracking
                    stopProgressTracking();
                }
            }
        })
        .catch(error => {
            console.error('Error updating progress:', error);
        });
    }

    // Track video completion for YouTube videos
    function trackVideoProgress(iframe) {
        if (!iframe || !iframe.src.includes('youtube.com')) return;
        
        // YouTube API would be needed for precise tracking
        // For now, we'll use a simple time-based approach
        // This is a placeholder - you can enhance with YouTube API
    }

    // Stop tracking when page is unloaded
    window.addEventListener('beforeunload', () => {
        stopProgressTracking();
    });

    // Stop tracking when tab becomes hidden
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            // Pause tracking but don't stop completely
            // Resume when tab becomes visible again
        }
    });

    function renderLessonContent(lesson) {
        lessonPlaceholder.hidden = true;
        lessonPlaceholder.innerHTML = defaultPlaceholderHTML;

        lessonBody.hidden = false;
        lessonTitle.textContent = lesson.title || 'Lesson';
        
        // Check if lesson has PDF for download button placement
        const hasPdf = lesson.pdf_url || (lesson.content_type === 'pdf' && lesson.content_url);
        
        lessonMeta.innerHTML = `
            <span><i class="fas ${getTypeIcon(lesson.content_type)}"></i>${formatLessonType(lesson.content_type)}</span>
            ${lesson.duration_minutes ? `<span><i class="far fa-clock"></i>${formatDuration(lesson.duration_minutes)}</span>` : ''}
        `;

        if (lesson.description) {
            lessonDescription.textContent = lesson.description;
            lessonDescription.hidden = false;
        } else {
            lessonDescription.textContent = '';
            lessonDescription.hidden = true;
        }

        lessonMedia.innerHTML = '';
        lessonMedia.classList.remove('has-pdf-book');
        const mediaResult = createLessonMediaElement(lesson);
        if (mediaResult) {
            // Append video element if it exists
            if (mediaResult.videoElement) {
                lessonMedia.appendChild(mediaResult.videoElement);
                // Add class if it's a PDF book container
                if (mediaResult.videoElement.classList && mediaResult.videoElement.classList.contains('pdf-book-container')) {
                    lessonMedia.classList.add('has-pdf-book');
                }
                
                // Track video progress if it's a video
                if (lesson.content_type === 'video' && mediaResult.videoElement.tagName === 'IFRAME') {
                    trackVideoProgress(mediaResult.videoElement);
                }
            }
            
            // Append PDF download button to lesson header (top right) instead of after media
            if (mediaResult.pdfButton) {
                // Find the content-header element
                const headerContainer = document.querySelector('.content-header');
                if (headerContainer) {
                    // Ensure header has flex layout to position button on the right
                    if (!headerContainer.style.display || headerContainer.style.display === 'block') {
                        headerContainer.style.cssText = 'display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap;';
                    }
                    
                    // Create a wrapper for title and meta on the left
                    let leftSection = headerContainer.querySelector('.header-left');
                    if (!leftSection) {
                        leftSection = document.createElement('div');
                        leftSection.className = 'header-left';
                        leftSection.style.cssText = 'flex: 1; min-width: 0;';
                        
                        // Move title and meta into left section
                        const title = headerContainer.querySelector('h2');
                        const meta = headerContainer.querySelector('.content-meta');
                        if (title) {
                            headerContainer.insertBefore(leftSection, title);
                            leftSection.appendChild(title);
                        }
                        if (meta) {
                            leftSection.appendChild(meta);
                        }
                    }
                    
                    // Append download button to header (right side)
                    headerContainer.appendChild(mediaResult.pdfButton);
                } else {
                    // Fallback: append to lessonMedia if header not found
                    lessonMedia.appendChild(mediaResult.pdfButton);
                }
            }
        } else {
            lessonMedia.innerHTML = `
                <div class="content-placeholder">
                    <h3>Unable to embed this lesson</h3>
                    <p>We couldn't display this content inline. Use the button below to open it in a new tab.</p>
                </div>
            `;
        }
        collapseSidebarForLesson();
    }

    function showLockedMessage() {
        lessonBody.hidden = true;
        lessonMedia.innerHTML = '';
        lessonPlaceholder.hidden = false;
        lessonLayout.classList.remove('panel-only');
        lessonLayout.classList.add('content-active');
        lessonContent.hidden = false;
        lessonPlaceholder.innerHTML = `
            <h3><?php echo htmlspecialchars(__('unlock_to_start_learning', 'Unlock to start learning')); ?></h3>
            <p><?php echo htmlspecialchars(__('activate_pack_unlock_chapter', 'Activate your pack to watch the videos and download the resources inside this chapter.')); ?></p>
            <div class="lesson-actions" style="justify-content:center;margin-top:1.4rem;">
                <a href="activate-pack.php">
                    <i class="fas fa-unlock"></i><?php echo htmlspecialchars(__('unlock_this_chapter', 'Unlock this chapter')); ?>
                </a>
            </div>
        `;
        activeLessonId = null;
    }

    function resetContent() {
        if (!hasAccess) {
            showLockedMessage();
            return;
        }
        activeLessonId = null;
        lessonBody.hidden = true;
        lessonMedia.innerHTML = '';
        lessonPlaceholder.hidden = false;
        lessonPlaceholder.innerHTML = defaultPlaceholderHTML;
        if (!lessonLayout.classList.contains('content-active')) {
            lessonLayout.classList.add('panel-only');
            lessonContent.hidden = true;
            disableLessonsToggle();
        }
    }

    // Book-style PDF Viewer
    function createBookStylePDFViewer(pdfUrl, title) {
        const container = document.createElement('div');
        container.className = 'pdf-book-container';
        
        // Only skip PDF.js if it's completely unavailable
        // Try book viewer for all PDFs - it will fallback to iframe on error
        if (typeof pdfjsLib === 'undefined') {
            container.innerHTML = `
                <div class="pdf-book-loading">
                    <i class="fas fa-file-pdf"></i>
                    <p><?php _e('loading_document', 'Loading document...'); ?></p>
                </div>
            `;
            // Use iframe viewer when PDF.js is unavailable
            setTimeout(function() {
                container.innerHTML = `
                    <iframe 
                        src="${getDocumentViewerUrl(pdfUrl)}" 
                        style="width: 100%; height: 80vh; border: none; border-radius: 16px; background: #0f172a;"
                        title="${escapeHtml(title)}">
                    </iframe>
                `;
            }, 100);
            return container;
        }

        container.innerHTML = `
            <div class="pdf-book-loading">
                <div class="pdf-loading-spinner"></div>
                <i class="fas fa-book-open"></i>
                <p><?php _e('loading_book', 'Loading document...'); ?></p>
                <div class="pdf-progress-bar">
                    <div class="pdf-progress-fill" id="pdf-load-progress"></div>
                </div>
            </div>
        `;

        let pdfDoc = null;
        let currentPage = 1;
        let totalPages = 0;
        let pageRendering = false;
        let pageNumPending = null;
        let pageNumPendingTarget = null;
        let isFullscreen = false;

        // Configure PDF.js with CORS support and progress tracking
        const loadingTask = pdfjsLib.getDocument({
            url: pdfUrl,
            cMapUrl: 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/cmaps/',
            cMapPacked: true,
            withCredentials: false
        });

        // Track loading progress
        loadingTask.onProgress = function(progress) {
            if (progress.total > 0) {
                const percent = Math.round((progress.loaded / progress.total) * 100);
                const progressBar = container.querySelector('#pdf-load-progress');
                if (progressBar) {
                    progressBar.style.width = percent + '%';
                }
            }
        };

        loadingTask.promise.then(function(pdf) {
            pdfDoc = pdf;
            totalPages = pdf.numPages;
            
            // Create enhanced book viewer structure with more controls
            container.innerHTML = `
                <div class="pdf-book-viewer">
                    <div class="pdf-book-spread pdf-single-page">
                        <div class="pdf-page-wrapper pdf-single-wrapper">
                            <div class="pdf-page" id="pdf-current-page"></div>
                        </div>
                    </div>
                </div>
                <div class="pdf-progress-bar">
                    <div class="pdf-progress-fill" id="pdf-read-progress" style="width: ${Math.round((currentPage / totalPages) * 100)}%"></div>
                </div>
                <div class="pdf-book-controls">
                    <button id="pdf-prev-btn" aria-label="<?php _e('previous_page', 'Previous page'); ?>">
                        <i class="fas fa-chevron-<?php echo $is_rtl ? 'right' : 'left'; ?>"></i> <?php _e('previous', 'Previous'); ?>
                    </button>
                    <div class="pdf-page-info" id="pdf-page-info"><?php echo str_replace(['{current}', '{total}'], ['${currentPage}', '${totalPages}'], __('page_of', 'Page {current} of {total}')); ?></div>
                    <div class="pdf-page-jump">
                        <input type="number" id="pdf-page-jump-input" min="1" max="${totalPages}" value="${currentPage}" style="display: none;">
                        <button id="pdf-page-jump-btn" title="<?php _e('jump_to_page', 'Jump to page'); ?>">
                            <i class="fas fa-arrow-right"></i>
                        </button>
                    </div>
                    <button id="pdf-next-btn" aria-label="<?php _e('next_page', 'Next page'); ?>">
                        <?php _e('next', 'Next'); ?> <i class="fas fa-chevron-<?php echo $is_rtl ? 'left' : 'right'; ?>"></i>
                    </button>
                    <button id="pdf-fullscreen-btn" class="pdf-fullscreen-btn" title="<?php _e('fullscreen', 'Fullscreen'); ?>">
                        <i class="fas fa-expand"></i>
                    </button>
                </div>
            `;

            const currentPageElement = container.querySelector('#pdf-current-page');
            const prevBtn = container.querySelector('#pdf-prev-btn');
            const nextBtn = container.querySelector('#pdf-next-btn');
            const pageInfo = container.querySelector('#pdf-page-info');
            const pageJumpInput = container.querySelector('#pdf-page-jump-input');
            const pageJumpBtn = container.querySelector('#pdf-page-jump-btn');
            const fullscreenBtn = container.querySelector('#pdf-fullscreen-btn');
            const readProgress = container.querySelector('#pdf-read-progress');

            function renderPage(pageNum, targetElement) {
                if (!targetElement) return;
                
                pageRendering = true;
                pdfDoc.getPage(pageNum).then(function(page) {
                    let finalScale;
                    const viewer = container.querySelector('.pdf-book-viewer');
                    const pageWrapper = container.querySelector('.pdf-page-wrapper');
                    const isSinglePage = container.querySelector('.pdf-single-wrapper');
                    
                    if (isFullscreen) {
                        // In fullscreen, use 100% width of screen
                        const screenWidth = viewer ? viewer.offsetWidth : window.innerWidth;
                        const baseViewport = page.getViewport({ scale: 1.0 });
                        finalScale = (screenWidth - 80) / baseViewport.width; // 80px for padding
                    } else {
                        // Normal view: calculate scale based on container width
                        const containerWidth = pageWrapper ? pageWrapper.offsetWidth : 600;
                        // On mobile, use smaller padding
                        const padding = window.innerWidth <= 768 ? 20 : 40;
                        const baseMaxWidth = isSinglePage ? Math.min(800, containerWidth - padding) : containerWidth - padding;
                        const baseViewport = page.getViewport({ scale: 1.0 });
                        finalScale = Math.min((baseMaxWidth) / baseViewport.width, 2.0);
                    }
                    
                    const scaledViewport = page.getViewport({ scale: finalScale });
                    
                    const canvas = document.createElement('canvas');
                    const context = canvas.getContext('2d');
                    canvas.height = scaledViewport.height;
                    canvas.width = scaledViewport.width;
                    
                    // Calculate aspect ratio to maintain proper height
                    const aspectRatio = scaledViewport.height / scaledViewport.width;
                    
                    // Set width to 100% and calculate height based on aspect ratio
                    canvas.style.width = '100%';
                    canvas.style.maxWidth = '100%';
                    // Use aspect-ratio CSS property for better browser support, with fallback
                    canvas.style.aspectRatio = `${scaledViewport.width} / ${scaledViewport.height}`;
                    canvas.style.height = 'auto';
                    canvas.style.display = 'block';

                    const renderContext = {
                        canvasContext: context,
                        viewport: scaledViewport
                    };
                    const renderTask = page.render(renderContext);

                    renderTask.promise.then(function() {
                        // Append canvas to target element after rendering completes with smooth transition
                        if (targetElement) {
                            targetElement.innerHTML = '';
                            targetElement.classList.add('pdf-page-transition');
                            targetElement.appendChild(canvas);
                            
                            // #region agent log
                            setTimeout(() => {
                                const computedStyle = window.getComputedStyle(canvas);
                                const targetComputed = window.getComputedStyle(targetElement);
                                const pageWrapper = targetElement.closest('.pdf-page-wrapper');
                                const viewer = container.querySelector('.pdf-book-viewer');
                                const logData = {
                                    canvasNaturalWidth: canvas.width,
                                    canvasNaturalHeight: canvas.height,
                                    canvasDisplayWidth: canvas.offsetWidth,
                                    canvasDisplayHeight: canvas.offsetHeight,
                                    canvasComputedWidth: computedStyle.width,
                                    canvasComputedHeight: computedStyle.height,
                                    canvasAspectRatio: computedStyle.aspectRatio,
                                    targetElementHeight: targetElement.offsetHeight,
                                    targetComputedHeight: targetComputed.height,
                                    pageWrapperHeight: pageWrapper?.offsetHeight,
                                    viewerHeight: viewer?.offsetHeight,
                                    viewerScrollHeight: viewer?.scrollHeight,
                                    isFullscreen
                                };
                                console.log('[DEBUG] After append:', logData);
                                fetch('http://127.0.0.1:7242/ingest/86dd300f-cea6-499a-8a48-f359dcc3cf37',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({location:'subject-lessons.php:renderPage:after-append',message:'Canvas dimensions after append',data:logData,timestamp:Date.now(),sessionId:'debug-session',runId:'run1',hypothesisId:'A,B,C,D,E'})}).catch(()=>{});
                            }, 100);
                            // #endregion
                            
                            // Remove transition class after animation
                            setTimeout(() => {
                                targetElement.classList.remove('pdf-page-transition');
                            }, 300);
                        }
                        pageRendering = false;
                        
                        // Update read progress
                        if (readProgress && totalPages > 0) {
                            const progress = Math.round((currentPage / totalPages) * 100);
                            readProgress.style.width = progress + '%';
                        }
                        if (pageNumPending !== null && pageNumPendingTarget) {
                            const pendingPage = pageNumPending;
                            const pendingTarget = pageNumPendingTarget;
                            pageNumPending = null;
                            pageNumPendingTarget = null;
                            renderPage(pendingPage, pendingTarget);
                        }
                    }).catch(function(error) {
                        console.error('Error rendering page:', error);
                        pageRendering = false;
                        if (targetElement) {
                            targetElement.innerHTML = '<p style="padding: 2rem; color: #ef4444; text-align: center;">Error loading page</p>';
                        }
                    });
                }).catch(function(error) {
                    console.error('Error getting page:', error);
                    pageRendering = false;
                    if (targetElement) {
                        targetElement.innerHTML = '<p style="padding: 2rem; color: #ef4444; text-align: center;">Error loading page</p>';
                    }
                });

                // Show loading indicator while rendering
                if (targetElement) {
                    targetElement.innerHTML = '<div style="padding: 2rem; text-align: center; color: #cbd5e1;"><i class="fas fa-spinner fa-spin"></i> <?php _e('loading', 'Loading...'); ?></div>';
                }
            }

            function queueRenderPage(pageNum, targetElement) {
                if (pageRendering) {
                    pageNumPending = pageNum;
                    pageNumPendingTarget = targetElement;
                } else {
                    renderPage(pageNum, targetElement);
                }
            }

            function updatePages() {
                // Render single page
                if (currentPage <= totalPages && currentPageElement) {
                    queueRenderPage(currentPage, currentPageElement);
                } else if (currentPageElement) {
                    currentPageElement.innerHTML = '';
                }

                // Update controls
                if (prevBtn) prevBtn.disabled = currentPage <= 1;
                if (nextBtn) nextBtn.disabled = currentPage >= totalPages;
                if (pageInfo) {
                    const pageOfText = <?php echo json_encode(__('page_of', 'Page {current} of {total}')); ?>;
                    pageInfo.textContent = pageOfText.replace('{current}', currentPage).replace('{total}', totalPages);
                }
                if (pageJumpInput) {
                    pageJumpInput.value = currentPage;
                    pageJumpInput.max = totalPages;
                }
                
                // Scroll page into view smoothly (only in normal view, not fullscreen)
                if (currentPageElement && !isFullscreen) {
                    currentPageElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
                } else if (currentPageElement && isFullscreen) {
                    // In fullscreen, ensure viewer is scrolled to show top of page
                    const viewer = container.querySelector('.pdf-book-viewer');
                    if (viewer) {
                        // Find the page element's position relative to viewer
                        const pageRect = currentPageElement.getBoundingClientRect();
                        const viewerRect = viewer.getBoundingClientRect();
                        const scrollOffset = pageRect.top - viewerRect.top + viewer.scrollTop;
                        // Scroll to show top of page with some padding
                        viewer.scrollTop = Math.max(0, scrollOffset - 20);
                        console.log('[DEBUG] Fullscreen scroll adjusted, scrollTop:', viewer.scrollTop, 'pageRect.top:', pageRect.top, 'viewerRect.top:', viewerRect.top);
                    }
                }
            }


            function toggleFullscreen() {
                if (!isFullscreen) {
                    container.classList.add('fullscreen');
                    document.body.classList.add('pdf-fullscreen-active');
                    document.documentElement.classList.add('pdf-fullscreen-active'); // Also add to html
                    fullscreenBtn.innerHTML = '<i class="fas fa-compress"></i>';
                    fullscreenBtn.title = <?php echo json_encode(__('exit_fullscreen', 'Exit Fullscreen')); ?>;
                    isFullscreen = true;
                    // Initialize drag functionality
                    initDragToScroll();
                    // Scroll to top when entering fullscreen
                    setTimeout(() => {
                        const viewer = container.querySelector('.pdf-book-viewer');
                        if (viewer) {
                            viewer.scrollTop = 0;
                        }
                    }, 150);
                } else {
                    container.classList.remove('fullscreen');
                    document.body.classList.remove('pdf-fullscreen-active');
                    document.documentElement.classList.remove('pdf-fullscreen-active'); // Also remove from html
                    fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i>';
                    fullscreenBtn.title = <?php echo json_encode(__('fullscreen', 'Fullscreen')); ?>;
                    isFullscreen = false;
                }
                // Re-render to adjust to new size
                setTimeout(() => {
                    if (currentPageElement && currentPage <= totalPages) {
                        queueRenderPage(currentPage, currentPageElement);
                    }
                }, 100);
            }

            // Drag to scroll functionality
            let isDragging = false;
            let dragStartY = 0;
            let scrollStartY = 0;

            function initDragToScroll() {
                if (!isFullscreen) return;
                
                const viewer = container.querySelector('.pdf-book-viewer');
                if (!viewer) return;
                
                // Ensure viewer can scroll and starts at top
                viewer.scrollTop = 0;

                // Mouse events
                viewer.addEventListener('mousedown', function(e) {
                    // Don't drag if clicking on buttons or links
                    if (e.target.closest('button') || e.target.closest('a')) {
                        return;
                    }
                    // Allow dragging on canvas/PDF area
                    if (!e.target.closest('canvas') && !e.target.closest('.pdf-page')) {
                        return;
                    }
                    
                    isDragging = true;
                    dragStartY = e.clientY;
                    scrollStartY = viewer.scrollTop;
                    viewer.style.cursor = 'grabbing';
                    viewer.style.userSelect = 'none';
                    e.preventDefault();
                });

                document.addEventListener('mousemove', function(e) {
                    if (!isDragging || !isFullscreen) return;
                    
                    const deltaY = dragStartY - e.clientY;
                    viewer.scrollTop = scrollStartY + deltaY;
                    e.preventDefault();
                });

                document.addEventListener('mouseup', function() {
                    if (isDragging) {
                        isDragging = false;
                        if (viewer) {
                            viewer.style.cursor = 'grab';
                            viewer.style.userSelect = '';
                        }
                    }
                });

                // Touch events for mobile
                let touchStartY = 0;
                let touchScrollStartY = 0;
                let touchDragging = false;

                viewer.addEventListener('touchstart', function(e) {
                    if (e.touches.length !== 1) return;
                    touchDragging = true;
                    touchStartY = e.touches[0].clientY;
                    touchScrollStartY = viewer.scrollTop;
                }, { passive: true });

                viewer.addEventListener('touchmove', function(e) {
                    if (!touchDragging || e.touches.length !== 1) return;
                    const deltaY = touchStartY - e.touches[0].clientY;
                    viewer.scrollTop = touchScrollStartY + deltaY;
                }, { passive: false });

                viewer.addEventListener('touchend', function() {
                    touchDragging = false;
                }, { passive: true });

                // Set initial cursor
                viewer.style.cursor = 'grab';
            }

            function jumpToPage() {
                if (pageJumpInput) {
                    if (pageJumpInput.style.display === 'none') {
                        // Show input
                        pageJumpInput.style.display = 'block';
                        pageJumpInput.focus();
                        pageJumpInput.select();
                    } else {
                        // Jump to page
                        const targetPage = parseInt(pageJumpInput.value);
                        if (targetPage >= 1 && targetPage <= totalPages) {
                            currentPage = targetPage;
                            updatePages();
                            pageJumpInput.style.display = 'none';
                        } else {
                            pageJumpInput.value = currentPage;
                            pageJumpInput.style.display = 'none';
                        }
                    }
                }
            }

            function onPrevPage() {
                if (currentPage <= 1) return;
                currentPage -= 1; // Go back 1 page
                updatePages();
            }

            function onNextPage() {
                if (currentPage >= totalPages) return;
                currentPage += 1; // Go forward 1 page
                updatePages();
            }

            // Attach event listeners
            prevBtn.addEventListener('click', onPrevPage);
            nextBtn.addEventListener('click', onNextPage);
            if (fullscreenBtn) fullscreenBtn.addEventListener('click', toggleFullscreen);
            if (pageJumpBtn) pageJumpBtn.addEventListener('click', jumpToPage);
            if (pageJumpInput) {
                pageJumpInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        jumpToPage();
                    } else if (e.key === 'Escape') {
                        pageJumpInput.style.display = 'none';
                        pageJumpInput.value = currentPage;
                    }
                });
                pageJumpInput.addEventListener('blur', function() {
                    if (pageJumpInput.value < 1 || pageJumpInput.value > totalPages) {
                        pageJumpInput.value = currentPage;
                    }
                    pageJumpInput.style.display = 'none';
                });
            }

            // Keyboard navigation
            const keyboardHandler = function(e) {
                if (!container.parentElement || container.parentElement.hidden) return;
                // Don't handle if user is typing in input
                if (document.activeElement && document.activeElement.tagName === 'INPUT') return;
                
                if (e.key === 'ArrowLeft' || (e.key === 'ArrowLeft' && e.shiftKey)) {
                    e.preventDefault();
                    onPrevPage();
                } else if (e.key === 'ArrowRight' || (e.key === 'ArrowRight' && e.shiftKey)) {
                    e.preventDefault();
                    onNextPage();
                } else if (e.key === 'f' || e.key === 'F') {
                    e.preventDefault();
                    toggleFullscreen();
                } else if (e.key === 'g' || e.key === 'G') {
                    e.preventDefault();
                    if (pageJumpInput) {
                        pageJumpInput.style.display = 'block';
                        pageJumpInput.focus();
                        pageJumpInput.select();
                    }
                }
            };
            document.addEventListener('keydown', keyboardHandler);
            
            // Touch gestures for mobile (swipe left/right to navigate)
            let touchStartX = 0;
            let touchEndX = 0;
            const touchHandler = function(e) {
                if (e.type === 'touchstart') {
                    touchStartX = e.changedTouches[0].screenX;
                } else if (e.type === 'touchend') {
                    touchEndX = e.changedTouches[0].screenX;
                    const swipeDistance = touchStartX - touchEndX;
                    const minSwipeDistance = 50;
                    
                    if (Math.abs(swipeDistance) > minSwipeDistance) {
                        if (swipeDistance > 0) {
                            // Swipe left - next page
                            onNextPage();
                        } else {
                            // Swipe right - previous page
                            onPrevPage();
                        }
                    }
                }
            };
            
            if (currentPageElement) {
                currentPageElement.addEventListener('touchstart', touchHandler, { passive: true });
                currentPageElement.addEventListener('touchend', touchHandler, { passive: true });
            }

            // Clean up event listener when container is removed
            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    if (mutation.removedNodes.length > 0) {
                        for (let i = 0; i < mutation.removedNodes.length; i++) {
                            if (mutation.removedNodes[i] === container || (mutation.removedNodes[i].nodeType === 1 && mutation.removedNodes[i].contains(container))) {
                                document.removeEventListener('keydown', keyboardHandler);
                                observer.disconnect();
                            }
                        }
                    }
                });
            });
            observer.observe(document.body, { childList: true, subtree: true });

            // Initial render - render immediately and also after a short delay to ensure DOM is ready
            updatePages();
            setTimeout(function() {
                // Re-render in case DOM wasn't ready
                if (currentPageElement && !currentPageElement.querySelector('canvas')) {
                    updatePages();
                }
            }, 100);
        }).catch(function(error) {
            // Log error but don't show it to user - silently fallback to iframe
            console.warn('PDF.js failed to load PDF, using fallback viewer:', error.message || error);
            container.innerHTML = `
                <iframe 
                    src="${getDocumentViewerUrl(pdfUrl)}" 
                    style="width: 100%; height: 80vh; border: none; border-radius: 16px; background: #0f172a;"
                    title="${escapeHtml(title)}">
                </iframe>
            `;
        });

        return container;
    }

    function createDocumentIframe(url, title) {
        const wrapper = document.createElement('div');
        wrapper.className = 'pdf-book-container';
        wrapper.innerHTML = `
            <iframe
                src="${getDocumentViewerUrl(url)}"
                title="${escapeHtml(title)}"
                style="width: 100%; height: 80vh; border: none; border-radius: 16px; background: #0f172a;">
            </iframe>
        `;
        return wrapper;
    }

    function isDirectPdfUrl(url) {
        if (!url) return false;
        const normalized = url.split('?')[0];
        return /\.pdf$/i.test(normalized);
    }

    function createLessonMediaElement(lesson) {
        // Use video_url if available, otherwise fallback to content_url for backward compatibility
        const videoUrl = lesson.video_url || (lesson.content_type === 'video' ? lesson.content_url : '') || '';
        const pdfUrl = lesson.pdf_url || (lesson.content_type === 'pdf' ? lesson.content_url : '') || '';
        
        const result = {
            videoElement: null,
            pdfButton: null
        };
        
        // Add video if available
        if (videoUrl && isSafeUrl(videoUrl)) {
            // Check for YouTube URL
            const youtubeMatch = videoUrl.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|v\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
            if (youtubeMatch) {
                const videoId = youtubeMatch[1];
                // Store video ID in obfuscated format
                const obfuscatedId = btoa(videoId).split('').reverse().join('');
                
                const wrapper = document.createElement('div');
                wrapper.className = 'video-protection-wrapper';
                wrapper.style.cssText = 'position: relative; width: 100%; height: 100%;';
                
                const container = document.createElement('div');
                container.className = 'plyr__video-embed';
                container.setAttribute('data-plyr-provider', 'youtube');
                // Use obfuscated ID, decode when needed
                container.setAttribute('data-plyr-embed-id', obfuscatedId);
                
                wrapper.appendChild(container);
                
                // Decode and set actual video ID when initializing
                setTimeout(() => {
                    if (typeof Plyr !== 'undefined') {
                        // Decode the obfuscated ID
                        const decodedId = atob(obfuscatedId.split('').reverse().join(''));
                        container.setAttribute('data-plyr-embed-id', decodedId);
                        
                        const player = new Plyr(container, {
                            controls: ['play-large', 'play', 'progress', 'current-time', 'mute', 'volume', 'settings', 'fullscreen'],
                            settings: ['quality', 'speed'],
                            keyboard: { focused: true, global: false },
                            tooltips: { controls: true, seek: true },
                            youtube: {
                                noCookie: true,
                                rel: 0,
                                modestbranding: 1,
                                iv_load_policy: 3
                            }
                        });
                        
                        // Block right-click on wrapper and poster
                        player.on('ready', function() {
                            // Block right-click on wrapper (works even when poster is hidden)
                            wrapper.addEventListener('contextmenu', function(e) {
                                // Allow right-click on Plyr controls
                                if (e.target.closest('.plyr__controls') || 
                                    e.target.closest('.plyr__control') ||
                                    e.target.closest('.plyr__menu') ||
                                    e.target.closest('button')) {
                                    return true;
                                }
                                e.preventDefault();
                                e.stopPropagation();
                                e.stopImmediatePropagation();
                                return false;
                            }, true);
                            
                            wrapper.addEventListener('mousedown', function(e) {
                                // Allow clicks on Plyr controls
                                if (e.target.closest('.plyr__controls') || 
                                    e.target.closest('.plyr__control') ||
                                    e.target.closest('.plyr__menu') ||
                                    e.target.closest('button')) {
                                    return true;
                                }
                                
                                if (e.button === 2) { // Right mouse button
                                    e.preventDefault();
                                    e.stopPropagation();
                                    e.stopImmediatePropagation();
                                    return false;
                                }
                            }, true);
                            
                            // Find the poster element and block right-clicks on it
                            const poster = wrapper.querySelector('.plyr__poster');
                            if (poster) {
                                // Keep poster blocking right-clicks even when hidden
                                poster.addEventListener('contextmenu', (e) => {
                                    e.preventDefault();
                                    e.stopPropagation();
                                    e.stopImmediatePropagation();
                                    return false;
                                }, true);
                                
                                poster.addEventListener('mousedown', function(e) {
                                    if (e.button === 2) { // Right mouse button
                                        e.preventDefault();
                                        e.stopPropagation();
                                        e.stopImmediatePropagation();
                                        return false;
                                    }
                                }, true);
                                
                                // Allow left-clicks to pass through to video
                                poster.addEventListener('click', function(e) {
                                    if (e.button === 0 || e.button === undefined) {
                                        // Left-click - let it pass through
                                        return true;
                                    }
                                }, false);
                            }
                            
                            // Also block right-click on the iframe
                            const iframe = wrapper.querySelector('iframe');
                            if (iframe) {
                                iframe.addEventListener('contextmenu', (e) => {
                                    e.preventDefault();
                                    e.stopPropagation();
                                    e.stopImmediatePropagation();
                                    return false;
                                }, true);
                            }
                            
                            // Monitor for poster removal - if poster is deleted, remove iframe
                            const posterObserver = new MutationObserver(function(mutations) {
                                mutations.forEach(function(mutation) {
                                    mutation.removedNodes.forEach(function(node) {
                                        if (node.nodeType === 1 && node.classList && node.classList.contains('plyr__poster')) {
                                            // Poster was removed - verify it's actually gone
                                            const posterStillExists = document.body.contains(node) || wrapper.contains(node);
                                            if (!posterStillExists) {
                                                // Poster was actually removed - remove iframe as security measure
                                                const iframe = wrapper.querySelector('iframe');
                                                const plyrContainer = wrapper.querySelector('.plyr__video-embed');
                                                if (iframe) iframe.remove();
                                                if (plyrContainer) plyrContainer.remove();
                                                if (container) container.remove();
                                                wrapper.innerHTML = '<div style="padding: 20px; text-align: center; color: #ef4444;"><p>Video access has been restricted due to security violation.</p></div>';
                                                posterObserver.disconnect();
                                            }
                                        }
                                    });
                                });
                                
                                // Also check if poster still exists periodically
                                const currentPoster = wrapper.querySelector('.plyr__poster');
                                if (!currentPoster && wrapper.contains(container)) {
                                    // Poster doesn't exist but container does - remove iframe
                                    const iframe = wrapper.querySelector('iframe');
                                    const plyrContainer = wrapper.querySelector('.plyr__video-embed');
                                    if (iframe) iframe.remove();
                                    if (plyrContainer) plyrContainer.remove();
                                    if (container) container.remove();
                                    wrapper.innerHTML = '<div style="padding: 20px; text-align: center; color: #ef4444;"><p>Video access has been restricted due to security violation.</p></div>';
                                    posterObserver.disconnect();
                                }
                            });
                            
                            // Observe the wrapper for poster removal
                            posterObserver.observe(wrapper, {
                                childList: true,
                                subtree: true
                            });
                            
                            // Initialize video protection
                            if (typeof initVideoProtection === 'function') {
                                initVideoProtection({
                                    disableRightClick: true,
                                    disableKeyboardShortcuts: true,
                                    disableTextSelection: true,
                                    disableDragDrop: true,
                                    disableCopyPaste: true,
                                    detectDevTools: false,
                                    showConsoleWarning: false
                                });
                            }
                        });
                        
                        // Fallback: initialize protection after delay if ready event doesn't fire
                        setTimeout(() => {
                            const poster = wrapper.querySelector('.plyr__poster');
                            if (poster) {
                                poster.addEventListener('contextmenu', (e) => {
                                    e.preventDefault();
                                    e.stopPropagation();
                                    return false;
                                }, true);
                            }
                            
                            if (typeof initVideoProtection === 'function') {
                                initVideoProtection();
                            }
                        }, 2000);
                    }
                }, 100);
                
                result.videoElement = wrapper;
            } else {
                // Check for Vimeo URL
                const vimeoMatch = videoUrl.match(/(?:vimeo\.com\/|player\.vimeo\.com\/video\/)(\d+)/);
                if (vimeoMatch) {
                    const videoId = vimeoMatch[1];
                    // Store video ID in obfuscated format
                    const obfuscatedId = btoa(videoId).split('').reverse().join('');
                    
                    const wrapper = document.createElement('div');
                    wrapper.className = 'video-protection-wrapper';
                    wrapper.style.cssText = 'position: relative; width: 100%; height: 100%;';
                    
                    const container = document.createElement('div');
                    container.className = 'plyr__video-embed';
                    container.setAttribute('data-plyr-provider', 'vimeo');
                    // Use obfuscated ID, decode when needed
                    container.setAttribute('data-plyr-embed-id', obfuscatedId);
                    
                    wrapper.appendChild(container);
                    
                    // Decode and set actual video ID when initializing
                    setTimeout(() => {
                        if (typeof Plyr !== 'undefined') {
                            // Decode the obfuscated ID
                            const decodedId = atob(obfuscatedId.split('').reverse().join(''));
                            container.setAttribute('data-plyr-embed-id', decodedId);
                            
                            const player = new Plyr(container, {
                                controls: ['play-large', 'play', 'progress', 'current-time', 'mute', 'volume', 'settings', 'fullscreen'],
                                settings: ['quality', 'speed'],
                                keyboard: { focused: true, global: false },
                                tooltips: { controls: true, seek: true }
                            });
                            
                            // Block right-click on wrapper and poster
                            player.on('ready', function() {
                                // Block right-click on wrapper (works even when poster is hidden)
                                wrapper.addEventListener('contextmenu', function(e) {
                                    // Allow right-click on Plyr controls
                                    if (e.target.closest('.plyr__controls') || 
                                        e.target.closest('.plyr__control') ||
                                        e.target.closest('.plyr__menu') ||
                                        e.target.closest('button')) {
                                        return true;
                                    }
                                    e.preventDefault();
                                    e.stopPropagation();
                                    e.stopImmediatePropagation();
                                    return false;
                                }, true);
                                
                                wrapper.addEventListener('mousedown', function(e) {
                                    // Allow clicks on Plyr controls
                                    if (e.target.closest('.plyr__controls') || 
                                        e.target.closest('.plyr__control') ||
                                        e.target.closest('.plyr__menu') ||
                                        e.target.closest('button')) {
                                        return true;
                                    }
                                    
                                    if (e.button === 2) { // Right mouse button
                                        e.preventDefault();
                                        e.stopPropagation();
                                        e.stopImmediatePropagation();
                                        return false;
                                    }
                                }, true);
                                
                                // Find the poster element and block right-clicks on it
                                const poster = wrapper.querySelector('.plyr__poster');
                                if (poster) {
                                    // Keep poster blocking right-clicks even when hidden
                                    poster.addEventListener('contextmenu', (e) => {
                                        e.preventDefault();
                                        e.stopPropagation();
                                        e.stopImmediatePropagation();
                                        return false;
                                    }, true);
                                    
                                    poster.addEventListener('mousedown', function(e) {
                                        if (e.button === 2) { // Right mouse button
                                            e.preventDefault();
                                            e.stopPropagation();
                                            e.stopImmediatePropagation();
                                            return false;
                                        }
                                    }, true);
                                    
                                    // Allow left-clicks to pass through to video
                                    poster.addEventListener('click', function(e) {
                                        if (e.button === 0 || e.button === undefined) {
                                            // Left-click - let it pass through
                                            return true;
                                        }
                                    }, false);
                                }
                                
                                // Also block right-click on the iframe
                                const iframe = wrapper.querySelector('iframe');
                                if (iframe) {
                                    iframe.addEventListener('contextmenu', (e) => {
                                        e.preventDefault();
                                        e.stopPropagation();
                                        e.stopImmediatePropagation();
                                        return false;
                                    }, true);
                                }
                                
                                // Monitor for poster removal - if poster is deleted, remove iframe
                                const posterObserver = new MutationObserver(function(mutations) {
                                    mutations.forEach(function(mutation) {
                                        mutation.removedNodes.forEach(function(node) {
                                            if (node.nodeType === 1 && node.classList && node.classList.contains('plyr__poster')) {
                                                // Poster was removed - verify it's actually gone
                                                const posterStillExists = document.body.contains(node) || wrapper.contains(node);
                                                if (!posterStillExists) {
                                                    // Poster was actually removed - remove iframe as security measure
                                                    const iframe = wrapper.querySelector('iframe');
                                                    const plyrContainer = wrapper.querySelector('.plyr__video-embed');
                                                    if (iframe) iframe.remove();
                                                    if (plyrContainer) plyrContainer.remove();
                                                    if (container) container.remove();
                                                    wrapper.innerHTML = '<div style="padding: 20px; text-align: center; color: #ef4444;"><p>Video access has been restricted due to security violation.</p></div>';
                                                    posterObserver.disconnect();
                                                }
                                            }
                                        });
                                    });
                                    
                                    // Also check if poster still exists periodically
                                    const currentPoster = wrapper.querySelector('.plyr__poster');
                                    if (!currentPoster && wrapper.contains(container)) {
                                        // Poster doesn't exist but container does - remove iframe
                                        const iframe = wrapper.querySelector('iframe');
                                        const plyrContainer = wrapper.querySelector('.plyr__video-embed');
                                        if (iframe) iframe.remove();
                                        if (plyrContainer) plyrContainer.remove();
                                        if (container) container.remove();
                                        wrapper.innerHTML = '<div style="padding: 20px; text-align: center; color: #ef4444;"><p>Video access has been restricted due to security violation.</p></div>';
                                        posterObserver.disconnect();
                                    }
                                });
                                
                                // Observe the wrapper for poster removal
                                posterObserver.observe(wrapper, {
                                    childList: true,
                                    subtree: true
                                });
                                
                                // Initialize video protection
                                if (typeof initVideoProtection === 'function') {
                                    initVideoProtection({
                                        disableRightClick: true,
                                        disableKeyboardShortcuts: true,
                                        disableTextSelection: true,
                                        disableDragDrop: true,
                                        disableCopyPaste: true,
                                        detectDevTools: false,
                                        showConsoleWarning: false
                                    });
                                }
                            });
                            
                            // Fallback: initialize protection after delay if ready event doesn't fire
                            setTimeout(() => {
                                const poster = wrapper.querySelector('.plyr__poster');
                                if (poster) {
                                    poster.addEventListener('contextmenu', (e) => {
                                        e.preventDefault();
                                        e.stopPropagation();
                                        return false;
                                    }, true);
                                }
                                
                                if (typeof initVideoProtection === 'function') {
                                    initVideoProtection();
                                }
                            }, 2000);
                        }
                    }, 100);
                    
                    result.videoElement = wrapper;
                }
            }
            
            // HTML5 video
            if (isStreamableVideo(videoUrl)) {
                // Create wrapper to hide URL and add protection
                const wrapper = document.createElement('div');
                wrapper.className = 'video-protection-wrapper';
                wrapper.style.cssText = 'position: relative; width: 100%; height: 100%;';
                
                const video = document.createElement('video');
                // Don't set src directly - use data attribute and load via JavaScript
                video.setAttribute('data-video-url', btoa(videoUrl)); // Base64 encode to hide URL
                video.controls = true;
                video.playsInline = true;
                video.className = 'plyr-video';
                video.setAttribute('controlsList', 'nodownload noplaybackrate');
                video.setAttribute('disablePictureInPicture', 'true');
                video.setAttribute('disableRemotePlayback', 'true');
                video.style.cssText = 'width: 100%; height: 100%;';
                
                // Load video source after element is in DOM (prevents URL in source)
                const loadVideoSource = () => {
                    try {
                        const encodedUrl = video.getAttribute('data-video-url');
                        if (encodedUrl) {
                            const decodedUrl = atob(encodedUrl);
                            video.src = decodedUrl;
                            // Remove data attribute after loading
                            video.removeAttribute('data-video-url');
                        }
                    } catch (e) {
                        console.error('Video load error');
                    }
                };
                
                // Add protection overlay with click blocking - only block top edge
                // Create top blocker to prevent "Copy link" button clicks
                const topBlocker = document.createElement('div');
                topBlocker.style.cssText = 'position: absolute; top: 0; left: 0; right: 0; height: 15%; z-index: 10001; background: transparent; pointer-events: auto;';
                topBlocker.addEventListener('click', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    return false;
                }, true);
                topBlocker.addEventListener('contextmenu', (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    return false;
                });
                
                // Prevent drag
                video.addEventListener('dragstart', (e) => {
                    e.preventDefault();
                    return false;
                });
                
                video.addEventListener('loadstart', loadVideoSource);
                
                wrapper.appendChild(video);
                wrapper.appendChild(topBlocker);
                
                // Add DOM manipulation protection - remove video if protection divs are deleted
                // Only watch the wrapper itself, not parent nodes
                const wrapperObserver = new MutationObserver(function(mutations) {
                    // Check if topBlocker still exists in the DOM
                    const blockerStillExists = document.body.contains(topBlocker) || wrapper.contains(topBlocker);
                    const wrapperStillExists = document.body.contains(wrapper);
                    
                    if (!blockerStillExists && wrapperStillExists) {
                        // Top blocker was actually removed - this is a violation
                        if (video) video.remove();
                        wrapper.innerHTML = '<div style="padding: 20px; text-align: center; color: #ef4444;"><p>Video access has been restricted due to security violation.</p></div>';
                        wrapperObserver.disconnect();
                        return;
                    }
                    
                    // Check if wrapper itself was removed
                    if (!wrapperStillExists) {
                        wrapperObserver.disconnect();
                        return;
                    }
                    
                    // Check for direct removal of protection elements from wrapper
                    mutations.forEach(function(mutation) {
                        mutation.removedNodes.forEach(function(node) {
                            if (node === topBlocker || node === video) {
                                // Verify it's actually removed, not just moved
                                if (!document.body.contains(node) && !wrapper.contains(node)) {
                                    // Protection or video removed - remove everything
                                    if (video) video.remove();
                                    wrapper.innerHTML = '<div style="padding: 20px; text-align: center; color: #ef4444;"><p>Video access has been restricted due to security violation.</p></div>';
                                    wrapperObserver.disconnect();
                                }
                            }
                        });
                    });
                });
                
                wrapperObserver.observe(wrapper, {
                    childList: true,
                    subtree: false // Only watch direct children, not deep subtree
                });
                
                // Initialize Plyr after appending to DOM
                setTimeout(() => {
                    if (typeof Plyr !== 'undefined') {
                        const player = new Plyr(video, {
                            controls: ['play-large', 'play', 'progress', 'current-time', 'mute', 'volume', 'settings', 'fullscreen'],
                            settings: ['quality', 'speed'],
                            keyboard: { focused: true, global: false },
                            tooltips: { controls: true, seek: true },
                            download: false // Disable download button
                        });
                        
                        // Additional protection: prevent video URL extraction from Plyr
                        if (player.media) {
                            Object.defineProperty(player.media, 'src', {
                                get: function() { return ''; },
                                set: function() {},
                                configurable: false
                            });
                        }
                    }
                }, 100);
                
                result.videoElement = wrapper;
            }
        }
        
        // Handle PDF content - display inline viewer if content_type is 'pdf', otherwise just show download button
        if (pdfUrl) {
            // If this is a PDF lesson (content_type === 'pdf'), display it inline
            if (lesson.content_type === 'pdf') {
                // Build the full PDF URL for viewing
                let fullPdfUrl = pdfUrl;
                if (!pdfUrl.startsWith('http://') && !pdfUrl.startsWith('https://')) {
                    // Relative path - convert to absolute URL for PDF.js compatibility
                    if (pdfUrl.startsWith('/')) {
                        // Absolute path from root
                        fullPdfUrl = window.location.origin + pdfUrl;
                    } else {
                        // Relative path - build absolute URL
                        // Get base path (student directory)
                        const currentPath = window.location.pathname;
                        const basePath = currentPath.substring(0, currentPath.lastIndexOf('/'));
                        // Build absolute URL
                        fullPdfUrl = window.location.origin + basePath + '/../' + pdfUrl;
                    }
                }
                // If it's already http:// or https://, use as-is
                
                // Create PDF viewer to display PDF inline
                const pdfViewer = createBookStylePDFViewer(fullPdfUrl, lesson.title || 'PDF Document');
                result.videoElement = pdfViewer; // Use videoElement property to display PDF viewer
            }
            
            // Always add PDF download button (for both PDF lessons and PDF attachments to video lessons)
            const pdfButtonContainer = document.createElement('div');
            pdfButtonContainer.style.cssText = 'display: flex; justify-content: flex-end; padding: 0; margin: 0;';
            
            const downloadButton = document.createElement('a');
            
            // Handle both local files and external URLs for download
            if (pdfUrl.startsWith('uploads/lessons/pdfs/') || pdfUrl.startsWith('assets/')) {
                // Local file - use download handler
                downloadButton.href = '../' + pdfUrl;
            } else if (pdfUrl.startsWith('http://') || pdfUrl.startsWith('https://')) {
                // External URL
                downloadButton.href = pdfUrl;
            } else if (pdfUrl.startsWith('/')) {
                // Absolute path from root
                downloadButton.href = '..' + pdfUrl;
            } else {
                // Relative path
                downloadButton.href = '../' + pdfUrl;
            }
            
            downloadButton.download = lesson.title ? lesson.title.replace(/[^a-z0-9]/gi, '_') + '.pdf' : 'lesson.pdf';
            downloadButton.target = '_blank';
            downloadButton.rel = 'noopener noreferrer';
            downloadButton.className = 'btn btn-primary';
            downloadButton.style.cssText = 'display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.5rem; background: #ef4444; color: white; text-decoration: none; border-radius: 8px; font-weight: 500; transition: background 0.2s;';
            downloadButton.innerHTML = '<i class="fas fa-download"></i> <?php echo htmlspecialchars(__("download_pdf", "Download PDF")); ?>';
            downloadButton.onmouseover = function() { this.style.background = '#dc2626'; };
            downloadButton.onmouseout = function() { this.style.background = '#ef4444'; };
            
            pdfButtonContainer.appendChild(downloadButton);
            result.pdfButton = pdfButtonContainer;
        }
        
        // Return result object if it has content, otherwise return null
        if (result.videoElement || result.pdfButton) {
            return result;
        }

        return null;
    }

    function formatLessonType(type) {
        if (!type) return <?php echo json_encode(__('lesson', 'Lesson')); ?>;
        return type.charAt(0).toUpperCase() + type.slice(1);
    }

    function getTypeIcon(type) {
        switch (type) {
            case 'video': return 'fa-play-circle';
            case 'pdf': return 'fa-file-pdf';
            case 'text': return 'fa-file-alt';
            case 'exercise': return 'fa-pencil-alt';
            default: return 'fa-book';
        }
    }

    function formatDuration(minutes) {
        const value = parseInt(minutes, 10);
        if (!value || Number.isNaN(value) || value <= 0) return <?php echo json_encode(__('no_duration', 'No duration')); ?>;
        const hours = Math.floor(value / 60);
        const mins = value % 60;
        if (!hours) return `${mins}m`;
        if (!mins) return `${hours}h`;
        return `${hours}h ${mins}m`;
    }

    function escapeHtml(value) {
        if (value === null || value === undefined) return '';
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function escapeAttribute(value) {
        if (!value) return '';
        return escapeHtml(encodeURI(value));
    }

    function getYouTubeEmbedUrl(url) {
        const match = url.match(/(?:youtube\.com\/(?:watch\?v=|embed\/|v\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/);
        if (!match) return null;
        
        // Add privacy and restriction parameters to prevent direct YouTube access
        const videoId = match[1];
        const params = new URLSearchParams({
            'rel': '0',                    // Don't show related videos
            'modestbranding': '1',         // Hide YouTube logo
            'controls': '1',              // Show controls
            'showinfo': '0',              // Hide video info (deprecated but still works)
            'iv_load_policy': '3',        // Disable annotations
            'fs': '1',                    // Allow fullscreen
            'cc_load_policy': '0',        // Don't show captions by default
            'disablekb': '0',             // Allow keyboard controls
            'playsinline': '1'            // Play inline on mobile
        });
        
        return `https://www.youtube.com/embed/${videoId}?${params.toString()}`;
    }

    function isStreamableVideo(url) {
        return /\.(mp4|webm|ogg)(\?|$)/i.test(url);
    }

    function getDocumentViewerUrl(url) {
        if (/\/preview(\?|$)/.test(url)) return url;
        if (url.includes('docs.google.com') || url.includes('drive.google.com')) {
            return url.replace(/\/view(\?|$)/, '/preview$1');
        }
        return `https://docs.google.com/gview?url=${encodeURIComponent(url)}&embedded=true`;
    }

    function isSafeUrl(url) {
        return /^https?:\/\//i.test(url) || url.startsWith('//');
    }

    // Auto-blur/blackout when tab loses focus

    // Manual test function (for debugging)
    window.testBlur = function() {
        if (lessonContent) {
            lessonContent.classList.toggle('blurred');
        }
    };

    document.addEventListener('visibilitychange', () => {
        const isHidden = document.hidden;

        if (!lessonContent) {
            return;
        }

        // Only apply blur if lesson content is visible (not hidden)
        if (lessonContent.hidden) {
            return;
        }

        clearBlurTimer('visibilitychange');

        if (isHidden) {
            scheduleBlur(200, 'visibilitychange-hidden');
        } else {
            // Immediately remove blur when tab regains focus
            removeBlur('visibilitychange-visible');
        }
    });

    window.addEventListener('blur', () => {
        // Check if there's an iframe in the lesson content
        const hasIframe = lessonContent && lessonContent.querySelector('iframe') !== null;
        
        if (!lessonContent || lessonContent.hidden) return;
        
        // If document is hidden, blur immediately (user switched tabs)
        if (document.hidden || document.visibilityState === 'hidden') {
            scheduleBlur(0, 'window-blur-hidden');
            return;
        }
        
        // If there's an iframe and document is still visible, use a longer delay
        // to distinguish between iframe click (focus returns quickly) vs leaving browser
        if (hasIframe) {
            // Use a longer delay - if focus returns within this time, it's likely an iframe click
            scheduleBlur(500, 'window-blur-visible-iframe');
        } else {
            scheduleBlur(250, 'window-blur-visible');
        }
    });

    window.addEventListener('focus', () => {
        clearBlurTimer('window-focus');
        removeBlur('window-focus');
    });

    // Prevent YouTube video from being opened directly
    // Block attempts to open YouTube links
    document.addEventListener('click', function(e) {
        const target = e.target;
        const anchor = target.closest('a');
        
        // Check if clicking on a YouTube link
        if (anchor && (anchor.href.includes('youtube.com') || anchor.href.includes('youtu.be'))) {
            // Only block if it's not the embed iframe itself
            if (!target.closest('.youtube-video-wrapper')) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        }
    }, true);
    
    // Prevent keyboard shortcuts that might open YouTube
    document.addEventListener('keydown', function(e) {
        // Prevent Ctrl/Cmd + K (common for opening links)
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            const activeElement = document.activeElement;
            if (activeElement && activeElement.closest('.youtube-video-wrapper')) {
                e.preventDefault();
                return false;
            }
        }
    });
    
    // Monitor for attempts to extract video ID from iframe
    const originalConsoleLog = console.log;
    console.log = function(...args) {
        // Allow normal console logging but be aware of video ID extraction attempts
        originalConsoleLog.apply(console, args);
    };

    renderLessons();
</script>

<!-- Video Protection Script from "how to do it" -->
<script>
/**
 * VIDEO PROTECTION SCRIPT
 * Apply this to protect your Plyr YouTube video player
 */
(function() {
    'use strict';
    
    // Configuration
    const config = {
        disableRightClick: true,
        disableKeyboardShortcuts: true,
        disableTextSelection: true,
        disableDragDrop: true,
        disableCopyPaste: true,
        detectDevTools: false,
        showConsoleWarning: false
    };
    
    /**
     * Initialize video protection
     * @param {Object} options - Protection options
     */
    function initVideoProtection(options = {}) {
        // Merge with default config
        const settings = Object.assign({}, config, options);
        
        const videoContainer = document.querySelector('.video-protection-wrapper') || 
                              document.querySelector('.plyr__video-embed')?.parentElement;
        
        if (!videoContainer) {
            return;
        }
        
        // ============================================
        // 1. DISABLE RIGHT-CLICK
        // ============================================
        if (settings.disableRightClick) {
            // Disable on document
            document.addEventListener('contextmenu', handleRightClick, false);
            
            // Disable on video container
            videoContainer.addEventListener('contextmenu', handleRightClick, false);
            
            // Disable on Plyr poster element (blocks right-click on iframe)
            const poster = videoContainer.querySelector('.plyr__poster');
            if (poster) {
                poster.addEventListener('contextmenu', handleRightClick, false);
                poster.addEventListener('mousedown', function(e) {
                    if (e.button === 2) { // Right mouse button
                        e.preventDefault();
                        e.stopPropagation();
                        e.stopImmediatePropagation();
                        return false;
                    }
                }, true);
            }
            
            // Disable on iframe (limited due to cross-origin)
            const iframe = videoContainer.querySelector('.plyr__video-embed iframe');
            if (iframe) {
                iframe.setAttribute('oncontextmenu', 'return false;');
                iframe.setAttribute('onselectstart', 'return false;');
                iframe.addEventListener('contextmenu', handleRightClick, false);
            }
        }
        
        // ============================================
        // 2. DISABLE KEYBOARD SHORTCUTS
        // ============================================
        if (settings.disableKeyboardShortcuts) {
            document.addEventListener('keydown', handleKeyboardShortcuts, false);
        }
        
        // ============================================
        // 3. DISABLE TEXT SELECTION
        // ============================================
        if (settings.disableTextSelection) {
            document.addEventListener('selectstart', handleSelectStart, false);
            document.addEventListener('keydown', handleSelectAll, false);
        }
        
        // ============================================
        // 4. DISABLE DRAG AND DROP
        // ============================================
        if (settings.disableDragDrop) {
            document.addEventListener('dragstart', handleDragStart, false);
            document.addEventListener('drop', handleDrop, false);
            document.addEventListener('dragover', handleDragOver, false);
        }
        
        // ============================================
        // 5. DISABLE COPY/PASTE
        // ============================================
        if (settings.disableCopyPaste) {
            document.addEventListener('copy', handleCopy, false);
            document.addEventListener('cut', handleCut, false);
            document.addEventListener('paste', handlePaste, false);
        }
        
        // ============================================
        // 6. DETECT DEVTOOLS
        // ============================================
        if (settings.detectDevTools) {
            detectDevTools();
        }
        
        // ============================================
        // 7. CONSOLE WARNING
        // ============================================
        if (settings.showConsoleWarning) {
            showConsoleWarning();
        }
    }
    
    // ============================================
    // EVENT HANDLERS
    // ============================================
    
    function handleRightClick(e) {
        // Allow right-click on elements with .allow-right-click class
        if (e.target.closest('.allow-right-click')) {
            return true;
        }
        // Only block on video areas
        if (e.target.closest('.video-protection-wrapper') || 
            e.target.closest('.lesson-media') ||
            e.target.closest('.plyr')) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }
    }
    
    function handleKeyboardShortcuts(e) {
        // Only block if in video area
        const inVideoArea = e.target.closest('.video-protection-wrapper') || 
                           e.target.closest('.lesson-media') ||
                           e.target.closest('.plyr');
        
        if (!inVideoArea) return;
        
        // Developer tools shortcuts (F12, Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+Shift+C) are now allowed
        
        // Ctrl+U - View Source
        if (e.ctrlKey && e.keyCode === 85) {
            e.preventDefault();
            return false;
        }
        
        // Ctrl+S - Save Page
        if (e.ctrlKey && e.keyCode === 83) {
            e.preventDefault();
            return false;
        }
        
        // Ctrl+P - Print
        if (e.ctrlKey && e.keyCode === 80) {
            e.preventDefault();
            return false;
        }
        
        // Print Screen (limited protection)
        if (e.keyCode === 44) {
            console.log('Screenshots are not allowed');
        }
    }
    
    function handleSelectStart(e) {
        // Allow selection in elements with .allow-select class
        if (!e.target.closest('.allow-select')) {
            if (e.target.closest('.video-protection-wrapper') || 
                e.target.closest('.lesson-media') ||
                e.target.closest('.plyr')) {
                e.preventDefault();
                return false;
            }
        }
    }
    
    function handleSelectAll(e) {
        // Ctrl+A - Select All
        if (e.ctrlKey && e.keyCode === 65) {
            if (!e.target.closest('.allow-select')) {
                if (e.target.closest('.video-protection-wrapper') || 
                    e.target.closest('.lesson-media') ||
                    e.target.closest('.plyr')) {
                    e.preventDefault();
                    return false;
                }
            }
        }
    }
    
    function handleDragStart(e) {
        const videoContainer = document.querySelector('.video-protection-wrapper');
        if (videoContainer && videoContainer.contains(e.target)) {
            e.preventDefault();
            return false;
        }
    }
    
    function handleDrop(e) {
        const videoContainer = document.querySelector('.video-protection-wrapper');
        if (videoContainer && videoContainer.contains(e.target)) {
            e.preventDefault();
            return false;
        }
    }
    
    function handleDragOver(e) {
        const videoContainer = document.querySelector('.video-protection-wrapper');
        if (videoContainer && videoContainer.contains(e.target)) {
            e.preventDefault();
            return false;
        }
    }
    
    function handleCopy(e) {
        if (!e.target.closest('.allow-select')) {
            if (e.target.closest('.video-protection-wrapper') || 
                e.target.closest('.lesson-media') ||
                e.target.closest('.plyr')) {
                if (e.clipboardData) {
                    e.clipboardData.setData('text/plain', '');
                }
                e.preventDefault();
                return false;
            }
        }
    }
    
    function handleCut(e) {
        if (!e.target.closest('.allow-select')) {
            if (e.target.closest('.video-protection-wrapper') || 
                e.target.closest('.lesson-media') ||
                e.target.closest('.plyr')) {
                if (e.clipboardData) {
                    e.clipboardData.setData('text/plain', '');
                }
                e.preventDefault();
                return false;
            }
        }
    }
    
    function handlePaste(e) {
        if (!e.target.closest('.allow-select')) {
            if (e.target.closest('.video-protection-wrapper') || 
                e.target.closest('.lesson-media') ||
                e.target.closest('.plyr')) {
                e.preventDefault();
                return false;
            }
        }
    }
    
    // ============================================
    // DEVTOOLS DETECTION
    // ============================================
    
    function detectDevTools() {
        let devtools = { open: false };
        const threshold = 160;
        
        setInterval(function() {
            if (window.outerHeight - window.innerHeight > threshold || 
                window.outerWidth - window.innerWidth > threshold) {
                if (!devtools.open) {
                    devtools.open = true;
                    console.clear();
                    console.log('%c⚠️ STOP ⚠️', 'color: red; font-size: 50px; font-weight: bold;');
                    console.log('%cThis is a browser feature intended for developers.', 'font-size: 16px;');
                    console.log('%cUnauthorized access is prohibited.', 'font-size: 14px; color: red;');
                }
            } else {
                devtools.open = false;
            }
        }, 500);
    }
    
    // ============================================
    // CONSOLE WARNING
    // ============================================
    
    function showConsoleWarning() {
        console.log('%c⚠️ WARNING ⚠️', 'color: red; font-size: 20px; font-weight: bold;');
        console.log('%cThis is a protected video. Any attempts to copy, download, or modify the content are prohibited.', 'color: red; font-size: 14px;');
        console.log('%cViolation of terms may result in legal action.', 'color: orange; font-size: 12px;');
    }
    
    // ============================================
    // EXPORT TO GLOBAL SCOPE
    // ============================================
    
    // Make function available globally
    window.initVideoProtection = initVideoProtection;
    
    // Auto-initialize if video container exists
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(function() {
                if (document.querySelector('.plyr__video-embed') || document.querySelector('.video-protection-wrapper')) {
                    initVideoProtection();
                }
            }, 1000); // Wait for Plyr to initialize
        });
    } else {
        setTimeout(function() {
            if (document.querySelector('.plyr__video-embed') || document.querySelector('.video-protection-wrapper')) {
                initVideoProtection();
            }
        }, 1000);
    }
    
})();
</script>

<!-- Comprehensive Video Protection Script -->
<script>
(function() {
    'use strict';
    
    // ============================================
    // 1. DISABLE RIGHT-CLICK CONTEXT MENU
    // ============================================
    document.addEventListener('contextmenu', function(e) {
        // Only block on video/media elements
        const target = e.target;
        if (target.tagName === 'VIDEO' || 
            target.tagName === 'AUDIO' || 
            target.closest('.lesson-media') || 
            target.closest('.plyr') ||
            target.closest('.video-protection-wrapper') ||
            target.closest('.plyr__video-embed') ||
            target.closest('iframe')) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            return false;
        }
    }, true);
    
    // Also block right-click specifically on iframes (YouTube/Vimeo)
    document.addEventListener('contextmenu', function(e) {
        const target = e.target;
        // Check if clicking on or inside an iframe
        if (target.tagName === 'IFRAME' || target.closest('iframe')) {
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            return false;
        }
    }, true);
    
    // ============================================
    // 2. BLOCK KEYBOARD SHORTCUTS
    // ============================================
    document.addEventListener('keydown', function(e) {
        // Developer tools shortcuts (F12, Ctrl+Shift+I, Ctrl+Shift+J, Ctrl+Shift+C) are now allowed
        
        // Block Ctrl+U (View Source)
        if (e.ctrlKey && e.key === 'u') {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }
        
        // Block Ctrl+S (Save Page)
        if (e.ctrlKey && e.key === 's') {
            e.preventDefault();
            e.stopPropagation();
            return false;
        }
        
        // Block Ctrl+P (Print - might reveal content)
        if (e.ctrlKey && e.key === 'p') {
            // Only block if on video page
            if (document.querySelector('.lesson-media video, .lesson-media .plyr')) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        }
        
        // Block Ctrl+A (Select All - might help extract content)
        if (e.ctrlKey && e.key === 'a') {
            const target = e.target;
            if (target.closest('.lesson-media') || target.closest('.plyr')) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        }
    }, true);
    
    // ============================================
    // 3. DEV TOOLS DETECTION REMOVED
    // ============================================
    // Developer tools are now allowed
    
    // ============================================
    // 4. DISABLE TEXT SELECTION
    // ============================================
    document.addEventListener('selectstart', function(e) {
        if (e.target.closest('.lesson-media') || 
            e.target.closest('.plyr') ||
            e.target.closest('.video-protection-wrapper')) {
            e.preventDefault();
            return false;
        }
    }, true);
    
    // ============================================
    // 5. DISABLE DRAG AND DROP
    // ============================================
    document.addEventListener('dragstart', function(e) {
        if (e.target.tagName === 'VIDEO' || 
            e.target.tagName === 'AUDIO' ||
            e.target.closest('.lesson-media') ||
            e.target.closest('.plyr') ||
            e.target.closest('.video-protection-wrapper')) {
            e.preventDefault();
            return false;
        }
    }, true);
    
    document.addEventListener('drop', function(e) {
        if (e.target.closest('.lesson-media') || 
            e.target.closest('.plyr') ||
            e.target.closest('.video-protection-wrapper')) {
            e.preventDefault();
            return false;
        }
    }, true);
    
    // ============================================
    // 6. PROTECT VIDEO ELEMENTS
    // ============================================
    function protectVideoElements() {
        const videos = document.querySelectorAll('video');
        videos.forEach(function(video) {
            // Remove download attribute
            video.removeAttribute('download');
            
            // Disable right-click menu
            video.addEventListener('contextmenu', function(e) {
                e.preventDefault();
                return false;
            }, true);
            
            // Prevent video URL extraction
            try {
                Object.defineProperty(video, 'src', {
                    writable: false,
                    configurable: false
                });
            } catch (e) {
                // Property might already be defined
            }
            
            // Block video download via network tab
            const originalSrc = video.src;
            if (originalSrc) {
                video.addEventListener('loadstart', function() {
                    // Monitor for download attempts
                });
            }
        });
    }
    
    // Run protection on page load and when new videos are added
    protectVideoElements();
    
    // Watch for new video elements
    const observer = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            mutation.addedNodes.forEach(function(node) {
                if (node.nodeType === 1) {
                    if (node.tagName === 'VIDEO' || node.querySelector('video')) {
                        setTimeout(protectVideoElements, 100);
                    }
                }
            });
        });
    });
    
    observer.observe(document.body, {
        childList: true,
        subtree: true
    });
    
    // ============================================
    // 7. HIDE VIDEO URLs FROM SOURCE CODE
    // ============================================
    // Videos are already loaded via data attributes
    // This prevents URLs from appearing in page source
    
    // ============================================
    // 8. BLOCK IFRAME EMBEDDING (Prevent embedding your page)
    // ============================================
    if (window.self !== window.top) {
        window.top.location = window.self.location;
    }
    
    // ============================================
    // 9. DISABLE PRINT SCREEN (Limited effectiveness)
    // ============================================
    document.addEventListener('keyup', function(e) {
        // Block Print Screen key
        if (e.key === 'PrintScreen' || e.keyCode === 44) {
            navigator.clipboard.writeText('');
            
            // Blur all media content immediately
            const lessonMedia = document.querySelectorAll('.lesson-media');
            lessonMedia.forEach(function(media) {
                media.style.filter = 'blur(20px)';
                media.style.transition = 'filter 0.1s ease';
            });
            
            // Also blur video elements directly
            const videos = document.querySelectorAll('video, iframe, .plyr, .video-protection-wrapper');
            videos.forEach(function(video) {
                video.style.filter = 'blur(20px)';
                video.style.transition = 'filter 0.1s ease';
            });
            
            // Keep blur for 3 seconds, then remove it
            setTimeout(function() {
                lessonMedia.forEach(function(media) {
                    media.style.filter = '';
                });
                videos.forEach(function(video) {
                    video.style.filter = '';
                });
            }, 3000);
        }
    });
    
    // ============================================
    // 10. ADD WATERMARK/OVERLAY PROTECTION
    // ============================================
    function addProtectionOverlay() {
        const mediaContainers = document.querySelectorAll('.lesson-media');
        mediaContainers.forEach(function(container) {
            if (!container.querySelector('.protection-overlay')) {
                const overlay = document.createElement('div');
                overlay.className = 'protection-overlay';
                overlay.style.cssText = `
                    position: absolute;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    z-index: 99999;
                    background: transparent;
                    pointer-events: none;
                    user-select: none;
                `;
                container.style.position = 'relative';
                container.appendChild(overlay);
            }
        });
    }
    
    // Add overlay protection
    setTimeout(addProtectionOverlay, 500);
    
    // Watch for new media containers
    const mediaObserver = new MutationObserver(function() {
        setTimeout(addProtectionOverlay, 100);
    });
    
    mediaObserver.observe(document.body, {
        childList: true,
        subtree: true
    });
    
    // ============================================
    // 11. CONSOLE CLEARING REMOVED
    // ============================================
    // Console access is now allowed
    
    // ============================================
    // 12. BLOCK VIDEO DOWNLOAD EXTENSIONS
    // ============================================
    // Monitor for download attempts
    const originalFetch = window.fetch;
    window.fetch = function(...args) {
        const url = args[0];
        if (typeof url === 'string' && 
            (url.includes('.mp4') || url.includes('.webm') || url.includes('.ogg') || url.includes('video'))) {
            // Block direct video URL access
            return Promise.reject(new Error('Access denied'));
        }
        return originalFetch.apply(this, args);
    };
    
    // ============================================
    // 13. GLOBAL DOM MANIPULATION PROTECTION
    // ============================================
    // Watch for any attempts to remove protection elements globally
    // Use a more precise check - only trigger if element is actually removed from DOM
    const globalProtectionObserver = new MutationObserver(function(mutations) {
        mutations.forEach(function(mutation) {
            mutation.removedNodes.forEach(function(node) {
                if (node.nodeType === 1) {
                    // Check if any protection wrapper was removed
                    if (node.classList && node.classList.contains('video-protection-wrapper')) {
                        // Verify it's actually removed from DOM, not just moved
                        if (!document.body.contains(node)) {
                            // Wrapper was actually removed - find and remove all video elements
                            const iframes = node.querySelectorAll('iframe');
                            const videos = node.querySelectorAll('video');
                            const plyrContainers = node.querySelectorAll('.plyr__video-embed');
                            
                            // Remove all video elements
                            iframes.forEach(function(iframe) {
                                iframe.remove();
                            });
                            videos.forEach(function(video) {
                                video.remove();
                            });
                            plyrContainers.forEach(function(container) {
                                container.remove();
                            });
                        }
                    }
                }
            });
        });
    });
    
    // Observe the entire document for protection wrapper removal (not individual blockers)
    globalProtectionObserver.observe(document.body, {
        childList: true,
        subtree: true
    });
    
    console.log('%cVideo Protection Active', 'color: green; font-size: 12px;');
})();
</script>

<!-- Plyr JS -->
<script src="https://cdn.plyr.io/3.7.8/plyr.polyfilled.js"></script>
<script>
    // Initialize Plyr for any existing video/audio elements on page load
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof Plyr !== 'undefined') {
            // Initialize Plyr for any HTML5 video/audio elements
            const mediaElements = document.querySelectorAll('video:not(.plyr), audio:not(.plyr)');
            mediaElements.forEach(element => {
                new Plyr(element, {
                    controls: ['play-large', 'play', 'progress', 'current-time', 'mute', 'volume', 'settings', 'fullscreen'],
                    settings: ['quality', 'speed'],
                    keyboard: { focused: true, global: false },
                    tooltips: { controls: true, seek: true }
                });
            });
        }
    });
</script>

<?php include 'includes/student_footer.php'; ?>

