<?php
require_once '../config/config.php';
require_login('admin');

$user_id = $_SESSION['user_id'];
$page_title = 'Manage Live Sessions';
$additional_css = [];

$error_message = '';
$success_message = '';

// Handle bulk live session creation from timetable
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'bulk_create_lives') {
    $sessions = json_decode($_POST['sessions'] ?? '[]', true);
    
    if (empty($sessions)) {
        $error_message = 'No sessions to create.';
    } else {
        try {
            $created_count = 0;
            $errors = [];
            
            foreach ($sessions as $session) {
                try {
                    $title = sanitize_input($session['title'] ?? '');
                    $description = sanitize_input($session['description'] ?? '');
                    $level_id = (int)($session['level_id'] ?? 0);
                    $subject_id = (int)($session['subject_id'] ?? 0) ?: null;
                    $scheduled_at = $session['scheduled_at'] ?? '';
                    $duration_minutes = (int)($session['duration_minutes'] ?? 60);
                    $google_meet_link = sanitize_input($session['google_meet_link'] ?? '');
                    
                    if (empty($title) || $level_id <= 0 || empty($scheduled_at)) {
                        $errors[] = "Invalid session data for: " . $title;
                        continue;
                    }
                    
                    // Generate access code
                    $access_code = bin2hex(random_bytes(16));
                    
                    // Insert into database (google_meet_link can be empty, to be filled manually later)
                    $db->query("INSERT INTO lives (title, description, google_meet_link, google_event_id, google_calendar_id, access_code, level_id, subject_id, scheduled_at, duration_minutes, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", 
                               [$title, $description, $google_meet_link, null, null, $access_code, $level_id, $subject_id, $scheduled_at, $duration_minutes, $user_id]);
                    
                    $created_count++;
                } catch (Exception $e) {
                    $errors[] = "Failed to create session '{$title}': " . $e->getMessage();
                    error_log("Bulk live session creation error: " . $e->getMessage());
                }
            }
            
            if ($created_count > 0) {
                $success_message = "Successfully created {$created_count} live session(s)!";
                if (!empty($errors)) {
                    $success_message .= " " . count($errors) . " session(s) failed.";
                }
            } else {
                $error_message = 'Failed to create any sessions. ' . implode('; ', $errors);
            }
            
            header('Location: lives.php?message=bulk_created');
            exit;
        } catch (Exception $e) {
            $error_message = 'Failed to create live sessions: ' . $e->getMessage();
            error_log("Bulk live session creation error: " . $e->getMessage());
        }
    }
}

// Handle status updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $live_id = (int)($_POST['live_id'] ?? 0);
    $status = sanitize_input($_POST['status'] ?? '');
    
    if ($live_id > 0 && in_array($status, ['scheduled', 'live', 'ended'])) {
        try {
            $db->query("UPDATE lives SET status = ?, updated_at = NOW() WHERE id = ?", [$status, $live_id]);
            header('Location: lives.php?message=status_updated');
            exit;
        } catch (Exception $e) {
            $error_message = 'Failed to update live session status.';
            error_log("Live status update error: " . $e->getMessage());
        }
    }
}

// Get all live sessions
try {
    $lives = $db->fetchAll("SELECT l.*, lv.name as level_name, s.name as subject_name, u.full_name as created_by_name
                           FROM lives l 
                           JOIN levels lv ON l.level_id = lv.id 
                           LEFT JOIN subjects s ON l.subject_id = s.id 
                           JOIN users u ON l.created_by = u.id 
                           ORDER BY l.scheduled_at DESC");
} catch (Exception $e) {
    $lives = [];
}

// Get levels for dropdown
try {
    $levels = $db->fetchAll("SELECT * FROM levels WHERE is_active = 1 ORDER BY order_index, name");
} catch (Exception $e) {
    $levels = [];
}

// Get subjects for dropdown (will be filtered by level in frontend)
try {
    $subjects = $db->fetchAll("SELECT * FROM subjects WHERE is_active = 1 ORDER BY name");
} catch (Exception $e) {
    $subjects = [];
}

// Get current week's sessions for timetable display
$current_week_start = date('Y-m-d', strtotime('monday this week'));
$current_week_end = date('Y-m-d', strtotime('sunday this week'));
$next_week_start = date('Y-m-d', strtotime('monday next week'));
$next_week_end = date('Y-m-d', strtotime('sunday next week'));

$current_week_lives = array_filter($lives, function($l) use ($current_week_start, $current_week_end) {
    $session_date = date('Y-m-d', strtotime($l['scheduled_at']));
    return $session_date >= $current_week_start && $session_date <= $current_week_end;
});

$next_week_lives = array_filter($lives, function($l) use ($next_week_start, $next_week_end) {
    $session_date = date('Y-m-d', strtotime($l['scheduled_at']));
    return $session_date >= $next_week_start && $session_date <= $next_week_end;
});

// Statistics
$stats = [
    'total_lives' => count($lives),
    'this_week' => count($current_week_lives),
    'next_week' => count($next_week_lives),
    'live_now' => count(array_filter($lives, fn($l) => $l['status'] == 'live')),
];

// Handle messages
if (isset($_GET['message'])) {
    $messages = [
        'bulk_created' => 'Live sessions created successfully!',
        'updated' => 'Live session updated successfully!',
        'status_updated' => 'Status updated successfully!'
    ];
    if (isset($messages[$_GET['message']])) {
        $success_message = $messages[$_GET['message']];
    }
}

include 'includes/admin-header.php';
?>

<style>
/* Force timetable styles to load */
.timetable-wrapper {
    display: flex !important;
    gap: 1.5rem !important;
    min-height: 600px !important;
    background: #ffffff !important;
    border-radius: 0.75rem !important;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1) !important;
    overflow: hidden !important;
    border: 1px solid #e5e7eb !important;
}

.timetable-subjects-panel {
    width: 300px !important;
    background: #f9fafb !important;
    border-right: 1px solid #e5e7eb !important;
    display: flex !important;
    flex-direction: column !important;
}

.timetable-subjects-header {
    padding: 1rem !important;
    border-bottom: 1px solid #e5e7eb !important;
    background: #ffffff !important;
}

.timetable-subjects-title {
    font-size: 1.125rem !important;
    font-weight: 600 !important;
    color: #111827 !important;
    margin: 0 !important;
    display: flex !important;
    align-items: center !important;
    gap: 0.5rem !important;
}

.timetable-subjects-list {
    flex: 1 !important;
    padding: 1rem !important;
    overflow-y: auto !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 0.5rem !important;
}

.timetable-subject-item {
    background: #ffffff !important;
    border: 1px solid #e5e7eb !important;
    border-radius: 0.5rem !important;
    padding: 1rem !important;
    cursor: grab !important;
    transition: all 150ms cubic-bezier(0.4, 0, 0.2, 1) !important;
    user-select: none !important;
    display: flex !important;
    align-items: center !important;
    gap: 0.75rem !important;
    box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
}

.timetable-subject-item:hover {
    border-color: #93c5fd !important;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1) !important;
    transform: translateY(-1px) !important;
}

.timetable-subject-icon {
    width: 40px !important;
    height: 40px !important;
    background: linear-gradient(135deg, #3b82f6, #8b5cf6) !important;
    border-radius: 0.5rem !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    color: #ffffff !important;
    font-size: 1.125rem !important;
    flex-shrink: 0 !important;
}

.timetable-subject-info {
    flex: 1 !important;
    min-width: 0 !important;
}

.timetable-subject-name {
    font-weight: 500 !important;
    color: #111827 !important;
    margin-bottom: 0.25rem !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}

.timetable-subject-description {
    font-size: 0.75rem !important;
    color: #4b5563 !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}

.timetable-grid {
    flex: 1 !important;
    display: flex !important;
    flex-direction: column !important;
    min-height: 600px !important;
}

.timetable-header {
    display: grid !important;
    grid-template-columns: 80px repeat(7, 1fr) !important;
    background: #f3f4f6 !important;
    border-bottom: 2px solid #e5e7eb !important;
}

.timetable-time-header {
    padding: 1rem !important;
    font-weight: 600 !important;
    color: #374151 !important;
    text-align: center !important;
    border-right: 1px solid #e5e7eb !important;
}

.timetable-day-header {
    padding: 1rem !important;
    font-weight: 600 !important;
    color: #374151 !important;
    text-align: center !important;
    border-right: 1px solid #e5e7eb !important;
    background: #f9fafb !important;
}

.timetable-day-header:last-child {
    border-right: none !important;
}

.timetable-body {
    flex: 1 !important;
    display: grid !important;
    grid-template-columns: 80px repeat(7, 1fr) !important;
    grid-template-rows: repeat(12, 60px) !important;
}

.timetable-time-label {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-size: 0.75rem !important;
    color: #4b5563 !important;
    background: #f9fafb !important;
    border-right: 1px solid #e5e7eb !important;
    border-bottom: 1px solid #e5e7eb !important;
    font-weight: 500 !important;
}

.timetable-time-slot {
    border-right: 1px solid #e5e7eb !important;
    border-bottom: 1px solid #e5e7eb !important;
    position: relative !important;
    background: #ffffff !important;
    transition: all 150ms cubic-bezier(0.4, 0, 0.2, 1) !important;
    min-height: 60px !important;
}

.timetable-time-slot:last-child {
    border-right: none !important;
}

.timetable-time-slot.drag-over {
    background: #eff6ff !important;
    border-color: #93c5fd !important;
    box-shadow: inset 0 0 0 2px #93c5fd !important;
}

.timetable-time-slot.occupied {
    background: #f9fafb !important;
    cursor: not-allowed !important;
}

.timetable-session-card {
    position: absolute !important;
    top: 2px !important;
    left: 2px !important;
    right: 2px !important;
    bottom: 2px !important;
    background: linear-gradient(135deg, #3b82f6, #2563eb) !important;
    color: #ffffff !important;
    border-radius: 0.375rem !important;
    padding: 0.5rem !important;
    font-size: 0.75rem !important;
    font-weight: 500 !important;
    cursor: pointer !important;
    transition: all 150ms cubic-bezier(0.4, 0, 0.2, 1) !important;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1) !important;
    display: flex !important;
    flex-direction: column !important;
    justify-content: space-between !important;
    overflow: hidden !important;
}

.timetable-session-title {
    font-weight: 600 !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    margin-bottom: 0.25rem !important;
}

.timetable-session-time {
    font-size: 0.625rem !important;
    opacity: 0.9 !important;
    white-space: nowrap !important;
}

.timetable-empty-state {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    height: 200px !important;
    color: #6b7280 !important;
    text-align: center !important;
}

.timetable-empty-icon {
    font-size: 2.25rem !important;
    margin-bottom: 1rem !important;
    opacity: 0.5 !important;
}

.timetable-empty-text {
    font-size: 1.125rem !important;
    font-weight: 500 !important;
    margin-bottom: 0.5rem !important;
}

.timetable-empty-description {
    font-size: 0.875rem !important;
    color: #9ca3af !important;
}

.timetable-level-selector {
    padding: 1.5rem !important;
    border-bottom: 1px solid #e5e7eb !important;
    background: #f9fafb !important;
}

.timetable-level-selector .form-group {
    margin-bottom: 0 !important;
}

.timetable-controls {
    padding: 1.5rem !important;
    border-top: 1px solid #e5e7eb !important;
    background: #f9fafb !important;
    display: flex !important;
    justify-content: space-between !important;
    align-items: center !important;
}

.timetable-save-btn {
    background: linear-gradient(135deg, #16a34a, #22c55e) !important;
    color: #ffffff !important;
    border: none !important;
    padding: 0.75rem 1.5rem !important;
    border-radius: 0.5rem !important;
    font-weight: 600 !important;
    cursor: pointer !important;
    transition: all 150ms cubic-bezier(0.4, 0, 0.2, 1) !important;
    display: flex !important;
    align-items: center !important;
    gap: 0.5rem !important;
}

.timetable-save-btn:hover {
    background: linear-gradient(135deg, #15803d, #16a34a) !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1) !important;
}

.timetable-save-btn:disabled {
    opacity: 0.5 !important;
    cursor: not-allowed !important;
    transform: none !important;
}

.timetable-stats {
    display: flex !important;
    gap: 1rem !important;
    font-size: 0.875rem !important;
    color: #4b5563 !important;
}

.timetable-stat {
    display: flex !important;
    align-items: center !important;
    gap: 0.25rem !important;
}

/* Temporarily disable admin-content area with blur and message */
.admin-content {
    position: relative !important;
    overflow: hidden !important; /* stop scrolling only inside admin-content */
    max-height: 100vh !important; /* constrain to viewport */
    height: 100vh !important; /* ensure container doesn't extend page height */
    overscroll-behavior: contain !important; /* prevent scroll chaining */
}

.admin-content::after {
    content: '';
    position: absolute;
    inset: 0; /* cover admin-content only */
    backdrop-filter: blur(6px);
    background: rgba(255, 255, 255, 0.35);
    pointer-events: all; /* block interactions */
    z-index: 10000;
}

.admin-content::before {
    content: 'This feature is still working on it';
    position: absolute;
    top: 16px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 10001;
    background: rgba(17, 24, 39, 0.85);
    color: #ffffff;
    padding: 10px 14px;
    border-radius: 8px;
    font-weight: 600;
    box-shadow: 0 6px 18px rgba(0,0,0,0.25);
}
</style>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-6">
    <div>
        <h1 class="text-3xl font-bold text-gray-900 mb-2">Live Sessions Timetable</h1>
        <p class="text-muted">Schedule live sessions by dragging subjects into time slots</p>
    </div>
    <div class="d-flex gap-3">
        <!-- Google Meet setup removed - manual Meet links can be added when creating/editing sessions -->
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

<!-- Statistics Cards -->
<div class="row mb-8">
    <div class="col-3">
        <div class="stat-card slide-in-up" style="border-left-color: #3b82f6; animation-delay: 0.1s;">
            <div class="stat-card-header">
                <div>
                    <div class="stat-number"><?php echo $stats['total_lives']; ?></div>
                    <div class="stat-label">Total Lives</div>
                </div>
                <div class="stat-icon" style="background: linear-gradient(135deg, #3b82f6, #2563eb);"><?php echo icon('video-camera', 'lg'); ?></div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up" style="border-left-color: #f59e0b; animation-delay: 0.2s;">
            <div class="stat-card-header">
                <div>
                    <div class="stat-number"><?php echo $stats['this_week']; ?></div>
                    <div class="stat-label">This Week</div>
                </div>
                <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);"><?php echo icon('calendar', 'lg'); ?></div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up" style="border-left-color: #ef4444; animation-delay: 0.3s;">
            <div class="stat-card-header">
                <div>
                    <div class="stat-number"><?php echo $stats['live_now']; ?></div>
                    <div class="stat-label">Live Now</div>
                </div>
                <div class="stat-icon" style="background: linear-gradient(135deg, #ef4444, #dc2626);"><?php echo icon('signal', 'lg'); ?></div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up" style="border-left-color: #6b7280; animation-delay: 0.4s;">
            <div class="stat-card-header">
                <div>
                    <div class="stat-number"><?php echo $stats['next_week']; ?></div>
                    <div class="stat-label">Next Week</div>
                </div>
                <div class="stat-icon" style="background: linear-gradient(135deg, #6b7280, #4b5563);"><?php echo icon('folder-open', 'lg'); ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Timetable Interface -->
<div class="timetable-wrapper">
    <!-- Subjects Panel -->
    <div class="timetable-subjects-panel">
        <div class="timetable-level-selector">
            <div class="form-group">
                <label for="level_selector" class="form-label required">Select Level</label>
                <select id="level_selector" class="form-control" required>
                    <option value="">Choose a level to view subjects</option>
                    <?php foreach ($levels as $level): ?>
                        <option value="<?php echo $level['id']; ?>">
                            <?php echo htmlspecialchars($level['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        
        <div class="timetable-subjects-header">
            <h3 class="timetable-subjects-title">
                <?php echo icon('book-open', 'md'); ?>
                Subjects
            </h3>
        </div>
        
        <div class="timetable-subjects-list" id="subjectsList">
            <div class="timetable-empty-state">
                <div class="timetable-empty-icon"><?php echo icon('academic-cap', '2xl'); ?></div>
                <div class="timetable-empty-text">Select a Level</div>
                <div class="timetable-empty-description">Choose a level to view available subjects</div>
            </div>
        </div>
    </div>
    
    <!-- Timetable Grid -->
    <div class="timetable-grid">
        <div class="timetable-header">
            <div class="timetable-time-header">Time</div>
            <div class="timetable-day-header">Monday</div>
            <div class="timetable-day-header">Tuesday</div>
            <div class="timetable-day-header">Wednesday</div>
            <div class="timetable-day-header">Thursday</div>
            <div class="timetable-day-header">Friday</div>
            <div class="timetable-day-header">Saturday</div>
            <div class="timetable-day-header">Sunday</div>
        </div>
        
        <div class="timetable-body" id="timetableBody">
            <!-- Time slots will be generated by JavaScript -->
        </div>
    </div>
</div>

<!-- Timetable Controls -->
<div class="timetable-controls">
    <div class="timetable-stats">
        <div class="timetable-stat">
            <span id="scheduledCount">0</span> sessions scheduled
        </div>
        <div class="timetable-stat">
            <span id="conflictCount">0</span> conflicts
        </div>
    </div>
    <button class="timetable-save-btn" id="saveScheduleBtn" disabled>
        <?php echo icon('check', 'sm'); ?>
        Save Schedule
    </button>
</div>

<!-- Edit Session Modal -->
<div class="modal" id="editSessionModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Edit Live Session</h3>
            <button class="modal-close" onclick="closeModal('editSessionModal')">×</button>
        </div>
        <form id="editSessionForm">
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_title" class="form-label required">Session Title</label>
                    <input type="text" id="edit_title" name="title" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_description" class="form-label">Description</label>
                    <textarea id="edit_description" name="description" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_duration" class="form-label">Duration (minutes)</label>
                    <input type="number" id="edit_duration" name="duration_minutes" class="form-control" value="60" min="15" max="240">
                </div>
                
                <div class="alert alert-info">
                    <strong><?php echo icon('information-circle', 'sm'); ?> Note</strong><br>
                    The session will be scheduled for the next occurrence of the selected day and time.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editSessionModal')">Cancel</button>
                <button type="button" class="btn btn-danger" onclick="removeSession()">Remove</button>
                <button type="submit" class="btn btn-primary">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
// Timetable data
let selectedLevel = null;
let subjects = <?php echo json_encode($subjects); ?>;
let scheduledSessions = [];
let currentEditingSession = null;

// Time slots configuration
const timeSlots = [
    '8:00 AM', '9:00 AM', '10:00 AM', '11:00 AM', '12:00 PM',
    '1:00 PM', '2:00 PM', '3:00 PM', '4:00 PM', '5:00 PM',
    '6:00 PM', '7:00 PM'
];

const days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

// Initialize timetable
document.addEventListener('DOMContentLoaded', function() {
    generateTimetableGrid();
    loadExistingSessions();
    
    // Level selector change
    document.getElementById('level_selector').addEventListener('change', function() {
        selectedLevel = this.value;
        if (selectedLevel) {
            loadSubjectsForLevel(selectedLevel);
        } else {
            showEmptySubjectsState();
        }
    });
    
    // Edit session form
    document.getElementById('editSessionForm').addEventListener('submit', function(e) {
        e.preventDefault();
        saveSessionChanges();
    });
});

// Generate timetable grid
function generateTimetableGrid() {
    const timetableBody = document.getElementById('timetableBody');
    timetableBody.innerHTML = '';
    
    timeSlots.forEach((time, timeIndex) => {
        // Time label
        const timeLabel = document.createElement('div');
        timeLabel.className = 'timetable-time-label';
        timeLabel.textContent = time;
        timetableBody.appendChild(timeLabel);
        
        // Day columns
        days.forEach((day, dayIndex) => {
            const timeSlot = document.createElement('div');
            timeSlot.className = 'timetable-time-slot';
            timeSlot.dataset.day = dayIndex;
            timeSlot.dataset.time = timeIndex;
            timeSlot.dataset.timeString = time;
            
            // Drag and drop events
            timeSlot.addEventListener('dragover', handleDragOver);
            timeSlot.addEventListener('dragenter', handleDragEnter);
            timeSlot.addEventListener('dragleave', handleDragLeave);
            timeSlot.addEventListener('drop', handleDrop);
            
            timetableBody.appendChild(timeSlot);
        });
    });
}

// Load subjects for selected level
function loadSubjectsForLevel(levelId) {
    const subjectsList = document.getElementById('subjectsList');
    const levelSubjects = subjects.filter(subject => subject.level_id == levelId);
    
    if (levelSubjects.length === 0) {
        subjectsList.innerHTML = `
            <div class="timetable-empty-state">
                <div class="timetable-empty-icon"><?php echo icon('book-open', '2xl'); ?></div>
                <div class="timetable-empty-text">No Subjects</div>
                <div class="timetable-empty-description">No subjects available for this level</div>
            </div>
        `;
        return;
    }
    
    subjectsList.innerHTML = '';
    levelSubjects.forEach(subject => {
        const subjectItem = document.createElement('div');
        subjectItem.className = 'timetable-subject-item';
        subjectItem.draggable = true;
        subjectItem.dataset.subjectId = subject.id;
        subjectItem.dataset.subjectName = subject.name;
        subjectItem.dataset.subjectDescription = subject.description || '';
        
        subjectItem.innerHTML = `
            <div class="timetable-subject-icon">
                <?php echo icon('book-open', 'sm'); ?>
            </div>
            <div class="timetable-subject-info">
                <div class="timetable-subject-name">${subject.name}</div>
                <div class="timetable-subject-description">${subject.description || 'No description'}</div>
            </div>
        `;
        
        // Drag events
        subjectItem.addEventListener('dragstart', handleDragStart);
        subjectItem.addEventListener('dragend', handleDragEnd);
        
        subjectsList.appendChild(subjectItem);
    });
}

// Show empty subjects state
function showEmptySubjectsState() {
    const subjectsList = document.getElementById('subjectsList');
    subjectsList.innerHTML = `
        <div class="timetable-empty-state">
            <div class="timetable-empty-icon"><?php echo icon('academic-cap', '2xl'); ?></div>
            <div class="timetable-empty-text">Select a Level</div>
            <div class="timetable-empty-description">Choose a level to view available subjects</div>
        </div>
    `;
}

// Drag and drop handlers
function handleDragStart(e) {
    e.dataTransfer.setData('text/plain', JSON.stringify({
        subjectId: e.target.dataset.subjectId,
        subjectName: e.target.dataset.subjectName,
        subjectDescription: e.target.dataset.subjectDescription
    }));
    e.target.classList.add('dragging');
}

function handleDragEnd(e) {
    e.target.classList.remove('dragging');
}

function handleDragOver(e) {
    e.preventDefault();
    e.dataTransfer.dropEffect = 'copy';
}

function handleDragEnter(e) {
    e.preventDefault();
    if (!e.target.classList.contains('occupied')) {
        e.target.classList.add('drag-over');
    }
}

function handleDragLeave(e) {
    e.target.classList.remove('drag-over');
}

function handleDrop(e) {
    e.preventDefault();
    e.target.classList.remove('drag-over');
    
    if (e.target.classList.contains('occupied')) {
        return;
    }
    
    const data = JSON.parse(e.dataTransfer.getData('text/plain'));
    const dayIndex = parseInt(e.target.dataset.day);
    const timeIndex = parseInt(e.target.dataset.time);
    const timeString = e.target.dataset.timeString;
    
    // Check for conflicts
    if (hasConflict(dayIndex, timeIndex)) {
        e.target.classList.add('conflict');
        setTimeout(() => e.target.classList.remove('conflict'), 2000);
        return;
    }
    
    // Create session
    const session = {
        id: 'temp_' + Date.now(),
        subjectId: data.subjectId,
        subjectName: data.subjectName,
        subjectDescription: data.subjectDescription,
        title: data.subjectName + ' Live Session',
        description: data.subjectDescription,
        day: dayIndex,
        time: timeIndex,
        timeString: timeString,
        duration: 60,
        levelId: selectedLevel
    };
    
    scheduledSessions.push(session);
    renderSessionCard(session, e.target);
    updateStats();
    updateSaveButton();
}

// Check for conflicts
function hasConflict(day, time) {
    // Check against new scheduled sessions
    const newSessionConflict = scheduledSessions.some(session => 
        session.day === day && session.time === time
    );
    
    if (newSessionConflict) return true;
    
    // Check against existing sessions
    const timeSlot = document.querySelector(`[data-day="${day}"][data-time="${time}"]`);
    if (timeSlot && timeSlot.classList.contains('occupied')) {
        return true;
    }
    
    return false;
}

// Render session card
function renderSessionCard(session, timeSlot) {
    const sessionCard = document.createElement('div');
    sessionCard.className = 'timetable-session-card';
    sessionCard.dataset.sessionId = session.id;
    
    sessionCard.innerHTML = `
        <div class="timetable-session-title">${session.title}</div>
        <div class="timetable-session-time">${session.timeString}</div>
        <div class="timetable-session-actions">
            <button class="timetable-session-btn" onclick="editSession('${session.id}')" title="Edit">
                <?php echo icon('pencil', 'xs'); ?>
            </button>
            <button class="timetable-session-btn" onclick="removeSession('${session.id}')" title="Remove">
                <?php echo icon('trash', 'xs'); ?>
            </button>
        </div>
    `;
    
    sessionCard.addEventListener('click', () => editSession(session.id));
    timeSlot.appendChild(sessionCard);
    timeSlot.classList.add('occupied');
}

// Edit session
function editSession(sessionId) {
    const session = scheduledSessions.find(s => s.id === sessionId);
    if (!session) return;
    
    currentEditingSession = session;
    
    document.getElementById('edit_title').value = session.title;
    document.getElementById('edit_description').value = session.description;
    document.getElementById('edit_duration').value = session.duration;
    
    openModal('editSessionModal');
}

// Save session changes
function saveSessionChanges() {
    if (!currentEditingSession) return;
    
    const title = document.getElementById('edit_title').value;
    const description = document.getElementById('edit_description').value;
    const duration = parseInt(document.getElementById('edit_duration').value);
    
    currentEditingSession.title = title;
    currentEditingSession.description = description;
    currentEditingSession.duration = duration;
    
    // Update the session card
    const sessionCard = document.querySelector(`[data-session-id="${currentEditingSession.id}"]`);
    if (sessionCard) {
        sessionCard.querySelector('.timetable-session-title').textContent = title;
    }
    
    closeModal('editSessionModal');
    currentEditingSession = null;
    updateStats();
}

// Remove session
function removeSession(sessionId) {
    if (sessionId) {
        const session = scheduledSessions.find(s => s.id === sessionId);
        if (session) {
            // Remove from array
            scheduledSessions = scheduledSessions.filter(s => s.id !== sessionId);
            
            // Remove from DOM
            const sessionCard = document.querySelector(`[data-session-id="${sessionId}"]`);
            if (sessionCard) {
                const timeSlot = sessionCard.parentElement;
                timeSlot.removeChild(sessionCard);
                timeSlot.classList.remove('occupied');
            }
        }
    } else if (currentEditingSession) {
        // Remove from modal
        removeSession(currentEditingSession.id);
        closeModal('editSessionModal');
        currentEditingSession = null;
    }
    
    updateStats();
    updateSaveButton();
}

// Load existing sessions
function loadExistingSessions() {
    const existingSessions = <?php echo json_encode($current_week_lives); ?>;
    
    existingSessions.forEach(session => {
        const sessionDate = new Date(session.scheduled_at);
        const dayOfWeek = sessionDate.getDay(); // 0 = Sunday, 1 = Monday, etc.
        const timeString = sessionDate.toLocaleTimeString('en-US', { 
            hour: 'numeric', 
            minute: '2-digit',
            hour12: true 
        });
        
        // Find matching time slot
        const timeIndex = timeSlots.findIndex(slot => slot === timeString);
        if (timeIndex === -1) return;
        
        // Convert Sunday=0 to our Monday=0 system
        const dayIndex = dayOfWeek === 0 ? 6 : dayOfWeek - 1;
        
        const timeSlot = document.querySelector(`[data-day="${dayIndex}"][data-time="${timeIndex}"]`);
        if (!timeSlot) return;
        
        // Create existing session card
        const sessionCard = document.createElement('div');
        sessionCard.className = 'timetable-session-card existing';
        sessionCard.dataset.sessionId = session.id;
        sessionCard.dataset.existing = 'true';
        
        sessionCard.innerHTML = `
            <div class="timetable-session-title">${session.title}</div>
            <div class="timetable-session-time">${timeString}</div>
            <div class="timetable-session-actions">
                <button class="timetable-session-btn" onclick="viewExistingSession('${session.id}')" title="View">
                    <?php echo icon('eye', 'xs'); ?>
                </button>
                <a href="${session.google_meet_link}" target="_blank" class="timetable-session-btn" title="Join Meet">
                    <?php echo icon('video-camera', 'xs'); ?>
                </a>
            </div>
        `;
        
        timeSlot.appendChild(sessionCard);
        timeSlot.classList.add('occupied');
    });
}

// View existing session
function viewExistingSession(sessionId) {
    // This could open a modal with session details or redirect to session management
    alert('View existing session: ' + sessionId);
}

// Update statistics
function updateStats() {
    document.getElementById('scheduledCount').textContent = scheduledSessions.length;
    
    // Count conflicts (simplified - in real implementation, check for overlapping times)
    const conflictCount = 0; // This would be calculated based on actual conflict detection
    document.getElementById('conflictCount').textContent = conflictCount;
}

// Update save button
function updateSaveButton() {
    const saveBtn = document.getElementById('saveScheduleBtn');
    saveBtn.disabled = scheduledSessions.length === 0;
}

// Save schedule
function saveSchedule() {
    if (scheduledSessions.length === 0) return;
    
    // Convert sessions to proper format
    const sessionsToSave = scheduledSessions.map(session => {
        const dayName = days[session.day];
        const nextOccurrence = getNextOccurrence(dayName, session.timeString);
        
        return {
            title: session.title,
            description: session.description,
            level_id: session.levelId,
            subject_id: session.subjectId,
            scheduled_at: nextOccurrence,
            duration_minutes: session.duration
        };
    });
    
    // Create form and submit
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="action" value="bulk_create_lives">
        <input type="hidden" name="sessions" value='${JSON.stringify(sessionsToSave)}'>
    `;
    
    document.body.appendChild(form);
    form.submit();
}

// Get next occurrence of day and time
function getNextOccurrence(dayName, timeString) {
    const today = new Date();
    const targetDay = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'].indexOf(dayName);
    const [time, period] = timeString.split(' ');
    const [hours, minutes] = time.split(':').map(Number);
    
    let targetHours = hours;
    if (period === 'PM' && hours !== 12) targetHours += 12;
    if (period === 'AM' && hours === 12) targetHours = 0;
    
    const targetDate = new Date(today);
    targetDate.setHours(targetHours, minutes, 0, 0);
    
    // Find next occurrence
    while (targetDate.getDay() !== targetDay || targetDate <= today) {
        targetDate.setDate(targetDate.getDate() + 1);
    }
    
    return targetDate.toISOString().slice(0, 19).replace('T', ' ');
}

// Event listeners
document.getElementById('saveScheduleBtn').addEventListener('click', saveSchedule);

// Modal functions (assuming they exist from existing code)
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
}
</script>

<script>
// Prevent scrolling interactions within admin-content (wheel/touch)
document.addEventListener('DOMContentLoaded', function() {
    var adminContent = document.querySelector('.admin-content');
    if (!adminContent) return;
    var prevent = function(e) { e.preventDefault(); };
    adminContent.addEventListener('wheel', prevent, { passive: false });
    adminContent.addEventListener('touchmove', prevent, { passive: false });
});
</script>

<?php include 'includes/admin-footer.php'; ?>