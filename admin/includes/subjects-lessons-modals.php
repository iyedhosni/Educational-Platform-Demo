<!-- Create Subject Modal -->
<div class="modal" id="createSubjectModal">
    <div class="modal-dialog modal-dialog-lg">
        <div class="modal-header">
            <h3 class="modal-title">Create New Subject</h3>
            <button class="modal-close" onclick="closeModal('createSubjectModal')">×</button>
        </div>
        <form method="POST" action="" onsubmit="return handleFormSubmit(event, this)">
            <input type="hidden" name="action" value="create_subject">
            
            <div class="modal-body">
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="create_subject_name" class="form-label required">Subject Name</label>
                            <input type="text" id="create_subject_name" name="name" class="form-control" required placeholder="e.g., Mathematics">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="create_subject_level_id" class="form-label required">Educational Level</label>
                            <select id="create_subject_level_id" name="level_id" class="form-control" required>
                                <option value="">Select Level</option>
                                <?php foreach ($levels as $level): ?>
                                    <option value="<?php echo $level['id']; ?>"><?php echo htmlspecialchars($level['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="create_subject_description" class="form-label">Description</label>
                    <textarea id="create_subject_description" name="description" class="form-control" rows="3" placeholder="Describe this subject..."></textarea>
                </div>
                
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="create_subject_icon" class="form-label">Icon Emoji</label>
                            <input type="text" id="create_subject_icon" name="icon" class="form-control" placeholder="e.g., 📚">
                            <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-top: 0.5rem;">
                                <?php $emojis = ['📚', '🧮', '🔬', '📖', '✏️', '🌍', '🎨', '🏃', '💻', '🎵', '📐', '🔢']; ?>
                                <?php foreach ($emojis as $emoji): ?>
                                    <span class="badge badge-gray" style="cursor: pointer; padding: 0.5rem; font-size: 1.25rem;" onclick="document.getElementById('create_subject_icon').value = '<?php echo $emoji; ?>'"><?php echo $emoji; ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="create_subject_color_code" class="form-label">Color Theme</label>
                            <input type="color" id="create_subject_color_code" name="color_code" class="form-control" value="#3498db" style="height: 48px;">
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('createSubjectModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Subject</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Subject Modal -->
<div class="modal" id="editSubjectModal">
    <div class="modal-dialog modal-dialog-lg">
        <div class="modal-header">
            <h3 class="modal-title">Edit Subject</h3>
            <button class="modal-close" onclick="closeModal('editSubjectModal')">×</button>
        </div>
        <form method="POST" action="" onsubmit="return handleFormSubmit(event, this)">
            <input type="hidden" name="action" value="update_subject">
            <input type="hidden" name="subject_id" id="edit_subject_id">
            
            <div class="modal-body">
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="edit_subject_name" class="form-label required">Subject Name</label>
                            <input type="text" id="edit_subject_name" name="name" class="form-control" required>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="edit_subject_level_id" class="form-label required">Educational Level</label>
                            <select id="edit_subject_level_id" name="level_id" class="form-control" required>
                                <?php foreach ($levels as $level): ?>
                                    <option value="<?php echo $level['id']; ?>"><?php echo htmlspecialchars($level['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="edit_subject_description" class="form-label">Description</label>
                    <textarea id="edit_subject_description" name="description" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="edit_subject_icon" class="form-label">Icon Emoji</label>
                            <input type="text" id="edit_subject_icon" name="icon" class="form-control">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="edit_subject_color_code" class="form-label">Color Theme</label>
                            <input type="color" id="edit_subject_color_code" name="color_code" class="form-control" style="height: 48px;">
                        </div>
                    </div>
                </div>
                
                <div class="form-check">
                    <input type="checkbox" id="edit_subject_is_active" name="is_active" class="form-check-input">
                    <label for="edit_subject_is_active" class="form-check-label">Active</label>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editSubjectModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Subject</button>
            </div>
        </form>
    </div>
</div>

<!-- Create Chapter Modal -->
<div class="modal" id="createChapterModal">
    <div class="modal-dialog modal-dialog-lg">
        <div class="modal-header">
            <h3 class="modal-title">Create New Chapter</h3>
            <button class="modal-close" onclick="closeModal('createChapterModal')">×</button>
        </div>
        <form method="POST" action="" onsubmit="return handleFormSubmit(event, this)">
            <input type="hidden" name="action" value="create_chapter">
            <input type="hidden" id="create_chapter_subject_id" name="subject_id">
            <input type="hidden" id="create_chapter_order_index" name="order_index">
            
            <div class="modal-body">
                <div class="alert alert-info mb-4">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <span><?php echo icon('book-open', 'sm'); ?></span>
                        <div>Adding chapter to: <strong><span id="create_chapter_subject_name"></span></strong></div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="create_chapter_name" class="form-label required">Chapter Name</label>
                    <input type="text" id="create_chapter_name" name="name" class="form-control" required placeholder="e.g., Introduction to Algebra">
                </div>
                
                <div class="form-group">
                    <label for="create_chapter_description" class="form-label">Description</label>
                    <textarea id="create_chapter_description" name="description" class="form-control" rows="3" placeholder="Describe what this chapter covers..."></textarea>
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
    <div class="modal-dialog modal-dialog-lg">
        <div class="modal-header">
            <h3 class="modal-title">Edit Chapter</h3>
            <button class="modal-close" onclick="closeModal('editChapterModal')">×</button>
        </div>
        <form method="POST" action="" onsubmit="return handleFormSubmit(event, this)">
            <input type="hidden" name="action" value="update_chapter">
            <input type="hidden" name="chapter_id" id="edit_chapter_id">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_chapter_name" class="form-label required">Chapter Name</label>
                    <input type="text" id="edit_chapter_name" name="name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_chapter_description" class="form-label">Description</label>
                    <textarea id="edit_chapter_description" name="description" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_chapter_order_index" class="form-label">Order Index</label>
                    <input type="number" id="edit_chapter_order_index" name="order_index" class="form-control" min="1">
                </div>
                
                <div class="form-check">
                    <input type="checkbox" id="edit_chapter_is_active" name="is_active" class="form-check-input">
                    <label for="edit_chapter_is_active" class="form-check-label">Active</label>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editChapterModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Chapter</button>
            </div>
        </form>
    </div>
</div>

<!-- Create Lesson Modal -->
<div class="modal" id="createLessonModal">
    <div class="modal-dialog modal-dialog-lg">
        <div class="modal-header">
            <h3 class="modal-title">Create New Lesson</h3>
            <button class="modal-close" onclick="closeModal('createLessonModal')">×</button>
        </div>
        <form method="POST" action="" enctype="multipart/form-data" onsubmit="return handleFormSubmit(event, this)">
            <input type="hidden" name="action" value="create_lesson">
            <input type="hidden" id="create_lesson_chapter_id" name="chapter_id">
            <input type="hidden" id="create_lesson_order_index" name="order_index">
            
            <div class="modal-body">
                <div class="alert alert-info mb-4">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <span><?php echo icon('document-text', 'sm'); ?></span>
                        <div>Adding to chapter: <strong><span id="create_lesson_chapter_name"></span></strong></div>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="create_lesson_title" class="form-label required">Lesson Title</label>
                    <input type="text" id="create_lesson_title" name="title" class="form-control" required placeholder="e.g., Introduction to Variables">
                </div>
                
                <div class="form-group">
                    <label for="create_lesson_description" class="form-label">Description</label>
                    <textarea id="create_lesson_description" name="description" class="form-control" rows="3" placeholder="Describe what students will learn..."></textarea>
                </div>
                
                <div class="form-group">
                    <label for="create_lesson_content_structure" class="form-label required">Content Structure</label>
                    <select id="create_lesson_content_structure" name="content_structure" class="form-control" required>
                        <option value="">Select content structure...</option>
                        <option value="course">Course</option>
                        <option value="exercise">Exercise</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="create_lesson_video_url" class="form-label">Video URL</label>
                    <input type="url" id="create_lesson_video_url" name="video_url" class="form-control" placeholder="https://www.youtube.com/watch?v=...">
                    <small class="form-hint">YouTube URL for videos (optional)</small>
                </div>
                
                <div class="form-group">
                    <label for="create_lesson_pdf_file" class="form-label">PDF File</label>
                    <input type="file" id="create_lesson_pdf_file" name="pdf_file" class="form-control" accept=".pdf">
                    <small class="form-hint">Upload PDF file (optional, max 50MB)</small>
                    <input type="hidden" id="create_lesson_pdf_url" name="pdf_url" value="">
                </div>
                
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="create_lesson_duration" class="form-label">Duration (minutes)</label>
                            <input type="number" id="create_lesson_duration" name="duration_minutes" class="form-control" value="0" min="0">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-check" style="margin-top: 2rem;">
                            <input type="checkbox" id="create_lesson_is_preview" name="is_preview" class="form-check-input">
                            <label for="create_lesson_is_preview" class="form-check-label">Free Preview Lesson</label>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('createLessonModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Lesson</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Lesson Modal -->
<div class="modal" id="editLessonModal">
    <div class="modal-dialog modal-dialog-lg">
        <div class="modal-header">
            <h3 class="modal-title">Edit Lesson</h3>
            <button class="modal-close" onclick="closeModal('editLessonModal')">×</button>
        </div>
        <form method="POST" action="" onsubmit="return handleFormSubmit(event, this)">
            <input type="hidden" name="action" value="update_lesson">
            <input type="hidden" name="lesson_id" id="edit_lesson_id">
            <input type="hidden" id="edit_lesson_chapter_id" name="chapter_id">
            
            <div class="modal-body">
                <div class="form-group">
                    <label for="edit_lesson_title" class="form-label required">Lesson Title</label>
                    <input type="text" id="edit_lesson_title" name="title" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label for="edit_lesson_description" class="form-label">Description</label>
                    <textarea id="edit_lesson_description" name="description" class="form-control" rows="3"></textarea>
                </div>
                
                <div class="form-group">
                    <label for="edit_lesson_content_structure" class="form-label required">Content Structure</label>
                    <select id="edit_lesson_content_structure" name="content_structure" class="form-control" required>
                        <option value="">Select content structure...</option>
                        <option value="course">Course</option>
                        <option value="exercise">Exercise</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="edit_lesson_video_url" class="form-label">Video URL</label>
                    <input type="url" id="edit_lesson_video_url" name="video_url" class="form-control" placeholder="https://www.youtube.com/watch?v=...">
                    <small class="form-hint">YouTube URL for videos (optional)</small>
                </div>
                
                <div class="form-group">
                    <label for="edit_lesson_pdf_file" class="form-label">PDF File</label>
                    <input type="file" id="edit_lesson_pdf_file" name="pdf_file" class="form-control" accept=".pdf">
                    <small class="form-hint">Upload PDF file (optional, max 50MB). Leave empty to keep existing file.</small>
                    <input type="hidden" id="edit_lesson_pdf_url" name="pdf_url" value="">
                    <div id="edit_lesson_pdf_current" style="margin-top: 0.5rem; font-size: 0.85rem; color: #666;"></div>
                </div>
                
                <div class="row">
                    <div class="col-6">
                        <div class="form-group">
                            <label for="edit_lesson_duration" class="form-label">Duration (minutes)</label>
                            <input type="number" id="edit_lesson_duration" name="duration_minutes" class="form-control" min="0">
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="form-group">
                            <label for="edit_lesson_order_index" class="form-label">Order Index</label>
                            <input type="number" id="edit_lesson_order_index" name="order_index" class="form-control" min="0">
                        </div>
                    </div>
                </div>
                
                <div class="form-check mb-3">
                    <input type="checkbox" id="edit_lesson_is_preview" name="is_preview" class="form-check-input">
                    <label for="edit_lesson_is_preview" class="form-check-label">Free Preview Lesson</label>
                </div>
                
                <div class="form-check">
                    <input type="checkbox" id="edit_lesson_is_active" name="is_active" class="form-check-input">
                    <label for="edit_lesson_is_active" class="form-check-label">Active</label>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" onclick="closeModal('editLessonModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Lesson</button>
            </div>
        </form>
    </div>
</div>

<!-- Import/Export Modal -->
<div class="modal" id="importExportModal">
    <div class="modal-dialog modal-dialog-lg">
        <div class="modal-header">
            <h3 class="modal-title">Import / Export Data</h3>
            <button class="modal-close" onclick="closeModal('importExportModal')">×</button>
        </div>
        <div class="modal-body">
            <div class="row">
                <div class="col-6">
                    <div class="card">
                        <div class="card-body text-center">
                            <div style="font-size: 3rem; margin-bottom: 1rem;"><?php echo icon('arrow-down-tray', '2xl'); ?></div>
                            <h4 class="mb-3">Export Data</h4>
                            <p class="text-muted mb-4">Download all subjects, chapters, and lessons as JSON</p>
                            <a href="subjects-lessons.php?export=1" class="btn btn-primary">
                                <?php echo icon('arrow-down-tray', 'sm'); ?> Download JSON
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="card">
                        <div class="card-body text-center">
                            <div style="font-size: 3rem; margin-bottom: 1rem;"><?php echo icon('arrow-up-tray', '2xl'); ?></div>
                            <h4 class="mb-3">Import Data</h4>
                            <p class="text-muted mb-4">Upload a JSON file to import subjects and content</p>
                            <form method="POST" enctype="multipart/form-data" onsubmit="return handleFormSubmit(event, this)">
                                <input type="hidden" name="action" value="import_data">
                                <input type="file" name="import_file" accept=".json" class="form-control mb-3" required>
                                <button type="submit" class="btn btn-success">
                                    <?php echo icon('arrow-up-tray', 'sm'); ?> Upload & Import
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeModal('importExportModal')">Close</button>
        </div>
    </div>
</div>

<!-- Bulk Delete Confirmation Modal -->
<div class="modal" id="bulkDeleteModal">
    <div class="modal-dialog">
        <div class="modal-header">
            <h3 class="modal-title">Confirm Bulk Delete</h3>
            <button class="modal-close" onclick="closeModal('bulkDeleteModal')">×</button>
        </div>
        <div class="modal-body">
            <div class="alert alert-danger">
                <?php echo icon('exclamation-triangle', 'lg'); ?>
                <strong>Warning!</strong> You are about to delete <span id="bulkDeleteCount">0</span> items. This action cannot be undone.
            </div>
            <p>Are you sure you want to proceed?</p>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" onclick="closeModal('bulkDeleteModal')">Cancel</button>
            <button type="button" class="btn btn-danger" onclick="confirmBulkDelete()">
                <?php echo icon('trash', 'sm'); ?> Delete Items
            </button>
        </div>
    </div>
</div>

<style>
/* Subject Card Styles */
.subject-wrapper {
    margin-bottom: 2rem;
}

.subject-card {
    background: white;
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}

.subject-card:hover {
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.subject-card-header {
    padding: 1.5rem;
    color: white;
    display: flex;
    align-items: center;
    gap: 1rem;
    cursor: pointer;
    transition: all 0.3s ease;
}

.subject-card-header:hover {
    opacity: 0.95;
}

.subject-info {
    flex: 1;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.subject-header-content {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.subject-icon {
    font-size: 2.5rem;
    line-height: 1;
}

.subject-title {
    font-size: 1.5rem;
    font-weight: 600;
    margin: 0 0 0.25rem 0;
    color: white;
}

.subject-level {
    margin: 0;
    font-size: 0.9rem;
    opacity: 0.9;
    color: white;
}

.subject-stats {
    display: flex;
    gap: 1.5rem;
}

.stat-item {
    text-align: center;
}

.stat-value {
    display: block;
    font-size: 1.75rem;
    font-weight: bold;
    color: white;
    line-height: 1;
}

.stat-label {
    display: block;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    opacity: 0.9;
    color: white;
}

.subject-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.icon-btn {
    background: rgba(255,255,255,0.2);
    color: white;
    border: none;
    border-radius: 50%;
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
}

.icon-btn:hover {
    background: rgba(255,255,255,0.3);
    transform: scale(1.05);
}

.expand-icon {
    transition: transform 0.3s ease;
}

.expand-icon.expanded {
    transform: rotate(180deg);
}

.subject-card-description {
    padding: 1rem 1.5rem;
    background: #f8f9fa;
    border-top: 1px solid rgba(0,0,0,0.05);
    color: #555;
}

/* Expanded Content Styles */
.subject-expanded-content {
    background: #f8f9fa;
    border: 1px solid #e0e0e0;
    border-top: none;
    border-radius: 0 0 8px 8px;
    padding: 1.5rem;
    margin-top: -8px;
}

.expanded-content-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 2px solid #e0e0e0;
}

.expanded-content-header h4 {
    margin: 0;
    color: #333;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

/* Chapters List */
.chapters-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.chapter-accordion {
    background: white;
    border-radius: 6px;
    overflow: hidden;
    box-shadow: 0 1px 3px rgba(0,0,0,0.08);
}

.chapter-header {
    background: linear-gradient(135deg, #1976D2, #1565C0);
    color: white;
    padding: 1rem 1.5rem;
    display: flex;
    align-items: center;
    gap: 1rem;
    cursor: pointer;
    transition: all 0.2s ease;
}

.chapter-header:hover {
    background: linear-gradient(135deg, #1565C0, #0D47A1);
}

.chapter-number-badge {
    width: 36px;
    height: 36px;
    background: white;
    color: #1976D2;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 1rem;
    flex-shrink: 0;
}

.chapter-info {
    flex: 1;
}

.chapter-title {
    margin: 0 0 0.25rem 0;
    font-size: 1.1rem;
    font-weight: 500;
    color: white;
}

.chapter-meta {
    margin: 0;
    font-size: 0.85rem;
    opacity: 0.9;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: white;
}

.chapter-desc-short {
    color: rgba(255,255,255,0.85);
}

.chapter-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.toggle-icon {
    transition: transform 0.3s ease;
}

.toggle-icon.rotated {
    transform: rotate(90deg);
}

.chapter-content {
    background: white;
    border-top: 1px solid #e0e0e0;
}

/* Lessons List */
.lessons-list {
    padding: 0;
}

.lesson-item {
    padding: 1rem 1.5rem;
    border-bottom: 1px solid #e0e0e0;
    display: flex;
    align-items: center;
    gap: 1rem;
    transition: background 0.2s ease;
}

.lesson-item:last-child {
    border-bottom: none;
}

.lesson-item:hover {
    background: #f8f9fa;
}

.lesson-drag-handle {
    color: #999;
    cursor: move;
}

.lesson-order-badge {
    width: 32px;
    height: 32px;
    background: #1976D2;
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 500;
    font-size: 0.9rem;
    flex-shrink: 0;
}

.lesson-info-content {
    flex: 1;
    min-width: 0;
}

.lesson-title {
    margin: 0 0 0.25rem 0;
    font-size: 1rem;
    font-weight: 500;
    color: #333;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.lesson-desc {
    margin: 0;
    font-size: 0.85rem;
    color: #666;
}

.lesson-badges {
    display: flex;
    gap: 0.5rem;
    flex-shrink: 0;
}

.lesson-actions {
    display: flex;
    gap: 0.5rem;
    flex-shrink: 0;
}

.lesson-actions .icon-btn {
    background: #f0f0f0;
    color: #666;
}

.lesson-actions .icon-btn:hover {
    background: #e0e0e0;
    color: #333;
}

/* Reorder Section */
.reorder-section {
    padding: 1rem 1.5rem;
    background: #f8f9fa;
    border-top: 1px solid #e0e0e0;
    display: flex;
    justify-content: center;
    gap: 0.5rem;
}

.reorder-actions {
    display: flex;
    gap: 0.5rem;
}

/* Empty States */
.empty-state {
    padding: 3rem;
    text-align: center;
    color: #999;
}

.empty-state-icon {
    font-size: 3rem;
    opacity: 0.3;
    margin-bottom: 1rem;
}

.empty-state h4 {
    color: #666;
    margin-bottom: 0.5rem;
}

.empty-state p {
    color: #999;
    margin-bottom: 1.5rem;
}

.empty-state-small {
    padding: 2rem;
    text-align: center;
    color: #999;
}

.empty-state-small p {
    margin-bottom: 1rem;
}

/* Content Type Selection */
.content-type-option {
    border: 2px solid #e0e0e0;
    border-radius: 8px;
    padding: 1rem;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s ease;
    background: white;
}

.content-type-option:hover {
    border-color: #1976D2;
    background: #E3F2FD;
}

.content-type-option.selected {
    border-color: #1976D2;
    background: #1976D2;
    color: white;
}

/* Bulk Selection */
.bulk-checkbox {
    padding: 0.5rem;
}

.bulk-select-item {
    width: 20px;
    height: 20px;
    cursor: pointer;
}

/* Reorder Mode */
.reorder-mode .lesson-drag-handle {
    display: flex !important;
}

.reorder-mode .lesson-item {
    cursor: move;
}

.reorder-mode .lesson-order-badge {
    background: #00BCD4;
}

/* Badge Variants */
.badge {
    padding: 0.25rem 0.75rem;
    border-radius: 12px;
    font-size: 0.75rem;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.badge-success {
    background: #4CAF50;
    color: white;
}

.badge-danger {
    background: #F44336;
    color: white;
}

.badge-warning {
    background: #FF9800;
    color: white;
}

.badge-info {
    background: #2196F3;
    color: white;
}

.badge-purple {
    background: #9C27B0;
    color: white;
}

.badge-gray {
    background: #E0E0E0;
    color: #666;
}

/* Animations */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.fade-in {
    animation: fadeIn 0.3s ease;
}

@keyframes slideDown {
    from {
        opacity: 0;
        max-height: 0;
    }
    to {
        opacity: 1;
        max-height: 2000px;
    }
}

.slide-down {
    animation: slideDown 0.4s ease;
}
</style>

<script>
// ==================== MODAL FUNCTIONS ====================

function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        setTimeout(() => modal.classList.add('active'), 10);
    }
}

function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.classList.remove('active');
        setTimeout(() => {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }, 300);
    }
}

// Close modal on outside click
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal')) {
        closeModal(e.target.id);
    }
});

// Close modal on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modals = document.querySelectorAll('.modal.active');
        modals.forEach(modal => closeModal(modal.id));
    }
});

// ==================== SUBJECT FUNCTIONS ====================

function toggleSubject(subjectId) {
    const content = document.getElementById('subject-content-' + subjectId);
    const icon = document.getElementById('expand-icon-' + subjectId);
    
    if (content.style.display === 'none' || content.style.display === '') {
        content.style.display = 'block';
        content.classList.add('slide-down');
        icon.classList.add('expanded');
    } else {
        content.style.display = 'none';
        icon.classList.remove('expanded');
    }
}

function openEditSubjectModal(subject) {
    const idInput = document.getElementById('edit_subject_id');
    const nameInput = document.getElementById('edit_subject_name');
    const levelIdInput = document.getElementById('edit_subject_level_id');
    const descriptionInput = document.getElementById('edit_subject_description');
    const iconInput = document.getElementById('edit_subject_icon');
    const colorCodeInput = document.getElementById('edit_subject_color_code');
    const isActiveInput = document.getElementById('edit_subject_is_active');
    
    if (!idInput || !nameInput || !levelIdInput) {
        console.error('Required modal elements not found');
        return;
    }
    
    idInput.value = subject.id;
    nameInput.value = subject.name;
    levelIdInput.value = subject.level_id;
    if (descriptionInput) descriptionInput.value = subject.description || '';
    if (iconInput) iconInput.value = subject.icon || '';
    if (colorCodeInput) colorCodeInput.value = subject.color_code || '#3498db';
    if (isActiveInput) isActiveInput.checked = subject.is_active == 1;
    
    openModal('editSubjectModal');
}

// ==================== CHAPTER FUNCTIONS ====================

function toggleChapter(chapterId) {
    const content = document.getElementById('chapter-content-' + chapterId);
    const icon = document.getElementById('chapter-toggle-' + chapterId);
    
    if (content.style.display === 'none' || content.style.display === '') {
        content.style.display = 'block';
        icon.classList.add('rotated');
    } else {
        content.style.display = 'none';
        icon.classList.remove('rotated');
    }
}

function openCreateChapterModal(subjectId, subjectName, chapterCount, retryCount = 0) {
    try {
        // Provide fallbacks if arguments are missing
        if (!subjectId && typeof currentSubjectId !== 'undefined' && currentSubjectId) {
            subjectId = currentSubjectId;
        }
        if (!subjectName && typeof selectedSubject !== 'undefined' && selectedSubject && selectedSubject.name) {
            subjectName = selectedSubject.name;
        }
        if (typeof chapterCount === 'undefined') {
            try {
                const allChapters = (typeof chaptersData !== 'undefined') ? (Array.isArray(chaptersData) ? chaptersData : Object.values(chaptersData)) : [];
                chapterCount = allChapters.filter(ch => ch.subject_id == subjectId).length;
            } catch (e) { chapterCount = 0; }
        }
        const modal = document.getElementById('createChapterModal');
        if (!modal) {
            console.error('Create chapter modal not found in DOM');
            return;
        }
        
        const subjectIdInput = modal.querySelector('#create_chapter_subject_id') || document.getElementById('create_chapter_subject_id');
        let subjectNameElement = modal.querySelector('#create_chapter_subject_name');
        const orderIndexInput = modal.querySelector('#create_chapter_order_index') || document.getElementById('create_chapter_order_index');
        const nameInput = document.getElementById('create_chapter_name');
        const descriptionInput = document.getElementById('create_chapter_description');
        
        // If element not found, try to recreate it
        if (!subjectNameElement) {
            
            let alertDiv = modal.querySelector('.alert.alert-info');
            
            // If alert div itself is missing, recreate the entire structure
            if (!alertDiv) {
                
                const modalBody = modal.querySelector('.modal-body');
                if (modalBody) {
                    alertDiv = document.createElement('div');
                    alertDiv.className = 'alert alert-info mb-4';
                    
                    const flexDiv = document.createElement('div');
                    flexDiv.style.cssText = 'display: flex; align-items: center; gap: 0.5rem;';
                    
                    const iconSpan = document.createElement('span');
                    
                    const contentDiv = document.createElement('div');
                    contentDiv.appendChild(document.createTextNode('Adding chapter to: '));
                    
                    const strong = document.createElement('strong');
                    const span = document.createElement('span');
                    span.id = 'create_chapter_subject_name';
                    strong.appendChild(span);
                    contentDiv.appendChild(strong);
                    
                    flexDiv.appendChild(iconSpan);
                    flexDiv.appendChild(contentDiv);
                    alertDiv.appendChild(flexDiv);
                    
                    modalBody.insertBefore(alertDiv, modalBody.firstChild);
                    subjectNameElement = span;
                    // Chapter alert structure recreated successfully
                }
            } else {
                // Alert exists but element missing
                const divContainer = alertDiv.querySelector('div');
                if (divContainer) {
                    let container = divContainer.querySelector('strong span');
                    if (!container) {
                        const strong = document.createElement('strong');
                        const span = document.createElement('span');
                        span.id = 'create_chapter_subject_name';
                        strong.appendChild(span);
                        
                        divContainer.innerHTML = '';
                        divContainer.appendChild(document.createTextNode('Adding chapter to: '));
                        divContainer.appendChild(strong);
                        
                        subjectNameElement = span;
                        // Chapter element recreated in existing alert
                    }
                }
            }
        }
        
        if (!subjectIdInput || !subjectNameElement || !orderIndexInput) {
            console.error('Required chapter modal elements not found:', {
                subjectIdInput: !!subjectIdInput,
                subjectNameElement: !!subjectNameElement,
                orderIndexInput: !!orderIndexInput,
                retryAttempt: retryCount + 1
            });
            
            if (retryCount < 3) {
                console.warn(`⏳ Retry ${retryCount + 1}/3 - Attempting again in ${100 * (retryCount + 1)}ms`);
                setTimeout(function() {
                    openCreateChapterModal(subjectId, subjectName, chapterCount, retryCount + 1);
                }, 100 * (retryCount + 1));
            } else {
                console.error('❌ All retries exhausted. Chapter modal cannot be opened.');
                alert('Error: Modal could not be opened.\n\nPlease check the browser console (F12) for detailed debug information, then refresh the page and try again.');
            }
            return;
        }
        
        // Chapter modal elements found successfully
        
        subjectIdInput.value = subjectId;
        if (subjectNameElement) {
            subjectNameElement.textContent = subjectName;
        }
        orderIndexInput.value = chapterCount + 1;
        
        // Reset form
        if (nameInput) nameInput.value = '';
        if (descriptionInput) descriptionInput.value = '';
        
        openModal('createChapterModal');
    } finally {
        // No global flag needed for chapters since they don't have spam protection yet
    }
}

function openEditChapterModal(chapter) {
    const idInput = document.getElementById('edit_chapter_id');
    const nameInput = document.getElementById('edit_chapter_name');
    const descriptionInput = document.getElementById('edit_chapter_description');
    const orderIndexInput = document.getElementById('edit_chapter_order_index');
    const isActiveInput = document.getElementById('edit_chapter_is_active');
    
    if (!idInput || !nameInput) {
        console.error('Required modal elements not found');
        return;
    }
    
    idInput.value = chapter.id;
    nameInput.value = chapter.name;
    if (descriptionInput) descriptionInput.value = chapter.description || '';
    if (orderIndexInput) orderIndexInput.value = chapter.order_index;
    if (isActiveInput) isActiveInput.checked = chapter.is_active == 1;
    
    openModal('editChapterModal');
}

function deleteChapter(chapterId) {
    if (confirm('Are you sure you want to delete this chapter? This action cannot be undone.')) {
        const formData = new FormData();
        formData.append('action', 'delete_chapter');
        formData.append('chapter_id', chapterId);
        submitFormAjax(formData);
    }
}

// ==================== LESSON FUNCTIONS ====================

// Prevent multiple simultaneous modal openings
let modalOpeningInProgress = false;

function openCreateLessonModal(chapterId, chapterName, lessonCount, retryCount = 0) {
    try {
        // Provide fallbacks if arguments are missing (e.g., button without params)
        if (!chapterId && typeof currentChapterId !== 'undefined' && currentChapterId) {
            chapterId = currentChapterId;
        }
        if (!chapterName && typeof selectedChapter !== 'undefined' && selectedChapter && selectedChapter.name) {
            chapterName = selectedChapter.name;
        }
        if (typeof lessonCount === 'undefined') {
            try {
                const allLessons = (typeof lessonsData !== 'undefined') ? (Array.isArray(lessonsData) ? lessonsData : Object.values(lessonsData)) : [];
                lessonCount = allLessons.filter(ls => ls.chapter_id == chapterId).length;
            } catch (e) { lessonCount = 0; }
        }
        // Prevent spam clicking
        if (modalOpeningInProgress && retryCount === 0) {
            console.log('Modal opening already in progress, ignoring duplicate request');
            return;
        }
        modalOpeningInProgress = true;
        
        // Make sure modal is ready by checking if it exists in DOM
        const modal = document.getElementById('createLessonModal');
        if (!modal) {
            console.error('Create lesson modal not found in DOM');
            return;
        }
        
        // Use querySelector with modal scope for more reliable element finding
        const chapterIdInput = modal.querySelector('#create_lesson_chapter_id') || document.getElementById('create_lesson_chapter_id');
        let chapterNameElement = modal.querySelector('#create_lesson_chapter_name');
        const orderIndexInput = modal.querySelector('#create_lesson_order_index') || document.getElementById('create_lesson_order_index');
        
        // If element not found, try to recreate it
        if (!chapterNameElement) {
            
            let alertDiv = modal.querySelector('.alert.alert-info');
            
            // If alert div itself is missing, recreate the entire structure
            if (!alertDiv) {
                
                const modalBody = modal.querySelector('.modal-body');
                if (modalBody) {
                    // Create the complete alert structure
                    alertDiv = document.createElement('div');
                    alertDiv.className = 'alert alert-info mb-4';
                    
                    const flexDiv = document.createElement('div');
                    flexDiv.style.cssText = 'display: flex; align-items: center; gap: 0.5rem;';
                    
                    // Icon span (empty for now, could add icon later)
                    const iconSpan = document.createElement('span');
                    
                    // Content div
                    const contentDiv = document.createElement('div');
                    contentDiv.appendChild(document.createTextNode('Adding to chapter: '));
                    
                    const strong = document.createElement('strong');
                    const span = document.createElement('span');
                    span.id = 'create_lesson_chapter_name';
                    strong.appendChild(span);
                    contentDiv.appendChild(strong);
                    
                    flexDiv.appendChild(iconSpan);
                    flexDiv.appendChild(contentDiv);
                    alertDiv.appendChild(flexDiv);
                    
                    // Insert at the beginning of modal body
                    modalBody.insertBefore(alertDiv, modalBody.firstChild);
                    
                    chapterNameElement = span;
                    // Alert structure recreated successfully
                }
            } else {
                // Alert div exists, but element is missing
                const divContainer = alertDiv.querySelector('div');
                if (divContainer) {
                    let container = divContainer.querySelector('strong span');
                    if (!container) {
                        // Recreate just the element
                        const strong = document.createElement('strong');
                        const span = document.createElement('span');
                        span.id = 'create_lesson_chapter_name';
                        strong.appendChild(span);
                        
                        // Clear and rebuild
                        divContainer.innerHTML = '';
                        divContainer.appendChild(document.createTextNode('Adding to chapter: '));
                        divContainer.appendChild(strong);
                        
                        chapterNameElement = span;
                        // Element recreated in existing alert
                    }
                }
            }
        }
        
        if (!chapterIdInput || !chapterNameElement || !orderIndexInput) {
            // FULL COMPREHENSIVE DEBUG
            const alertDiv = modal.querySelector('.alert.alert-info');
            const divContainer = alertDiv ? alertDiv.querySelector('div') : null;
            const strongTag = divContainer ? divContainer.querySelector('strong') : null;
            const spanTag = strongTag ? strongTag.querySelector('span') : null;
            
            const debugInfo = {
                retryAttempt: retryCount + 1,
                maxRetries: 3,
                // Elements found status
                chapterIdInput: !!chapterIdInput,
                chapterNameElement: !!chapterNameElement,
                orderIndexInput: !!orderIndexInput,
                // Modal status
                modalFound: !!modal,
                modalId: modal ? modal.id : 'no modal',
                modalDisplay: modal ? modal.style.display : 'n/a',
                modalInDOM: modal ? !!modal.parentNode : false,
                // DOM structure traversal
                alertDivFound: !!alertDiv,
                alertDivHTML: alertDiv ? alertDiv.innerHTML.substring(0, 200) : 'no alert',
                divContainerFound: !!divContainer,
                divContainerHTML: divContainer ? divContainer.innerHTML.substring(0, 150) : 'no div',
                strongTagFound: !!strongTag,
                strongTagHTML: strongTag ? strongTag.innerHTML.substring(0, 100) : 'no strong',
                spanTagFound: !!spanTag,
                spanId: spanTag ? spanTag.id : 'no span found',
                spanText: spanTag ? spanTag.textContent : 'n/a',
                // All relevant elements
                allElementsWithId: Array.from(modal.querySelectorAll('[id]')).map(el => ({
                    tag: el.tagName,
                    id: el.id,
                    text: el.textContent.substring(0, 30)
                })),
                allSpansInModal: Array.from(modal.querySelectorAll('span')).map(s => ({
                    id: s.id || 'no-id',
                    classes: s.className,
                    text: s.textContent.substring(0, 30)
                })),
                // Alert structure
                alertChildren: alertDiv ? Array.from(alertDiv.children).map(child => ({
                    tag: child.tagName,
                    classes: child.className,
                    id: child.id || 'no-id'
                })) : [],
                // Function parameters
                functionParams: {
                    chapterId: chapterId,
                    chapterName: chapterName,
                    lessonCount: lessonCount
                }
            };
            
            console.group('🔴 Modal Element Not Found - Full Debug');
            console.error('Summary:', {
                chapterIdInput: debugInfo.chapterIdInput,
                chapterNameElement: debugInfo.chapterNameElement,
                orderIndexInput: debugInfo.orderIndexInput
            });
            console.log('Full Debug Info:', debugInfo);
            console.log('Alert Div HTML:', debugInfo.alertDivHTML);
            console.log('Div Container HTML:', debugInfo.divContainerHTML);
            console.log('All Elements with IDs:', debugInfo.allElementsWithId);
            console.log('All Spans:', debugInfo.allSpansInModal);
            console.groupEnd();
            
            // Retry up to 3 times with increasing delay (DOM might not be ready)
            if (retryCount < 3) {
                console.warn(`⏳ Retry ${retryCount + 1}/3 - Attempting again in ${100 * (retryCount + 1)}ms`);
                setTimeout(function() {
                    openCreateLessonModal(chapterId, chapterName, lessonCount, retryCount + 1);
                }, 100 * (retryCount + 1));
            } else {
                console.error('❌ All retries exhausted. Modal cannot be opened.');
                console.log('💡 Copy the debug info above and share with developer');
                alert('Error: Modal could not be opened.\n\nPlease check the browser console (F12) for detailed debug information, then refresh the page and try again.');
            }
            return;
        }
        
        // Success! All elements found
        // Modal elements found successfully
        
        chapterIdInput.value = chapterId;
        if (chapterNameElement) {
            chapterNameElement.textContent = chapterName;
        } else {
            console.warn('Could not set chapter name, element still not found after recreation attempt');
        }
        orderIndexInput.value = lessonCount + 1;
        
        // Reset form
        const titleInput = document.getElementById('create_lesson_title');
        const descriptionInput = document.getElementById('create_lesson_description');
        const videoUrlInput = document.getElementById('create_lesson_video_url');
        const pdfUrlInput = document.getElementById('create_lesson_pdf_url');
        const durationInput = document.getElementById('create_lesson_duration');
        const isPreviewInput = document.getElementById('create_lesson_is_preview');
        
        if (titleInput) titleInput.value = '';
        if (descriptionInput) descriptionInput.value = '';
        if (videoUrlInput) videoUrlInput.value = '';
        if (pdfUrlInput) pdfUrlInput.value = '';
        if (durationInput) durationInput.value = 0;
        if (isPreviewInput) isPreviewInput.checked = false;
        
        openModal('createLessonModal');
        
    } finally {
        // Always reset flag after delay, regardless of success/failure
        setTimeout(function() {
            modalOpeningInProgress = false;
        }, 500);
    }
}

function editLesson(lesson) {
    const idInput = document.getElementById('edit_lesson_id');
    const chapterIdInput = document.getElementById('edit_lesson_chapter_id');
    const titleInput = document.getElementById('edit_lesson_title');
    const descriptionInput = document.getElementById('edit_lesson_description');
    const videoUrlInput = document.getElementById('edit_lesson_video_url');
    const pdfUrlInput = document.getElementById('edit_lesson_pdf_url');
    const durationInput = document.getElementById('edit_lesson_duration');
    const orderIndexInput = document.getElementById('edit_lesson_order_index');
    const isPreviewInput = document.getElementById('edit_lesson_is_preview');
    const isActiveInput = document.getElementById('edit_lesson_is_active');
    
    if (!idInput || !chapterIdInput || !titleInput) {
        console.error('Required modal elements not found');
        return;
    }
    
    idInput.value = lesson.id;
    chapterIdInput.value = lesson.chapter_id;
    titleInput.value = lesson.title;
    if (descriptionInput) descriptionInput.value = lesson.description || '';
    // Use video_url and pdf_url if available, otherwise fallback to content_url for backward compatibility
    if (videoUrlInput) videoUrlInput.value = lesson.video_url || (lesson.content_type === 'video' ? lesson.content_url : '') || '';
    
    // Handle PDF - show current file if it's a local file
    const currentPdfUrl = lesson.pdf_url || (lesson.content_type === 'pdf' ? lesson.content_url : '') || '';
    if (pdfUrlInput) {
        pdfUrlInput.value = currentPdfUrl;
    }
    
    // Show current PDF file info
    const pdfCurrentDiv = document.getElementById('edit_lesson_pdf_current');
    if (pdfCurrentDiv && currentPdfUrl) {
        if (currentPdfUrl.startsWith('uploads/lessons/pdfs/')) {
            const fileName = currentPdfUrl.split('/').pop();
            pdfCurrentDiv.innerHTML = '<i class="fas fa-file-pdf"></i> Current: ' + fileName;
        } else if (currentPdfUrl.startsWith('http')) {
            pdfCurrentDiv.innerHTML = '<i class="fas fa-link"></i> Current: External URL';
        } else {
            pdfCurrentDiv.innerHTML = '';
        }
    } else if (pdfCurrentDiv) {
        pdfCurrentDiv.innerHTML = '';
    }
    
    if (durationInput) durationInput.value = lesson.duration_minutes;
    if (orderIndexInput) orderIndexInput.value = lesson.order_index;
    if (isPreviewInput) isPreviewInput.checked = lesson.is_preview == 1;
    if (isActiveInput) isActiveInput.checked = lesson.is_active == 1;
    
    openModal('editLessonModal');
}

// ==================== LESSON REORDERING ====================

let reorderModes = {};
let originalOrders = {};

function toggleReorderMode(chapterId) {
    const isReorderMode = reorderModes[chapterId] || false;
    reorderModes[chapterId] = !isReorderMode;
    
    const lessonsList = document.getElementById('lessons-list-' + chapterId);
    const reorderBtn = document.getElementById('reorder-btn-' + chapterId);
    const reorderActions = document.getElementById('reorder-actions-' + chapterId);
    
    if (reorderModes[chapterId]) {
        lessonsList.classList.add('reorder-mode');
        reorderBtn.style.display = 'none';
        reorderActions.style.display = 'flex';
        
        // Store original order
        originalOrders[chapterId] = Array.from(document.querySelectorAll('#lessons-list-' + chapterId + ' .lesson-item')).map(item => item.dataset.lessonId);
        
        // Enable drag and drop
        enableDragDrop(chapterId);
    } else {
        cancelReorder(chapterId);
    }
}

function enableDragDrop(chapterId) {
    const items = document.querySelectorAll('#lessons-list-' + chapterId + ' .lesson-item');
    items.forEach(item => {
        item.draggable = true;
        item.addEventListener('dragstart', handleDragStart);
        item.addEventListener('dragover', handleDragOver);
        item.addEventListener('drop', handleDrop);
        item.addEventListener('dragend', handleDragEnd);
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
    
    if (draggedElement !== this && draggedElement.dataset.chapterId === this.dataset.chapterId) {
        const allItems = Array.from(this.parentNode.children);
        const draggedIndex = allItems.indexOf(draggedElement);
        const targetIndex = allItems.indexOf(this);
        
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

function saveReorder(chapterId) {
    const items = document.querySelectorAll('#lessons-list-' + chapterId + ' .lesson-item');
    const lessonOrders = {};
    
    items.forEach((item, index) => {
        lessonOrders[item.dataset.lessonId] = index + 1;
    });
    
    // Send to server
    const formData = new FormData();
    formData.append('action', 'reorder_lessons');
    formData.append('lesson_orders', JSON.stringify(lessonOrders));
    submitFormAjax(formData);
}

function cancelReorder(chapterId) {
    reorderModes[chapterId] = false;
    const lessonsList = document.getElementById('lessons-list-' + chapterId);
    const reorderBtn = document.getElementById('reorder-btn-' + chapterId);
    const reorderActions = document.getElementById('reorder-actions-' + chapterId);
    
    lessonsList.classList.remove('reorder-mode');
    reorderBtn.style.display = 'inline-flex';
    reorderActions.style.display = 'none';
    
    // Restore original order
    if (originalOrders[chapterId]) {
        const itemMap = new Map();
        const items = document.querySelectorAll('#lessons-list-' + chapterId + ' .lesson-item');
        items.forEach(item => {
            itemMap.set(item.dataset.lessonId, item);
        });
        
        lessonsList.innerHTML = '';
        originalOrders[chapterId].forEach(id => {
            if (itemMap.has(id)) {
                lessonsList.appendChild(itemMap.get(id));
            }
        });
    }
    
    // Disable drag and drop
    const items = document.querySelectorAll('#lessons-list-' + chapterId + ' .lesson-item');
    items.forEach(item => {
        item.draggable = false;
        item.removeEventListener('dragstart', handleDragStart);
        item.removeEventListener('dragover', handleDragOver);
        item.removeEventListener('drop', handleDrop);
        item.removeEventListener('dragend', handleDragEnd);
    });
}

// ==================== SEARCH & FILTER ====================

function applyFilters() {
    const searchText = document.getElementById('search').value.toLowerCase();
    const levelFilter = document.getElementById('filter_level').value;
    const contentTypeFilter = document.getElementById('filter_content_type').value;
    const statusFilter = document.getElementById('filter_status').value;
    const previewFilter = document.getElementById('filter_preview').value;
    
    const subjectWrappers = document.querySelectorAll('.subject-wrapper');
    
    subjectWrappers.forEach(wrapper => {
        let showSubject = true;
        
        // Level filter
        if (levelFilter && wrapper.dataset.levelId !== levelFilter) {
            showSubject = false;
        }
        
        // Status filter
        if (statusFilter && wrapper.dataset.status !== statusFilter) {
            showSubject = false;
        }
        
        // Search filter
        if (searchText) {
            const subjectText = wrapper.textContent.toLowerCase();
            if (!subjectText.includes(searchText)) {
                showSubject = false;
            }
        }
        
        // Content type and preview filters apply to lessons
        if (contentTypeFilter || previewFilter) {
            const lessons = wrapper.querySelectorAll('.lesson-item');
            let hasMatchingLesson = false;
            
            lessons.forEach(lesson => {
                let showLesson = true;
                
                if (contentTypeFilter && lesson.dataset.contentType !== contentTypeFilter) {
                    showLesson = false;
                }
                
                if (previewFilter) {
                    if (previewFilter === 'free' && lesson.dataset.preview !== 'free') {
                        showLesson = false;
                    } else if (previewFilter === 'paid' && lesson.dataset.preview !== 'paid') {
                        showLesson = false;
                    }
                }
                
                if (showLesson) {
                    hasMatchingLesson = true;
                    lesson.style.display = 'flex';
                } else {
                    lesson.style.display = 'none';
                }
            });
            
            if (!hasMatchingLesson && (contentTypeFilter || previewFilter)) {
                showSubject = false;
            }
        }
        
        wrapper.style.display = showSubject ? 'block' : 'none';
    });
}

// ==================== BULK OPERATIONS ====================

let bulkModeActive = false;

function toggleBulkMode() {
    bulkModeActive = !bulkModeActive;
    const toolbar = document.getElementById('bulkActionsToolbar');
    const checkboxes = document.querySelectorAll('.bulk-checkbox');
    
    if (bulkModeActive) {
        toolbar.style.display = 'block';
        checkboxes.forEach(cb => cb.style.display = 'block');
    } else {
        toolbar.style.display = 'none';
        checkboxes.forEach(cb => {
            cb.style.display = 'none';
            cb.querySelector('input').checked = false;
        });
        updateBulkCount();
    }
}

function updateBulkCount() {
    const selectedItems = document.querySelectorAll('.bulk-select-item:checked');
    document.getElementById('selectedCount').textContent = selectedItems.length;
}

function getSelectedItems() {
    const selectedItems = {
        subjects: [],
        chapters: [],
        lessons: []
    };
    
    document.querySelectorAll('.bulk-select-item:checked').forEach(item => {
        const type = item.dataset.type;
        const id = item.dataset.id;
        
        if (type === 'subject') {
            selectedItems.subjects.push(id);
        } else if (type === 'chapter') {
            selectedItems.chapters.push(id);
        } else if (type === 'lesson') {
            selectedItems.lessons.push(id);
        }
    });
    
    return selectedItems;
}

function bulkActivate() {
    const selected = getSelectedItems();
    
    if (selected.subjects.length > 0) {
        submitBulkAction('bulk_activate', 'subjects', selected.subjects);
    }
    if (selected.chapters.length > 0) {
        submitBulkAction('bulk_activate', 'chapters', selected.chapters);
    }
    if (selected.lessons.length > 0) {
        submitBulkAction('bulk_activate', 'lessons', selected.lessons);
    }
}

function bulkDeactivate() {
    const selected = getSelectedItems();
    
    if (selected.subjects.length > 0) {
        submitBulkAction('bulk_deactivate', 'subjects', selected.subjects);
    }
    if (selected.chapters.length > 0) {
        submitBulkAction('bulk_deactivate', 'chapters', selected.chapters);
    }
    if (selected.lessons.length > 0) {
        submitBulkAction('bulk_deactivate', 'lessons', selected.lessons);
    }
}

function bulkDelete() {
    const selectedCount = document.querySelectorAll('.bulk-select-item:checked').length;
    if (selectedCount === 0) {
        alert('Please select items to delete.');
        return;
    }
    
    document.getElementById('bulkDeleteCount').textContent = selectedCount;
    openModal('bulkDeleteModal');
}

function confirmBulkDelete() {
    const selected = getSelectedItems();
    
    if (selected.subjects.length > 0) {
        submitBulkAction('bulk_delete', 'subjects', selected.subjects);
    } else if (selected.chapters.length > 0) {
        submitBulkAction('bulk_delete', 'chapters', selected.chapters);
    } else if (selected.lessons.length > 0) {
        submitBulkAction('bulk_delete', 'lessons', selected.lessons);
    }
    
    closeModal('bulkDeleteModal');
}

function submitBulkAction(action, itemType, itemIds) {
    const formData = new FormData();
    formData.append('action', action);
    formData.append('item_type', itemType);
    formData.append('item_ids', JSON.stringify(itemIds));
    submitFormAjax(formData);
}

// ==================== IMPORT/EXPORT ====================

function openImportExportModal() {
    openModal('importExportModal');
}

// ==================== UTILITY FUNCTIONS ====================

function showLoading(button) {
    if (button) {
        button.disabled = true;
        button.innerHTML = '<span class="spinner"></span> Processing...';
    }
}

// ==================== AJAX FORM HANDLING ====================

function handleFormSubmit(event, form) {
    event.preventDefault();
    
    const formData = new FormData(form);
    const submitButton = event.submitter || form.querySelector('button[type="submit"]');
    
    if (submitButton) {
        submitButton.disabled = true;
        submitButton.innerHTML = '<span class="spinner"></span> Processing...';
    }
    
    submitFormAjax(formData, form, submitButton);
    return false;
}

function submitFormAjax(formData, form = null, submitButton = null) {
    fetch(window.location.href, {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(html => {
        // Parse the response to extract success/error messages
        const parser = new DOMParser();
        const doc = parser.parseFromString(html, 'text/html');
        
        // Check for success or error messages
        const successAlert = doc.querySelector('.alert-success');
        const errorAlert = doc.querySelector('.alert-danger');
        
        if (successAlert || errorAlert) {
            // Show message
            showAlert(successAlert ? successAlert.textContent.trim() : errorAlert.textContent.trim(), successAlert ? 'success' : 'danger');
            
            // Close modal if form was submitted from modal
            if (form) {
                const modal = form.closest('.modal');
                if (modal) {
                    closeModal(modal.id);
                }
            }
            
            // Reload the page data without full refresh
            reloadPageData();
            
            // Refresh JavaScript data variables
            refreshDataVariables();
        } else {
            // If no alert found, just reload to be safe
            location.reload();
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('An error occurred. Please try again.', 'danger');
    })
    .finally(() => {
        if (submitButton) {
            submitButton.disabled = false;
            submitButton.innerHTML = submitButton.getAttribute('data-original-text') || 'Submit';
        }
    });
}

function showAlert(message, type = 'success') {
    // Remove existing alerts
    document.querySelectorAll('.alert.fade-in').forEach(alert => alert.remove());
    
    // Create new alert
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade-in`;
    alert.innerHTML = `
        ${message}
        <button type="button" class="alert-close" onclick="this.parentElement.remove()">×</button>
    `;
    
    // Try multiple insertion strategies
    let inserted = false;
    
    // Strategy 1: Insert after page header
    const pageHeader = document.querySelector('.d-flex.justify-content-between.align-items-center');
    if (pageHeader && pageHeader.parentNode) {
        try {
            pageHeader.parentNode.insertBefore(alert, pageHeader.nextElementSibling);
            inserted = true;
        } catch (e) {
            console.warn('Failed to insert after page header:', e);
        }
    }
    
    // Strategy 2: Insert at top of container
    if (!inserted) {
        const container = document.querySelector('.container');
        if (container) {
            try {
                container.insertBefore(alert, container.firstChild);
                inserted = true;
            } catch (e) {
                console.warn('Failed to insert in container:', e);
            }
        }
    }
    
    // Strategy 3: Insert at top of body
    if (!inserted) {
        try {
            document.body.insertBefore(alert, document.body.firstChild);
            inserted = true;
        } catch (e) {
            console.warn('Failed to insert in body:', e);
        }
    }
    
    // Strategy 4: Append to body as last resort
    if (!inserted) {
        try {
            document.body.appendChild(alert);
            inserted = true;
        } catch (e) {
            console.error('Failed to insert alert anywhere:', e);
            return; // Give up
        }
    }
    
    // Scroll to alert if successfully inserted
    if (inserted) {
        alert.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        
        // Auto-dismiss after 5 seconds
        setTimeout(() => {
            if (alert.parentNode) {
                alert.remove();
            }
        }, 5000);
    }
}

function reloadPageData() {
    // For the animated selection flow, we don't need to reload the entire page
    // The refreshDataVariables() function will handle updating the specific grids
}

function refreshDataVariables() {
    // Fetch fresh data from the server
    fetch('get_data.php')
    .then(response => response.json())
    .then(data => {
        // Update global data variables
        if (data.lessons) {
            lessonsData = data.lessons;
        }
        if (data.chapters) {
            chaptersData = data.chapters;
        }
        if (data.subjects) {
            subjectsData = data.subjects;
        }
        
        // If we're currently viewing chapters, refresh the chapters display
        if (currentStep === 'chapterSelection') {
            if (typeof currentSubjectId !== 'undefined' && currentSubjectId && typeof loadChaptersForSubject === 'function') {
                loadChaptersForSubject(currentSubjectId, true); // true = isRefresh
            }
        }
        
        // If we're currently viewing lessons, refresh the display
        if (currentStep === 'lessonsDisplay') {
            const lessonsContainer = document.getElementById('lessonsContainer');
            if (lessonsContainer) {
                const currentChapterId = lessonsContainer.getAttribute('data-chapter-id');
                if (currentChapterId) {
                    loadLessonsForChapter(currentChapterId);
                } else {
                    // Try to get chapter ID from the current context
                    const chapterCards = document.querySelectorAll('.chapter-card');
                    chapterCards.forEach(card => {
                        if (card.classList.contains('selected')) {
                            const chapterId = card.getAttribute('data-chapter-id') || card.onclick?.toString().match(/selectChapter\((\d+)/)?.[1];
                            if (chapterId) {
                                loadLessonsForChapter(chapterId);
                            }
                        }
                    });
                }
            }
        }
        
        // Also refresh any visible chapter cards with updated lesson counts
        refreshChapterCards();
        
        // Only refresh lessons display if we're in lessons view and have a valid chapter
        if (typeof currentStep !== 'undefined' && currentStep === 'lessonsDisplay') {
            const lessonsContainer = document.getElementById('lessonsContainer');
            if (lessonsContainer) {
                const currentChapterId = lessonsContainer.getAttribute('data-chapter-id');
                if (currentChapterId && typeof loadLessonsForChapter === 'function') {
                    loadLessonsForChapter(currentChapterId);
                }
            }
        }
        
        // Only refresh subject cards if we're in subject selection step
        if (typeof currentStep !== 'undefined' && currentStep === 'subjectSelection') {
            if (typeof selectedLevel !== 'undefined' && selectedLevel && selectedLevel.id && typeof loadSubjectsForLevel === 'function') {
                loadSubjectsForLevel(selectedLevel.id, true); // true = isRefresh
            }
        }
    })
    .catch(error => {
        console.error('Error refreshing data variables:', error);
        // Don't reload page on error - just log it
    });
}

function refreshChapterCards() {
    // Update lesson counts in chapter cards
    const chapterCards = document.querySelectorAll('.chapter-card');
    chapterCards.forEach(card => {
        const chapterId = card.getAttribute('data-chapter-id') || card.onclick?.toString().match(/selectChapter\((\d+)/)?.[1];
        if (chapterId) {
            const chapterLessons = lessonsData.filter(lesson => lesson.chapter_id == chapterId);
            const lessonCountElement = card.querySelector('.chapter-meta span');
            if (lessonCountElement) {
                lessonCountElement.innerHTML = `<i class="fa-solid fa-play-circle"></i> ${chapterLessons.length} lesson${chapterLessons.length !== 1 ? 's' : ''}`;
            }
        }
    });
    
    // Chapter cards refreshed with updated lesson counts
}

function refreshSubjectCards() {
    // Update lesson and chapter counts in subject cards
    const subjectCards = document.querySelectorAll('.subject-card');
    subjectCards.forEach(card => {
        const subjectId = card.onclick?.toString().match(/selectSubject\((\d+)/)?.[1];
        if (subjectId) {
            // Find the subject in the refreshed data
            const subject = subjectsData.find(s => s.id == subjectId);
            if (subject) {
                // Update chapter count
                const chapterCountElement = card.querySelector('.subject-meta span:first-child');
                if (chapterCountElement) {
                    chapterCountElement.innerHTML = `<i class="fa-solid fa-book"></i> ${subject.chapter_count} Chapters`;
                }
                
                // Update lesson count
                const lessonCountElement = card.querySelector('.subject-meta span:last-child');
                if (lessonCountElement) {
                    lessonCountElement.innerHTML = `<i class="fa-solid fa-graduation-cap"></i> ${subject.lesson_count} Lessons`;
                }
                
                console.log(`Updated subject ${subject.name}: ${subject.chapter_count} chapters, ${subject.lesson_count} lessons`);
            }
        }
    });
    
    console.log('Subject cards refreshed with updated counts');
}

// ==================== AUTO-APPLY FILTERS ON PAGE LOAD ====================

// Apply filters automatically if level is preselected (coming from levels.php)
document.addEventListener('DOMContentLoaded', function() {
    const levelFilter = document.getElementById('filter_level');
    if (levelFilter && levelFilter.value) {
        // Small delay to ensure DOM is fully ready
        setTimeout(function() {
            applyFilters();
        }, 100);
    }
});
</script>

