<?php
/**
 * Teachers Management Page
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';
require_once 'models/Teacher.php';
require_once 'core/Security.php';

$currentPage = 'teachers';
$pageTitle = 'Teachers Management';

$teacherModel = new Teacher();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        try {
            $teacherId = $teacherModel->create($_POST);
            $message = 'Teacher added successfully';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error adding teacher: ' . $e->getMessage();
            $messageType = 'error';
        }
    } elseif ($action === 'edit') {
        try {
            $teacherModel->update($_POST['id'], $_POST);
            $message = 'Teacher updated successfully';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error updating teacher: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get teachers data
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$search = isset($_GET['search']) ? Security::sanitize($_GET['search']) : '';

if ($search) {
    $teachers = $teacherModel->search($search);
    $totalCount = count($teachers);
} else {
    $teachers = $teacherModel->getAll($page);
    $totalCount = $teacherModel->getTotalCount();
}

$totalPages = ceil($totalCount / RECORDS_PER_PAGE);
$teacherStats = $teacherModel->getStats();

ob_start();
?>

<?php if (isset($message)): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<!-- Teacher Statistics -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>
        </div>
        <div class="stat-value"><?= number_format($teacherStats['total_teachers']) ?></div>
        <div class="stat-label">Total Teachers</div>
        <div class="stat-change positive">
            <i class="fas fa-users"></i>
            <span>Active</span>
        </div>
    </div>
    
    <div class="stat-card secondary">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-building"></i>
            </div>
        </div>
        <div class="stat-value"><?= count($teacherStats['by_department']) ?></div>
        <div class="stat-label">Departments</div>
        <div class="stat-change positive">
            <i class="fas fa-sitemap"></i>
            <span>Active</span>
        </div>
    </div>
    
    <div class="stat-card accent">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-book-reader"></i>
            </div>
        </div>
        <div class="stat-value">
            <?php 
            $topDept = !empty($teacherStats['by_department']) ? $teacherStats['by_department'][0]['teacher_count'] : 0;
            echo $topDept;
            ?>
        </div>
        <div class="stat-label">Largest Dept</div>
        <div class="stat-change positive">
            <i class="fas fa-trophy"></i>
            <span>
                <?= !empty($teacherStats['by_department']) ? htmlspecialchars($teacherStats['by_department'][0]['department']) : 'N/A' ?>
            </span>
        </div>
    </div>
    
    <div class="stat-card success">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-user-check"></i>
            </div>
        </div>
        <div class="stat-value">100%</div>
        <div class="stat-label">Active Rate</div>
        <div class="stat-change positive">
            <i class="fas fa-check"></i>
            <span>All Active</span>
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
                       placeholder="Search teachers..." 
                       value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                    Search
                </button>
            </div>
        </form>
    </div>
    
    <div class="page-actions-right">
        <button class="btn btn-success" data-modal="add-teacher-modal">
            <i class="fas fa-plus"></i>
            Add Teacher
        </button>
        <button class="btn btn-outline" onclick="exportData('csv', 'teachers')">
            <i class="fas fa-download"></i>
            Export CSV
        </button>
        <button class="btn btn-outline" onclick="printReport()">
            <i class="fas fa-print"></i>
            Print List
        </button>
    </div>
</div>

<!-- Teachers Table -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Teaching Staff Directory</h2>
        <div class="card-subtitle">
            Showing <?= count($teachers) ?> of <?= $totalCount ?> teachers
        </div>
    </div>
    <div class="card-body">
        <?php if (!empty($teachers)): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Teacher</th>
                            <th>Employee No.</th>
                            <th>Department</th>
                            <th>Subject</th>
                            <th>Contact</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teachers as $teacher): ?>
                            <tr>
                                <td>
                                    <div class="teacher-info">
                                        <div class="teacher-avatar">
                                            <?= strtoupper(substr($teacher['firstname'], 0, 1) . substr($teacher['lastname'], 0, 1)) ?>
                                        </div>
                                        <div class="teacher-details">
                                            <strong><?= htmlspecialchars($teacher['firstname'] . ' ' . $teacher['lastname']) ?></strong>
                                            <div class="teacher-meta">
                                                <small class="text-secondary">
                                                    Joined: <?= date('M j, Y', strtotime($teacher['created_at'])) ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <code class="employee-number"><?= htmlspecialchars($teacher['employee_number']) ?></code>
                                </td>
                                <td>
                                    <?php if ($teacher['department']): ?>
                                        <span class="badge badge-primary"><?= htmlspecialchars($teacher['department']) ?></span>
                                    <?php else: ?>
                                        <span class="text-tertiary">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($teacher['subject']): ?>
                                        <span class="badge badge-secondary"><?= htmlspecialchars($teacher['subject']) ?></span>
                                    <?php else: ?>
                                        <span class="text-tertiary">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="contact-info">
                                        <?php if ($teacher['email']): ?>
                                            <div class="contact-item">
                                                <i class="fas fa-envelope"></i>
                                                <span><?= htmlspecialchars($teacher['email']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($teacher['phone']): ?>
                                            <div class="contact-item">
                                                <i class="fas fa-phone"></i>
                                                <span><?= htmlspecialchars($teacher['phone']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge badge-<?= $teacher['status'] === 'active' ? 'success' : 'gray' ?>">
                                        <?= ucfirst($teacher['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-outline" 
                                                onclick="viewTeacher(<?= $teacher['id'] ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-primary" 
                                                onclick="editTeacher(<?= $teacher['id'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-secondary" 
                                                onclick="viewBorrowHistory(<?= $teacher['id'] ?>)">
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
                    <i class="fas fa-chalkboard-teacher fa-3x"></i>
                </div>
                <h3>No Teachers Found</h3>
                <p>Add teachers to manage the teaching staff directory.</p>
                <button class="btn btn-primary" data-modal="add-teacher-modal">
                    <i class="fas fa-plus"></i>
                    Add First Teacher
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Teachers by Department -->
<div class="card" style="margin-top: 2rem;">
    <div class="card-header">
        <h2 class="card-title">Teachers by Department</h2>
    </div>
    <div class="card-body">
        <div class="department-stats">
            <?php foreach ($teacherStats['by_department'] as $deptData): ?>
                <div class="dept-stat-item">
                    <div class="dept-stat-info">
                        <h4><?= htmlspecialchars($deptData['department']) ?></h4>
                        <p><?= $deptData['teacher_count'] ?> teachers</p>
                    </div>
                    <div class="dept-stat-bar">
                        <div class="progress-bar" data-percentage="<?= $teacherStats['total_teachers'] > 0 ? ($deptData['teacher_count'] / $teacherStats['total_teachers']) * 100 : 0 ?>">
                            <div class="progress-fill"></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Add Teacher Modal -->
<div id="add-teacher-modal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Add New Teacher</h3>
            <button class="modal-close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" data-ajax="true">
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                
                <div class="form-group">
                    <label for="employee_number" class="form-label required">Employee Number</label>
                    <input type="text" id="employee_number" name="employee_number" class="form-input" required>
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
                        <label for="department" class="form-label">Department</label>
                        <input type="text" id="department" name="department" class="form-input" 
                               placeholder="e.g., Mathematics, English, Science">
                    </div>
                    
                    <div class="form-group">
                        <label for="subject" class="form-label">Subject</label>
                        <input type="text" id="subject" name="subject" class="form-input" 
                               placeholder="e.g., Advanced Mathematics">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline btn-cancel">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Add Teacher
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.teacher-info {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.teacher-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--accent-500), var(--accent-600));
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    font-size: 0.875rem;
    flex-shrink: 0;
}

.teacher-details {
    flex: 1;
}

.teacher-meta {
    margin-top: 0.25rem;
}

.employee-number {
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

.department-stats {
    display: grid;
    gap: 1rem;
}

.dept-stat-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: var(--bg-secondary);
    border-radius: 0.5rem;
    border: 1px solid var(--border-color);
}

.dept-stat-info {
    flex: 1;
}

.dept-stat-info h4 {
    margin: 0 0 0.25rem 0;
    color: var(--text-primary);
}

.dept-stat-info p {
    margin: 0;
    color: var(--text-secondary);
    font-size: 0.875rem;
}

.dept-stat-bar {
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
    background: linear-gradient(90deg, var(--accent-500), var(--accent-600));
    width: 0%;
    transition: width 1s ease-in-out;
}

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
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
    
    .dept-stat-item {
        flex-direction: column;
        text-align: center;
    }
    
    .dept-stat-bar {
        width: 100%;
    }
}
</style>

<script>
function viewTeacher(id) {
    window.location.href = `teacher-details.php?id=${id}`;
}

function editTeacher(id) {
    window.location.href = `teacher-edit.php?id=${id}`;
}

function viewBorrowHistory(id) {
    window.location.href = `reports.php?type=teacher_history&teacher_id=${id}`;
}
</script>

<?php
$content = ob_get_clean();
require_once 'views/layout.php';
?>