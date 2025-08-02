<?php
/**
 * Book Edit Page
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';
require_once 'models/Book.php';
require_once 'core/Database.php';
require_once 'core/Security.php';

$currentPage = 'books';
$pageTitle = 'Edit Book';

// Check authentication
Security::requireAuth();

$bookModel = new Book();
$db = Database::getInstance();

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

// Get categories for dropdown
$categories = $db->fetchAll("SELECT * FROM category ORDER BY name");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $bookModel->update($bookId, $_POST);
        $message = 'Book updated successfully';
        $messageType = 'success';
        
        // Refresh book data
        $book = $bookModel->getById($bookId);
    } catch (Exception $e) {
        $message = 'Error updating book: ' . $e->getMessage();
        $messageType = 'error';
    }
}

ob_start();
?>

<?php if (isset($message)): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<div class="page-header">
    <div class="page-header-left">
        <a href="book-details.php?id=<?= $book['id'] ?>" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i>
            Back to Details
        </a>
    </div>
    <div class="page-header-right">
        <a href="books.php" class="btn btn-outline">
            <i class="fas fa-list"></i>
            All Books
        </a>
    </div>
</div>

<div class="grid" style="grid-template-columns: 2fr 1fr; gap: 2rem;">
    <!-- Edit Form -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Edit Book Information</h2>
            <div class="card-subtitle">Update book details and metadata</div>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                
                <div class="form-group">
                    <label for="title" class="form-label required">Title</label>
                    <input type="text" id="title" name="title" class="form-input" 
                           value="<?= htmlspecialchars($book['title']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="author" class="form-label required">Author</label>
                    <input type="text" id="author" name="author" class="form-input" 
                           value="<?= htmlspecialchars($book['author']) ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="category_id" class="form-label required">Category</label>
                    <select id="category_id" name="category_id" class="form-select" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['id'] ?>" 
                                    <?= $book['category_id'] == $category['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="publisher" class="form-label">Publisher</label>
                    <input type="text" id="publisher" name="publisher" class="form-input" 
                           value="<?= htmlspecialchars($book['publisher']) ?>">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="publication_year" class="form-label">Publication Year</label>
                        <input type="number" id="publication_year" name="publication_year" class="form-input" 
                               min="1000" max="<?= date('Y') ?>" value="<?= $book['publication_year'] ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="pages" class="form-label">Number of Pages</label>
                        <input type="number" id="pages" name="pages" class="form-input" 
                               min="1" value="<?= $book['pages'] ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="language" class="form-label">Language</label>
                        <select id="language" name="language" class="form-select">
                            <option value="English" <?= $book['language'] === 'English' ? 'selected' : '' ?>>English</option>
                            <option value="Kiswahili" <?= $book['language'] === 'Kiswahili' ? 'selected' : '' ?>>Kiswahili</option>
                            <option value="French" <?= $book['language'] === 'French' ? 'selected' : '' ?>>French</option>
                            <option value="Arabic" <?= $book['language'] === 'Arabic' ? 'selected' : '' ?>>Arabic</option>
                            <option value="Other" <?= $book['language'] === 'Other' ? 'selected' : '' ?>>Other</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="location" class="form-label">Location</label>
                        <input type="text" id="location" name="location" class="form-input" 
                               placeholder="e.g., A-1-001" value="<?= htmlspecialchars($book['location']) ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description" name="description" class="form-input form-textarea" 
                              rows="4" placeholder="Brief description of the book..."><?= htmlspecialchars($book['description']) ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Update Book
                    </button>
                    <a href="book-details.php?id=<?= $book['id'] ?>" class="btn btn-outline">
                        <i class="fas fa-times"></i>
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Book Copies Management -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Book Copies</h2>
            <div class="card-subtitle"><?= count($book['copies']) ?> copies registered</div>
        </div>
        <div class="card-body">
            <div class="copies-management">
                <!-- Add New Copy -->
                <div class="add-copy-section">
                    <h4>Add New Copy</h4>
                    <form method="POST" action="add-copy.php" class="add-copy-form">
                        <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                        
                        <div class="form-group">
                            <label for="accession_number" class="form-label required">Accession Number</label>
                            <input type="text" id="accession_number" name="accession_number" class="form-input" 
                                   value="<?= $bookModel->getNextAccessionNumber() ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="source_of_accession" class="form-label">Source</label>
                            <select id="source_of_accession" name="source_of_accession" class="form-select">
                                <option value="purchased">Purchased</option>
                                <option value="donated">Donated</option>
                                <option value="government">Government</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        
                        <button type="submit" class="btn btn-success btn-sm">
                            <i class="fas fa-plus"></i>
                            Add Copy
                        </button>
                    </form>
                </div>
                
                <!-- Existing Copies -->
                <div class="existing-copies">
                    <h4>Existing Copies</h4>
                    <?php if (!empty($book['copies'])): ?>
                        <div class="copies-list">
                            <?php foreach ($book['copies'] as $copy): ?>
                                <div class="copy-item">
                                    <div class="copy-info">
                                        <div class="copy-accession">
                                            <strong><?= $copy['accession_number'] ?></strong>
                                        </div>
                                        <div class="copy-meta">
                                            <span class="copy-source"><?= ucfirst($copy['source_of_accession']) ?></span>
                                            <span class="copy-status badge badge-<?= $copy['status'] === 'available' ? 'success' : ($copy['status'] === 'borrowed' ? 'warning' : 'error') ?>">
                                                <?= ucfirst($copy['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    <?php if ($copy['status'] === 'available'): ?>
                                        <button class="btn btn-sm btn-error" onclick="deleteCopy(<?= $copy['id'] ?>)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-copy"></i>
                            <p>No copies registered</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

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

.form-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}

.form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
    padding-top: 1rem;
    border-top: 1px solid var(--border-color);
}

.copies-management {
    display: grid;
    gap: 2rem;
}

.add-copy-section {
    padding: 1rem;
    background: var(--bg-secondary);
    border-radius: 0.5rem;
    border: 1px solid var(--border-color);
}

.add-copy-section h4 {
    margin-bottom: 1rem;
    color: var(--text-primary);
}

.existing-copies h4 {
    margin-bottom: 1rem;
    color: var(--text-primary);
}

.copies-list {
    display: grid;
    gap: 0.75rem;
}

.copy-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem;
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
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.copy-source {
    color: var(--text-tertiary);
}

.empty-state {
    text-align: center;
    padding: 2rem;
    color: var(--text-tertiary);
}

.empty-state i {
    font-size: 2rem;
    margin-bottom: 0.5rem;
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
    
    .form-row {
        grid-template-columns: 1fr;
    }
    
    .form-actions {
        flex-direction: column;
    }
}
</style>

<script>
function deleteCopy(copyId) {
    if (confirm('Are you sure you want to delete this copy? This action cannot be undone.')) {
        fetch(`delete-copy.php?id=${copyId}`, {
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