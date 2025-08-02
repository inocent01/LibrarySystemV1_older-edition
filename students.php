<?php
/**
 * Students Management Page
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';
require_once 'models/Student.php';
require_once 'core/Database.php';
require_once 'core/Security.php';

$currentPage = 'students';
$pageTitle = 'Students Management';

$studentModel = new Student();
$db = Database::getInstance();

// Get classes and courses for dropdowns
$classes = $db->fetchAll("SELECT * FROM classes ORDER BY name");
$courses = $db->fetchAll("SELECT * FROM course ORDER BY name");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        try {
            $studentId = $studentModel->create($_POST);
            $message = 'Student added successfully';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error adding student: ' . $e->getMessage();
            $messageType = 'error';
        }
    } elseif ($action === 'edit') {
        try {
            $studentModel->update($_POST['id'], $_POST);
            $message = 'Student updated successfully';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error updating student: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get students data
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$search = isset($_GET['search']) ? Security::sanitize($_GET['search']) : '';

if ($search) {
    $students = $studentModel->search($search);
    $totalCount = count($students);
} else {
    $students = $studentModel->getAll($page);
    $totalCount = $studentModel->getTotalCount();
}

$totalPages = ceil($totalCount / RECORDS_PER_PAGE);
$studentStats = $studentModel->getStats();

ob_start();
?>

<?php if (isset($message)): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<!-- Student Statistics -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-user-graduate"></i>
            </div>
        </div>
        <div class="stat-value"><?= number_format($studentStats['total_students']) ?></div>
        <div class="stat-label">Total Students</div>
        <div class="stat-change positive">
            <i class="fas fa-users"></i>
            <span>Active</span>
        </div>
    </div>
    
    <div class="stat-card secondary">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-graduation-cap"></i>
            </div>
        </div>
        <div class="stat-value"><?= count($classes) ?></div>
        <div class="stat-label">Classes</div>
        <div class="stat-change positive">
            <i class="fas fa-school"></i>
            <span>Available</span>
        </div>
    </div>
    
    <div class="stat-card accent">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-book-open"></i>
            </div>
        </div>
        <div class="stat-value"><?= count($courses) ?></div>
        <div class="stat-label">Courses</div>
        <div class="stat-change positive">
            <i class="fas fa-certificate"></i>
            <span>Programs</span>
        </div>
    </div>
    
    <div class="stat-card success">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-sync"></i>
            </div>
        </div>
        <div class="stat-value">API</div>
        <div class="stat-label">Sync Ready</div>
        <div class="stat-change positive">
            <i class="fas fa-cloud"></i>
            <span>Online</span>
        </div>
    </div>
</div>

<!-- Page Actions -->
<div class="page-actions">
    <div class="page-actions-left">
        <form method="GET" class="search-form">
            <div class="search-group">
                <input type="text" 
                       name="search" 
                       class="form-input search-input" 
                       placeholder="Search students..." 
                       value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                    Search
                </button>
            </div>
        </form>
    </div>
    
    <div class="page-actions-right">
        <button class="btn btn-success" data-modal="add-student-modal">
            <i class="fas fa-plus"></i>
            Add Student
        </button>
        <button class="btn btn-accent sync-students-btn" onclick="syncStudents()">
            <i class="fas fa-sync"></i>
            Sync from API
        </button>
        <button class="btn btn-outline" onclick="exportData('csv', 'students')">
            <i class="fas fa-download"></i>
            Export CSV
        </button>
    </div>
</div>

<!-- Students Table -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Students Directory</h2>
        <div class="card-subtitle">
            Showing <?= count($students) ?> of <?= $totalCount ?> students
        </div>
    </div>
    <div class="card-body">
        <?php if (!empty($students)): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Admission No.</th>
                            <th>Class</th>
                            <th>Course</th>
                            <th>Contact</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td>
                                    <div class="student-info">
                                        <div class="student-avatar">
                                            <?= strtoupper(substr($student['firstname'], 0, 1) . substr($student['lastname'], 0, 1)) ?>
                                        </div>
                                        <div class="student-details">
                                            <strong><?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?></strong>
                                            <div class="student-meta">
                                                <small class="text-secondary">
                                                    Registered: <?= date('M j, Y', strtotime($student['created_at'])) ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <code class="admission-number"><?= htmlspecialchars($student['admission_number']) ?></code>
                                </td>
                                <td>
                                    <?php if ($student['class_name']): ?>
                                        <span class="badge badge-primary"><?= htmlspecialchars($student['class_name']) ?></span>
                                    <?php else: ?>
                                        <span class="text-tertiary">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($student['course_name']): ?>
                                        <span class="badge badge-secondary"><?= htmlspecialchars($student['course_name']) ?></span>
                                    <?php else: ?>
                                        <span class="text-tertiary">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="contact-info">
                                        <?php if ($student['email']): ?>
                                            <div class="contact-item">
                                                <i class="fas fa-envelope"></i>
                                                <span><?= htmlspecialchars($student['email']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($student['phone']): ?>
                                            <div class="contact-item">
                                                <i class="fas fa-phone"></i>
                                                <span><?= htmlspecialchars($student['phone']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $student['status'] === 'active' ? 'success' : 'gray' ?>">
                                        <?= ucfirst($student['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-outline" 
                                                onclick="viewStudent(<?= $student['id'] ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-primary" 
                                                onclick="editStudent(<?= $student['id'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-secondary" 
                                                onclick="viewBorrowHistory(<?= $student['id'] ?>)">
                                            <i class="fas fa-history"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
                           class="pagination-item <?= $i === $page ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-user-graduate fa-3x"></i>
                </div>
                <h3>No Students Found</h3>
                <p>Add students manually or sync from the SDS API.</p>
                <div class="empty-actions">
                    <button class="btn btn-primary" data-modal="add-student-modal">
                        <i class="fas fa-plus"></i>
                        Add First Student
                    </button>
                    <button class="btn btn-accent sync-students-btn" onclick="syncStudents()">
                        <i class="fas fa-sync"></i>
                        Sync from API
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Students by Class -->
<div class="card" style="margin-top: 2rem;">
    <div class="card-header">
        <h2 class="card-title">Students by Class</h2>
    </div>
    <div class="card-body">
        <div class="class-stats">
            <?php foreach ($studentStats['by_class'] as $classData): ?>
                <div class="class-stat-item">
                    <div class="class-stat-info">
                        <h4><?= htmlspecialchars($classData['class_name']) ?></h4>
                        <p><?= $classData['student_count'] ?> students</p>
                    </div>
                    <div class="class-stat-bar">
                        <div class="progress-bar" data-percentage="<?= $studentStats['total_students'] > 0 ? ($classData['student_count'] / $studentStats['total_students']) * 100 : 0 ?>">
                            <div class="progress-fill"></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Add Student Modal -->
<div id="add-student-modal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Add New Student</h3>
            <button class="modal-close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" data-ajax="true">
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                
                <div class="form-group">
                    <label for="admission_number" class="form-label required">Admission Number</label>
                    <input type="text" id="admission_number" name="admission_number" class="form-input" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="firstname" class="form-label required">First Name</label>
                        <input type="text" id="firstname" name="firstname" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="lastname" class="form-label required">Last Name</label>
                        <input type="text" id="lastname" name="lastname" class="form-input" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-input">
                </div>
                
                <div class="form-group">
                    <label for="phone" class="form-label">Phone</label>
                    <input type="tel" id="phone" name="phone" class="form-input">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="class_id" class="form-label">Class</label>
                        <select id="class_id" name="class_id" class="form-select">
                            <option value="">Select Class</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?= $class['id'] ?>">
                                    <?= htmlspecialchars($class['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="course_id" class="form-label">Course</label>
                        <select id="course_id" name="course_id" class="form-select">
                            <option value="">Select Course</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= $course['id'] ?>">
                                    <?= htmlspecialchars($course['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline btn-cancel">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Add Student
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.student-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.student-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--primary-500), var(--secondary-500));
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 0.875rem;
    flex-shrink: 0;
}

.student-details {
    flex: 1;
}

.student-meta {
    margin-top: 0.25rem;
}

.admission-number {
    background: var(--bg-secondary);
    padding: 0.25rem 0.5rem;
    border-radius: 0.25rem;
    font-family: 'Courier New', monospace;
    font-weight: 600;
}

.contact-info {
    font-size: 0.875rem;
}

.contact-item {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    margin-bottom: 0.25rem;
    color: var(--text-secondary);
}

.contact-item i {
    width: 12px;
    color: var(--text-tertiary);
}

.action-buttons {
    display: flex;
    gap: 0.25rem;
}

.class-stats {
    display: grid;
    gap: 1rem;
}

.class-stat-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: var(--bg-secondary);
    border-radius: 0.5rem;
    border: 1px solid var(--border-color);
}

.class-stat-info {
    flex: 1;
}

.class-stat-info h4 {
    margin: 0 0 0.25rem 0;
    color: var(--text-primary);
}

.class-stat-info p {
    margin: 0;
    color: var(--text-secondary);
    font-size: 0.875rem;
}

.class-stat-bar {
    width: 200px;
}

.progress-bar {
    width: 100%;
    height: 8px;
    background-color: var(--bg-tertiary);
    border-radius: 4px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--primary-500), var(--secondary-500));
    width: 0%;
    transition: width 1s ease-in-out;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.empty-actions {
    display: flex;
    gap: 1rem;
    justify-content: center;
    margin-top: 2rem;
}

@media (max-width: 768px) {
    .page-actions {
        flex-direction: column;
        align-items: stretch;
    }
    
    .search-group {
        flex-direction: column;
    }
    
    .page-actions-right {
        justify-content: center;
    }
    
    .action-buttons {
        flex-direction: column;
    }
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .class-stat-item {
        flex-direction: column;
        text-align: center;
    }
    
    .class-stat-bar {
        width: 100%;
    }
    
    .empty-actions {
        flex-direction: column;
    }
}
</style>

<script>
function viewStudent(id) {
    window.location.href = `student-details.php?id=${id}`;
}

function editStudent(id) {
    window.location.href = `student-edit.php?id=${id}`;
}

function viewBorrowHistory(id) {
    window.location.href = `reports.php?type=student_history&student_id=${id}`;
}
</script>

<?php
$content = ob_get_clean();
require_once 'views/layout.php';
?>