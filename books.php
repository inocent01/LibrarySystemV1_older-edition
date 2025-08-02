<?php
/**
 * Books Management Page
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';
require_once 'controllers/BookController.php';
require_once 'models/Book.php';
require_once 'core/Database.php';

$currentPage = 'books';
$pageTitle = 'Books Management';

$bookController = new BookController();
$db = Database::getInstance();

// Get categories for dropdown
$categories = $db->fetchAll("SELECT * FROM category ORDER BY name");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action === 'add') {
        $result = $bookController->store($_POST);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    } elseif ($action === 'edit') {
        $result = $bookController->update($_POST['id'], $_POST);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    }
}

// Get books data
$booksData = $bookController->index();

ob_start();
?>

<?php if (isset($message)): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<!-- Page Actions -->
<div class="page-actions">
    <div class="page-actions-left">
        <form method="GET" class="search-form">
            <div class="search-group">
                <input type="text" 
                       name="search" 
                       class="form-input search-input" 
                       placeholder="Search books..." 
                       value="<?= htmlspecialchars($booksData['search']) ?>">
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= $category['id'] ?>" 
                                <?= $booksData['category'] == $category['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-search"></i>
                    Search
                </button>
            </div>
        </form>
    </div>
    
    <div class="page-actions-right">
        <button class="btn btn-success" data-modal="add-book-modal">
            <i class="fas fa-plus"></i>
            Add Book
        </button>
        <button class="btn btn-outline" onclick="exportData('csv', 'books')">
            <i class="fas fa-download"></i>
            Export CSV
        </button>
        <button class="btn btn-outline" onclick="printReport()">
            <i class="fas fa-print"></i>
            Print List
        </button>
    </div>
</div>

<!-- Books Table -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Books Catalog</h2>
        <div class="card-subtitle">
            Showing <?= count($booksData['books']) ?> of <?= $booksData['totalCount'] ?> books
        </div>
    </div>
    <div class="card-body">
        <?php if (!empty($booksData['books'])): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Category</th>
                            <th>ISBN</th>
                            <th>Copies</th>
                            <th>Available</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($booksData['books'] as $book): ?>
                            <tr>
                                <td>
                                    <div class="book-title">
                                        <strong><?= htmlspecialchars($book['title']) ?></strong>
                                        <?php if ($book['publication_year']): ?>
                                            <small class="text-tertiary">(<?= $book['publication_year'] ?>)</small>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($book['publisher']): ?>
                                        <div class="book-publisher">
                                            <small class="text-secondary">
                                                <i class="fas fa-building"></i>
                                                <?= htmlspecialchars($book['publisher']) ?>
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($book['author']) ?></td>
                                <td>
                                    <span class="badge badge-primary">
                                        <?= htmlspecialchars($book['category_name']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($book['isbn']): ?>
                                        <code><?= htmlspecialchars($book['isbn']) ?></code>
                                    <?php else: ?>
                                        <span class="text-tertiary">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge badge-gray"><?= $book['total_copies'] ?></span>
                                </td>
                                <td>
                                    <?php if ($book['available_copies'] > 0): ?>
                                        <span class="badge badge-success"><?= $book['available_copies'] ?></span>
                                    <?php else: ?>
                                        <span class="badge badge-error">0</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-outline" 
                                                onclick="viewBook(<?= $book['id'] ?>)">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <button class="btn btn-sm btn-primary" 
                                                onclick="editBook(<?= $book['id'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="btn btn-sm btn-error" 
                                                onclick="deleteBook(<?= $book['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($booksData['totalPages'] > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $booksData['totalPages']; $i++): ?>
                        <a href="?page=<?= $i ?><?= $booksData['search'] ? '&search=' . urlencode($booksData['search']) : '' ?><?= $booksData['category'] ? '&category=' . $booksData['category'] : '' ?>" 
                           class="pagination-item <?= $i === $booksData['currentPage'] ? 'active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-book fa-3x"></i>
                </div>
                <h3>No Books Found</h3>
                <p>Start building your library by adding your first book.</p>
                <button class="btn btn-primary" data-modal="add-book-modal">
                    <i class="fas fa-plus"></i>
                    Add First Book
                </button>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add Book Modal -->
<div id="add-book-modal" class="modal-overlay">
    <div class="modal">
        <div class="modal-header">
            <h3 class="modal-title">Add New Book</h3>
            <button class="modal-close">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <form method="POST" data-ajax="true">
            <div class="modal-body">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                
                <div class="form-group">
                    <label for="title" class="form-label required">Title</label>
                    <input type="text" id="title" name="title" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label for="author" class="form-label required">Author</label>
                    <input type="text" id="author" name="author" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label for="category_id" class="form-label required">Category</label>
                    <select id="category_id" name="category_id" class="form-select" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['id'] ?>">
                                <?= htmlspecialchars($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="isbn" class="form-label">ISBN</label>
                    <input type="text" id="isbn" name="isbn" class="form-input" placeholder="978-0-123456-78-9">
                </div>
                
                <div class="form-group">
                    <label for="publisher" class="form-label">Publisher</label>
                    <input type="text" id="publisher" name="publisher" class="form-input">
                </div>
                
                <div class="form-group">
                    <label for="publication_year" class="form-label">Publication Year</label>
                    <input type="number" id="publication_year" name="publication_year" class="form-input" min="1000" max="<?= date('Y') ?>">
                </div>
                
                <div class="form-group">
                    <label for="pages" class="form-label">Number of Pages</label>
                    <input type="number" id="pages" name="pages" class="form-input" min="1">
                </div>
                
                <div class="form-group">
                    <label for="language" class="form-label">Language</label>
                    <select id="language" name="language" class="form-select">
                        <option value="English">English</option>
                        <option value="Kiswahili">Kiswahili</option>
                        <option value="French">French</option>
                        <option value="Arabic">Arabic</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="location" class="form-label">Location</label>
                    <input type="text" id="location" name="location" class="form-input" placeholder="e.g., A-1-001">
                </div>
                
                <div class="form-group">
                    <label for="quantity" class="form-label required">Number of Copies</label>
                    <input type="number" id="quantity" name="quantity" class="form-input" min="1" value="1" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline btn-cancel">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-plus"></i>
                    Add Book
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.page-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.search-form {
    flex: 1;
    max-width: 600px;
}

.search-group {
    display: flex;
    gap: 0.5rem;
}

.search-group .form-input {
    flex: 1;
    min-width: 200px;
}

.search-group .form-select {
    min-width: 150px;
}

.page-actions-right {
    display: flex;
    gap: 0.5rem;
}

.book-title {
    margin-bottom: 0.25rem;
}

.book-publisher {
    margin-top: 0.25rem;
}

.action-buttons {
    display: flex;
    gap: 0.25rem;
}

.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    color: var(--text-tertiary);
}

.empty-icon {
    margin-bottom: 2rem;
    color: var(--text-tertiary);
}

.empty-state h3 {
    color: var(--text-secondary);
    margin-bottom: 1rem;
}

.form-group {
    margin-bottom: 1.5rem;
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
}
</style>

<script>
function viewBook(id) {
    // Implement view book functionality
    window.location.href = `book-details.php?id=${id}`;
}

function editBook(id) {
    // Implement edit book functionality
    window.location.href = `book-edit.php?id=${id}`;
}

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
                    window.location.reload();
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