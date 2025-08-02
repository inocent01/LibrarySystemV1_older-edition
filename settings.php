<?php
/**
 * Settings Page
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';
require_once 'models/Admin.php';
require_once 'core/Security.php';
require_once 'core/Database.php';

$currentPage = 'settings';
$pageTitle = 'System Settings';

$adminModel = new Admin();
$db = Database::getInstance();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        try {
            $adminModel->update($_SESSION['admin_id'], $_POST);
            $message = 'Profile updated successfully';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error updating profile: ' . $e->getMessage();
            $messageType = 'error';
        }
    } elseif ($action === 'change_password') {
        try {
            if ($_POST['new_password'] !== $_POST['confirm_password']) {
                throw new Exception('Passwords do not match');
            }
            
            $adminModel->changePassword($_SESSION['admin_id'], $_POST['new_password']);
            $message = 'Password changed successfully';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error changing password: ' . $e->getMessage();
            $messageType = 'error';
        }
    } elseif ($action === 'add_category') {
        try {
            $sql = "INSERT INTO category (name, description, created_at) VALUES (?, ?, NOW())";
            $db->execute($sql, [$_POST['name'], $_POST['description']]);
            $message = 'Category added successfully';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error adding category: ' . $e->getMessage();
            $messageType = 'error';
        }
    } elseif ($action === 'add_class') {
        try {
            $sql = "INSERT INTO classes (name, description, created_at) VALUES (?, ?, NOW())";
            $db->execute($sql, [$_POST['name'], $_POST['description']]);
            $message = 'Class added successfully';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error adding class: ' . $e->getMessage();
            $messageType = 'error';
        }
    } elseif ($action === 'add_course') {
        try {
            $sql = "INSERT INTO course (name, code, description, created_at) VALUES (?, ?, ?, NOW())";
            $db->execute($sql, [$_POST['name'], $_POST['code'], $_POST['description']]);
            $message = 'Course added successfully';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error adding course: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
}

// Get current admin data
$currentAdmin = $adminModel->getById($_SESSION['admin_id']);

// Get categories, classes, and courses
$categories = $db->fetchAll("SELECT * FROM category ORDER BY name");
$classes = $db->fetchAll("SELECT * FROM classes ORDER BY name");
$courses = $db->fetchAll("SELECT * FROM course ORDER BY name");

// Get system statistics
$systemStats = [
    'total_books' => $db->fetchOne("SELECT COUNT(*) as count FROM books WHERE status = 'active'")['count'],
    'total_students' => $db->fetchOne("SELECT COUNT(*) as count FROM students WHERE status = 'active'")['count'],
    'total_teachers' => $db->fetchOne("SELECT COUNT(*) as count FROM teachers WHERE status = 'active'")['count'],
    'total_borrows' => $db->fetchOne("SELECT COUNT(*) as count FROM borrow")['count'],
    'database_size' => $db->fetchOne("SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS size_mb FROM information_schema.tables WHERE table_schema = '" . DB_NAME . "'")['size_mb'] ?? 0
];

ob_start();
?>

<?php if (isset($message)): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<!-- Settings Navigation -->
<div class="settings-nav">
    <div class="settings-tabs">
        <button class="settings-tab active" data-tab="profile">
            <i class="fas fa-user"></i>
            Profile
        </button>
        <button class="settings-tab" data-tab="system">
            <i class="fas fa-cog"></i>
            System
        </button>
        <button class="settings-tab" data-tab="categories">
            <i class="fas fa-tags"></i>
            Categories
        </button>
        <button class="settings-tab" data-tab="academic">
            <i class="fas fa-graduation-cap"></i>
            Academic
        </button>
        <button class="settings-tab" data-tab="backup">
            <i class="fas fa-database"></i>
            Backup
        </button>
        <button class="settings-tab" data-tab="about">
            <i class="fas fa-info-circle"></i>
            About
        </button>
    </div>
</div>

<!-- Profile Settings -->
<div id="profile-tab" class="settings-content active">
    <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 2rem;">
        <!-- Update Profile -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Profile Information</h3>
                <div class="card-subtitle">Update your personal information</div>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="update_profile">
                    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                    
                    <div class="form-group">
                        <label for="fullname" class="form-label required">Full Name</label>
                        <input type="text" id="fullname" name="fullname" class="form-input" 
                               value="<?= htmlspecialchars($currentAdmin['fullname']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label required">Email</label>
                        <input type="email" id="email" name="email" class="form-input" 
                               value="<?= htmlspecialchars($currentAdmin['email']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone" class="form-label">Phone</label>
                        <input type="tel" id="phone" name="phone" class="form-input" 
                               value="<?= htmlspecialchars($currentAdmin['phone']) ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Update Profile
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Change Password -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Change Password</h3>
                <div class="card-subtitle">Update your login password</div>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="change_password">
                    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                    
                    <div class="form-group">
                        <label for="new_password" class="form-label required">New Password</label>
                        <input type="password" id="new_password" name="new_password" class="form-input" 
                               minlength="<?= PASSWORD_MIN_LENGTH ?>" required>
                        <div class="form-help">Minimum <?= PASSWORD_MIN_LENGTH ?> characters</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password" class="form-label required">Confirm Password</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-input" 
                               minlength="<?= PASSWORD_MIN_LENGTH ?>" required>
                    </div>
                    
                    <button type="submit" class="btn btn-warning">
                        <i class="fas fa-key"></i>
                        Change Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- System Settings -->
<div id="system-tab" class="settings-content">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">System Information</h3>
            <div class="card-subtitle">Current system status and configuration</div>
        </div>
        <div class="card-body">
            <div class="system-info">
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-server"></i>
                        </div>
                        <div class="info-content">
                            <h4>Application</h4>
                            <p><?= APP_NAME ?> v<?= APP_VERSION ?></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-code"></i>
                        </div>
                        <div class="info-content">
                            <h4>PHP Version</h4>
                            <p><?= PHP_VERSION ?></p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-database"></i>
                        </div>
                        <div class="info-content">
                            <h4>Database Size</h4>
                            <p><?= $systemStats['database_size'] ?> MB</p>
                        </div>
                    </div>
                    
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="info-content">
                            <h4>Server Time</h4>
                            <p><?= date('Y-m-d H:i:s') ?></p>
                        </div>
                    </div>
                </div>
                
                <div class="system-stats">
                    <h4>System Statistics</h4>
                    <div class="stats-list">
                        <div class="stat-item">
                            <span class="stat-label">Total Books:</span>
                            <span class="stat-value"><?= number_format($systemStats['total_books']) ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Total Students:</span>
                            <span class="stat-value"><?= number_format($systemStats['total_students']) ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Total Teachers:</span>
                            <span class="stat-value"><?= number_format($systemStats['total_teachers']) ?></span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-label">Total Transactions:</span>
                            <span class="stat-value"><?= number_format($systemStats['total_borrows']) ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Categories Settings -->
<div id="categories-tab" class="settings-content">
    <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 2rem;">
        <!-- Add Category -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Add Book Category</h3>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="action" value="add_category">
                    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                    
                    <div class="form-group">
                        <label for="category_name" class="form-label required">Category Name</label>
                        <input type="text" id="category_name" name="name" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="category_description" class="form-label">Description</label>
                        <textarea id="category_description" name="description" class="form-input form-textarea" rows="3"></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Add Category
                    </button>
                </form>
            </div>
        </div>
        
        <!-- Existing Categories -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Existing Categories</h3>
                <div class="card-subtitle"><?= count($categories) ?> categories</div>
            </div>
            <div class="card-body">
                <div class="category-list">
                    <?php foreach ($categories as $category): ?>
                        <div class="category-item">
                            <div class="category-info">
                                <h5><?= htmlspecialchars($category['name']) ?></h5>
                                <?php if ($category['description']): ?>
                                    <p><?= htmlspecialchars($category['description']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="category-actions">
                                <button class="btn btn-sm btn-outline">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Academic Settings -->
<div id="academic-tab" class="settings-content">
    <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 2rem;">
        <!-- Classes -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Manage Classes</h3>
            </div>
            <div class="card-body">
                <form method="POST" class="mb-4">
                    <input type="hidden" name="action" value="add_class">
                    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                    
                    <div class="form-group">
                        <label for="class_name" class="form-label required">Class Name</label>
                        <input type="text" id="class_name" name="name" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="class_description" class="form-label">Description</label>
                        <input type="text" id="class_description" name="description" class="form-input">
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i>
                        Add Class
                    </button>
                </form>
                
                <div class="item-list">
                    <?php foreach ($classes as $class): ?>
                        <div class="item">
                            <span><?= htmlspecialchars($class['name']) ?></span>
                            <button class="btn btn-sm btn-outline">
                                <i class="fas fa-edit"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Courses -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Manage Courses</h3>
            </div>
            <div class="card-body">
                <form method="POST" class="mb-4">
                    <input type="hidden" name="action" value="add_course">
                    <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                    
                    <div class="form-group">
                        <label for="course_name" class="form-label required">Course Name</label>
                        <input type="text" id="course_name" name="name" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="course_code" class="form-label">Course Code</label>
                        <input type="text" id="course_code" name="code" class="form-input">
                    </div>
                    
                    <div class="form-group">
                        <label for="course_description" class="form-label">Description</label>
                        <input type="text" id="course_description" name="description" class="form-input">
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i>
                        Add Course
                    </button>
                </form>
                
                <div class="item-list">
                    <?php foreach ($courses as $course): ?>
                        <div class="item">
                            <div>
                                <span><?= htmlspecialchars($course['name']) ?></span>
                                <?php if ($course['code']): ?>
                                    <small class="text-tertiary">(<?= htmlspecialchars($course['code']) ?>)</small>
                                <?php endif; ?>
                            </div>
                            <button class="btn btn-sm btn-outline">
                                <i class="fas fa-edit"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Backup Settings -->
<div id="backup-tab" class="settings-content">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Database Backup & Maintenance</h3>
            <div class="card-subtitle">Backup and restore your library data</div>
        </div>
        <div class="card-body">
            <div class="backup-actions">
                <div class="backup-item">
                    <div class="backup-info">
                        <h4>Create Database Backup</h4>
                        <p>Export all library data to a SQL file for safekeeping.</p>
                    </div>
                    <button class="btn btn-success" onclick="createBackup()">
                        <i class="fas fa-download"></i>
                        Create Backup
                    </button>
                </div>
                
                <div class="backup-item">
                    <div class="backup-info">
                        <h4>Export Data</h4>
                        <p>Export specific data sets to CSV format.</p>
                    </div>
                    <div class="export-buttons">
                        <button class="btn btn-outline btn-sm" onclick="exportData('csv', 'books')">
                            <i class="fas fa-book"></i>
                            Books
                        </button>
                        <button class="btn btn-outline btn-sm" onclick="exportData('csv', 'students')">
                            <i class="fas fa-user-graduate"></i>
                            Students
                        </button>
                        <button class="btn btn-outline btn-sm" onclick="exportData('csv', 'teachers')">
                            <i class="fas fa-chalkboard-teacher"></i>
                            Teachers
                        </button>
                    </div>
                </div>
                
                <div class="backup-item">
                    <div class="backup-info">
                        <h4>Clear Logs</h4>
                        <p>Clear system logs to free up space.</p>
                    </div>
                    <button class="btn btn-warning" onclick="clearLogs()">
                        <i class="fas fa-trash"></i>
                        Clear Logs
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- About Settings -->
<div id="about-tab" class="settings-content">
    <div class="card">
        <div class="card-header">
            <h3 class="card-title">About <?= APP_NAME ?></h3>
        </div>
        <div class="card-body">
            <div class="about-content">
                <div class="about-logo">
                    <i class="fas fa-book"></i>
                </div>
                <h2><?= APP_NAME ?></h2>
                <p class="version">Version <?= APP_VERSION ?></p>
                <p class="description">
                    A comprehensive Library Management System designed specifically for Tanzanian schools. 
                    Built with modern web technologies and following industry best practices.
                </p>
                
                <div class="developer-info">
                    <h4>Developer Information</h4>
                    <p><strong>Developer:</strong> <?= APP_DEVELOPER ?></p>
                    <p><strong>Copyright:</strong> <?= APP_COPYRIGHT ?></p>
                    <p><strong>Contact:</strong> wolfgang.kitange@example.com</p>
                </div>
                
                <div class="tech-info">
                    <h4>Technical Information</h4>
                    <p><strong>PHP Version:</strong> <?= PHP_VERSION ?></p>
                    <p><strong>Database:</strong> MySQL/MariaDB</p>
                    <p><strong>Framework:</strong> Pure PHP (No Framework)</p>
                    <p><strong>Architecture:</strong> Object-Oriented MVC</p>
                </div>
                
                <div class="links">
                    <a href="about.php" class="btn btn-outline">
                        <i class="fas fa-info-circle"></i>
                        Full About Page
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.settings-nav {
    background: var(--bg-primary);
    border: 1px solid var(--border-color);
    border-radius: 0.75rem;
    padding: 1rem;
    margin-bottom: 2rem;
}

.settings-tabs {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
}

.settings-tab {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1rem;
    border: none;
    border-radius: 0.5rem;
    background: var(--bg-secondary);
    color: var(--text-secondary);
    cursor: pointer;
    transition: all var(--transition-fast);
    font-size: 0.875rem;
    font-weight: 500;
}

.settings-tab:hover {
    background: var(--bg-tertiary);
    color: var(--text-primary);
}

.settings-tab.active {
    background: var(--primary-500);
    color: white;
}

.settings-content {
    display: none;
}

.settings-content.active {
    display: block;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.info-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: var(--bg-secondary);
    border-radius: 0.5rem;
    border: 1px solid var(--border-color);
}

.info-icon {
    width: 50px;
    height: 50px;
    background: var(--primary-100);
    color: var(--primary-600);
    border-radius: 0.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    flex-shrink: 0;
}

.info-content h4 {
    margin: 0 0 0.25rem 0;
    color: var(--text-primary);
}

.info-content p {
    margin: 0;
    color: var(--text-secondary);
    font-size: 0.875rem;
}

.system-stats {
    background: var(--bg-secondary);
    padding: 1.5rem;
    border-radius: 0.5rem;
    border: 1px solid var(--border-color);
}

.system-stats h4 {
    margin: 0 0 1rem 0;
    color: var(--text-primary);
}

.stats-list {
    display: grid;
    gap: 0.75rem;
}

.stat-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem 0;
    border-bottom: 1px solid var(--border-color);
}

.stat-item:last-child {
    border-bottom: none;
}

.stat-label {
    color: var(--text-secondary);
}

.stat-value {
    color: var(--text-primary);
    font-weight: 600;
}

.category-list, .item-list {
    max-height: 300px;
    overflow-y: auto;
}

.category-item, .item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    border-bottom: 1px solid var(--border-color);
}

.category-item:last-child, .item:last-child {
    border-bottom: none;
}

.category-info h5 {
    margin: 0 0 0.25rem 0;
    color: var(--text-primary);
}

.category-info p {
    margin: 0;
    color: var(--text-secondary);
    font-size: 0.875rem;
}

.backup-actions {
    display: grid;
    gap: 2rem;
}

.backup-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1.5rem;
    background: var(--bg-secondary);
    border-radius: 0.5rem;
    border: 1px solid var(--border-color);
}

.backup-info h4 {
    margin: 0 0 0.5rem 0;
    color: var(--text-primary);
}

.backup-info p {
    margin: 0;
    color: var(--text-secondary);
    font-size: 0.875rem;
}

.export-buttons {
    display: flex;
    gap: 0.5rem;
}

.about-content {
    text-align: center;
    max-width: 600px;
    margin: 0 auto;
}

.about-logo {
    width: 100px;
    height: 100px;
    background: linear-gradient(135deg, var(--primary-500), var(--secondary-500));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 2rem;
    color: white;
    font-size: 2.5rem;
}

.about-content h2 {
    margin: 0 0 0.5rem 0;
    color: var(--text-primary);
}

.version {
    background: var(--primary-100);
    color: var(--primary-700);
    padding: 0.25rem 0.75rem;
    border-radius: 1rem;
    font-size: 0.875rem;
    font-weight: 500;
    display: inline-block;
    margin-bottom: 1rem;
}

.description {
    color: var(--text-secondary);
    line-height: 1.6;
    margin-bottom: 2rem;
}

.developer-info, .tech-info {
    text-align: left;
    background: var(--bg-secondary);
    padding: 1.5rem;
    border-radius: 0.5rem;
    margin-bottom: 1.5rem;
    border: 1px solid var(--border-color);
}

.developer-info h4, .tech-info h4 {
    margin: 0 0 1rem 0;
    color: var(--text-primary);
}

.developer-info p, .tech-info p {
    margin: 0.5rem 0;
    color: var(--text-secondary);
}

.mb-4 {
    margin-bottom: 1.5rem;
}

@media (max-width: 768px) {
    .settings-tabs {
        flex-direction: column;
    }
    
    .grid {
        grid-template-columns: 1fr !important;
    }
    
    .info-grid {
        grid-template-columns: 1fr;
    }
    
    .backup-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .export-buttons {
        flex-direction: column;
        width: 100%;
    }
}
</style>

<script>
// Settings tab functionality
document.querySelectorAll('.settings-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        const tabName = this.getAttribute('data-tab');
        
        // Remove active class from all tabs and contents
        document.querySelectorAll('.settings-tab').forEach(t => t.classList.remove('active'));
        document.querySelectorAll('.settings-content').forEach(c => c.classList.remove('active'));
        
        // Add active class to clicked tab and corresponding content
        this.classList.add('active');
        document.getElementById(tabName + '-tab').classList.add('active');
    });
});

// Backup functions
function createBackup() {
    if (confirm('This will create a backup of all library data. Continue?')) {
        window.open('backup.php?action=create', '_blank');
        showNotification('Backup created successfully', 'success');
    }
}

function clearLogs() {
    if (confirm('This will permanently delete all system logs. Continue?')) {
        fetch('backup.php?action=clear_logs', {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('Logs cleared successfully', 'success');
            } else {
                showNotification('Error clearing logs', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Error clearing logs', 'error');
        });
    }
}

// Password confirmation validation
document.getElementById('confirm_password').addEventListener('input', function() {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = this.value;
    
    if (newPassword !== confirmPassword) {
        this.setCustomValidity('Passwords do not match');
    } else {
        this.setCustomValidity('');
    }
});
</script>

<?php
$content = ob_get_clean();
require_once 'views/layout.php';
?>