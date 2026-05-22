<?php
require_once '../config/config.php';
require_login('admin');

$user_id = $_SESSION['user_id'];
$page_title = 'Chapter Management';
$additional_css = [];

// Get subject_id from URL
$subject_id = isset($_GET['subject_id']) ? (int)$_GET['subject_id'] : 0;

if (!$subject_id) {
    header('Location: ' . SITE_URL . '/admin/subjects-lessons.php');
    exit;
}

// Get subject information
$subject = $db->fetchOne("SELECT s.*, l.name as level_name 
                          FROM subjects s 
                          JOIN levels l ON s.level_id = l.id 
                          WHERE s.id = ?", [$subject_id]);

if (!$subject) {
    header('Location: ' . SITE_URL . '/admin/subjects-lessons.php');
    exit;
}

$error_message = '';
$success_message = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create_chapter':
                $name = sanitize_input($_POST['name']);
                $description = sanitize_input($_POST['description']);
                $order_index = (int)$_POST['order_index'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if (empty($name)) {
                    $error_message = 'Chapter name is required';
                } else {
                    try {
                        $db->query("INSERT INTO chapters (subject_id, name, description, order_index, is_active) VALUES (?, ?, ?, ?, ?)", 
                                   [$subject_id, $name, $description, $order_index, $is_active]);
                        $success_message = 'Chapter created successfully';
                        log_activity($_SESSION['user_id'], 'chapter_created', "Created chapter: $name in subject ID: $subject_id");
                        header("Location: chapters.php?subject_id=$subject_id&message=created");
                        exit;
                    } catch (Exception $e) {
                        $error_message = 'Failed to create chapter';
                        error_log("Chapter creation error: " . $e->getMessage());
                    }
                }
                break;
                
            case 'update_chapter':
                $chapter_id = (int)$_POST['chapter_id'];
                $name = sanitize_input($_POST['name']);
                $description = sanitize_input($_POST['description']);
                $order_index = (int)$_POST['order_index'];
                $is_active = isset($_POST['is_active']) ? 1 : 0;
                
                if (empty($name)) {
                    $error_message = 'Chapter name is required';
                } else {
                    try {
                        $db->query("UPDATE chapters SET name = ?, description = ?, order_index = ?, is_active = ? WHERE id = ? AND subject_id = ?", 
                                   [$name, $description, $order_index, $is_active, $chapter_id, $subject_id]);
                        $success_message = 'Chapter updated successfully';
                        log_activity($_SESSION['user_id'], 'chapter_updated', "Updated chapter: $name");
                        header("Location: chapters.php?subject_id=$subject_id&message=updated");
                        exit;
                    } catch (Exception $e) {
                        $error_message = 'Failed to update chapter';
                        error_log("Chapter update error: " . $e->getMessage());
                    }
                }
                break;
                
            case 'delete_chapter':
                $chapter_id = (int)$_POST['chapter_id'];
                
                // Check if chapter has courses
                $result = $db->fetchOne("SELECT COUNT(*) as course_count FROM courses WHERE chapter_id = ?", [$chapter_id]);
                
                if ($result['course_count'] > 0) {
                    $error_message = 'Cannot delete chapter with existing lessons. Please delete all lessons first.';
                } else {
                    $chapter = $db->fetchOne("SELECT name FROM chapters WHERE id = ? AND subject_id = ?", [$chapter_id, $subject_id]);
                    
                    if ($chapter) {
                        try {
                            $db->query("DELETE FROM chapters WHERE id = ? AND subject_id = ?", [$chapter_id, $subject_id]);
                            $success_message = 'Chapter deleted successfully';
                            log_activity($_SESSION['user_id'], 'chapter_deleted', "Deleted chapter: " . $chapter['name']);
                            header("Location: chapters.php?subject_id=$subject_id&message=deleted");
                            exit;
                        } catch (Exception $e) {
                            $error_message = 'Failed to delete chapter';
                            error_log("Chapter deletion error: " . $e->getMessage());
                        }
                    }
                }
                break;
                
            case 'reorder_chapters':
                $chapter_orders = json_decode($_POST['chapter_orders'], true);
                if ($chapter_orders) {
                    foreach ($chapter_orders as $chapter_id => $order) {
                        $db->query("UPDATE chapters SET order_index = ? WHERE id = ? AND subject_id = ?", [$order, $chapter_id, $subject_id]);
                    }
                    $success_message = 'Chapters reordered successfully';
                    log_activity($_SESSION['user_id'], 'chapters_reordered', "Reordered chapters in subject ID: $subject_id");
                    header("Location: chapters.php?subject_id=$subject_id&message=reordered");
                    exit;
                }
                break;
        }
    }
}

// Get chapters for this subject
try {
    $chapters = $db->fetchAll("SELECT c.*, 
                                      COUNT(DISTINCT co.id) as lesson_count,
                                      COUNT(DISTINCT sp.id) as student_progress_count
                               FROM chapters c
                               LEFT JOIN courses co ON c.id = co.chapter_id
                               LEFT JOIN student_progress sp ON co.id = sp.course_id
                               WHERE c.subject_id = ?
                               GROUP BY c.id
                               ORDER BY c.order_index ASC, c.created_at ASC", [$subject_id]);
} catch (Exception $e) {
    $chapters = [];
    error_log("Failed to fetch chapters: " . $e->getMessage());
}

// Get statistics
$stats = [
    'total_chapters' => count($chapters),
    'active_chapters' => count(array_filter($chapters, fn($c) => $c['is_active'])),
    'inactive_chapters' => count(array_filter($chapters, fn($c) => !$c['is_active'])),
    'total_lessons' => array_sum(array_column($chapters, 'lesson_count'))
];

// Handle success messages from URL
if (isset($_GET['message'])) {
    $messages = [
        'created' => 'Chapter created successfully!',
        'updated' => 'Chapter updated successfully!',
        'deleted' => 'Chapter deleted successfully!',
        'reordered' => 'Chapters reordered successfully!'
    ];
    if (isset($messages[$_GET['message']])) {
        $success_message = $messages[$_GET['message']];
    }
}

include 'includes/admin-header.php';
?>

<!-- Breadcrumb Navigation -->
<div class="mb-4">
    <a href="subjects-lessons.php" class="text-primary text-sm hover:underline">
        ← Back to Subjects & Lessons
    </a>
</div>

<!-- Page Header -->
<div class="d-flex justify-content-between align-items-center mb-6">
    <div>
        <h1 class="text-3xl font-bold text-gray-900 mb-2">
            <span style="font-size: 2rem;"><?php echo htmlspecialchars($subject['icon'] ?? '📚'); ?></span>
            Chapters - <?php echo htmlspecialchars($subject['name']); ?>
        </h1>
        <p class="text-muted">
            <span class="badge badge-info"><?php echo htmlspecialchars($subject['level_name']); ?></span>
            Manage chapters and organize content within this subject
        </p>
    </div>
    <div>
        <button class="btn btn-primary btn-lg" onclick="openModal('createChapterModal')">
            <?php echo icon('plus', 'md'); ?>
            Add Chapter
        </button>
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
                    <div class="stat-number"><?php echo $stats['total_chapters']; ?></div>
                    <div class="stat-label">Total Chapters</div>
                </div>
                <div class="stat-icon" style="background: linear-gradient(135deg, #3b82f6, #2563eb);"><?php echo icon('document-text', 'lg'); ?></div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up" style="border-left-color: #22c55e; animation-delay: 0.2s;">
            <div class="stat-card-header">
                <div>
                    <div class="stat-number"><?php echo $stats['active_chapters']; ?></div>
                    <div class="stat-label">Active Chapters</div>
                </div>
                <div class="stat-icon" style="background: linear-gradient(135deg, #22c55e, #16a34a);"><?php echo icon('check-circle', 'lg'); ?></div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up" style="border-left-color: #f59e0b; animation-delay: 0.3s;">
            <div class="stat-card-header">
                <div>
                    <div class="stat-number"><?php echo $stats['inactive_chapters']; ?></div>
                    <div class="stat-label">Inactive Chapters</div>
                </div>
                <div class="stat-icon" style="background: linear-gradient(135deg, #f59e0b, #d97706);"><?php echo icon('pause-circle', 'lg'); ?></div>
            </div>
        </div>
    </div>
    <div class="col-3">
        <div class="stat-card slide-in-up" style="border-left-color: #8b5cf6; animation-delay: 0.4s;">
            <div class="stat-card-header">
                <div>
                    <div class="stat-number"><?php echo $stats['total_lessons']; ?></div>
                    <div class="stat-label">Total Lessons</div>
                </div>
                <div class="stat-icon" style="background: linear-gradient(135deg, #8b5cf6, #7c3aed);"><?php echo icon('video-camera', 'lg'); ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Chapters List -->
<div class="card slide-in-up">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title">Chapters</h3>
        <div class="d-flex gap-3">
            <?php if (!empty($chapters)): ?>
                <button class="btn btn-outline btn-sm" id="reorderToggle">
                    <?php echo icon('arrow-path', 'sm'); ?> Reorder Chapters
                </button>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <?php if (empty($chapters)): ?>
            <div style="text-align: center; padding: var(--space-16);">
                <div style="margin-bottom: var(--space-6); opacity: 0.5;"><?php echo icon('document-text', '2xl'); ?></div>
                <h3 class="text-gray-700 mb-3">No Chapters Yet</h3>
                <p class="text-muted mb-6">Start organizing your subject content by creating the first chapter</p>
                <button class="btn btn-primary btn-lg" onclick="openModal('createChapterModal')">
                    Create First Chapter
                </button>
            </div>
        <?php else: ?>
            <div class="chapters-list" id="chaptersList">
                <?php foreach ($chapters as $chapter): ?>
                    <div class="chapter-card" data-chapter-id="<?php echo $chapter['id']; ?>">
                        <div class="chapter-drag-handle" style="display: none;">
                            ⋮⋮
                        </div>
                        <div class="chapter-order">
                            <span class="order-badge">#<?php echo $chapter['order_index']; ?></span>
                        </div>
                        <div class="chapter-info">
                            <h4 class="chapter-title">
                                <?php echo htmlspecialchars($chapter['name']); ?>
                                <?php if (!$chapter['is_active']): ?>
                                    <span class="badge badge-warning badge-sm">Inactive</span>
                                <?php endif; ?>
                            </h4>
                            <?php if ($chapter['description']): ?>
                                <p class="chapter-description"><?php echo htmlspecialchars($chapter['description']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="chapter-stats">
                            <div class="stat-item">
                                <span class="badge badge-info"><?php echo icon('play-circle', 'xs'); ?> <?php echo $chapter['lesson_count']; ?> Lessons</span>
                            </div>
                            <div class="stat-item">
                                <span class="badge badge-gray"><?php echo icon('users', 'xs'); ?> <?php echo $chapter['student_progress_count']; ?> Students</span>
                            </div>
                        </div>
                        <div class="chapter-actions">
                            <a href="subjects-lessons.php" 
                               class="btn btn-sm btn-info" title="Manage Lessons">
                                <?php echo icon('play-circle', 'sm'); ?> Lessons
                            </a>
                            <button class="btn btn-sm btn-secondary" 
                                    onclick='editChapter(<?php echo json_encode($chapter); ?>)'
                                    title="Edit Chapter">
                                <?php echo icon('pencil', 'sm'); ?>
                            </button>
                            <button class="btn btn-sm btn-danger" 
                                    onclick="deleteChapter(<?php echo $chapter['id']; ?>, '<?php echo htmlspecialchars(addslashes($chapter['name'])); ?>', <?php echo $chapter['lesson_count']; ?>)"
                                    title="Delete Chapter">
                                <?php echo icon('trash', 'sm'); ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <div class="reorder-actions" id="reorderActions" style="display: none; margin-top: 2rem; padding-top: 2rem; border-top: 2px solid var(--gray-200); text-align: center;">
                <button class="btn btn-success" onclick="saveReorder()">
                    <?php echo icon('check', 'sm'); ?> Save Order
                </button>
                <button class="btn btn-outline" onclick="cancelReorder()">
                    <?php echo icon('x-mark', 'sm'); ?> Cancel
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Create Chapter Modal -->
<div class="modal" id="createChapterModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Create New Chapter</h3>
            <button class="modal-close" onclick="closeModal('createChapterModal')">×</button>
        </div>
        <form method="POST" action="" onsubmit="showLoading(event.submitter)">
            <input type="hidden" name="action" value="create_chapter">
            <div class="modal-body">
                <div class="form-group">
                    <label for="create_name" class="form-label required">Chapter Name</label>
                    <input type="text" id="create_name" name="name" class="form-control" required 
                           placeholder="e.g., Introduction to Algebra">
                </div>
                
                <div class="form-group">
                    <label for="create_description" class="form-label">Description</label>
                    <textarea id="create_description" name="description" class="form-control" rows="3"
                              placeholder="Describe what students will learn in this chapter"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="create_order_index" class="form-label">Display Order</label>
                    <input type="number" id="create_order_index" name="order_index" class="form-control" 
                           value="<?php echo count($chapters) + 1; ?>" min="0">
                    <small class="form-hint">Lower numbers appear first</small>
                </div>
                
                <div class="form-check">
                    <input type="checkbox" name="is_active" class="form-check-input" id="create_is_active" checked>
                    <label class="form-check-label" for="create_is_active">Active Chapter</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('createChapterModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Chapter</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Chapter Modal -->
<div class="modal" id="editChapterModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Edit Chapter</h3>
            <button class="modal-close" onclick="closeModal('editChapterModal')">×</button>
        </div>
        <form method="POST" action="" onsubmit="showLoading(event.submitter)">
            <input type="hidden" name="action" value="update_chapter">
            <input type="hidden" name="chapter_id" id="edit_chapter_id">
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_name" class="form-label required">Chapter Name</label>
                    <input type="text" id="edit_name" name="name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_description" class="form-label">Description</label>
                    <textarea id="edit_description" name="description" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_order_index" class="form-label">Display Order</label>
                    <input type="number" id="edit_order_index" name="order_index" class="form-control" min="0">
                    <small class="form-hint">Lower numbers appear first</small>
                </div>
                
                <div class="form-check">
                    <input type="checkbox" name="is_active" class="form-check-input" id="edit_is_active">
                    <label class="form-check-label" for="edit_is_active">Active Chapter</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editChapterModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Chapter</button>
            </div>
        </form>
    </div>
</div>

<style>
/* Chapter Card Styles */
.chapter-card {
    background: var(--white);
    border: 1px solid var(--gray-200);
    border-radius: var(--radius-xl);
    padding: var(--space-6);
    margin-bottom: var(--space-4);
    display: flex;
    align-items: center;
    gap: var(--space-4);
    transition: all var(--transition-base);
}

.chapter-card:hover {
    box-shadow: var(--shadow-md);
    transform: translateY(-2px);
}

.chapter-drag-handle {
    cursor: move;
    color: var(--gray-400);
    font-size: 1.5rem;
    padding: var(--space-2);
}

.chapter-order {
    flex-shrink: 0;
}

.order-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    background: var(--primary-color);
    color: var(--white);
    border-radius: var(--radius-full);
    font-weight: var(--font-bold);
    font-size: var(--text-base);
}

.chapter-info {
    flex: 1;
    min-width: 0;
}

.chapter-title {
    font-size: var(--text-lg);
    font-weight: var(--font-semibold);
    color: var(--gray-900);
    margin: 0 0 var(--space-2) 0;
    display: flex;
    align-items: center;
    gap: var(--space-2);
}

.chapter-description {
    font-size: var(--text-sm);
    color: var(--gray-600);
    margin: 0;
}

.chapter-stats {
    display: flex;
    gap: var(--space-3);
    flex-shrink: 0;
}

.stat-item {
    display: flex;
    align-items: center;
}

.chapter-actions {
    display: flex;
    gap: var(--space-2);
    flex-shrink: 0;
}

/* Reorder Mode */
.reorder-mode .chapter-drag-handle {
    display: block !important;
}

.reorder-mode .chapter-card {
    cursor: move;
}

.reorder-mode .chapter-card:hover {
    transform: none;
    box-shadow: var(--shadow-lg);
}

/* Responsive */
@media (max-width: 768px) {
    .chapter-card {
        flex-wrap: wrap;
    }
    
    .chapter-stats,
    .chapter-actions {
        width: 100%;
        margin-top: var(--space-3);
    }
    
    .chapter-actions {
        justify-content: flex-end;
    }
}
</style>

<script>
let isReorderMode = false;
let originalOrder = [];

function editChapter(chapter) {
    document.getElementById('edit_chapter_id').value = chapter.id;
    document.getElementById('edit_name').value = chapter.name;
    document.getElementById('edit_description').value = chapter.description || '';
    document.getElementById('edit_order_index').value = chapter.order_index;
    document.getElementById('edit_is_active').checked = chapter.is_active == 1;
    
    openModal('editChapterModal');
}

function deleteChapter(chapterId, chapterName, lessonCount) {
    if (lessonCount > 0) {
        showToast(`Cannot delete chapter "${chapterName}" because it contains ${lessonCount} lesson(s). Please delete all lessons first.`, 'danger');
        return;
    }
    
    if (confirm(`Are you sure you want to delete chapter "${chapterName}"?\n\nThis action cannot be undone.`)) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="delete_chapter">
            <input type="hidden" name="chapter_id" value="${chapterId}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

// Reorder functionality
document.getElementById('reorderToggle')?.addEventListener('click', function() {
    isReorderMode = !isReorderMode;
    const chaptersList = document.getElementById('chaptersList');
    const reorderActions = document.getElementById('reorderActions');
    
    if (isReorderMode) {
        chaptersList.classList.add('reorder-mode');
        reorderActions.style.display = 'block';
        this.textContent = '✕ Cancel Reorder';
        this.classList.remove('btn-outline');
        this.classList.add('btn-warning');
        
        // Store original order
        originalOrder = Array.from(document.querySelectorAll('.chapter-card')).map(card => card.dataset.chapterId);
        
        // Enable drag and drop
        enableDragDrop();
    } else {
        cancelReorder();
    }
});

function enableDragDrop() {
    const cards = document.querySelectorAll('.chapter-card');
    cards.forEach(card => {
        card.draggable = true;
        card.addEventListener('dragstart', handleDragStart);
        card.addEventListener('dragover', handleDragOver);
        card.addEventListener('drop', handleDrop);
        card.addEventListener('dragend', handleDragEnd);
    });
}

let draggedElement = null;

function handleDragStart(e) {
    draggedElement = this;
    this.style.opacity = '0.5';
}

function handleDragOver(e) {
    e.preventDefault();
    return false;
}

function handleDrop(e) {
    e.stopPropagation();
    
    if (draggedElement !== this) {
        const allCards = Array.from(document.querySelectorAll('.chapter-card'));
        const draggedIndex = allCards.indexOf(draggedElement);
        const targetIndex = allCards.indexOf(this);
        
        if (draggedIndex < targetIndex) {
            this.parentNode.insertBefore(draggedElement, this.nextSibling);
        } else {
            this.parentNode.insertBefore(draggedElement, this);
        }
    }
    
    return false;
}

function handleDragEnd(e) {
    this.style.opacity = '1';
}

function saveReorder() {
    const cards = document.querySelectorAll('.chapter-card');
    const chapterOrders = {};
    
    cards.forEach((card, index) => {
        chapterOrders[card.dataset.chapterId] = index + 1;
    });
    
    // Send to server
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="action" value="reorder_chapters">
        <input type="hidden" name="chapter_orders" value='${JSON.stringify(chapterOrders)}'>
    `;
    document.body.appendChild(form);
    form.submit();
}

function cancelReorder() {
    isReorderMode = false;
    const chaptersList = document.getElementById('chaptersList');
    const reorderActions = document.getElementById('reorderActions');
    const reorderToggle = document.getElementById('reorderToggle');
    
    chaptersList.classList.remove('reorder-mode');
    reorderActions.style.display = 'none';
    reorderToggle.textContent = '🔄 Reorder Chapters';
    reorderToggle.classList.remove('btn-warning');
    reorderToggle.classList.add('btn-outline');
    
    // Restore original order
    if (originalOrder.length > 0) {
        const currentCards = document.querySelectorAll('.chapter-card');
        const cardMap = new Map();
        currentCards.forEach(card => {
            cardMap.set(card.dataset.chapterId, card);
        });
        
        const container = chaptersList;
        container.innerHTML = '';
        originalOrder.forEach(id => {
            if (cardMap.has(id)) {
                container.appendChild(cardMap.get(id));
            }
        });
    }
    
    // Disable drag and drop
    const cards = document.querySelectorAll('.chapter-card');
    cards.forEach(card => {
        card.draggable = false;
        card.removeEventListener('dragstart', handleDragStart);
        card.removeEventListener('dragover', handleDragOver);
        card.removeEventListener('drop', handleDrop);
        card.removeEventListener('dragend', handleDragEnd);
    });
}

// Auto-focus on name field
document.getElementById('createChapterModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        setTimeout(() => document.getElementById('create_name')?.focus(), 300);
    }
});
</script>

<?php include 'includes/admin-footer.php'; ?>
