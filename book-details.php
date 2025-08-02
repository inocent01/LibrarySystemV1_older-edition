<?php
/**
 * Book Details Page
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';
require_once 'models/Book.php';
require_once 'models/Borrow.php';
require_once 'core/Security.php';

$currentPage = 'books';
$pageTitle = 'Book Details';

// Check authentication
Security::requireAuth();

$bookModel = new Book();
$borrowModel = new Borrow();

// Get book ID from URL
$bookId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$bookId) {
    header('Location: books.php');
    exit;
}

// Get book details
$book = $bookModel->getById($bookId);

if (!$book) {
    header('Location: books.php');
    exit;
}

// Get borrowing history for this book
$borrowHistory = $borrowModel->getBorrowingHistory();
$bookBorrowHistory = array_filter($borrowHistory, function($borrow) use ($bookId) {
    return $borrow['book_id'] == $bookId;
});

ob_start();
?>

<div class="page-header">
    <div class="page-header-left">
        <a href="books.php" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i>
            Back to Books
        </a>
    </div>
    <div class="page-header-right">
        <a href="book-edit.php?id=<?= $book['id'] ?>" class="btn btn-primary">
            <i class="fas fa-edit"></i>
            Edit Book
        </a>
        <button class="btn btn-error" onclick="deleteBook(<?= $book['id'] ?>)">
            <i class="fas fa-trash"></i>
            Delete Book
        </button>
    </div>
</div>

<div class="grid" style="grid-template-columns: 1fr 1fr; gap: 2rem;">
    <!-- Book Information -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Book Information</h2>
        </div>
        <div class="card-body">
            <div class="book-details">
                <div class="book-cover">
                    <i class="fas fa-book fa-4x"></i>
                </div>
                
                <div class="detail-group">
                    <label>Title:</label>
                    <span><?= htmlspecialchars($book['title']) ?></span>
                </div>
                
                <div class="detail-group">
                    <label>Author:</label>
                    <span><?= htmlspecialchars($book['author']) ?></span>
                </div>
                
                <div class="detail-group">
                    <label>Category:</label>
                    <span class="badge badge-primary"><?= htmlspecialchars($book['category_name']) ?></span>
                </div>
                
                <?php if ($book['publisher']): ?>
                <div class="detail-group">
                    <label>Publisher:</label>
                    <span><?= htmlspecialchars($book['publisher']) ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($book['publication_year']): ?>
                <div class="detail-group">
                    <label>Publication Year:</label>
                    <span><?= $book['publication_year'] ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($book['pages']): ?>
                <div class="detail-group">
                    <label>Pages:</label>
                    <span><?= $book['pages'] ?></span>
                </div>
                <?php endif; ?>
                
                <div class="detail-group">
                    <label>Language:</label>
                    <span><?= htmlspecialchars($book['language']) ?></span>
                </div>
                
                <?php if ($book['location']): ?>
                <div class="detail-group">
                    <label>Location:</label>
                    <span><?= htmlspecialchars($book['location']) ?></span>
                </div>
                <?php endif; ?>
                
                <?php if ($book['description']): ?>
                <div class="detail-group">
                    <label>Description:</label>
                    <span><?= htmlspecialchars($book['description']) ?></span>
                </div>
                <?php endif; ?>
                
                <div class="detail-group">
                    <label>Added:</label>
                    <span><?= date('M j, Y g:i A', strtotime($book['created_at'])) ?></span>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Book Copies -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Book Copies</h2>
            <div class="card-subtitle"><?= count($book['copies']) ?> copies registered</div>
        </div>
        <div class="card-body">
            <?php if (!empty($book['copies'])): ?>
                <div class="copies-list">
                    <?php foreach ($book['copies'] as $copy): ?>
                        <div class="copy-item">
                            <div class="copy-info">
                                <div class="copy-accession">
                                    <strong>Acc: <?= $copy['accession_number'] ?></strong>
                                </div>
                                <div class="copy-meta">
                                    <span class="copy-source"><?= ucfirst($copy['source_of_accession']) ?></span>
                                    <span class="copy-date"><?= date('M j, Y', strtotime($copy['created_at'])) ?></span>
                                </div>
                            </div>
                            <div class="copy-status">
                                <span class="badge badge-<?= $copy['status'] === 'available' ? 'success' : ($copy['status'] === 'borrowed' ? 'warning' : 'error') ?>">
                                    <?= ucfirst($copy['status']) ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-copy fa-2x"></i>
                    <p>No copies registered for this book</p>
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
                    <i class="fas fa-copy"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?= count($book['copies']) ?></div>
                    <div class="stat-label">Total Copies</div>
                </div>
            </div>
            
            <div class="stat-item">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value">
                        <?= count(array_filter($book['copies'], function($copy) { return $copy['status'] === 'available'; })) ?>
                    </div>
                    <div class="stat-label">Available</div>
                </div>
            </div>
            
            <div class="stat-item">
                <div class="stat-icon">
                    <i class="fas fa-hand-holding"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value">
                        <?= count(array_filter($book['copies'], function($copy) { return $copy['status'] === 'borrowed'; })) ?>
                    </div>
                    <div class="stat-label">Borrowed</div>
                </div>
            </div>
            
            <div class="stat-item">
                <div class="stat-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-value"><?= count($bookBorrowHistory) ?></div>
                    <div class="stat-label">Times Borrowed</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Borrowing History -->
<?php if (!empty($bookBorrowHistory)): ?>
<div class="card" style="margin-top: 2rem;">
    <div class="card-header">
        <h2 class="card-title">Borrowing History</h2>
        <div class="card-subtitle">Recent borrowing activity for this book</div>
    </div>
    <div class="card-body">
        <div class="table-container">
            <table class="table">
                <thead>
                    <tr>
                        <th>Accession No.</th>
                        <th>Borrower</th>
                        <th>Borrow Date</th>
                        <th>Due Date</th>
                        <th>Return Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($bookBorrowHistory, 0, 10) as $borrow): ?>
                        <tr>
                            <td><code><?= $borrow['accession_number'] ?></code></td>
                            <td>
                                <div class="borrower-info">
                                    <strong><?= htmlspecialchars($borrow['borrower_name']) ?></strong>
                                    <div class="borrower-meta">
                                        <span class="badge badge-<?= $borrow['borrower_type'] === 'student' ? 'primary' : 'secondary' ?>">
                                            <?= ucfirst($borrow['borrower_type']) ?>
                                        </span>
                                        <span><?= $borrow['borrower_number'] ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><?= date('M j, Y', strtotime($borrow['created_at'])) ?></td>
                            <td><?= date('M j, Y', strtotime($borrow['due_date'])) ?></td>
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

.book-details {
    display: grid;
    gap: 1.5rem;
}

.book-cover {
    text-align: center;
    padding: 2rem;
    background: var(--bg-secondary);
    border-radius: 0.5rem;
    color: var(--text-tertiary);
    margin-bottom: 1rem;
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

.copies-list {
    display: grid;
    gap: 1rem;
}

.copy-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    background: var(--bg-secondary);
    border-radius: 0.5rem;
    border: 1px solid var(--border-color);
}

.copy-info {
    flex: 1;
}

.copy-accession {
    margin-bottom: 0.25rem;
}

.copy-meta {
    font-size: 0.875rem;
    color: var(--text-tertiary);
    display: flex;
    gap: 1rem;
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
    background: var(--primary-100);
    color: var(--primary-600);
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

.borrower-info {
    line-height: 1.4;
}

.borrower-meta {
    font-size: 0.875rem;
    color: var(--text-tertiary);
    margin-top: 0.25rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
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
}
</style>

<script>
function deleteBook(id) {
    if (confirm('Are you sure you want to delete this book? This action cannot be undone.')) {
        fetch(`book-delete.php?id=${id}`, {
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
                    window.location.href = 'books.php';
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