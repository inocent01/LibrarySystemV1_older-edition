<?php
/**
 * Teacher Details Page
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';
require_once 'models/Teacher.php';
require_once 'models/Borrow.php';
require_once 'core/Security.php';

$currentPage = 'teachers';
$pageTitle = 'Teacher Details';

// Check authentication
Security::requireAuth();

$teacherModel = new Teacher();
$borrowModel = new Borrow();

// Get teacher ID from URL
$teacherId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$teacherId) {
    header('Location: teachers.php');
    exit;
}

// Get teacher details
$teacher = $teacherModel->getById($teacherId);

if (!$teacher) {
    header('Location: teachers.php');
    exit;
}

// Get teacher's borrowing history
$borrowedBooks = $borrowModel->getBorrowedByUser('teacher', $teacherId);
$borrowHistory = $borrowModel->getBorrowingHistory();
$teacherBorrowHistory = array_filter($borrowHistory, function($borrow) use ($teacherId) {
    return $borrow['borrower_type'] === 'teacher' && $borrow['borrower_id'] == $teacherId;
});

ob_start();
?>

<div class="page-header">
    <div class="page-header-left">
        <a href="teachers.php" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i>
            Back to Teachers
        </a>
    </div>
    <div class="page-header-right">
        <a href="teacher-edit.php?id=<?= $teacher['id'] ?>" class="btn btn-primary">
            <i class="fas fa-edit"></i>
            Edit Teacher
        </a>
        <button class="btn btn-error" onclick="deleteTeacher(<?= $teacher['id'] ?>)">
            <i class="fas fa-trash"></i>
            Delete Teacher
        </button>
    </div>
</div>

<div class="grid" style="grid-template-columns: 1fr 1fr; gap: 2rem;">
    <!-- Teacher Information -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Teacher Information</h2>
        </div>
        <div class="card-body">
            <div class="teacher-details">
                <div class="teacher-avatar">
                    <?= strtoupper(substr($teacher['firstname'], 0, 1) . substr($teacher['lastname'], 0, 1)) ?>
                </div>
                
                <div class="detail-group">
                    <label>Full Name:</label>
                    <span><?= htmlspecialchars($teacher['firstname'] . ' ' . $teacher['lastname']) ?></span>
                </div>
                
                <div class="detail-group">
                    <label>Employee Number:</label>
                    <span><code><?= htmlspecialchars($teacher['employee_number']) ?></code></span>
                </div>
                
                <?php if ($teacher['department']): ?>
                <div class="detail-group">
                    <label>Department:</label>
                    <span class="badge badge-primary"><?= htmlspecialchars($teacher['department']) ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($teacher['subject']): ?>
                <div class="detail-group">
                    <label>Subject:</label>
                    <span class="badge badge-secondary"><?= htmlspecialchars($teacher['subject']) ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($teacher['email']): ?>
                <div class="detail-group">
                    <label>Email:</label>
                    <span>
                        <a href="mailto:<?= htmlspecialchars($teacher['email']) ?>" class="contact-link">
                            <i class="fas fa-envelope"></i>
                            <?= htmlspecialchars($teacher['email']) ?>
                        </a>
                    </span>
                </div>
                <?php endif; ?>
                
                <?php if ($teacher['phone']): ?>
                <div class="detail-group">
                    <label>Phone:</label>
                    <span>
                        <a href="tel:<?= htmlspecialchars($teacher['phone']) ?>" class="contact-link">
                            <i class="fas fa-phone"></i>
                            <?= htmlspecialchars($teacher['phone']) ?>
                        </a>
                    </span>
                </div>
                <?php endif; ?>
                
                <div class="detail-group">
                    <label>Status:</label>
                    <span class="badge badge-<?= $teacher['status'] === 'active' ? 'success' : 'gray' ?>">
                        <?= ucfirst($teacher['status']) ?>
                    </span>
                </div>
                
                <div class="detail-group">
                    <label>Joined:</label>
                    <span><?= date('M j, Y g:i A', strtotime($teacher['created_at'])) ?></span>
                </div>
                
                <?php if ($teacher['updated_at'] !== $teacher['created_at']): ?>
                <div class="detail-group">
                    <label>Last Updated:</label>
                    <span><?= date('M j, Y g:i A', strtotime($teacher['updated_at'])) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Currently Borrowed Books -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Currently Borrowed Books</h2>
            <div class="card-subtitle"><?= count($borrowedBooks) ?> books borrowed</div>
        </div>
        <div class="card-body">
            <?php if (!empty($borrowedBooks)): ?>
                <div class="borrowed-list">
                    <?php foreach ($borrowedBooks as $book): ?>
                        <div class="borrowed-item">
                            <div class="book-info">
                                <div class="book-title">
                                    <strong><?= htmlspecialchars($book['title']) ?></strong>
                                </div>
                                <div class="book-meta">
                                    <span class="author"><?= htmlspecialchars($book['author']) ?></span>
                                    <span class="accession">Acc: <?= $book['accession_number'] ?></span>
                                </div>
                                <div class="borrow-info">
                                    <span class="borrow-date">Borrowed: <?= date('M j, Y', strtotime($book['created_at'])) ?></span>
                                </div>
                            </div>
                            <div class="book-status">
                                <span class="badge badge-warning">
                                    <i class="fas fa-book"></i>
                                    Borrowed
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-book fa-2x"></i>
                    <p>No books currently borrowed</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Borrowing Statistics -->
<div class="card" style="margin-top: 2rem;">
    <div class="card-header">
        <h2 class="card-title">Borrowing Statistics</h2>
    </div>
    <div class="card-body">
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-icon">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?= count($borrowedBooks) ?></div>
                    <div class="stat-label">Currently Borrowed</div>
                </div>
            </div>
            
            <div class="stat-item">
                <div class="stat-icon">
                    <i class="fas fa-history"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?= count($teacherBorrowHistory) ?></div>
                    <div class="stat-label">Total Borrowed</div>
                </div>
            </div>
            
            <div class="stat-item">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value">
                        <?= count(array_filter($teacherBorrowHistory, function($borrow) { return $borrow['returned_at']; })) ?>
                    </div>
                    <div class="stat-label">Books Returned</div>
                </div>
            </div>
            
            <div class="stat-item">
                <div class="stat-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value">
                        <?php 
                        $lastBorrow = !empty($teacherBorrowHistory) ? $teacherBorrowHistory[0]['created_at'] : null;
                        echo $lastBorrow ? date('M j, Y', strtotime($lastBorrow)) : 'Never';
                        ?>
                    </div>
                    <div class="stat-label">Last Borrowed</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Borrowing History -->
<?php if (!empty($teacherBorrowHistory)): ?>
<div class="card" style="margin-top: 2rem;">
    <div class="card-header">
        <h2 class="card-title">Borrowing History</h2>
        <div class="card-subtitle">Complete borrowing record</div>
    </div>
    <div class="card-body">
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Accession No.</th>
                        <th>Borrow Date</th>
                        <th>Return Date</th>
                        <th>Status</th>
                        <th>Issued By</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($teacherBorrowHistory, 0, 20) as $borrow): ?>
                        <tr>
                            <td>
                                <div class="book-info">
                                    <strong><?= htmlspecialchars($borrow['title']) ?></strong>
                                    <div class="book-meta">
                                        <span class="author"><?= htmlspecialchars($borrow['author']) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><code><?= $borrow['accession_number'] ?></code></td>
                            <td><?= date('M j, Y', strtotime($borrow['created_at'])) ?></td>
                            <td>
                                <?php if ($borrow['returned_at']): ?>
                                    <?= date('M j, Y', strtotime($borrow['returned_at'])) ?>
                                <?php else: ?>
                                    <span class="text-tertiary">Not returned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($borrow['returned_at']): ?>
                                    <span class="badge badge-success">Returned</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Borrowed</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($borrow['issued_by_name']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.page-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--border-color);
}

.page-header-right {
    display: flex;
    gap: 0.5rem;
}

.teacher-details {
    display: grid;
    gap: 1.5rem;
}

.teacher-avatar {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--accent-500), var(--accent-600));
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    font-weight: 600;
    margin: 0 auto 1rem;
}

.detail-group {
    display: grid;
    grid-template-columns: 120px 1fr;
    gap: 1rem;
    align-items: center;
    padding: 0.75rem 0;
    border-bottom: 1px solid var(--border-color);
}

.detail-group:last-child {
    border-bottom: none;
}

.detail-group label {
    font-weight: 600;
    color: var(--text-secondary);
}

.contact-link {
    color: var(--primary-600);
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.contact-link:hover {
    color: var(--primary-700);
    text-decoration: underline;
}

.borrowed-list {
    display: grid;
    gap: 1rem;
}

.borrowed-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    background: var(--bg-secondary);
    border-radius: 0.5rem;
    border: 1px solid var(--border-color);
}

.book-info {
    flex: 1;
}

.book-title {
    margin-bottom: 0.25rem;
}

.book-meta {
    font-size: 0.875rem;
    color: var(--text-tertiary);
    margin-bottom: 0.25rem;
}

.borrow-info {
    font-size: 0.875rem;
    color: var(--text-secondary);
}

.author {
    color: var(--text-secondary);
}

.accession {
    color: var(--text-tertiary);
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 1.5rem;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: var(--bg-secondary);
    border-radius: 0.5rem;
    border: 1px solid var(--border-color);
}

.stat-icon {
    width: 50px;
    height: 50px;
    background: var(--accent-100);
    color: var(--accent-600);
    border-radius: 0.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    flex-shrink: 0;
}

.stat-content {
    flex: 1;
}

.stat-value {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 0.25rem;
}

.stat-label {
    font-size: 0.875rem;
    color: var(--text-tertiary);
}

.empty-state {
    text-align: center;
    padding: 3rem;
    color: var(--text-tertiary);
}

.empty-state i {
    margin-bottom: 1rem;
}

@media (max-width: 768px) {
    .grid {
        grid-template-columns: 1fr !important;
    }
    
    .page-header {
        flex-direction: column;
        align-items: stretch;
        gap: 1rem;
    }
    
    .page-header-right {
        justify-content: center;
    }
    
    .detail-group {
        grid-template-columns: 1fr;
        gap: 0.5rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
    
    .borrowed-item {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
}
</style>

<script>
function deleteTeacher(id) {
    if (confirm('Are you sure you want to delete this teacher? This action cannot be undone.')) {
        fetch(`teacher-delete.php?id=${id}`, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message, 'success');
                setTimeout(() => {
                    window.location.href = 'teachers.php';
                }, 1000);
            } else {
                showNotification(data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('An error occurred. Please try again.', 'error');
        });
    }
}
</script>

<?php
$content = ob_get_clean();
require_once 'views/layout.php';
?>