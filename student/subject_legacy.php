<?php
require_once '../config/config.php';
require_login('student');

$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];

$subject_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$subject_id) {
    header('Location: materials.php');
    exit();
}

$page_title = 'Subject Details';

// Get subject information
try {
    $subject = $db->fetchOne("SELECT s.*, l.name as level_name 
                              FROM subjects s 
                              JOIN levels l ON s.level_id = l.id 
                              WHERE s.id = ? AND s.is_active = 1", [$subject_id]);
    
    if (!$subject) {
        header('Location: materials.php');
        exit();
    }
} catch (Exception $e) {
    header('Location: materials.php');
    exit();
}

// Get student's activated packs
try {
    $activated_packs = $db->fetchAll("SELECT DISTINCT p.*, pc.used_at as activated_at 
                                     FROM packs p 
                                     JOIN pack_codes pc ON p.id = pc.pack_id 
                                     WHERE pc.used_by = ? AND pc.is_used = 1", [$user_id]);
} catch (Exception $e) {
    $activated_packs = [];
}

// Get chapters for this subject with access status
try {
    $chapters = $db->fetchAll("SELECT c.*, 
                               CASE WHEN EXISTS (
                                   SELECT 1 FROM pack_subjects ps 
                                   JOIN pack_codes pc ON ps.pack_id = pc.pack_id 
                                   WHERE ps.subject_id = ? AND pc.used_by = ? AND pc.is_used = 1
                               ) THEN 1 ELSE 0 END as has_access
                               FROM chapters c 
                               WHERE c.subject_id = ? AND c.is_active = 1 
                               ORDER BY c.order_index, c.name", 
                               [$subject_id, $user_id, $subject_id]);
} catch (Exception $e) {
    $chapters = [];
}

// Get lessons for each chapter
$chapters_with_lessons = [];
foreach ($chapters as $chapter) {
    try {
        $lessons = $db->fetchAll("SELECT c.*, 
                                  CASE WHEN EXISTS (
                                      SELECT 1 FROM pack_subjects ps 
                                      JOIN pack_codes pc ON ps.pack_id = pc.pack_id 
                                      WHERE ps.subject_id = ? AND pc.used_by = ? AND pc.is_used = 1
                                  ) THEN 1 ELSE 0 END as has_access
                                  FROM courses c 
                                  WHERE c.chapter_id = ? AND c.is_active = 1 
                                  ORDER BY c.content_structure, c.order_index, c.title", 
                                  [$subject_id, $user_id, $chapter['id']]);
    } catch (Exception $e) {
        $lessons = [];
    }
    $chapters_with_lessons[] = [
        'chapter' => $chapter,
        'lessons' => $lessons
    ];
}

// Check if student has access to this subject
$has_subject_access = false;
foreach ($chapters as $chapter) {
    if ($chapter['has_access']) {
        $has_subject_access = true;
        break;
    }
}

include 'includes/student_header.php';
?>

<style>
    /* Modern Subject Page Design */
    .subject-header-content {
        position: relative;
        z-index: 2;
        margin-bottom: 2rem;
    }
    
    .breadcrumb {
        margin-bottom: 1rem;
        font-size: 0.9rem;
        opacity: 0.9;
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #6b7280;
    }
    
    .breadcrumb a {
        color: var(--primary-color);
        text-decoration: none;
        padding: 0.25rem 0.5rem;
        border-radius: 6px;
        transition: all 0.3s ease;
    }
    
    .breadcrumb a:hover {
        background: rgba(102, 126, 234, 0.1);
        text-decoration: none;
    }
    
    .breadcrumb span {
        color: #6b7280;
    }
    
    .breadcrumb i.fa-chevron-right {
        font-size: 0.8rem;
        opacity: 0.6;
    }
    
    .subject-title {
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
        text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }
    
    .subject-subtitle {
        font-size: 1.1rem;
        opacity: 0.9;
        margin-bottom: 1.5rem;
    }
    
    .subject-stats {
        display: flex;
        gap: 1.5rem;
        flex-wrap: wrap;
    }
    
    .stat-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        background: #f8fafc;
        padding: 0.75rem 1.25rem;
        border-radius: var(--radius);
        font-size: 0.95rem;
        font-weight: 600;
        border: 1px solid #e2e8f0;
        transition: all 0.3s ease;
        color: #6b7280;
    }
    
    .stat-item:hover {
        background: #e2e8f0;
        transform: translateY(-2px);
        border-color: var(--primary-color);
        color: var(--primary-color);
    }
    
    .stat-item i {
        font-size: 1.1rem;
        color: var(--primary-color);
    }
    
    .section-title {
        font-size: 1.75rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 2rem;
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .chapters-list {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
        gap: 1.5rem;
    }
    
    .chapter-item {
        background: #ffffff;
        border: 2px solid #e2e8f0;
        border-radius: var(--radius);
        padding: 2rem;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
        position: relative;
        overflow: hidden;
    }
    
    .chapter-item::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--primary-color);
        transform: scaleX(0);
        transition: transform 0.3s ease;
    }
    
    .chapter-item:hover {
        border-color: #667eea;
        box-shadow: 0 20px 40px rgba(102, 126, 234, 0.15);
        transform: translateY(-8px);
    }
    
    .chapter-item:hover::before {
        transform: scaleX(1);
    }
    
    .chapter-item.locked {
        opacity: 0.7;
        cursor: pointer;
    }
    
    .chapter-item.locked:hover {
        transform: translateY(-4px);
    }
    
    .chapter-info {
        display: flex;
        align-items: flex-start;
        gap: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .chapter-number {
        width: 60px;
        height: 60px;
        border-radius: var(--radius);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.4rem;
        font-weight: 800;
        color: white;
        background: var(--primary-color);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        flex-shrink: 0;
    }
    
    .chapter-item.locked .chapter-number {
        background: #6b7280;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    }
    
    .chapter-details h4 {
        margin: 0 0 0.75rem 0;
        color: #1f2937;
        font-size: 1.4rem;
        font-weight: 700;
        line-height: 1.3;
    }
    
    .chapter-details p {
        margin: 0 0 1rem 0;
        color: #6b7280;
        font-size: 1rem;
        line-height: 1.5;
    }
    
    .chapter-meta {
        display: flex;
        align-items: center;
        gap: 1.5rem;
        margin-bottom: 1.5rem;
        flex-wrap: wrap;
    }
    
    .meta-item {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-size: 0.9rem;
        color: #6b7280;
        font-weight: 500;
    }
    
    .meta-item i {
        color: #667eea;
        font-size: 1rem;
    }
    
    .chapter-status {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        padding: 0.875rem 1.5rem;
        border-radius: var(--radius);
        font-size: 0.95rem;
        font-weight: 700;
        min-width: 140px;
        transition: all 0.3s ease;
    }
    
    .chapter-status.unlocked { background: #10b981; color: white; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25); }
    
    .chapter-status.locked { background: #f59e0b; color: white; box-shadow: 0 4px 12px rgba(245, 158, 11, 0.25); }
    
    /* Slide container and animation */
    body.lessons-open {
        overflow: hidden;
    }
    
    .chapters-section {
        position: relative;
        min-height: calc(100vh - 180px);
    }
    
    .slide-container {
        position: relative;
        overflow: hidden;
        min-height: calc(100vh - 180px);
    }
    
    .chapters-view {
        position: relative;
        width: 100%;
        transition: transform 0.5s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .chapters-view.slide-out {
        transform: translateX(-100%);
    }
    
    .lessons-view {
        position: absolute;
        inset: 0;
        background: white;
        transform: translateX(100%);
        display: flex;
        flex-direction: column;
        overflow: hidden;
    }
    
    .lessons-view.slide-in {
        transform: translateX(0);
    }
    
    .lessons-shell {
        display: flex;
        flex-direction: column;
        height: 100%;
        padding: 2rem;
    }
    
    .lessons-body {
        flex: 1;
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
        min-height: 0;
    }
    
    .lesson-preview {
        width: 100%;
        background: linear-gradient(135deg, #1f2937, #111827);
        border-radius: var(--radius);
        padding: 2rem;
        color: #e5e7eb;
        box-shadow: 0 18px 36px rgba(15, 23, 42, 0.25);
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }
    
    .lesson-preview.locked {
        background: linear-gradient(135deg, #312e81, #1e293b);
        text-align: center;
        align-items: center;
    }
    
    .lesson-preview-header {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }
    
    .lesson-preview-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: #f8fafc;
        margin: 0;
    }
    
    .lesson-preview-meta {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 0.75rem;
        font-size: 0.95rem;
        color: #cbd5f5;
    }
    
    .lesson-preview-meta span {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }
    
    .lesson-preview-description {
        margin: 0.25rem 0 0;
        color: #d1d5db;
        line-height: 1.6;
    }
    
    .lesson-preview-placeholder {
        max-width: 520px;
        margin: 0 auto;
        text-align: center;
    }
    
    .lesson-preview-placeholder h4 {
        font-size: 1.4rem;
        font-weight: 700;
        color: #f9fafb;
        margin-bottom: 0.75rem;
    }
    
    .lesson-preview-placeholder p {
        margin: 0;
        color: #cbd5f5;
        line-height: 1.6;
    }
    
    .lesson-preview-media {
        position: relative;
        border-radius: calc(var(--radius) - 6px);
        overflow: hidden;
        background: #0f172a;
        aspect-ratio: 16 / 9;
        width: 100%;
    }
    
    .lesson-preview-media iframe,
    .lesson-preview-media video {
        width: 100%;
        height: 100%;
        border: none;
        display: block;
    }
    
    .lesson-preview-media video {
        object-fit: cover;
        background: #000;
    }
    
    .lesson-preview-actions {
        display: flex;
        gap: 0.75rem;
        flex-wrap: wrap;
        margin-top: 0.5rem;
    }
    
    .lesson-preview-actions a {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.75rem 1.25rem;
        border-radius: var(--radius);
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s ease;
    }
    
    .lesson-preview-actions a.primary {
        background: #4f46e5;
        color: white;
    }
    
    .lesson-preview-actions a.primary:hover {
        filter: brightness(1.05);
        transform: translateY(-2px);
    }
    
    .overlay-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        background: #4f46e5;
        color: white;
        padding: 1rem 2rem;
        border-radius: var(--radius);
        text-decoration: none;
        font-weight: 700;
        font-size: 1rem;
        transition: all 0.3s ease;
        border: none;
        cursor: pointer;
    }
    
    .overlay-button:hover {
        filter: brightness(1.05);
        color: white;
        text-decoration: none;
        transform: translateY(-3px);
        box-shadow: 0 12px 28px rgba(79, 70, 229, 0.25);
    }
    
    .tab-pane {
        flex: 1;
        display: flex;
        flex-direction: column;
        min-width: 0;
    }
    
    .tab-buttons {
        display: flex;
        background: #f8fafc;
        border-radius: var(--radius);
        padding: 0.75rem;
        gap: 0.75rem;
        border: 2px solid #e2e8f0;
    }
    
    .tab-button {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.6rem;
        padding: 0.85rem 1.25rem;
        border: none;
        background: transparent;
        border-radius: var(--radius);
        font-size: 1rem;
        font-weight: 700;
        color: #6b7280;
        cursor: pointer;
        transition: all 0.3s ease;
        position: relative;
    }
    
    .tab-button:hover {
        background: #e2e8f0;
        color: #374151;
        transform: translateY(-2px);
    }
    
    .tab-button.active {
        background: var(--primary-color);
        color: white;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        transform: translateY(-2px);
    }
    
    .tab-button i {
        font-size: 1.1rem;
    }
    
    .tab-count {
        background: rgba(255, 255, 255, 0.15);
        border-radius: 999px;
        padding: 0.25rem 0.6rem;
        font-size: 0.8rem;
    }
    
    .tab-button.active .tab-count {
        background: rgba(255, 255, 255, 0.25);
    }
    
    .tab-content {
        display: none;
        flex: 1;
        margin-top: 1.5rem;
        overflow-y: auto;
        scrollbar-width: none;
        -ms-overflow-style: none;
        padding-right: 0.25rem;
    }
    
    .tab-content::-webkit-scrollbar {
        display: none;
    }
    
    .tab-content {
        flex: 1;
        min-height: 0;
        display: none;
    }
    
    .tab-content.active {
        display: flex;
        flex-direction: column;
        overflow-y: auto;
        scrollbar-width: thin;
        -ms-overflow-style: none;
    }
    
    .tab-content.active::-webkit-scrollbar {
        width: 6px;
    }
    
    .tab-content.active::-webkit-scrollbar-thumb {
        background: rgba(148, 163, 184, 0.6);
        border-radius: 3px;
    }
    
    .lessons-list {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        flex: 1;
    }
    
    .lesson-item {
        background: #ffffff;
        border: 2px solid #e2e8f0;
        border-radius: var(--radius);
        padding: 1.5rem;
        transition: all 0.3s ease;
        cursor: pointer;
        position: relative;
        overflow: hidden;
    }
    
    .lesson-item::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: var(--primary-color);
        transform: scaleX(0);
        transition: transform 0.3s ease;
    }
    
    .lesson-item:hover {
        border-color: #667eea;
        box-shadow: 0 12px 24px rgba(102, 126, 234, 0.15);
        transform: translateY(-4px);
    }
    
    .lesson-item:hover::before {
        transform: scaleX(1);
    }
    
    .lesson-item.locked {
        opacity: 0.6;
        cursor: not-allowed;
    }
    
    .lesson-item.locked:hover {
        border-color: #e2e8f0;
        box-shadow: none;
        transform: none;
    }
    
    .lesson-item.locked::before {
        background: #f59e0b;
        transform: scaleX(1);
    }
    
    .lesson-item.active {
        border-color: #4f46e5;
        box-shadow: 0 14px 32px rgba(79, 70, 229, 0.2);
    }
    
    .lesson-item.active::before {
        transform: scaleX(1);
    }
    
    .lesson-item-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        margin-bottom: 0;
    }
    
    .lesson-meta {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        font-size: 0.85rem;
        color: #6b7280;
        margin-top: 0.75rem;
        flex-wrap: wrap;
    }
    
    .lesson-meta span {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
    }
    
    .lesson-meta i {
        color: #6366f1;
    }
    
    .lesson-description {
        margin-top: 0.75rem;
        color: #6b7280;
        font-size: 0.9rem;
        line-height: 1.5;
    }
    
    .lesson-duration {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        color: #6b7280;
        font-size: 0.9rem;
        font-weight: 500;
    }
    
    .lesson-duration i {
        color: #667eea;
    }
    
    
    .lesson-details {
        flex: 1;
        min-width: 0;
    }
    
    .lesson-details h4 {
        margin: 0;
        color: #1f2937;
        font-size: 1rem;
        font-weight: 600;
        line-height: 1.3;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    
    
    
    .chapter-info-sections {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
    }
    
    .info-section {
        background: #ffffff;
        padding: 2rem;
        border-radius: var(--radius);
        border: 2px solid #e2e8f0;
        transition: all 0.3s ease;
    }
    
    .info-section:hover {
        border-color: #667eea;
        box-shadow: 0 8px 20px rgba(102, 126, 234, 0.1);
        transform: translateY(-2px);
    }
    
    .info-section h4 {
        color: #1f2937;
        margin-bottom: 1rem;
        font-size: 1.1rem;
        font-weight: 700;
    }
    
    .info-section p {
        color: #6b7280;
        margin: 0;
        font-size: 0.95rem;
        line-height: 1.5;
    }
    
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        color: #6b7280;
    }
    
    .empty-state i {
        font-size: 4rem;
        margin-bottom: 1.5rem;
        opacity: 0.5;
        color: #cbd5e1;
    }
    
    .empty-state h3 {
        margin-bottom: 1rem;
        color: #374151;
        font-size: 1.75rem;
        font-weight: 700;
    }
    
    .empty-state p {
        margin-bottom: 2rem;
        font-size: 1.1rem;
        line-height: 1.5;
    }
    
    /* Mobile Responsive Design */
    @media (max-width: 1200px) {
        .chapters-list {
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
        }
        
        .lessons-body {
            gap: 1.5rem;
        }
        
        .lesson-preview {
            padding: 1.75rem;
        }
    }
    
    @media (max-width: 992px) {
        .subject-title {
            font-size: 2rem;
        }
        
        .chapters-list {
            grid-template-columns: 1fr;
        }
        
        .chapter-item {
            padding: 1.5rem;
        }
        
        .chapter-info {
            flex-direction: column;
            text-align: center;
            gap: 1rem;
        }
        
        .chapter-meta {
            justify-content: center;
            flex-wrap: wrap;
        }
        
        .lesson-preview {
            padding: 1.5rem;
        }

        .chapter-info-sections {
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }
    }
    
    @media (max-width: 768px) {
        .subject-title {
            font-size: 1.75rem;
        }
        
        .subject-subtitle {
            font-size: 1rem;
        }
        
        .subject-stats {
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .stat-item {
            padding: 0.6rem 1rem;
            font-size: 0.9rem;
        }
        
        .chapter-item {
            padding: 1.25rem;
            border-radius: 16px;
        }
        
        .chapter-number {
            width: 50px;
            height: 50px;
            font-size: 1.2rem;
        }
        
        .chapter-details h4 {
            font-size: 1.2rem;
        }
        
        .chapter-details p {
            font-size: 0.9rem;
        }
        
        .chapter-meta {
            gap: 1rem;
        }
        
        .meta-item {
            font-size: 0.8rem;
        }
        
        .chapter-status {
            padding: 0.75rem 1.25rem;
            font-size: 0.9rem;
            min-width: 120px;
        }
        
        .tab-buttons {
            padding: 0.5rem;
            margin-bottom: 1.5rem;
        }
        
        .tab-button {
            padding: 0.75rem 1rem;
            font-size: 0.9rem;
        }
        
        .overlay-button {
            padding: 0.75rem 1.5rem;
            font-size: 0.9rem;
        }
        
        .lesson-item {
            padding: 1rem;
            border-radius: 12px;
        }
        
        .lesson-details h4 {
            font-size: 0.95rem;
        }
        
        .lesson-duration {
            font-size: 0.8rem;
        }
        
        .lesson-preview {
            padding: 1.25rem;
            gap: 1.25rem;
        }
        
        .lesson-preview-title {
            font-size: 1.35rem;
        }
        
        .lesson-preview-meta {
            font-size: 0.85rem;
        }
        
        .chapter-info-sections {
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        
        .info-section {
            padding: 1.5rem;
        }
        
        .info-section h4 {
            font-size: 1rem;
        }
        
        .info-section p {
            font-size: 0.9rem;
        }
    }
    
    @media (max-width: 576px) {
        .subject-title {
            font-size: 1.5rem;
        }
        
        .subject-subtitle {
            font-size: 0.9rem;
        }
        
        .stat-item {
            padding: 0.5rem 0.75rem;
            font-size: 0.85rem;
        }
        
        .chapter-item {
            padding: 1rem;
            border-radius: 12px;
        }
        
        .chapter-number {
            width: 45px;
            height: 45px;
            font-size: 1.1rem;
        }
        
        .chapter-details h4 {
            font-size: 1.1rem;
        }
        
        .chapter-details p {
            font-size: 0.85rem;
        }
        
        .chapter-meta {
            gap: 0.75rem;
        }
        
        .meta-item {
            font-size: 0.75rem;
        }
        
        .chapter-status {
            padding: 0.6rem 1rem;
            font-size: 0.85rem;
            min-width: 100px;
        }
        
        .tab-buttons {
            padding: 0.4rem;
            margin-bottom: 1rem;
        }
        
        .tab-button {
            padding: 0.6rem 0.8rem;
            font-size: 0.85rem;
        }
        
        .overlay-button {
            padding: 0.6rem 1.25rem;
            font-size: 0.85rem;
        }
        
        .lesson-item {
            padding: 0.75rem;
            border-radius: 10px;
        }
        
        .lesson-details h4 {
            font-size: 0.9rem;
        }
        
        .lesson-duration {
            font-size: 0.75rem;
        }
        
        .lesson-preview {
            padding: 1rem;
            gap: 1rem;
        }
        
        .lesson-preview-title {
            font-size: 1.2rem;
        }
        
        .lesson-preview-meta {
            font-size: 0.8rem;
        }
        
        .info-section {
            padding: 1rem;
        }
        
        .info-section h4 {
            font-size: 0.95rem;
        }
        
        .info-section p {
            font-size: 0.85rem;
        }
    }
    
    @media (max-width: 480px) {
        .subject-title {
            font-size: 1.25rem;
        }
        
        .subject-subtitle {
            font-size: 0.85rem;
        }
        
        .stat-item {
            padding: 0.4rem 0.6rem;
            font-size: 0.8rem;
        }
        
        .chapter-item {
            padding: 0.75rem;
        }
        
        .chapter-number {
            width: 40px;
            height: 40px;
            font-size: 1rem;
        }
        
        .chapter-details h4 {
            font-size: 1rem;
        }
        
        .chapter-details p {
            font-size: 0.8rem;
        }
        
        .chapter-meta {
            gap: 0.5rem;
        }
        
        .meta-item {
            font-size: 0.7rem;
        }
        
        .chapter-status {
            padding: 0.5rem 0.75rem;
            font-size: 0.8rem;
            min-width: 90px;
        }
        
        .tab-buttons {
            padding: 0.3rem;
        }
        
        .tab-button {
            padding: 0.5rem 0.6rem;
            font-size: 0.8rem;
        }
        
        .overlay-button {
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
        }
        
        .lesson-item {
            padding: 0.6rem;
        }
        
        .lesson-details h4 {
            font-size: 0.85rem;
        }
        
        .lesson-duration {
            font-size: 0.7rem;
        }
        
        .lesson-preview {
            padding: 0.85rem;
            gap: 0.85rem;
        }
        
        .lesson-preview-title {
            font-size: 1.1rem;
        }
        
        .lesson-preview-actions {
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .lesson-preview-actions a {
            width: 100%;
            justify-content: center;
        }
        
        .info-section {
            padding: 0.75rem;
        }
        
        .info-section h4 {
            font-size: 0.9rem;
        }
        
        .info-section p {
            font-size: 0.8rem;
        }
    }
</style>

<!-- Subject Header Content -->
<div class="subject-header-content">
    <div class="breadcrumb">
        <a href="materials.php">
            <i class="fas fa-home"></i>
            Materials
        </a>
        <i class="fas fa-chevron-right"></i>
        <span><?php echo htmlspecialchars($subject['name']); ?></span>
    </div>
    
    <div class="subject-stats">
        <div class="stat-item" id="current-chapter-display" style="display: none;">
            <i class="fas fa-book"></i>
            <span id="current-chapter-name"></span>
        </div>
    </div>
</div>

<?php // No blocking banner – show chapters regardless of access; clicks disabled when locked ?>

<!-- Chapters Section -->
<div class="chapters-section">
    
    <div class="slide-container">
        <!-- Chapters View -->
        <div class="chapters-view" id="chapters-view">
            <?php if (empty($chapters)): ?>
                <div class="empty-state">
                    <i class="fas fa-book-open"></i>
                    <h3>No Chapters Available</h3>
                    <p>This subject doesn't have any chapters yet.</p>
                </div>
            <?php else: ?>
                <div class="chapters-list">
                    <?php foreach ($chapters_with_lessons as $index => $chapter_data): 
                        $chapter = $chapter_data['chapter'];
                        $lessons = $chapter_data['lessons'];
                    ?>
                        <div class="chapter-item <?php echo $chapter['has_access'] ? '' : 'locked'; ?>" 
                             data-chapter-id="<?php echo $chapter['id']; ?>"
                             data-chapter-name="<?php echo htmlspecialchars($chapter['name']); ?>"
                             data-chapter-description="<?php echo htmlspecialchars($chapter['description']); ?>">
                            <div class="chapter-info">
                                <div class="chapter-number">
                                    <?php echo str_pad($index + 1, 2, '0', STR_PAD_LEFT); ?>
                                </div>
                                <div class="chapter-details">
                                    <h4><?php echo htmlspecialchars($chapter['name']); ?></h4>
                                    <p><?php echo htmlspecialchars($chapter['description'] ?: 'Explore comprehensive lessons and exercises in this chapter'); ?></p>
                                    <div class="chapter-meta">
                                        <div class="meta-item">
                                            <i class="fas fa-clock"></i>
                                            <span>2-3 hours</span>
                                        </div>
                                        <div class="meta-item">
                                            <i class="fas fa-play-circle"></i>
                                            <span><?php echo count($lessons); ?> lessons</span>
                                        </div>
                                        <div class="meta-item">
                                            <i class="fas fa-graduation-cap"></i>
                                            <span><?php echo count(array_filter($lessons, fn($l) => $l['content_structure'] === 'course')); ?> courses</span>
                                        </div>
                                        <div class="meta-item">
                                            <i class="fas fa-pencil-square"></i>
                                            <span><?php echo count(array_filter($lessons, fn($l) => $l['content_structure'] === 'exercise')); ?> exercises</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="chapter-status <?php echo $chapter['has_access'] ? 'unlocked' : 'locked'; ?>">
                                <i class="fas <?php echo $chapter['has_access'] ? 'fa-play' : 'fa-eye'; ?>"></i>
                                <?php echo $chapter['has_access'] ? 'Start Learning' : 'Preview Content'; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Lessons View -->
        <div class="lessons-view" id="lessons-view">
            <div class="lessons-shell">
                <div class="lessons-body">
                    <div class="tab-pane">
                        <div class="lesson-preview" id="lesson-preview">
                            <div class="lesson-preview-placeholder">
                                <h4>Select a lesson to preview</h4>
                                <p>Pick any course or exercise below to watch the video or open the document without leaving the page.</p>
                            </div>
                        </div>
                        <div class="tab-buttons">
                            <button class="tab-button active" data-tab="courses">
                                <i class="fas fa-graduation-cap"></i>
                                <span>Courses</span>
                                <span class="tab-count" id="courses-count">0</span>
                            </button>
                            <button class="tab-button" data-tab="exercises">
                                <i class="fas fa-pencil-square"></i>
                                <span>Exercises</span>
                                <span class="tab-count" id="exercises-count">0</span>
                            </button>
                        </div>
                        <div class="tab-content active" id="courses-tab">
                            <div class="lessons-list" id="courses-list"></div>
                        </div>
                        <div class="tab-content" id="exercises-tab">
                            <div class="lessons-list" id="exercises-list"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>


<script>
    const chaptersData = <?php echo json_encode($chapters_with_lessons); ?>;
    const state = {
        currentChapterId: null,
        isLocked: true,
        activeLessonId: null,
        currentTab: 'courses'
    };
    
    const DEBUG_LAYOUT = true;
    
    const chaptersView = document.getElementById('chapters-view');
    const lessonsView = document.getElementById('lessons-view');
    const lessonsShell = document.querySelector('.lessons-shell');
    const lessonsBody = document.querySelector('.lessons-body');
    const tabPane = document.querySelector('.tab-pane');
    const tabButtonsWrapper = document.querySelector('.tab-buttons');
    const lessonPreview = document.getElementById('lesson-preview');
    const coursesList = document.getElementById('courses-list');
    const exercisesList = document.getElementById('exercises-list');
    const coursesTab = document.getElementById('courses-tab');
    const exercisesTab = document.getElementById('exercises-tab');
    const coursesCount = document.getElementById('courses-count');
    const exercisesCount = document.getElementById('exercises-count');
    const breadcrumb = document.querySelector('.breadcrumb');
    const subjectName = '<?php echo htmlspecialchars($subject['name']); ?>';
    const tabButtons = document.querySelectorAll('.tab-button');
    const tabContents = {
        courses: coursesTab,
        exercises: exercisesTab
    };
    
    function debugLayout(stage, extra = {}) {
        if (!DEBUG_LAYOUT) return;
        requestAnimationFrame(() => {
            const stylesShell = lessonsShell ? getComputedStyle(lessonsShell) : null;
            const metrics = {
                stage,
                lessonsShellHeight: lessonsShell ? Math.round(lessonsShell.getBoundingClientRect().height) : 'n/a',
                lessonsBodyHeight: lessonsBody ? Math.round(lessonsBody.getBoundingClientRect().height) : 'n/a',
                previewHeight: lessonPreview ? Math.round(lessonPreview.getBoundingClientRect().height) : 'n/a',
                previewLocked: lessonPreview ? lessonPreview.classList.contains('locked') : 'n/a',
                tabButtonsHeight: tabButtonsWrapper ? Math.round(tabButtonsWrapper.getBoundingClientRect().height) : 'n/a',
                coursesListHeight: coursesList ? Math.round(coursesList.getBoundingClientRect().height) : 'n/a',
                exercisesListHeight: exercisesList ? Math.round(exercisesList.getBoundingClientRect().height) : 'n/a',
                lessonsViewOverflow: lessonsView ? getComputedStyle(lessonsView).overflowY : 'n/a',
                shellPaddingTop: stylesShell ? stylesShell.paddingTop : 'n/a',
                shellPaddingBottom: stylesShell ? stylesShell.paddingBottom : 'n/a',
                ...extra
            };
            console.groupCollapsed('[Subject Debug]', stage);
            console.table(metrics);
            console.groupEnd();
        });
    }
    
    function resizeLessonLayout(stage = 'manual') {
        if (!lessonPreview || !lessonsView) return;
        
        const lessonsViewRect = lessonsView.getBoundingClientRect();
        const shellStyles = lessonsShell ? getComputedStyle(lessonsShell) : null;
        const bodyStyles = lessonsBody ? getComputedStyle(lessonsBody) : null;
        const paddingTop = shellStyles ? parseFloat(shellStyles.paddingTop || '0') : 0;
        const paddingBottom = shellStyles ? parseFloat(shellStyles.paddingBottom || '0') : 0;
        const gap = bodyStyles ? parseFloat(bodyStyles.rowGap || bodyStyles.gap || '0') : 0;
        const buttonsHeight = tabButtonsWrapper ? tabButtonsWrapper.getBoundingClientRect().height : 0;
        const available = lessonsViewRect.height - buttonsHeight - paddingTop - paddingBottom - gap;
        
        const minPreview = 220;
        const minListHeight = 220;
        const naturalPreview = lessonPreview.scrollHeight;
        const maxPreviewAllowed = Math.max(minPreview, available - minListHeight);
        const maxPreviewFraction = available * 0.5;
        const targetPreviewHeight = Math.max(
            minPreview,
            Math.min(naturalPreview, Math.min(maxPreviewAllowed, maxPreviewFraction))
        );
        
        lessonPreview.style.maxHeight = `${Math.round(targetPreviewHeight)}px`;
        lessonPreview.style.overflow = 'hidden';
        lessonPreview.style.minHeight = `${Math.round(Math.min(targetPreviewHeight, naturalPreview))}px`;
        
        debugLayout(`resize-${stage}`, {
            available: Math.round(available),
            targetPreview: Math.round(targetPreviewHeight),
            naturalPreview,
            maxPreviewAllowed: Math.round(maxPreviewAllowed),
            maxPreviewFraction: Math.round(maxPreviewFraction),
            minListHeight
        });
    }
    
    renderInitialPreview();
    resizeLessonLayout('initial-load');
    
    document.querySelectorAll('.chapter-item').forEach(item => {
        item.addEventListener('click', event => {
            event.preventDefault();
            const chapterId = Number(item.dataset.chapterId);
            const isLocked = item.classList.contains('locked');
            showChapterLessons(chapterId, isLocked);
        });
    });
    
    tabButtons.forEach(button => {
        button.addEventListener('click', () => {
            const tabName = button.dataset.tab;
            setActiveTab(tabName);
            resizeLessonLayout(`switch-tab-${tabName}`);
        });
    });
    
    window.addEventListener('resize', () => resizeLessonLayout('window-resize'));
    
    function showChapterLessons(chapterId, isLocked) {
        const chapterData = chaptersData.find(entry => entry.chapter.id === chapterId);
        if (!chapterData) {
            console.warn('Chapter not found', chapterId);
            return;
        }
        
        state.currentChapterId = chapterId;
        state.isLocked = Boolean(isLocked);
        state.activeLessonId = null;
        setActiveTab('courses');
        
        const { chapter, lessons } = chapterData;
        
        const courseLessons = lessons.filter(lesson => lesson.content_structure === 'course');
        const exerciseLessons = lessons.filter(lesson => lesson.content_structure === 'exercise');
        
        populateLessonsList(coursesList, courseLessons, 'course');
        populateLessonsList(exercisesList, exerciseLessons, 'exercise');
        updateTabCounts(courseLessons.length, exerciseLessons.length);
        resetLessonPreview(chapter);
        updateBreadcrumb(chapter.name);
        displayCurrentChapterBadge(chapter.name);
        
        chaptersView.classList.add('slide-out');
        lessonsView.classList.add('slide-in');
        document.body.classList.add('lessons-open');
        resizeLessonLayout('after-show-chapter');
    }
    
    function populateLessonsList(targetElement, lessons, type) {
        targetElement.innerHTML = '';
        
        if (!lessons.length) {
            const emptyMessage = document.createElement('div');
            emptyMessage.className = 'lesson-item locked';
            emptyMessage.innerHTML = `<div class="lesson-details"><h4>No ${type === 'course' ? 'courses' : 'exercises'} available</h4></div>`;
            targetElement.appendChild(emptyMessage);
            return;
        }
        
        lessons.forEach(lesson => {
            const isLocked = state.isLocked;
            const lessonItem = document.createElement('div');
            lessonItem.className = 'lesson-item';
            lessonItem.dataset.lessonId = lesson.id;
            
            if (isLocked) {
                lessonItem.classList.add('locked');
            }
            
            lessonItem.innerHTML = buildLessonCardHtml(lesson, type, isLocked);
            
            if (!isLocked) {
                lessonItem.addEventListener('click', () => {
                    handleLessonSelection(lesson);
                });
            }
            
            targetElement.appendChild(lessonItem);
        });
    }
    
    function buildLessonCardHtml(lesson, type, isLocked) {
        const duration = formatDuration(lesson.duration_minutes);
        const typeLabel = formatLessonType(lesson.content_type);
        const typeIcon = getTypeIcon(lesson.content_type);
        const orderLabel = lesson.order_index ? `Lesson ${lesson.order_index}` : (type === 'exercise' ? 'Practice session' : 'Self-paced');
        const description = lesson.description ? `<div class="lesson-description">${escapeHtml(lesson.description)}</div>` : '';
        const lockMeta = isLocked ? '<span><i class="fas fa-lock"></i> Locked preview</span>' : '<span><i class="fas fa-eye"></i> Inline preview</span>';
        
        return `
            <div class="lesson-item-header">
                <div class="lesson-details">
                    <h4>${escapeHtml(lesson.title)}</h4>
                </div>
                <div class="lesson-duration">
                    <i class="fas fa-clock"></i>
                    <span>${duration}</span>
                </div>
            </div>
            ${description}
            <div class="lesson-meta">
                <span><i class="fas ${typeIcon}"></i>${typeLabel}</span>
                <span><i class="fas fa-layer-group"></i>${escapeHtml(orderLabel)}</span>
                ${lockMeta}
            </div>
        `;
    }
    
    function handleLessonSelection(lesson) {
        state.activeLessonId = lesson.id;
        document.querySelectorAll('.lesson-item.active').forEach(item => item.classList.remove('active'));
        document.querySelectorAll(`.lesson-item[data-lesson-id="${lesson.id}"]`).forEach(item => item.classList.add('active'));
        renderLessonPreview(lesson);
    }
    
    function renderLessonPreview(lesson) {
        if (!lessonPreview) return;
        
        lessonPreview.classList.remove('locked');
        lessonPreview.innerHTML = '';
        
        const header = document.createElement('div');
        header.className = 'lesson-preview-header';
        header.innerHTML = `
            <h4 class="lesson-preview-title">${escapeHtml(lesson.title)}</h4>
        `;
        
        const meta = document.createElement('div');
        meta.className = 'lesson-preview-meta';
        meta.innerHTML = `
            <span><i class="fas ${getTypeIcon(lesson.content_type)}"></i>${formatLessonType(lesson.content_type)}</span>
            ${lesson.duration_minutes ? `<span><i class="fas fa-clock"></i>${formatDuration(lesson.duration_minutes)}</span>` : ''}
        `;
        header.appendChild(meta);
        
        if (lesson.description) {
            const description = document.createElement('p');
            description.className = 'lesson-preview-description';
            description.textContent = lesson.description;
            header.appendChild(description);
        }
        
        lessonPreview.appendChild(header);
        
        const mediaWrapper = document.createElement('div');
        mediaWrapper.className = 'lesson-preview-media';
        
        const mediaElement = createPreviewMediaElement(lesson);
        if (mediaElement) {
            mediaWrapper.appendChild(mediaElement);
        } else {
            mediaWrapper.innerHTML = `
                <div class="lesson-preview-placeholder">
                    <h4>Unable to embed this lesson</h4>
                    <p>Open the lesson in a new tab to access the full content.</p>
                </div>
            `;
        }
        
        lessonPreview.appendChild(mediaWrapper);
        
        if (lesson.content_url && isSafeUrl(lesson.content_url)) {
            const actions = document.createElement('div');
            actions.className = 'lesson-preview-actions';
            actions.innerHTML = `
                <a class="primary" href="${escapeAttribute(lesson.content_url)}" target="_blank" rel="noopener">
                    <i class="fas fa-external-link-alt"></i>
                    Open in new tab
                </a>
            `;
            lessonPreview.appendChild(actions);
        }
        
        resizeLessonLayout('render-lesson-preview');
    }
    
    function resetLessonPreview(chapter) {
        if (!lessonPreview) return;
        
        if (state.isLocked) {
            lessonPreview.classList.add('locked');
            lessonPreview.innerHTML = `
                <div class="lesson-preview-placeholder">
                    <h4>Unlock this chapter</h4>
                    <p>Activate your pack to watch and download every lesson in "${escapeHtml(chapter.name)}".</p>
                    <a class="overlay-button" href="activate-pack.php">Unlock full access</a>
                </div>
            `;
        } else {
            renderInitialPreview();
        }
        
        resizeLessonLayout('reset-lesson-preview');
    }
    
    function renderInitialPreview() {
        if (!lessonPreview) return;
        lessonPreview.classList.remove('locked');
        lessonPreview.innerHTML = `
            <div class="lesson-preview-placeholder">
                <h4>Select a lesson to preview</h4>
                <p>Pick any course or exercise below to watch the video or open the document without leaving the page.</p>
            </div>
        `;
        resizeLessonLayout('render-initial-preview');
    }
    
    function createPreviewMediaElement(lesson) {
        const url = lesson.content_url || '';
        if (!url || !isSafeUrl(url)) return null;
        
        if (lesson.content_type === 'video') {
            const embedUrl = getYouTubeEmbedUrl(url);
            if (embedUrl) {
                const iframe = document.createElement('iframe');
                iframe.src = embedUrl;
                iframe.title = lesson.title || 'Video lesson';
                iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
                iframe.allowFullscreen = true;
                return iframe;
            }
            
            if (isStreamableVideo(url)) {
                const video = document.createElement('video');
                video.src = url;
                video.controls = true;
                video.playsInline = true;
                return video;
            }
            
            return null;
        }
        
        if (lesson.content_type === 'pdf') {
            const previewUrl = getDocumentViewerUrl(url);
            if (!previewUrl) return null;
            const iframe = document.createElement('iframe');
            iframe.src = previewUrl;
            iframe.title = lesson.title || 'Document preview';
            return iframe;
        }
        
        return null;
    }
    
    function updateTabCounts(courseCount, exerciseCount) {
        coursesCount.textContent = courseCount;
        exercisesCount.textContent = exerciseCount;
    }
    
    function setActiveTab(tabName) {
        state.currentTab = tabName;
        tabButtons.forEach(button => {
            button.classList.toggle('active', button.dataset.tab === tabName);
        });
        Object.entries(tabContents).forEach(([name, element]) => {
            element.classList.toggle('active', name === tabName);
        });
    }
    
    function updateBreadcrumb(chapterName) {
        breadcrumb.innerHTML = `<a href="materials.php"><i class="fas fa-home"></i> Materials</a> <i class="fas fa-chevron-right"></i> <a href="#" onclick="goBackToChapters(); return false;">${subjectName}</a> <i class="fas fa-chevron-right"></i> <span>${escapeHtml(chapterName)}</span>`;
    }
    
    function displayCurrentChapterBadge(chapterName) {
        const currentBadge = document.getElementById('current-chapter-display');
        const badgeLabel = document.getElementById('current-chapter-name');
        if (!currentBadge || !badgeLabel) return;
        badgeLabel.textContent = chapterName;
        currentBadge.style.display = 'flex';
    }
    
    function hideCurrentChapterBadge() {
        const currentBadge = document.getElementById('current-chapter-display');
        if (currentBadge) {
            currentBadge.style.display = 'none';
        }
    }
    
    function goBackToChapters() {
        lessonsView.classList.remove('slide-in');
        chaptersView.classList.remove('slide-out');
        document.body.classList.remove('lessons-open');
        
        breadcrumb.innerHTML = `<a href="materials.php"><i class="fas fa-home"></i> Materials</a> <i class="fas fa-chevron-right"></i> <span>${subjectName}</span>`;
        hideCurrentChapterBadge();
        state.currentChapterId = null;
        state.activeLessonId = null;
        state.isLocked = true;
        setActiveTab('courses');
        coursesList.innerHTML = '';
        exercisesList.innerHTML = '';
        renderInitialPreview();
        resizeLessonLayout('back-to-chapters');
    }
    
    function formatDuration(minutes) {
        const parsed = parseInt(minutes, 10);
        if (!parsed || Number.isNaN(parsed) || parsed <= 0) {
            return 'No duration';
        }
        
        const hours = Math.floor(parsed / 60);
        const mins = parsed % 60;
        if (!hours) return `${mins}m`;
        if (!mins) return `${hours}h`;
        return `${hours}h ${mins}m`;
    }
    
    function formatLessonType(type) {
        if (!type) return 'Lesson';
        return type.charAt(0).toUpperCase() + type.slice(1);
    }
    
    function getTypeIcon(type) {
        switch (type) {
            case 'video':
                return 'fa-play-circle';
            case 'pdf':
                return 'fa-file-pdf';
            case 'text':
                return 'fa-file-alt';
            case 'exercise':
                return 'fa-pen-square';
            default:
                return 'fa-book';
        }
    }
    
    function getYouTubeEmbedUrl(url) {
        if (!url || !isSafeUrl(url)) return null;
        const regExp = /(?:youtube\.com\/(?:watch\?v=|embed\/|v\/|shorts\/)|youtu\.be\/)([A-Za-z0-9_-]{11})/;
        const match = url.match(regExp);
        if (match && match[1]) {
            return `https://www.youtube.com/embed/${match[1]}?rel=0`;
        }
        return null;
    }
    
    function isStreamableVideo(url) {
        return /\.(mp4|webm|ogg)(\?|$)/i.test(url);
    }
    
    function getDocumentViewerUrl(url) {
        if (!url || !isSafeUrl(url)) return null;
        if (/\/preview(\?|$)/.test(url)) {
            return url;
        }
        if (url.includes('docs.google.com') || url.includes('drive.google.com')) {
            return url.replace(/\/view(\?|$)/, '/preview$1');
        }
        return `https://docs.google.com/gview?url=${encodeURIComponent(url)}&embedded=true`;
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
    
    function isSafeUrl(url) {
        return /^https?:\/\//i.test(url) || url.startsWith('//');
    }
</script>

<?php include 'includes/student_footer.php'; ?>

