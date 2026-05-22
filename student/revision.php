<?php
require_once '../config/config.php';
require_login('student');

// Get current language
$current_lang = get_current_language();

// Get revision templates from database
$templates = [];
try {
    $templates_raw = $db->fetchAll("SELECT * FROM revision_templates WHERE is_active = 1 ORDER BY name ASC");
    // Process templates to ensure full URLs for images and music
    foreach ($templates_raw as $template) {
        // Convert relative paths to full URLs
        if (!empty($template['image_url'])) {
            // Check if it's already a full URL
            if (strpos($template['image_url'], 'http://') === 0 || strpos($template['image_url'], 'https://') === 0) {
                $template['image_url'] = $template['image_url'];
            } else {
                // It's a relative path, prepend SITE_URL
                $template['image_url'] = SITE_URL . '/' . ltrim($template['image_url'], '/');
            }
        }
        // music_url is expected to be a YouTube URL, so keep it as-is
        $templates[] = $template;
    }
} catch (Exception $e) {
    // Table might not exist yet, use empty array
    $templates = [];
}

$revision_translations = [
    'set_goal_title' => __('revision_set_goal_title', 'Set Your Goal'),
    'set_goal_description' => __('revision_set_goal_description', 'Choose your work duration and Pomodoro pattern'),
    'work_duration_label' => __('revision_work_duration_label', 'Work Duration (Hours)'),
    'pomodoro_pattern_label' => __('revision_pomodoro_pattern_label', 'Pomodoro Pattern'),
    'background_template_label' => __('revision_background_template_label', 'Background Template'),
    'option_25_title' => __('revision_option_25_title', '25/5'),
    'option_25_desc' => __('revision_option_25_desc', '25 min work • 5 min break'),
    'option_50_title' => __('revision_option_50_title', '50/10'),
    'option_50_desc' => __('revision_option_50_desc', '50 min work • 10 min break'),
    'cancel' => __('cancel', 'Cancel'),
    'start_session' => __('revision_start_session', 'Start Session'),
    'finish_save' => __('revision_finish_save', 'Finish & Save'),
    'finish_title' => __('revision_finish_title', 'Are you finished?'),
    'finish_description' => __('revision_finish_description', 'Your progress will be saved. Are you sure you want to finish this revision session?'),
    'work_time' => __('revision_work_time', 'Work Time'),
    'break_time' => __('revision_break_time', 'Break Time'),
    'sessions_label' => __('revision_sessions_label', 'Sessions'),
    'breaks_label' => __('revision_breaks_label', 'Breaks'),
    'goal_label' => __('revision_goal_label', 'Goal: {hours}h'),
    'progress_label' => __('progress', 'Progress'),
    'finish_session_aria' => __('revision_finish_session_aria', 'Finish session'),
    'settings_label' => __('settings', 'Settings'),
    'hours_suffix' => __('hours_suffix', 'h'),
    'minutes_suffix' => __('minutes_suffix', 'm'),
    'back_button_label' => __('go_back', 'Go back'),
    'break_button_label' => __('revision_break_button', 'Take Break'),
    'skip_break_label' => __('revision_skip_break', 'Skip Break'),
    'no_template' => __('revision_no_template', 'Default (Light Rays)'),
    'success_title' => __('revision_success_title', 'Revision session saved successfully!'),
    'success_description' => __('revision_success_description', 'Your revision session has been saved. What would you like to do next?'),
    'stay_button' => __('revision_stay_button', 'Stay'),
    'leave_button' => __('revision_leave_button', 'Leave'),
    'work_duration' => __('revision_work_duration', 'WORK DURATION'),
    'hours_label' => __('revision_hours_label', '(HOURS)'),
    'hours_separator' => __('revision_hours_separator', ': h'),
    'pomodoro_info_25' => __('revision_pomodoro_info_25', '25 Min work .. 5 Min break for hour'),
    'pomodoro_info_50' => __('revision_pomodoro_info_50', '50 Min work .. 10 Min break for hour'),
    'notes_label' => __('revision_notes_label', 'Notes'),
    'notes_placeholder' => __('revision_notes_placeholder', 'Write your notes here...'),
    'tasks_label' => __('revision_tasks_label', 'Tasks'),
    'add_task_placeholder' => __('revision_add_task_placeholder', 'Add a task...'),
    'work_label' => __('revision_work_label', 'Work'),
    'break_label' => __('revision_break_label', 'Break')
];
?>
<!DOCTYPE html>
<html lang="<?php echo $current_lang; ?>" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php _e('revision', 'Revision'); ?> - <?php echo get_setting_lang('platform_name', 'Educational Platform'); ?></title>
    
    <?php
    // Platform Icon (Favicon)
    $platform_icon_url = get_setting('platform_icon_url', '');
    if (!empty($platform_icon_url)): ?>
        <link rel="icon" type="image/x-icon" href="<?php echo htmlspecialchars('../' . $platform_icon_url, ENT_QUOTES, 'UTF-8'); ?>">
        <link rel="shortcut icon" type="image/x-icon" href="<?php echo htmlspecialchars('../' . $platform_icon_url, ENT_QUOTES, 'UTF-8'); ?>">
        <link rel="apple-touch-icon" href="<?php echo htmlspecialchars('../' . $platform_icon_url, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #000;
            color: #fff;
            overflow: hidden;
            height: 100vh;
            width: 100vw;
        }
        

        /* Image Background */
        .image-background {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
            object-fit: cover;
            pointer-events: none;
        }

        .image-background-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.3);
            z-index: 2;
            pointer-events: none;
        }
        
        /* YouTube Music Player (Hidden) */
        .music-player-container {
            position: fixed;
            bottom: -100px;
            left: 0;
            width: 100%;
            height: 0;
            z-index: 999;
            opacity: 0;
            pointer-events: none;
        }
        
        .music-player-container iframe {
            width: 0;
            height: 0;
            border: none;
        }
        
        /* Templates Sidebar */
        .templates-sidebar {
            position: fixed;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 95px;
            height: 90vh;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            gap: 0;
            padding: 0;
            overflow-y: auto;
            overflow-x: hidden;
            background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(10px);
            border-top-right-radius: 20px;
            border-bottom-right-radius: 20px;
            border-left: none !important;
            transition: background-color 0.5s ease, border-color 0.5s ease;
            border: 3px solid transparent;
        }
        
        
        .templates-sidebar-wrapper {
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        
        .sidebar-scroll-button {
            width: 100%;
            padding: 0.75rem;
            background: rgba(0, 0, 0, 0.3);
            border: none;
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            flex-shrink: 0;
            z-index: 10;
        }
        
        .sidebar-scroll-button:hover {
            background: rgba(0, 0, 0, 0.5);
        }
        
        .sidebar-scroll-button:active {
            background: rgba(0, 0, 0, 0.7);
        }
        
        .sidebar-scroll-button.top {
            border-top-right-radius: 20px;
        }
        
        .sidebar-scroll-button.bottom {
            border-bottom-right-radius: 20px;
        }
        
        
        .sidebar-scroll-button i {
            font-size: 1.25rem;
        }
        
        .templates-sidebar-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            padding: 1rem 0.75rem;
            overflow-y: auto;
            overflow-x: hidden;
        }
        
        .templates-sidebar-content::-webkit-scrollbar {
            width: 4px;
        }
        
        .templates-sidebar-content::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
        }
        
        .templates-sidebar-content::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 2px;
        }
        
        .templates-sidebar-content::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
        }
        
        .template-sidebar-item {
            width: 100%;
            aspect-ratio: 1;
            border-radius: 12px;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            border: 3px solid;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .template-sidebar-item:hover {
            transform: scale(1.1);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.5);
        }
        
        .template-sidebar-item.active {
            transform: scale(1.15);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.7);
        }
        
        .template-sidebar-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .template-sidebar-item-name {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(to top, rgba(0, 0, 0, 0.8), transparent);
            color: white;
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.4rem 0.5rem;
            text-align: center;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            z-index: 1;
        }
        
        .template-sidebar-item.default {
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        }
        
        .template-sidebar-item.default i {
            font-size: 2rem;
            color: #fbbf24;
            animation: rotate 20s linear infinite;
        }
        
        .back-button {
            position: fixed;
            top: 2rem;
            left: 2rem;
            z-index: 1000;
            background: transparent;
            border: none;
            cursor: pointer;
            padding: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.3s ease;
            color: white;
            font-size: 1.5rem;
        }
        
        .back-button:hover {
            transform: translateX(-5px);
        }
        
        
        .back-button i {
            color: white;
        }
        
        .light-rays-container {
            width: 100%;
            height: 100%;
            position: relative;
            pointer-events: none;
            z-index: 3;
            overflow: hidden;
        }
        
        .counter-container {
            position: relative;
            display: inline-block;
        }
        
        .counter-counter {
            display: flex;
            overflow: hidden;
            line-height: 1;
        }
        
        .counter-digit {
            position: relative;
            width: 1ch;
            font-variant-numeric: tabular-nums;
        }
        
        .counter-number {
            position: absolute;
            top: 0;
            right: 0;
            bottom: 0;
            left: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .gradient-container {
            pointer-events: none;
            position: absolute;
            top: 0;
            bottom: 0;
            left: 0;
            right: 0;
        }
        
        .bottom-gradient {
            position: absolute;
            bottom: 0;
            width: 100%;
        }
        
        .timer-wrapper {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: 1000;
            display: flex;
            gap: 8px;
            align-items: center;
            direction: ltr; /* Always show mm:ss format */
        }
        
        .timer-separator {
            color: white;
            font-size: 80px;
            font-weight: 900;
            line-height: 1;
        }
        
        .stop-button {
            position: fixed;
            top: 2rem;
            right: 2rem;
            z-index: 1001;
            background: transparent;
            border: none;
            cursor: pointer;
            padding: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.3s ease;
            color: white;
            font-size: 1.5rem;
        }
        
        
        .stop-button:hover {
            transform: scale(1.1);
        }
        
        .stop-button i {
            color: white;
        }

        /* Right Sidebar (Control Panel) */
        .control-sidebar {
            position: fixed;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 280px;
            height: 90vh;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            gap: 0;
            padding: 0;
            overflow-y: auto;
            overflow-x: hidden;
            background: rgba(0, 0, 0, 0.4);
            backdrop-filter: blur(10px);
            border-top-left-radius: 20px;
            border-bottom-left-radius: 20px;
            border-right: none !important;
            transition: background-color 0.5s ease, border-color 0.5s ease;
            border: 3px solid transparent;
        }
        
        
        .control-sidebar-wrapper {
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        
        .control-sidebar-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            padding: 1.5rem;
            overflow-y: auto;
            overflow-x: hidden;
        }
        
        .control-sidebar-content::-webkit-scrollbar {
            width: 4px;
        }
        
        .control-sidebar-content::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
        }
        
        .control-sidebar-content::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 2px;
        }
        
        .control-sidebar-content::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
        }
        
        .control-section {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 12px;
            padding: 1rem;
        }
        
        .control-section-title {
            color: white;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .control-input {
            width: 100%;
            padding: 0.5rem;
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            color: white;
            font-size: 0.875rem;
        }
        
        /* Remove number input arrows */
        .control-input[type="number"]::-webkit-inner-spin-button,
        .control-input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            appearance: none;
            margin: 0;
        }
        
        .control-input[type="number"] {
            -moz-appearance: textfield;
            appearance: textfield;
        }
        
        .control-input:focus {
            outline: none;
            border-color: rgba(255, 255, 255, 0.4);
            background: rgba(255, 255, 255, 0.15);
        }
        
        .control-input::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }
        
        .pomodoro-options-sidebar {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.5rem;
        }
        
        .pomodoro-option-sidebar {
            border: 2px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            padding: 0.75rem;
            cursor: pointer;
            transition: all 0.2s;
            background: rgba(255, 255, 255, 0.05);
            text-align: center;
        }
        
        .pomodoro-option-sidebar:hover {
            border-color: rgba(255, 255, 255, 0.4);
            background: rgba(255, 255, 255, 0.1);
        }
        
        .pomodoro-option-sidebar.selected {
            border-color: rgba(59, 130, 246, 0.8);
            background: rgba(59, 130, 246, 0.2);
        }
        
        .pomodoro-option-title-sidebar {
            font-size: 0.875rem;
            font-weight: 700;
            color: white;
            margin-bottom: 0.25rem;
        }
        
        .pomodoro-option-desc-sidebar {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.7);
        }
        
        .notes-textarea {
            width: 100%;
            min-height: 120px;
            padding: 0.5rem;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 8px;
            color: white;
            font-size: 0.875rem;
            resize: vertical;
            font-family: inherit;
        }
        
        .notes-textarea:focus {
            outline: none;
            border-color: rgba(255, 255, 255, 0.4);
            background: rgba(255, 255, 255, 0.15);
        }
        
        .notes-textarea::placeholder {
            color: rgba(255, 255, 255, 0.5);
        }
        
        .task-item {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.5rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            margin-bottom: 0.5rem;
            min-width: 0;
            overflow: hidden;
        }
        
        
        .task-checkbox {
            width: 18px;
            height: 18px;
            min-width: 18px;
            margin-top: 2px;
            cursor: pointer;
            accent-color: #3b82f6;
            flex-shrink: 0;
        }
        
        .task-text {
            flex: 1;
            min-width: 0;
            color: white;
            font-size: 0.875rem;
            word-wrap: break-word;
            word-break: break-word;
            overflow-wrap: break-word;
            hyphens: auto;
            line-height: 1.4;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            line-clamp: 3;
            -webkit-box-orient: vertical;
        }
        
        .task-text.completed {
            text-decoration: line-through;
            opacity: 0.6;
        }
        
        .task-delete {
            flex-shrink: 0;
            min-width: 24px;
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.5);
            cursor: pointer;
            padding: 0.25rem;
            font-size: 0.75rem;
            transition: color 0.2s;
        }
        
        .task-delete:hover {
            color: #ef4444;
        }
        
        .tasks-list-container {
            max-height: 200px;
            overflow-y: auto;
            overflow-x: hidden;
        }
        
        .tasks-list-container::-webkit-scrollbar {
            width: 4px;
        }
        
        .tasks-list-container::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 2px;
        }
        
        .tasks-list-container::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 2px;
        }
        
        .tasks-list-container::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
        }
        
        .control-stop-button {
            width: 100%;
            padding: 0.875rem;
            background: rgba(239, 68, 68, 0.3);
            border: 2px solid rgba(239, 68, 68, 0.5);
            border-radius: 12px;
            color: white;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-top: auto;
        }
        
        .control-stop-button:hover {
            background: rgba(239, 68, 68, 0.5);
            border-color: rgba(239, 68, 68, 0.7);
            transform: translateY(-2px);
        }
        
        /* Bottom Control Bar */
        .bottom-control-bar {
            position: fixed;
            bottom: 2rem;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1000;
            display: flex;
            align-items: center;
            gap: 1.5rem;
            padding: 0.6rem 2rem;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(15px);
            border-radius: 50px;
            border: 2px solid rgba(255, 255, 255, 0.1);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        }
        
        .template-icon-container {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            min-width: 50px;
            min-height: 50px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.1);
            flex-shrink: 0;
            overflow: hidden;
            border: 2px solid rgba(255, 255, 255, 0.2);
        }
        
        .template-icon-container img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
            animation: rotate 20s linear infinite;
        }
        
        .template-icon-container i {
            font-size: 1.25rem;
            color: #fbbf24;
            animation: rotate 20s linear infinite;
            display: block !important;
            line-height: 1;
        }
        
        .stat-counter {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: white;
            font-size: 0.875rem;
        }
        
        .stat-counter i {
            font-size: 1rem;
            color: rgba(255, 255, 255, 0.8);
        }
        
        .stat-counter-value {
            font-weight: 700;
            font-size: 1rem;
        }
        
        .stat-counter-label {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.75rem;
        }
        
        .volume-control-container {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .volume-icon-btn {
            background: none;
            border: none;
            color: white;
            font-size: 1.25rem;
            cursor: pointer;
            padding: 0.5rem;
            border-radius: 50%;
            transition: all 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
        }
        
        .volume-icon-btn:hover {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .volume-slider-control {
            width: 100px;
            height: 4px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 2px;
            outline: none;
            cursor: pointer;
            -webkit-appearance: none;
            appearance: none;
        }
        
        .volume-slider-control::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 14px;
            height: 14px;
            background: white;
            border-radius: 50%;
            cursor: pointer;
            transition: background 0.2s;
        }
        
        .volume-slider-control::-webkit-slider-thumb:hover {
            background: #3b82f6;
        }
        
        .volume-slider-control::-moz-range-thumb {
            width: 14px;
            height: 14px;
            background: white;
            border-radius: 50%;
            cursor: pointer;
            border: none;
            transition: background 0.2s;
        }
        
        .volume-slider-control::-moz-range-thumb:hover {
            background: #3b82f6;
        }
        
        .pomodoro-mode {
            position: fixed;
            top: 2rem;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1000;
            color: white;
            font-size: 1.25rem;
            font-weight: 700;
            text-align: center;
            padding: 0.75rem 2rem;
            border-radius: 50px;
            backdrop-filter: blur(20px);
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            border: 2px solid rgba(255, 255, 255, 0.2);
            text-transform: uppercase;
            letter-spacing: 2px;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .pomodoro-mode.work {
            background: linear-gradient(135deg, rgba(34, 197, 94, 0.4), rgba(22, 163, 74, 0.4));
            border-color: rgba(34, 197, 94, 0.5);
        }
        
        .pomodoro-mode.break {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.4), rgba(37, 99, 235, 0.4));
            border-color: rgba(59, 130, 246, 0.5);
        }
        
        .pomodoro-mode-icon {
            font-size: 1.1rem;
        }
        
        .pomodoro-stats {
            position: fixed;
            bottom: 1.5rem;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1000;
            display: flex;
            gap: 1.5rem;
            align-items: center;
        }
        
        .stat-item {
            background: rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 1rem 1.5rem;
            text-align: center;
            min-width: 120px;
        }
        
        .stat-value {
            color: white;
            font-size: 2rem;
            font-weight: 900;
            line-height: 1;
            margin-bottom: 0.25rem;
        }
        
        .stat-label {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .progress-container {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            width: 100%;
            padding: 0;
        }
        
        .progress-bar {
            width: 100%;
            height: 8px;
            border-radius: 0;
            overflow: hidden;
        }
        
        .progress-fill {
            height: 100%;
            background: white;
            border-radius: 0;
            transition: width 1s linear;
        }
        
        .progress-fill.work {
            background: #22c55e;
        }
        
        .progress-fill.break {
            background: #3b82f6;
        }
        
        .settings-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(8px);
            z-index: 2000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        
        .settings-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 16px;
            padding: 2rem;
            max-width: 500px;
            width: 100%;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
            animation: slideUp 0.3s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .settings-header {
            margin-bottom: 2rem;
        }
        
        .settings-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }
        
        .settings-description {
            color: #6b7280;
            font-size: 0.95rem;
        }
        
        .settings-form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        
        .form-label {
            font-size: 0.95rem;
            font-weight: 600;
            color: #374151;
        }
        
        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.2s;
            background: white;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .pomodoro-options {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .pomodoro-option {
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.5rem;
            cursor: pointer;
            transition: all 0.2s;
            background: white;
            text-align: center;
        }
        
        .pomodoro-option:hover {
            border-color: #3b82f6;
            background: #f0f9ff;
        }
        
        .pomodoro-option.selected {
            border-color: #3b82f6;
            background: #eff6ff;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        
        .pomodoro-option-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }
        
        .pomodoro-option-desc {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .template-options {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 1rem;
            max-height: 300px;
            overflow-y: auto;
            padding: 0.5rem;
        }

        .template-option {
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 0;
            cursor: pointer;
            transition: all 0.2s;
            background: white;
            text-align: center;
            position: relative;
            aspect-ratio: 16/9;
            overflow: hidden;
        }

        .template-option:hover {
            border-color: #3b82f6;
            background: #f0f9ff;
        }

        .template-option.selected {
            border-color: #3b82f6;
            background: #eff6ff;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .template-option.no-template {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 0.5rem;
            position: relative;
            border: 2px solid #3b82f6;
            background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%);
        }
        
        .template-option.no-template::before {
            content: 'DEFAULT';
            position: absolute;
            top: 0.5rem;
            right: 0.5rem;
            background: #3b82f6;
            color: white;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 0.25rem 0.5rem;
            border-radius: 4px;
            letter-spacing: 0.5px;
            z-index: 1;
        }
        

        .template-option.no-template i {
            font-size: 2rem;
            color: #fbbf24;
            animation: rotate 20s linear infinite;
        }

        .template-option.no-template span {
            font-size: 0.75rem;
            color: #fff;
            font-weight: 600;
        }
        
        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .template-thumbnail {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
        }

        .template-name {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: rgba(0, 0, 0, 0.7);
            color: white;
            padding: 0.5rem;
            font-size: 0.75rem;
            text-align: center;
            font-weight: 500;
        }
        
        .settings-footer {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        
        .btn-primary {
            flex: 1;
            padding: 0.875rem 1.5rem;
            background: #3b82f6;
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        
        .btn-primary:hover {
            background: #2563eb;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3);
        }
        
        .btn-primary:active {
            transform: translateY(0);
        }
        
        .settings-button {
            position: fixed;
            top: 2rem;
            right: 5rem;
            z-index: 1001;
            background: transparent;
            border: none;
            cursor: pointer;
            padding: 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.3s ease;
            color: white;
            font-size: 1.5rem;
        }
        
        
        .settings-button i {
            color: white;
        }
        
        /* Alert Dialog Styles */
        .alert-dialog-overlay {
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            animation: fadeIn 0.2s ease;
        }
        
        .alert-dialog-content {
            background: #1f2937;
            border-radius: 12px;
            padding: 0;
            max-width: 420px;
            width: 90%;
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5);
            animation: slideUp 0.2s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .alert-dialog-header {
            padding: 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .alert-dialog-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: white;
            margin: 0;
        }
        
        .alert-dialog-description {
            margin-top: 0.5rem;
            font-size: 0.875rem;
            color: rgba(255, 255, 255, 0.7);
            line-height: 1.5;
        }
        
        .alert-dialog-footer {
            padding: 1.5rem;
            display: flex;
            gap: 0.75rem;
            justify-content: flex-end;
        }
        
        
        .alert-dialog-button {
            padding: 0.625rem 1.25rem;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            border: none;
        }
        
        .alert-dialog-cancel {
            background: rgba(255, 255, 255, 0.1);
            color: white;
        }
        
        .alert-dialog-cancel:hover {
            background: rgba(255, 255, 255, 0.2);
        }
        
        .alert-dialog-action {
            background: #ef4444;
            color: white;
        }
        
        .alert-dialog-action:hover {
            background: #dc2626;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
    </style>
</head>
<body>
    <button class="back-button" id="backButton" aria-label="<?php _e('go_back', 'Go back'); ?>">
        <i class="fas fa-arrow-left"></i>
    </button>
    
    <div id="root"></div>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script>
        // Hide back button on first visit
        (function() {
            const backButton = document.getElementById('backButton');
            const isFirstVisit = !localStorage.getItem('revision_visited');
            
            if (backButton) {
                if (isFirstVisit) {
                    // Hide the back button on first visit
                    backButton.style.display = 'none';
                    // Mark as visited
                    localStorage.setItem('revision_visited', 'true');
                } else {
                    // Show back button and allow going back on subsequent visits
                    backButton.style.display = 'flex';
                    backButton.addEventListener('click', function() {
                        window.history.back();
                    });
                }
            }
        })();
    </script>
    
    <script type="module">
        import React, { useRef, useEffect, useState } from 'https://esm.sh/react@18';
        import ReactDOM from 'https://esm.sh/react-dom@18/client';
        import { Renderer, Program, Triangle, Mesh } from 'https://esm.sh/ogl@1.0.11';
        import { motion, useSpring, useTransform } from 'https://esm.sh/motion@11.11.17/react';
        
        const revisionTranslations = <?php echo json_encode($revision_translations, JSON_UNESCAPED_UNICODE); ?>;
        const t = revisionTranslations;
        
        const DEFAULT_COLOR = '#ffffff';
        
        const hexToRgb = hex => {
            const m = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
            return m ? [parseInt(m[1], 16) / 255, parseInt(m[2], 16) / 255, parseInt(m[3], 16) / 255] : [1, 1, 1];
        };
        
        const getAnchorAndDir = (origin, w, h) => {
            const outside = 0.2;
            switch (origin) {
                case 'top-left':
                    return { anchor: [0, -outside * h], dir: [0, 1] };
                case 'top-right':
                    return { anchor: [w, -outside * h], dir: [0, 1] };
                case 'left':
                    return { anchor: [-outside * w, 0.5 * h], dir: [1, 0] };
                case 'right':
                    return { anchor: [(1 + outside) * w, 0.5 * h], dir: [-1, 0] };
                case 'bottom-left':
                    return { anchor: [0, (1 + outside) * h], dir: [0, -1] };
                case 'bottom-center':
                    return { anchor: [0.5 * w, (1 + outside) * h], dir: [0, -1] };
                case 'bottom-right':
                    return { anchor: [w, (1 + outside) * h], dir: [0, -1] };
                default: // "top-center"
                    return { anchor: [0.5 * w, -outside * h], dir: [0, 1] };
            }
        };
        
        const LightRays = ({
            raysOrigin = 'top-center',
            raysColor = DEFAULT_COLOR,
            raysSpeed = 1,
            lightSpread = 1,
            rayLength = 2,
            pulsating = false,
            fadeDistance = 1.0,
            saturation = 1.0,
            followMouse = true,
            mouseInfluence = 0.1,
            noiseAmount = 0.0,
            distortion = 0.0,
            className = ''
        }) => {
            const containerRef = useRef(null);
            const uniformsRef = useRef(null);
            const rendererRef = useRef(null);
            const mouseRef = useRef({ x: 0.5, y: 0.5 });
            const smoothMouseRef = useRef({ x: 0.5, y: 0.5 });
            const animationIdRef = useRef(null);
            const meshRef = useRef(null);
            const cleanupFunctionRef = useRef(null);
            const [isVisible, setIsVisible] = useState(true);
            const observerRef = useRef(null);
            
            useEffect(() => {
                if (!containerRef.current) return;
                
                // Set visible immediately since container is always in view
                setIsVisible(true);
                
                observerRef.current = new IntersectionObserver(
                    entries => {
                        const entry = entries[0];
                        setIsVisible(entry.isIntersecting);
                    },
                    { threshold: 0.1 }
                );
                
                observerRef.current.observe(containerRef.current);
                
                return () => {
                    if (observerRef.current) {
                        observerRef.current.disconnect();
                        observerRef.current = null;
                    }
                };
            }, []);
            
            useEffect(() => {
                if (!isVisible || !containerRef.current) return;
                
                if (cleanupFunctionRef.current) {
                    cleanupFunctionRef.current();
                    cleanupFunctionRef.current = null;
                }
                
                const initializeWebGL = async () => {
                    if (!containerRef.current) return;
                    
                    await new Promise(resolve => setTimeout(resolve, 10));
                    
                    if (!containerRef.current) return;
                    
                    const renderer = new Renderer({
                        dpr: Math.min(window.devicePixelRatio, 2),
                        alpha: true
                    });
                    rendererRef.current = renderer;
                    
                    const gl = renderer.gl;
                    gl.canvas.style.width = '100%';
                    gl.canvas.style.height = '100%';
                    
                    while (containerRef.current.firstChild) {
                        containerRef.current.removeChild(containerRef.current.firstChild);
                    }
                    containerRef.current.appendChild(gl.canvas);
                    
                    const vert = `
attribute vec2 position;
varying vec2 vUv;
void main() {
  vUv = position * 0.5 + 0.5;
  gl_Position = vec4(position, 0.0, 1.0);
}`;
                    
                    const frag = `precision highp float;

uniform float iTime;
uniform vec2  iResolution;

uniform vec2  rayPos;
uniform vec2  rayDir;
uniform vec3  raysColor;
uniform float raysSpeed;
uniform float lightSpread;
uniform float rayLength;
uniform float pulsating;
uniform float fadeDistance;
uniform float saturation;
uniform vec2  mousePos;
uniform float mouseInfluence;
uniform float noiseAmount;
uniform float distortion;

varying vec2 vUv;

float noise(vec2 st) {
  return fract(sin(dot(st.xy, vec2(12.9898,78.233))) * 43758.5453123);
}

float rayStrength(vec2 raySource, vec2 rayRefDirection, vec2 coord,
                  float seedA, float seedB, float speed) {
  vec2 sourceToCoord = coord - raySource;
  vec2 dirNorm = normalize(sourceToCoord);
  float cosAngle = dot(dirNorm, rayRefDirection);

  float distortedAngle = cosAngle + distortion * sin(iTime * 2.0 + length(sourceToCoord) * 0.01) * 0.2;
  
  float spreadFactor = pow(max(distortedAngle, 0.0), 1.0 / max(lightSpread, 0.001));

  float distance = length(sourceToCoord);
  float maxDistance = iResolution.x * rayLength;
  float lengthFalloff = clamp((maxDistance - distance) / maxDistance, 0.0, 1.0);
  
  float fadeFalloff = clamp((iResolution.x * fadeDistance - distance) / (iResolution.x * fadeDistance), 0.5, 1.0);
  float pulse = pulsating > 0.5 ? (0.8 + 0.2 * sin(iTime * speed * 3.0)) : 1.0;

  float baseStrength = clamp(
    (0.45 + 0.15 * sin(distortedAngle * seedA + iTime * speed)) +
    (0.3 + 0.2 * cos(-distortedAngle * seedB + iTime * speed)),
    0.0, 1.0
  );

  return baseStrength * lengthFalloff * fadeFalloff * spreadFactor * pulse;
}

void mainImage(out vec4 fragColor, in vec2 fragCoord) {
  vec2 coord = vec2(fragCoord.x, iResolution.y - fragCoord.y);
  
  vec2 finalRayDir = rayDir;
  if (mouseInfluence > 0.0) {
    vec2 mouseScreenPos = mousePos * iResolution.xy;
    vec2 mouseDirection = normalize(mouseScreenPos - rayPos);
    finalRayDir = normalize(mix(rayDir, mouseDirection, mouseInfluence));
  }

  vec4 rays1 = vec4(1.0) *
               rayStrength(rayPos, finalRayDir, coord, 36.2214, 21.11349,
                           1.5 * raysSpeed);
  vec4 rays2 = vec4(1.0) *
               rayStrength(rayPos, finalRayDir, coord, 22.3991, 18.0234,
                           1.1 * raysSpeed);

  fragColor = rays1 * 0.5 + rays2 * 0.4;

  if (noiseAmount > 0.0) {
    float n = noise(coord * 0.01 + iTime * 0.1);
    fragColor.rgb *= (1.0 - noiseAmount + noiseAmount * n);
  }

  float brightness = 1.0 - (coord.y / iResolution.y);
  fragColor.x *= 0.1 + brightness * 0.8;
  fragColor.y *= 0.3 + brightness * 0.6;
  fragColor.z *= 0.5 + brightness * 0.5;

  if (saturation != 1.0) {
    float gray = dot(fragColor.rgb, vec3(0.299, 0.587, 0.114));
    fragColor.rgb = mix(vec3(gray), fragColor.rgb, saturation);
  }

  fragColor.rgb *= raysColor;
}

void main() {
  vec4 color;
  mainImage(color, gl_FragCoord.xy);
  gl_FragColor  = color;
}`;

                    const uniforms = {
                        iTime: { value: 0 },
                        iResolution: { value: [1, 1] },

                        rayPos: { value: [0, 0] },
                        rayDir: { value: [0, 1] },

                        raysColor: { value: hexToRgb(raysColor) },
                        raysSpeed: { value: raysSpeed },
                        lightSpread: { value: lightSpread },
                        rayLength: { value: rayLength },
                        pulsating: { value: pulsating ? 1.0 : 0.0 },
                        fadeDistance: { value: fadeDistance },
                        saturation: { value: saturation },
                        mousePos: { value: [0.5, 0.5] },
                        mouseInfluence: { value: mouseInfluence },
                        noiseAmount: { value: noiseAmount },
                        distortion: { value: distortion }
                    };
                    uniformsRef.current = uniforms;

                    const geometry = new Triangle(gl);
                    const program = new Program(gl, {
                        vertex: vert,
                        fragment: frag,
                        uniforms
                    });
                    const mesh = new Mesh(gl, { geometry, program });
                    meshRef.current = mesh;

                    const updatePlacement = () => {
                        if (!containerRef.current || !renderer) return;

                        renderer.dpr = Math.min(window.devicePixelRatio, 2);

                        const { clientWidth: wCSS, clientHeight: hCSS } = containerRef.current;
                        renderer.setSize(wCSS, hCSS);

                        const dpr = renderer.dpr;
                        const w = wCSS * dpr;
                        const h = hCSS * dpr;

                        uniforms.iResolution.value = [w, h];

                        const { anchor, dir } = getAnchorAndDir(raysOrigin, w, h);
                        uniforms.rayPos.value = anchor;
                        uniforms.rayDir.value = dir;
                    };

                    const loop = t => {
                        if (!rendererRef.current || !uniformsRef.current || !meshRef.current) {
                            return;
                        }

                        uniforms.iTime.value = t * 0.001;

                        if (followMouse && mouseInfluence > 0.0) {
                            const smoothing = 0.92;

                            smoothMouseRef.current.x = smoothMouseRef.current.x * smoothing + mouseRef.current.x * (1 - smoothing);
                            smoothMouseRef.current.y = smoothMouseRef.current.y * smoothing + mouseRef.current.y * (1 - smoothing);

                            uniforms.mousePos.value = [smoothMouseRef.current.x, smoothMouseRef.current.y];
                        }

                        try {
                            renderer.render({ scene: mesh });
                            animationIdRef.current = requestAnimationFrame(loop);
                        } catch (error) {
                            console.warn('WebGL rendering error:', error);
                            return;
                        }
                    };

                    window.addEventListener('resize', updatePlacement);
                    updatePlacement();
                    animationIdRef.current = requestAnimationFrame(loop);

                    cleanupFunctionRef.current = () => {
                        if (animationIdRef.current) {
                            cancelAnimationFrame(animationIdRef.current);
                            animationIdRef.current = null;
                        }

                        window.removeEventListener('resize', updatePlacement);

                        if (renderer) {
                            try {
                                const canvas = renderer.gl.canvas;
                                const loseContextExt = renderer.gl.getExtension('WEBGL_lose_context');
                                if (loseContextExt) {
                                    loseContextExt.loseContext();
                                }

                                if (canvas && canvas.parentNode) {
                                    canvas.parentNode.removeChild(canvas);
                                }
                            } catch (error) {
                                console.warn('Error during WebGL cleanup:', error);
                            }
                        }

                        rendererRef.current = null;
                        uniformsRef.current = null;
                        meshRef.current = null;
                    };
                };
                
                initializeWebGL();
                
                return () => {
                    if (cleanupFunctionRef.current) {
                        cleanupFunctionRef.current();
                        cleanupFunctionRef.current = null;
                    }
                };
            }, [
                isVisible,
                raysOrigin,
                raysColor,
                raysSpeed,
                lightSpread,
                rayLength,
                pulsating,
                fadeDistance,
                saturation,
                followMouse,
                mouseInfluence,
                noiseAmount,
                distortion
            ]);
            
            useEffect(() => {
                if (!uniformsRef.current || !containerRef.current || !rendererRef.current) return;
                
                const u = uniformsRef.current;
                const renderer = rendererRef.current;
                
                u.raysColor.value = hexToRgb(raysColor);
                u.raysSpeed.value = raysSpeed;
                u.lightSpread.value = lightSpread;
                u.rayLength.value = rayLength;
                u.pulsating.value = pulsating ? 1.0 : 0.0;
                u.fadeDistance.value = fadeDistance;
                u.saturation.value = saturation;
                u.mouseInfluence.value = mouseInfluence;
                u.noiseAmount.value = noiseAmount;
                u.distortion.value = distortion;
                
                const { clientWidth: wCSS, clientHeight: hCSS } = containerRef.current;
                const dpr = renderer.dpr;
                const { anchor, dir } = getAnchorAndDir(raysOrigin, wCSS * dpr, hCSS * dpr);
                u.rayPos.value = anchor;
                u.rayDir.value = dir;
            }, [
                raysColor,
                raysSpeed,
                lightSpread,
                raysOrigin,
                rayLength,
                pulsating,
                fadeDistance,
                saturation,
                mouseInfluence,
                noiseAmount,
                distortion
            ]);
            
            useEffect(() => {
                const handleMouseMove = e => {
                    if (!containerRef.current || !rendererRef.current) return;
                    const rect = containerRef.current.getBoundingClientRect();
                    const x = (e.clientX - rect.left) / rect.width;
                    const y = (e.clientY - rect.top) / rect.height;
                    mouseRef.current = { x, y };
                };
                
                if (followMouse) {
                    window.addEventListener('mousemove', handleMouseMove);
                    return () => window.removeEventListener('mousemove', handleMouseMove);
                }
            }, [followMouse]);
            
            return React.createElement('div', {
                ref: containerRef,
                className: `light-rays-container ${className}`.trim()
            });
        };
        
        function Number({ mv, number, height }) {
            let y = useTransform(mv, latest => {
                let placeValue = latest % 10;
                let offset = (10 + number - placeValue) % 10;
                let memo = offset * height;
                if (offset > 5) {
                    memo -= 10 * height;
                }
                return memo;
            });
            
            return React.createElement(motion.span, {
                className: 'counter-number',
                style: { y }
            }, number);
        }
        
        function Digit({ place, value, height, digitStyle }) {
            let valueRoundedToPlace = Math.floor(value / place);
            let animatedValue = useSpring(valueRoundedToPlace);
            
            useEffect(() => {
                animatedValue.set(valueRoundedToPlace);
            }, [animatedValue, valueRoundedToPlace]);
            
            return React.createElement('div', {
                className: 'counter-digit',
                style: { height, ...digitStyle }
            },
                Array.from({ length: 10 }, (_, i) =>
                    React.createElement(Number, {
                        key: i,
                        mv: animatedValue,
                        number: i,
                        height: height
                    })
                )
            );
        }
        
        function Counter({
            value,
            fontSize = 100,
            padding = 0,
            places = [100, 10, 1],
            gap = 8,
            borderRadius = 4,
            horizontalPadding = 8,
            textColor = 'white',
            fontWeight = 'bold',
            containerStyle,
            counterStyle,
            digitStyle,
            gradientHeight = 16,
            gradientFrom = 'black',
            gradientTo = 'transparent',
            topGradientStyle,
            bottomGradientStyle
        }) {
            const height = fontSize + padding;
            const defaultCounterStyle = {
                fontSize,
                gap: gap,
                borderRadius: borderRadius,
                paddingLeft: horizontalPadding,
                paddingRight: horizontalPadding,
                color: textColor,
                fontWeight: fontWeight
            };
            const defaultTopGradientStyle = {
                height: gradientHeight,
                background: `linear-gradient(to bottom, ${gradientFrom}, ${gradientTo})`
            };
            const defaultBottomGradientStyle = {
                height: gradientHeight,
                background: `linear-gradient(to top, ${gradientFrom}, ${gradientTo})`
            };
            
            return React.createElement('div', {
                className: 'counter-container',
                style: containerStyle
            },
                React.createElement('div', {
                    className: 'counter-counter',
                    style: { ...defaultCounterStyle, ...counterStyle }
                },
                    places.map(place =>
                        React.createElement(Digit, {
                            key: place,
                            place: place,
                            value: value,
                            height: height,
                            digitStyle: digitStyle
                        })
                    )
                ),
                React.createElement('div', { className: 'gradient-container' },
                    React.createElement('div', {
                        className: 'top-gradient',
                        style: topGradientStyle ? topGradientStyle : defaultTopGradientStyle
                    }),
                    React.createElement('div', {
                        className: 'bottom-gradient',
                        style: bottomGradientStyle ? bottomGradientStyle : defaultBottomGradientStyle
                    })
                )
            );
        }
        
        function SettingsModal_DEPRECATED({ onSave, isOpen, onClose, templates }) {
            const [hours, setHours] = useState(1);
            const [pomodoroType, setPomodoroType] = useState('25/5');
            const [selectedTemplate, setSelectedTemplate] = useState(null);
            
            if (!isOpen) return null;
            
            const handleSubmit = (e) => {
                e.preventDefault();
                onSave({
                    hours: parseInt(hours),
                    pomodoroType: pomodoroType,
                    template: selectedTemplate
                });
            };
            
            return React.createElement('div', { className: 'settings-overlay', onClick: onClose },
                React.createElement('div', { className: 'settings-card', onClick: (e) => e.stopPropagation() },
                    React.createElement('div', { className: 'settings-header' },
                        React.createElement('h2', { className: 'settings-title' }, t.set_goal_title || 'Set Your Goal'),
                        React.createElement('p', { className: 'settings-description' }, t.set_goal_description || 'Choose your work duration and Pomodoro pattern')
                    ),
                    React.createElement('form', { className: 'settings-form', onSubmit: handleSubmit },
                        React.createElement('div', { className: 'form-group' },
                            React.createElement('label', { className: 'form-label', htmlFor: 'hours' }, t.work_duration_label || 'Work Duration (Hours)'),
                            React.createElement('input', {
                                id: 'hours',
                                type: 'number',
                                className: 'form-input',
                                min: '1',
                                max: '12',
                                value: hours,
                                onChange: (e) => setHours(e.target.value),
                                required: true
                            })
                        ),
                        React.createElement('div', { className: 'form-group' },
                            React.createElement('label', { className: 'form-label' }, t.pomodoro_pattern_label || 'Pomodoro Pattern'),
                            React.createElement('div', { className: 'pomodoro-options' },
                                React.createElement('div', {
                                    className: `pomodoro-option ${pomodoroType === '25/5' ? 'selected' : ''}`,
                                    onClick: () => setPomodoroType('25/5')
                                },
                                    React.createElement('div', { className: 'pomodoro-option-title' }, t.option_25_title || '25/5'),
                                    React.createElement('div', { className: 'pomodoro-option-desc' }, t.option_25_desc || '25 min work • 5 min break')
                                ),
                                React.createElement('div', {
                                    className: `pomodoro-option ${pomodoroType === '50/10' ? 'selected' : ''}`,
                                    onClick: () => setPomodoroType('50/10')
                                },
                                    React.createElement('div', { className: 'pomodoro-option-title' }, t.option_50_title || '50/10'),
                                    React.createElement('div', { className: 'pomodoro-option-desc' }, t.option_50_desc || '50 min work • 10 min break')
                                )
                            )
                        ),
                        React.createElement('div', { className: 'form-group' },
                            React.createElement('label', { className: 'form-label' }, t.background_template_label || 'Background Template'),
                            React.createElement('div', { className: 'template-options' },
                                React.createElement('div', {
                                    className: `template-option no-template ${selectedTemplate === null ? 'selected' : ''}`,
                                    onClick: () => setSelectedTemplate(null)
                                },
                                    React.createElement('i', { className: 'fas fa-sun' }),
                                    React.createElement('span', null, t.no_template || 'Default (Light Rays)')
                                ),
                                templates && templates.map(template =>
                                    React.createElement('div', {
                                        key: template.id,
                                        className: `template-option ${selectedTemplate && selectedTemplate.id === template.id ? 'selected' : ''}`,
                                        onClick: () => setSelectedTemplate(template)
                                    },
                                        template.image_url ? 
                                            React.createElement('img', { 
                                                src: template.image_url, 
                                                alt: template.name,
                                                className: 'template-thumbnail'
                                            }) : 
                                            React.createElement('div', { 
                                                style: { 
                                                    width: '100%', 
                                                    height: '100%', 
                                                    background: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                                                    display: 'flex',
                                                    alignItems: 'center',
                                                    justifyContent: 'center',
                                                    color: 'white',
                                                    fontSize: '2rem'
                                                }
                                            }, React.createElement('i', { className: 'fas fa-image' })),
                                        React.createElement('div', { className: 'template-name' }, template.name)
                                    )
                                )
                            )
                        ),
                        React.createElement('div', { className: 'settings-footer' },
                            React.createElement('button', {
                                type: 'button',
                                className: 'btn-primary',
                                style: { background: '#6b7280' },
                                onClick: onClose
                            }, t.cancel || 'Cancel'),
                            React.createElement('button', {
                                type: 'submit',
                                className: 'btn-primary'
                            }, t.start_session || 'Start Session')
                        )
                    )
                )
            );
        }
        
        function SuccessDialog({ open, onStay, onLeave }) {
            if (!open) return null;
            
            return React.createElement('div', {
                className: 'alert-dialog-overlay',
                onClick: (e) => {
                    if (e.target === e.currentTarget) {
                        // Don't close on overlay click for success dialog
                    }
                }
            },
                React.createElement('div', { className: 'alert-dialog-content' },
                    React.createElement('div', { className: 'alert-dialog-header', style: { textAlign: 'center', paddingBottom: '1rem' } },
                        React.createElement('i', { className: 'fas fa-check-circle', style: { color: '#22c55e', fontSize: '3rem', marginBottom: '1rem', display: 'block' } }),
                        React.createElement('h2', { className: 'alert-dialog-title', style: { marginBottom: '0.5rem' } }, t.success_title || 'Revision session saved successfully!'),
                        React.createElement('p', { className: 'alert-dialog-description' }, t.success_description || 'Your revision session has been saved. What would you like to do next?')
                    ),
                    React.createElement('div', { className: 'alert-dialog-footer' },
                        React.createElement('button', {
                            className: 'alert-dialog-button alert-dialog-cancel',
                            onClick: onStay
                        }, t.stay_button || 'Stay'),
                        React.createElement('button', {
                            className: 'alert-dialog-button alert-dialog-action',
                            onClick: onLeave
                        }, t.leave_button || 'Leave')
                    )
                )
            );
        }
        
        function AlertDialog({ open, onOpenChange, title, description, onConfirm, onCancel }) {
            if (!open) return null;
            
            return React.createElement('div', {
                className: 'alert-dialog-overlay',
                onClick: (e) => {
                    if (e.target === e.currentTarget) {
                        onOpenChange(false);
                    }
                }
            },
                React.createElement('div', { className: 'alert-dialog-content' },
                    React.createElement('div', { className: 'alert-dialog-header' },
                        React.createElement('h2', { className: 'alert-dialog-title' }, title),
                        description && React.createElement('p', { className: 'alert-dialog-description' }, description)
                    ),
                    React.createElement('div', { className: 'alert-dialog-footer' },
                        React.createElement('button', {
                            className: 'alert-dialog-button alert-dialog-cancel',
                            onClick: () => {
                                if (onCancel) onCancel();
                                onOpenChange(false);
                            }
                        }, t.cancel || 'Cancel'),
                        React.createElement('button', {
                            className: 'alert-dialog-button alert-dialog-action',
                            onClick: () => {
                                if (onConfirm) onConfirm();
                                onOpenChange(false);
                            }
                        }, t.finish_save || 'Finish & Save')
                    )
                )
            );
        }
        
        function Timer({ onModeChange, onTemplateChange, templates, selectedTemplate: propSelectedTemplate, onTemplateSelect }) {
            const [settings, setSettings] = useState(null);
            const [showFinishDialog, setShowFinishDialog] = useState(false);
            const [showSuccessDialog, setShowSuccessDialog] = useState(false);
            const [selectedTemplate, setSelectedTemplate] = useState(propSelectedTemplate || null);
            
            // Sync with prop changes
            useEffect(() => {
                if (propSelectedTemplate !== selectedTemplate) {
                    setSelectedTemplate(propSelectedTemplate);
                    if (propSelectedTemplate) {
                        setupTemplateBackground(propSelectedTemplate);
                        if (onTemplateChange) onTemplateChange(true);
                    } else {
                        removeTemplateBackground();
                        if (onTemplateChange) onTemplateChange(false);
                    }
                }
            }, [propSelectedTemplate]);
            
            // Track pomodoro type for initial display
            const [displayPomodoroType, setDisplayPomodoroType] = useState('25/5');
            
            // Calculate initial timer duration
            const getInitialTimeLeft = () => {
                if (settings) {
                    return settings.pomodoroType === '25/5' ? 25 * 60 : 50 * 60;
                }
                return displayPomodoroType === '25/5' ? 25 * 60 : 50 * 60;
            };
            
            const [timeLeft, setTimeLeft] = useState(getInitialTimeLeft());
            
            // Calculate durations based on settings or display pomodoro type
            const getDurations = () => {
                const pomodoroTypeToUse = settings ? settings.pomodoroType : displayPomodoroType;
                
                if (pomodoroTypeToUse === '25/5') {
                    return { work: 25 * 60, break: 5 * 60 };
                } else {
                    return { work: 50 * 60, break: 10 * 60 };
                }
            };
            
            const { work: WORK_DURATION, break: BREAK_DURATION } = getDurations();
            
            // Update timeLeft when displayPomodoroType changes (during initial setup)
            useEffect(() => {
                if (!settings) {
                    const newDuration = displayPomodoroType === '25/5' ? 25 * 60 : 50 * 60;
                    setTimeLeft(newDuration);
                }
            }, [displayPomodoroType, settings]);
            const [isPaused, setIsPaused] = useState(false);
            const [isWorkMode, setIsWorkMode] = useState(true);
            const [completedSessions, setCompletedSessions] = useState(0);
            const [completedBreaks, setCompletedBreaks] = useState(0);
            const [totalWorkSeconds, setTotalWorkSeconds] = useState(0);
            const [targetWorkSeconds, setTargetWorkSeconds] = useState(0);
            const [initialWorkDuration, setInitialWorkDuration] = useState(WORK_DURATION);
            const [workTimeBeforeBreak, setWorkTimeBeforeBreak] = useState(null); // Store work time when entering break
            
            // Update light color based on mode
            useEffect(() => {
                if (onModeChange) {
                    if (isWorkMode) {
                        onModeChange('#fbf2b6'); // Default color for work
                    } else {
                        onModeChange('#60a5fa'); // Blue color for break
                    }
                }
            }, [isWorkMode, onModeChange]);
            
            // Track initial duration when work mode starts
            useEffect(() => {
                if (isWorkMode && settings && !isPaused) {
                    const workDuration = settings.pomodoroType === '25/5' ? 25 * 60 : 50 * 60;
                    setInitialWorkDuration(workDuration);
                }
            }, [isWorkMode, settings, isPaused]);
            
            useEffect(() => {
                if (isPaused || !settings) return;
                
                const workDuration = settings.pomodoroType === '25/5' ? 25 * 60 : 50 * 60;
                const breakDuration = settings.pomodoroType === '25/5' ? 5 * 60 : 10 * 60;
                
                const interval = setInterval(() => {
                    // Continuously track work time during active work mode (before decrementing timer)
                    if (isWorkMode) {
                        setTotalWorkSeconds(prev => prev + 1);
                    }
                    
                    setTimeLeft(prev => {
                        if (prev <= 1) {
                            // Timer finished, switch mode
                            // Note: The work time for this second was already tracked above
                            if (isWorkMode) {
                                setCompletedSessions(prev => prev + 1);
                                setWorkTimeBeforeBreak(null); // Clear any stored time when work session completes naturally
                                setIsWorkMode(false);
                                return breakDuration;
                            } else {
                                setCompletedBreaks(prev => prev + 1);
                                setIsWorkMode(true);
                                setInitialWorkDuration(workDuration);
                                // When break ends naturally, start fresh work session (don't restore previous time)
                                setWorkTimeBeforeBreak(null); // Clear any stored time
                                return workDuration;
                            }
                        }
                        return prev - 1;
                    });
                }, 1000);
                
                return () => clearInterval(interval);
            }, [isPaused, isWorkMode, settings]);
            
            const handleSaveSettings = (newSettings) => {
                setSettings(newSettings);
                setShowSettings(false);
                const targetHours = newSettings.hours;
                setTargetWorkSeconds(targetHours * 3600);
                
                // Set selected template (use prop if available, otherwise from settings)
                const templateToUse = selectedTemplate || newSettings.template || null;
                setSelectedTemplate(templateToUse);
                
                // Notify parent component of template selection
                if (onTemplateSelect) {
                    onTemplateSelect(templateToUse);
                }
                
                // Setup image background and music if template is selected
                if (templateToUse) {
                    setupTemplateBackground(templateToUse);
                    if (onTemplateChange) onTemplateChange(true);
                } else {
                    removeTemplateBackground();
                    if (onTemplateChange) onTemplateChange(false);
                }
                
                // Reset all counters
                setCompletedSessions(0);
                setCompletedBreaks(0);
                setTotalWorkSeconds(0);
                setIsPaused(false);
                setIsWorkMode(true);
                
                // Clear notes and tasks from localStorage when starting a new session
                localStorage.removeItem('revision_notes');
                localStorage.removeItem('revision_tasks');
                
                // Set initial timer based on pomodoro type
                if (newSettings.pomodoroType === '25/5') {
                    setTimeLeft(25 * 60);
                } else {
                    setTimeLeft(50 * 60);
                }
            };

            // Extract YouTube video ID from URL
            const extractYouTubeId = (url) => {
                if (!url) return null;
                const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|&v=)([^#&?]*).*/;
                const match = url.match(regExp);
                return (match && match[2].length === 11) ? match[2] : null;
            };

            const removeTemplateBackground = () => {
                // Remove image background
                const existingImage = document.querySelector('.image-background');
                if (existingImage) {
                    existingImage.remove();
                }
                const overlay = document.querySelector('.image-background-overlay');
                if (overlay) {
                    overlay.remove();
                }
                // Remove music player and destroy YouTube player instance
                const musicPlayer = document.querySelector('.music-player-container');
                if (musicPlayer) {
                    const playerId = musicPlayer.dataset.playerId;
                    if (playerId && window['ytPlayer_' + playerId]) {
                        try {
                            window['ytPlayer_' + playerId].destroy();
                        } catch (e) {
                            console.warn('Error destroying YouTube player:', e);
                        }
                        delete window['ytPlayer_' + playerId];
                    }
                    musicPlayer.remove();
                }
            };

            const setupTemplateBackground = (template) => {
                // Remove existing background
                removeTemplateBackground();
                
                // Setup image background if available
                if (template.image_url) {
                    const image = document.createElement('img');
                    image.src = template.image_url;
                    image.className = 'image-background';
                    image.style.objectFit = 'cover';
                    
                    // Add overlay
                    const overlay = document.createElement('div');
                    overlay.className = 'image-background-overlay';
                    
                    document.body.appendChild(image);
                    document.body.appendChild(overlay);
                }
                
                // Setup YouTube music if available
                if (template.music_url) {
                    const videoId = extractYouTubeId(template.music_url);
                    if (videoId) {
                        const createYouTubePlayer = (videoId) => {
                            const musicContainer = document.createElement('div');
                            musicContainer.id = 'youtube-music-player-' + Date.now();
                            musicContainer.className = 'music-player-container';
                            document.body.appendChild(musicContainer);
                            
                            // Create YouTube player with looping
                            const player = new window.YT.Player(musicContainer.id, {
                                videoId: videoId,
                                playerVars: {
                                    'autoplay': 1,
                                    'loop': 1,
                                    'playlist': videoId, // Required for looping single videos
                                    'controls': 0,
                                    'modestbranding': 1,
                                    'rel': 0,
                                    'showinfo': 0,
                                    'iv_load_policy': 3
                                },
                                events: {
                                    'onReady': (event) => {
                                        // Player is ready, set initial volume
                                        try {
                                            event.target.setVolume(30);
                                        } catch (e) {
                                            console.warn('Error setting initial volume:', e);
                                        }
                                    },
                                    'onStateChange': (event) => {
                                        // When video ends (state = 0), restart it for looping
                                        if (event.data === window.YT.PlayerState.ENDED) {
                                            event.target.seekTo(0);
                                            event.target.playVideo();
                                        }
                                    }
                                }
                            });
                            
                            // Store player reference for cleanup
                            musicContainer.dataset.playerId = musicContainer.id;
                            window['ytPlayer_' + musicContainer.id] = player;
                        };
                        
                        // Load YouTube IFrame API if not already loaded
                        if (!window.YT || !window.YT.Player) {
                            // Check if script is already being loaded
                            if (!document.querySelector('script[src*="youtube.com/iframe_api"]')) {
                                const tag = document.createElement('script');
                                tag.src = 'https://www.youtube.com/iframe_api';
                                const firstScriptTag = document.getElementsByTagName('script')[0];
                                firstScriptTag.parentNode.insertBefore(tag, firstScriptTag);
                            }
                            
                            // Wait for API to load
                            const originalOnReady = window.onYouTubeIframeAPIReady;
                            window.onYouTubeIframeAPIReady = () => {
                                if (originalOnReady) originalOnReady();
                                createYouTubePlayer(videoId);
                            };
                        } else {
                            // API already loaded, create player immediately
                            createYouTubePlayer(videoId);
                        }
                    }
                }
            };

            
            // Save revision data when work session completes
            useEffect(() => {
                if (completedSessions > 0 && settings && totalWorkSeconds > 0) {
                    const saveData = async () => {
                        try {
                            const workDuration = settings.pomodoroType === '25/5' ? 25 * 60 : 50 * 60;
                            const response = await fetch('api/save_revision.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json'
                                },
                                body: JSON.stringify({
                                    pomodoroType: settings.pomodoroType,
                                    goalHours: settings.hours,
                                    workSessions: completedSessions,
                                    breaks: completedBreaks,
                                    totalWorkSeconds: totalWorkSeconds
                                })
                            });
                            
                            const data = await response.json();
                            if (data.success) {
                                console.log('Revision data saved successfully');
                            }
                        } catch (error) {
                            console.error('Error saving revision data:', error);
                        }
                    };
                    
                    // Debounce saves to avoid too many requests
                    const timeoutId = setTimeout(saveData, 2000);
                    return () => clearTimeout(timeoutId);
                }
            }, [completedSessions, settings, completedBreaks, totalWorkSeconds]);
            
            // Save data when page unloads or user navigates away
            useEffect(() => {
                const handleBeforeUnload = (e) => {
                    if (settings && totalWorkSeconds > 0) {
                        // Use sendBeacon for reliable data sending on page unload
                        const data = JSON.stringify({
                            pomodoroType: settings.pomodoroType,
                            goalHours: settings.hours,
                            workSessions: completedSessions,
                            breaks: completedBreaks,
                            totalWorkSeconds: totalWorkSeconds
                        });
                        navigator.sendBeacon('api/save_revision.php', new Blob([data], { type: 'application/json' }));
                    }
                };
                
                window.addEventListener('beforeunload', handleBeforeUnload);
                return () => window.removeEventListener('beforeunload', handleBeforeUnload);
            }, [settings, completedSessions, completedBreaks, totalWorkSeconds]);
            
            
            const handleStopClick = () => {
                // Show confirmation dialog when stop button is clicked
                setShowFinishDialog(true);
            };
            
            const handleFinishSession = async () => {
                // Always try to save data if settings exist
                if (settings) {
                    try {
                        // Stop the timer first
                        setIsPaused(true);
                        
                        const response = await fetch('api/save_revision.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                pomodoroType: settings.pomodoroType,
                                goalHours: settings.hours,
                                workSessions: completedSessions,
                                breaks: completedBreaks,
                                totalWorkSeconds: totalWorkSeconds
                            })
                        });
                        
                        if (!response.ok) {
                            throw new Error(`HTTP error! status: ${response.status}`);
                        }
                        
                        const data = await response.json();
                        console.log('Save response:', data);
                        
                        if (data.success) {
                            // Store pomodoro type before resetting settings
                            const savedPomodoroType = settings.pomodoroType;
                            
                            // Close finish dialog and show success dialog
                            setShowFinishDialog(false);
                            setShowSuccessDialog(true);
                            
                            // Store pomodoro type in a ref or state for use in success dialog
                            // We'll pass it through the dialog handlers
                            window._savedPomodoroType = savedPomodoroType;
                        } else {
                            console.error('Error saving data:', data.error);
                            alert('Error saving data: ' + (data.error || 'Unknown error'));
                        }
                    } catch (error) {
                        console.error('Error saving revision data:', error);
                        alert('Error saving data. Please try again. Error: ' + error.message);
                    }
                } else {
                    // No settings, just go back
                    window.location.href = 'dashboard.php';
                }
            };
            

            // Cleanup template background on unmount
            useEffect(() => {
                return () => {
                    removeTemplateBackground();
                };
            }, []);
            
            const minutes = Math.floor(timeLeft / 60);
            const seconds = timeLeft % 60;
            
            // Calculate progress percentage
            const totalDuration = isWorkMode ? WORK_DURATION : BREAK_DURATION;
            const progress = ((totalDuration - timeLeft) / totalDuration) * 100;
            
            // Calculate overall goal progress
            const goalProgress = targetWorkSeconds > 0 ? (totalWorkSeconds / targetWorkSeconds) * 100 : 0;
            const hoursCompleted = Math.floor(totalWorkSeconds / 3600);
            const minutesCompleted = Math.floor((totalWorkSeconds % 3600) / 60);
            
            // Always show 2 digits for minutes and seconds
            const minutesPlaces = [10, 1];
            const secondsPlaces = [10, 1];
            const goalLabelTemplate = t.goal_label || 'Goal: {hours}h';
            const goalHoursText = goalLabelTemplate.replace('{hours}', settings?.hours || 0);
            const completedTimeText = `${hoursCompleted}${t.hours_suffix || 'h'} ${minutesCompleted}${t.minutes_suffix || 'm'}`;
            const sessionsLabel = t.sessions_label || 'Sessions';
            const breaksLabel = t.breaks_label || 'Breaks';
            const progressLabel = t.progress_label || 'Progress';
            const workModeText = isWorkMode ? (t.work_time || 'Work Time') : (t.break_time || 'Break Time');
            
            // If no settings, show initial setup in sidebar with timer and bottom bar
            if (!settings) {
                const initialMinutes = displayPomodoroType === '25/5' ? 25 : 50;
                const displayMinutes = initialMinutes;
                const displaySeconds = 0;
                const minutesPlaces = [10, 1];
                const secondsPlaces = [10, 1];
                
                return React.createElement(React.Fragment, null,
                    React.createElement(ControlSidebar, {
                        hours: 1,
                        pomodoroType: displayPomodoroType,
                        onSave: handleSaveSettings,
                        templates: templates || [],
                        selectedTemplate: selectedTemplate,
                        onTemplateSelect: (template) => {
                            setSelectedTemplate(template);
                            if (onTemplateSelect) onTemplateSelect(template);
                        },
                        notes: '',
                        tasks: [],
                        onNotesChange: () => {},
                        onTasksChange: () => {},
                        onStop: () => window.location.href = 'dashboard.php',
                        isInitialSetup: true,
                        onPomodoroTypeChange: setDisplayPomodoroType
                    }),
                    React.createElement(BottomControlBar, {
                        selectedTemplate: selectedTemplate,
                        workCount: 0,
                        breakCount: 0
                    }),
                    React.createElement('div', { className: 'timer-wrapper' },
                        React.createElement(Counter, {
                            value: displayMinutes,
                            places: minutesPlaces,
                            fontSize: 80,
                            padding: 5,
                            gap: 10,
                            textColor: 'white',
                            fontWeight: 900,
                            gradientFrom: 'transparent',
                            gradientTo: 'transparent',
                            gradientHeight: 0
                        }),
                        React.createElement('span', { className: 'timer-separator' }, ':'),
                        React.createElement(Counter, {
                            value: displaySeconds,
                            places: secondsPlaces,
                            fontSize: 80,
                            padding: 5,
                            gap: 10,
                            textColor: 'white',
                            fontWeight: 900,
                            gradientFrom: 'transparent',
                            gradientTo: 'transparent',
                            gradientHeight: 0
                        })
                    )
                );
            }
            
            
            return React.createElement(React.Fragment, null,
                React.createElement(AlertDialog, {
                    open: showFinishDialog,
                    onOpenChange: setShowFinishDialog,
                    title: t.finish_title || 'Are you finished?',
                    description: t.finish_description || 'Your progress will be saved. Are you sure you want to finish this revision session?',
                    onConfirm: handleFinishSession,
                    onCancel: () => setShowFinishDialog(false)
                }),
                React.createElement(SuccessDialog, {
                    open: showSuccessDialog,
                    onStay: () => {
                        setShowSuccessDialog(false);
                        // Reset to initial setup state
                        setSettings(null);
                        
                        // Reset all timer states
                        const savedPomodoroType = window._savedPomodoroType || '25/5';
                        const initialDuration = savedPomodoroType === '25/5' ? 25 * 60 : 50 * 60;
                        setTimeLeft(initialDuration);
                        setIsPaused(false);
                        setIsWorkMode(true);
                        setCompletedSessions(0);
                        setCompletedBreaks(0);
                        setTotalWorkSeconds(0);
                        setTargetWorkSeconds(0);
                        
                        // Reset template background
                        removeTemplateBackground();
                        setSelectedTemplate(null);
                        if (onTemplateSelect) onTemplateSelect(null);
                        
                        // Clean up
                        delete window._savedPomodoroType;
                    },
                    onLeave: () => {
                        window.location.href = 'dashboard.php';
                    }
                }),
                React.createElement(ControlSidebar, {
                    hours: settings?.hours || 1,
                    pomodoroType: settings?.pomodoroType || '25/5',
                    onSave: () => {},
                    templates: templates || [],
                    selectedTemplate: selectedTemplate,
                    onTemplateSelect: (template) => {
                        setSelectedTemplate(template);
                        if (onTemplateSelect) onTemplateSelect(template);
                    },
                    notes: null,
                    tasks: null,
                    onNotesChange: () => {},
                    onTasksChange: () => {},
                    onStop: handleStopClick,
                    isInitialSetup: false
                }),
                React.createElement('div', {
                    className: `pomodoro-mode ${isWorkMode ? 'work' : 'break'}`
                },
                    React.createElement('i', {
                        className: `pomodoro-mode-icon fas ${isWorkMode ? 'fa-briefcase' : 'fa-coffee'}`
                    }),
                    React.createElement('span', null, workModeText)
                ),
                React.createElement('div', { className: 'progress-container' },
                    React.createElement('div', { className: 'progress-bar' },
                        React.createElement('div', {
                            className: `progress-fill ${isWorkMode ? 'work' : 'break'}`,
                            style: { width: `${progress}%` }
                        })
                    )
                ),
                React.createElement(BottomControlBar, {
                    selectedTemplate: selectedTemplate,
                    workCount: completedSessions || 0,
                    breakCount: completedBreaks || 0
                }),
                React.createElement('div', { className: 'timer-wrapper' },
                    React.createElement(Counter, {
                        value: minutes,
                        places: minutesPlaces,
                        fontSize: 80,
                        padding: 5,
                        gap: 10,
                        textColor: 'white',
                        fontWeight: 900,
                        gradientFrom: 'transparent',
                        gradientTo: 'transparent',
                        gradientHeight: 0
                    }),
                    React.createElement('span', { className: 'timer-separator' }, ':'),
                    React.createElement(Counter, {
                        value: seconds,
                        places: secondsPlaces,
                        fontSize: 80,
                        padding: 5,
                        gap: 10,
                        textColor: 'white',
                        fontWeight: 900,
                        gradientFrom: 'transparent',
                        gradientTo: 'transparent',
                        gradientHeight: 0
                    })
                )
            );
        }
        
        const ControlSidebar = ({ 
            hours, 
            pomodoroType, 
            onSave, 
            templates, 
            selectedTemplate,
            onTemplateSelect,
            notes,
            tasks,
            onNotesChange,
            onTasksChange,
            onStop,
            isInitialSetup = false,
            onPomodoroTypeChange
        }) => {
            const [localHours, setLocalHours] = useState(hours || 1);
            const [localPomodoroType, setLocalPomodoroType] = useState(pomodoroType || '25/5');
            const [localNotes, setLocalNotes] = useState('');
            const [localTasks, setLocalTasks] = useState([]);
            const [newTaskText, setNewTaskText] = useState('');
            
            // Load from localStorage on mount (only if not provided as props)
            useEffect(() => {
                if (notes === null && tasks === null) {
                    // Only load from localStorage if we're in an active session (not initial setup)
                    // During initial setup, notes and tasks should be empty
                    if (!isInitialSetup) {
                        const savedNotes = localStorage.getItem('revision_notes');
                        const savedTasks = localStorage.getItem('revision_tasks');
                        if (savedNotes) setLocalNotes(savedNotes);
                        if (savedTasks) {
                            try {
                                setLocalTasks(JSON.parse(savedTasks));
                            } catch (e) {
                                console.error('Error parsing tasks:', e);
                            }
                        }
                    } else {
                        // Clear any existing notes/tasks during initial setup
                        setLocalNotes('');
                        setLocalTasks([]);
                    }
                } else {
                    if (notes !== null) setLocalNotes(notes);
                    if (tasks !== null) setLocalTasks(tasks);
                }
            }, [isInitialSetup]);
            
            // Save notes to localStorage
            useEffect(() => {
                if (localNotes !== '') {
                    localStorage.setItem('revision_notes', localNotes);
                }
                if (onNotesChange) onNotesChange(localNotes);
            }, [localNotes]);
            
            // Save tasks to localStorage
            useEffect(() => {
                if (localTasks.length > 0 || localStorage.getItem('revision_tasks')) {
                    localStorage.setItem('revision_tasks', JSON.stringify(localTasks));
                }
                if (onTasksChange) onTasksChange(localTasks);
            }, [localTasks]);
            
            const handleAddTask = () => {
                if (newTaskText.trim()) {
                    const newTask = {
                        id: Date.now(),
                        text: newTaskText.trim(),
                        completed: false
                    };
                    setLocalTasks([...localTasks, newTask]);
                    setNewTaskText('');
                }
            };
            
            const handleToggleTask = (taskId) => {
                setLocalTasks(localTasks.map(task => 
                    task.id === taskId ? { ...task, completed: !task.completed } : task
                ));
            };
            
            const handleDeleteTask = (taskId) => {
                setLocalTasks(localTasks.filter(task => task.id !== taskId));
            };
            
            const handleKeyPress = (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    handleAddTask();
                }
            };
            
            // Get border color from selected template, or use default
            const sidebarBorderColor = selectedTemplate ? (selectedTemplate.border_color || '#3b82f6') : '#3b82f6';
            
            // Convert hex to rgba for background with opacity
            const hexToRgba = (hex, alpha) => {
                const r = parseInt(hex.slice(1, 3), 16);
                const g = parseInt(hex.slice(3, 5), 16);
                const b = parseInt(hex.slice(5, 7), 16);
                return `rgba(${r}, ${g}, ${b}, ${alpha})`;
            };
            
            const sidebarStyle = {
                backgroundColor: hexToRgba(sidebarBorderColor, 0.3),
                borderColor: sidebarBorderColor,
                boxShadow: `0 0 20px ${hexToRgba(sidebarBorderColor, 0.3)}`
            };
            
            return React.createElement('div', {
                className: 'control-sidebar',
                style: sidebarStyle
            },
                React.createElement('div', { className: 'control-sidebar-wrapper' },
                    React.createElement('div', { className: 'control-sidebar-content' },
                        // Work Duration & Pomodoro Pattern Section (always visible)
                        React.createElement('div', { className: 'control-section' },
                            React.createElement('div', { className: 'control-section-title', style: { lineHeight: '1.2' } }, 
                                React.createElement('div', { style: { fontWeight: '700' } }, t.work_duration || 'WORK DURATION'),
                                React.createElement('div', { style: { fontSize: '0.75rem', fontWeight: '400', marginTop: '0.125rem' } }, t.hours_label || '(HOURS)')
                            ),
                            React.createElement('div', { style: { display: 'flex', alignItems: 'center', gap: '0', flexWrap: 'nowrap', width: '100%' } },
                                React.createElement('input', {
                                    type: 'number',
                                    className: 'control-input',
                                    min: '1',
                                    max: '12',
                                    value: localHours,
                                    onChange: (e) => {
                                        const newHours = parseInt(e.target.value) || 1;
                                        setLocalHours(newHours);
                                        // Update settings if session is active
                                        if (!isInitialSetup && onSave) {
                                            onSave({
                                                hours: newHours,
                                                pomodoroType: localPomodoroType,
                                                template: selectedTemplate
                                            });
                                        }
                                    },
                                    disabled: !isInitialSetup,
                                    style: { 
                                        width: '50px', 
                                        flexShrink: 0, 
                                        padding: '0.5rem', 
                                        textAlign: 'center',
                                        borderTopRightRadius: '0',
                                        borderBottomRightRadius: '0',
                                        borderRight: 'none'
                                    }
                                }),
                                React.createElement('div', {
                                    className: `pomodoro-option-sidebar ${localPomodoroType === '25/5' ? 'selected' : ''}`,
                                    onClick: () => {
                                        if (isInitialSetup) {
                                            setLocalPomodoroType('25/5');
                                            if (onPomodoroTypeChange) onPomodoroTypeChange('25/5');
                                        }
                                    },
                                    style: { 
                                        padding: '0.5rem 0.75rem',
                                        cursor: isInitialSetup ? 'pointer' : 'default',
                                        flexShrink: 0,
                                        minWidth: '55px',
                                        textAlign: 'center',
                                        borderRadius: '0',
                                        borderLeft: 'none',
                                        borderRight: 'none'
                                    }
                                },
                                    React.createElement('div', { className: 'pomodoro-option-title-sidebar', style: { fontSize: '0.875rem', margin: 0 } }, t.option_25_title || '25/5')
                                ),
                                React.createElement('div', {
                                    className: `pomodoro-option-sidebar ${localPomodoroType === '50/10' ? 'selected' : ''}`,
                                    onClick: () => {
                                        if (isInitialSetup) {
                                            setLocalPomodoroType('50/10');
                                            if (onPomodoroTypeChange) onPomodoroTypeChange('50/10');
                                        }
                                    },
                                    style: { 
                                        padding: '0.5rem 0.75rem',
                                        cursor: isInitialSetup ? 'pointer' : 'default',
                                        flexShrink: 0,
                                        minWidth: '55px',
                                        textAlign: 'center',
                                        borderTopLeftRadius: '0',
                                        borderBottomLeftRadius: '0',
                                        borderLeft: 'none'
                                    }
                                },
                                    React.createElement('div', { className: 'pomodoro-option-title-sidebar', style: { fontSize: '0.875rem', margin: 0 } }, t.option_50_title || '50/10')
                                ),
                                React.createElement('span', { style: { color: 'rgba(255, 255, 255, 0.7)', fontSize: '0.875rem', whiteSpace: 'nowrap', marginLeft: '0.5rem' } }, t.hours_separator || ': h')
                            ),
                            React.createElement('div', { 
                                style: { 
                                    marginTop: '0.75rem', 
                                    padding: '0.5rem', 
                                    background: 'rgba(59, 130, 246, 0.15)', 
                                    borderRadius: '6px',
                                    fontSize: '0.75rem',
                                    color: 'rgba(255, 255, 255, 0.9)',
                                    display: 'flex',
                                    alignItems: 'center',
                                    gap: '0.5rem'
                                } 
                            },
                                React.createElement('i', { className: 'fas fa-info-circle', style: { fontSize: '0.875rem' } }),
                                React.createElement('span', null, 
                                    localPomodoroType === '25/5' 
                                        ? (t.pomodoro_info_25 || '25 Min work .. 5 Min break for hour')
                                        : (t.pomodoro_info_50 || '50 Min work .. 10 Min break for hour')
                                )
                            )
                        ),
                        // Notes Section
                        React.createElement('div', { className: 'control-section' },
                            React.createElement('div', { className: 'control-section-title' }, t.notes_label || 'Notes'),
                            React.createElement('textarea', {
                                className: 'notes-textarea',
                                placeholder: t.notes_placeholder || 'Write your notes here...',
                                value: localNotes,
                                onChange: (e) => setLocalNotes(e.target.value)
                            })
                        ),
                        // Tasks Section
                        React.createElement('div', { className: 'control-section' },
                            React.createElement('div', { className: 'control-section-title' }, t.tasks_label || 'Tasks'),
                            React.createElement('div', { style: { display: 'flex', gap: '0.5rem', marginBottom: '0.75rem' } },
                                React.createElement('input', {
                                    type: 'text',
                                    className: 'control-input',
                                    placeholder: t.add_task_placeholder || 'Add a task...',
                                    value: newTaskText,
                                    onChange: (e) => setNewTaskText(e.target.value),
                                    onKeyPress: handleKeyPress
                                }),
                                React.createElement('button', {
                                    onClick: handleAddTask,
                                    style: {
                                        padding: '0.5rem 1rem',
                                        background: 'rgba(59, 130, 246, 0.3)',
                                        border: '1px solid rgba(59, 130, 246, 0.5)',
                                        borderRadius: '8px',
                                        color: 'white',
                                        cursor: 'pointer',
                                        fontSize: '0.875rem'
                                    }
                                }, React.createElement('i', { className: 'fas fa-plus' }))
                            ),
                            React.createElement('div', { 
                                className: 'tasks-list-container',
                                style: { maxHeight: '200px', overflowY: 'auto' } 
                            },
                                localTasks.map(task =>
                                    React.createElement('div', {
                                        key: task.id,
                                        className: 'task-item'
                                    },
                                        React.createElement('input', {
                                            type: 'checkbox',
                                            className: 'task-checkbox',
                                            checked: task.completed,
                                            onChange: () => handleToggleTask(task.id)
                                        }),
                                        React.createElement('span', {
                                            className: `task-text ${task.completed ? 'completed' : ''}`
                                        }, task.text),
                                        React.createElement('button', {
                                            className: 'task-delete',
                                            onClick: () => handleDeleteTask(task.id),
                                            'aria-label': 'Delete task'
                                        }, React.createElement('i', { className: 'fas fa-times' }))
                                    )
                                )
                            )
                        ),
                        // Start Session Button (only in initial setup)
                        isInitialSetup && React.createElement('button', {
                            className: 'control-stop-button',
                            style: { background: 'rgba(34, 197, 94, 0.3)', borderColor: 'rgba(34, 197, 94, 0.5)' },
                            onClick: () => onSave({
                                hours: localHours,
                                pomodoroType: localPomodoroType,
                                template: selectedTemplate
                            })
                        },
                            React.createElement('i', { className: 'fas fa-play' }),
                            React.createElement('span', null, t.start_session || 'Start Session')
                        ),
                        // Stop Button (when session is active)
                        !isInitialSetup && React.createElement('button', {
                            className: 'control-stop-button',
                            onClick: onStop,
                            'aria-label': t.finish_session_aria || 'Finish session'
                        },
                            React.createElement('i', { className: 'fas fa-stop' }),
                            React.createElement('span', null, t.finish_save || 'Finish & Save')
                        )
                    )
                )
            );
        };
        
        const BottomControlBar = ({ selectedTemplate, workCount, breakCount }) => {
            const [isMuted, setIsMuted] = useState(false);
            const [volume, setVolume] = useState(30);
            const volumeRef = useRef(volume);
            const isMutedRef = useRef(isMuted);
            
            useEffect(() => {
                volumeRef.current = volume;
                isMutedRef.current = isMuted;
            }, [volume, isMuted]);
            
            // Control YouTube player volume
            useEffect(() => {
                const updateYouTubeVolume = () => {
                    const musicContainer = document.querySelector('.music-player-container');
                    if (musicContainer) {
                        const playerId = musicContainer.dataset.playerId || musicContainer.id;
                        if (playerId) {
                            // Try multiple ways to access the player
                            let player = null;
                            
                            // First try the stored reference
                            if (window['ytPlayer_' + playerId]) {
                                player = window['ytPlayer_' + playerId];
                            }
                            
                            // If not found, try YT.get
                            if (!player && window.YT && window.YT.get && musicContainer.id) {
                                try {
                                    player = window.YT.get(musicContainer.id);
                                } catch (e) {
                                    // Player not ready yet
                                }
                            }
                            
                            if (player) {
                                try {
                                    // Check if player methods are available
                                    if (typeof player.mute === 'function' && typeof player.setVolume === 'function') {
                                        if (isMutedRef.current) {
                                            player.mute();
                                        } else {
                                            player.unMute();
                                            player.setVolume(volumeRef.current);
                                        }
                                    }
                                } catch (e) {
                                    console.warn('Error controlling YouTube volume:', e);
                                }
                            }
                        }
                    }
                };
                
                // Try immediately
                updateYouTubeVolume();
                
                // Set up interval to keep trying until player is ready
                const interval = setInterval(() => {
                    updateYouTubeVolume();
                }, 500);
                
                // Clear interval after 10 seconds (player should be ready by then)
                const timeout = setTimeout(() => {
                    clearInterval(interval);
                }, 10000);
                
                return () => {
                    clearInterval(interval);
                    clearTimeout(timeout);
                };
            }, [volume, isMuted]);
            
            const handleVolumeToggle = () => {
                setIsMuted(!isMuted);
            };
            
            const handleVolumeChange = (e) => {
                const newVolume = parseInt(e.target.value);
                setVolume(newVolume);
                setIsMuted(newVolume === 0);
            };
            
            const getVolumeIcon = () => {
                if (isMuted || volume === 0) return 'fa-volume-mute';
                if (volume < 50) return 'fa-volume-down';
                return 'fa-volume-up';
            };
            
            // Get template border color
            const templateBorderColor = selectedTemplate ? (selectedTemplate.border_color || '#3b82f6') : '#3b82f6';
            
            // Convert hex to rgba for background with opacity
            const hexToRgba = (hex, alpha) => {
                const r = parseInt(hex.slice(1, 3), 16);
                const g = parseInt(hex.slice(3, 5), 16);
                const b = parseInt(hex.slice(5, 7), 16);
                return `rgba(${r}, ${g}, ${b}, ${alpha})`;
            };
            
            const bottomBarStyle = {
                backgroundColor: hexToRgba(templateBorderColor, 0.3),
                borderColor: hexToRgba(templateBorderColor, 0.5)
            };
            
            return React.createElement('div', { 
                className: 'bottom-control-bar',
                style: bottomBarStyle
            },
                // Template Thumbnail
                React.createElement('div', { className: 'template-icon-container' },
                    selectedTemplate && selectedTemplate.image_url
                        ? React.createElement('img', {
                            src: selectedTemplate.image_url,
                            alt: selectedTemplate.name || 'Template',
                            style: { display: 'block' }
                        })
                        : React.createElement('i', { 
                            className: 'fas fa-sun'
                        })
                ),
                // Work Count
                React.createElement('div', { className: 'stat-counter' },
                    React.createElement('i', { className: 'fas fa-briefcase' }),
                    React.createElement('span', { className: 'stat-counter-value' }, workCount),
                    React.createElement('span', { className: 'stat-counter-label' }, t.work_label || 'Work')
                ),
                // Break Count
                React.createElement('div', { className: 'stat-counter' },
                    React.createElement('i', { className: 'fas fa-coffee' }),
                    React.createElement('span', { className: 'stat-counter-value' }, breakCount),
                    React.createElement('span', { className: 'stat-counter-label' }, t.break_label || 'Break')
                ),
                // Volume Control
                React.createElement('div', { className: 'volume-control-container' },
                    React.createElement('button', {
                        className: 'volume-icon-btn',
                        onClick: handleVolumeToggle,
                        'aria-label': isMuted ? 'Unmute' : 'Mute'
                    },
                        React.createElement('i', { className: `fas ${getVolumeIcon()}` })
                    ),
                    React.createElement('input', {
                        type: 'range',
                        className: 'volume-slider-control',
                        min: '0',
                        max: '100',
                        value: isMuted ? 0 : volume,
                        onChange: handleVolumeChange
                    })
                )
            );
        };
        
        const TemplatesSidebar = ({ templates, selectedTemplate, onTemplateSelect }) => {
            const contentRef = useRef(null);
            const [showTopArrow, setShowTopArrow] = useState(false);
            const [showBottomArrow, setShowBottomArrow] = useState(false);
            
            if (!templates || templates.length === 0) return null;
            
            // Get border color from selected template, or use default
            const sidebarBorderColor = selectedTemplate ? (selectedTemplate.border_color || '#3b82f6') : '#3b82f6';
            
            // Convert hex to rgba for background with opacity
            const hexToRgba = (hex, alpha) => {
                const r = parseInt(hex.slice(1, 3), 16);
                const g = parseInt(hex.slice(3, 5), 16);
                const b = parseInt(hex.slice(5, 7), 16);
                return `rgba(${r}, ${g}, ${b}, ${alpha})`;
            };
            
            const sidebarStyle = {
                backgroundColor: hexToRgba(sidebarBorderColor, 0.3),
                borderColor: sidebarBorderColor,
                boxShadow: `0 0 20px ${hexToRgba(sidebarBorderColor, 0.3)}`
            };
            
            // Check scroll position
            const checkScroll = () => {
                if (!contentRef.current) return;
                const { scrollTop, scrollHeight, clientHeight } = contentRef.current;
                setShowTopArrow(scrollTop > 0);
                setShowBottomArrow(scrollTop < scrollHeight - clientHeight - 10);
            };
            
            // Scroll functions
            const scrollUp = () => {
                if (contentRef.current) {
                    contentRef.current.scrollBy({ top: -100, behavior: 'smooth' });
                }
            };
            
            const scrollDown = () => {
                if (contentRef.current) {
                    contentRef.current.scrollBy({ top: 100, behavior: 'smooth' });
                }
            };
            
            // Check scroll on mount and when content changes
            useEffect(() => {
                checkScroll();
                const content = contentRef.current;
                if (content) {
                    content.addEventListener('scroll', checkScroll);
                    window.addEventListener('resize', checkScroll);
                    return () => {
                        content.removeEventListener('scroll', checkScroll);
                        window.removeEventListener('resize', checkScroll);
                    };
                }
            }, [templates]);
            
            return React.createElement('div', { 
                className: 'templates-sidebar',
                style: sidebarStyle
            },
                React.createElement('div', { className: 'templates-sidebar-wrapper' },
                    // Top scroll button
                    showTopArrow && React.createElement('button', {
                        className: 'sidebar-scroll-button top',
                        onClick: scrollUp,
                        'aria-label': 'Scroll up'
                    },
                        React.createElement('i', { className: 'fas fa-chevron-up' })
                    ),
                    // Content area
                    React.createElement('div', {
                        ref: contentRef,
                        className: 'templates-sidebar-content'
                    },
                        // Default template option
                        React.createElement('div', {
                            className: `template-sidebar-item default ${selectedTemplate === null ? 'active' : ''}`,
                            onClick: () => onTemplateSelect(null),
                            title: 'Default (Light Rays)'
                        },
                            React.createElement('i', { className: 'fas fa-sun' })
                        ),
                        // Custom templates
                        templates.map(template =>
                            React.createElement('div', {
                                key: template.id,
                                className: `template-sidebar-item ${selectedTemplate && selectedTemplate.id === template.id ? 'active' : ''}`,
                                onClick: () => onTemplateSelect(template),
                                title: template.name,
                                style: { borderColor: template.border_color || '#3b82f6' }
                            },
                                template.image_url ?
                                    React.createElement('img', {
                                        src: template.image_url,
                                        alt: template.name
                                    }) :
                                    React.createElement('div', {
                                        style: {
                                            width: '100%',
                                            height: '100%',
                                            background: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
                                            display: 'flex',
                                            alignItems: 'center',
                                            justifyContent: 'center',
                                            color: 'white',
                                            fontSize: '1.5rem'
                                        }
                                    }, React.createElement('i', { className: 'fas fa-image' })),
                                React.createElement('div', {
                                    className: 'template-sidebar-item-name'
                                }, template.name || 'Template')
                            )
                        )
                    ),
                    // Bottom scroll button
                    showBottomArrow && React.createElement('button', {
                        className: 'sidebar-scroll-button bottom',
                        onClick: scrollDown,
                        'aria-label': 'Scroll down'
                    },
                        React.createElement('i', { className: 'fas fa-chevron-down' })
                    )
                )
            );
        };
        
        const App = () => {
            const [lightColor, setLightColor] = useState('#fbf2b6');
            const [showLightRays, setShowLightRays] = useState(true);
            const [selectedTemplate, setSelectedTemplate] = useState(null);
            const templates = <?php echo json_encode($templates, JSON_UNESCAPED_UNICODE); ?>;
            
            const handleTemplateSelect = (template) => {
                setSelectedTemplate(template);
                // Apply template background if selected
                if (template) {
                    // Hide light rays when template is selected
                    setShowLightRays(false);
                } else {
                    // Show default light rays
                    setShowLightRays(true);
                }
            };
            
            return React.createElement('div', { style: { width: '100%', height: '100vh', position: 'relative' } },
                React.createElement(TemplatesSidebar, {
                    templates: templates,
                    selectedTemplate: selectedTemplate,
                    onTemplateSelect: handleTemplateSelect
                }),
                showLightRays && React.createElement(LightRays, {
                    raysOrigin: 'top-center',
                    raysColor: lightColor,
                    raysSpeed: 0.6,
                    lightSpread: 0.8,
                    rayLength: 1.2,
                    fadeDistance: 2,
                    followMouse: true,
                    mouseInfluence: 0.1,
                    noiseAmount: 0.1,
                    distortion: 0.05,
                    className: 'custom-rays'
                }),
                React.createElement(Timer, { 
                    onModeChange: setLightColor,
                    onTemplateChange: (hasTemplate) => {
                        setShowLightRays(!hasTemplate);
                    },
                    templates: templates,
                    selectedTemplate: selectedTemplate,
                    onTemplateSelect: handleTemplateSelect
                })
            );
        };
        
        const root = ReactDOM.createRoot(document.getElementById('root'));
        root.render(React.createElement(App));
    </script>
</body>
</html>

