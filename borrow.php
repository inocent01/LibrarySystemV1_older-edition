<?php
/**
 * Borrow Books Page
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';
require_once 'controllers/BorrowController.php';
require_once 'core/Security.php';

$currentPage = 'borrow';
$pageTitle = 'Borrow Books';

$borrowController = new BorrowController();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'borrow') {
        $result = $borrowController->store($_POST);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    } elseif (isset($_POST['action']) && $_POST['action'] === 'return') {
        $result = $borrowController->returnBook($_POST);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    }
}

// Get data for forms
$borrowData = $borrowController->create();
$borrowedBooks = $borrowController->index();

ob_start();
?>

<?php if (isset($message)): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<div class="grid" style="grid-template-columns: 1fr 1fr; gap: 2rem;">
    <!-- Borrow Book Form -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Borrow Book</h2>
            <div class="card-subtitle">Issue a book to a student or teacher</div>
        </div>
        <div class="card-body">
            <form method="POST" id="borrow-form">
                <input type="hidden" name="action" value="borrow">
                <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                
                <div class="form-group">
                    <label for="book_select" class="form-label required">Select Book</label>
                    <select id="book_select" name="register_id" class="form-select" required>
                        <option value="">Choose a book...</option>
                        <?php foreach ($borrowData['books'] as $book): ?>
                            <option value="<?= $book['register_id'] ?>" 
                                    data-title="<?= htmlspecialchars($book['title']) ?>"
                                    data-author="<?= htmlspecialchars($book['author']) ?>">
                                <?= htmlspecialchars($book['title']) ?> by <?= htmlspecialchars($book['author']) ?> 
                                (Acc: <?= $book['accession_number'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="borrower_type" class="form-label required">Borrower Type</label>
                    <select id="borrower_type" name="borrower_type" class="form-select" required>
                        <option value="">Select type...</option>
                        <option value="student">Student</option>
                        <option value="teacher">Teacher</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="borrower_id" class="form-label required">Borrower</label>
                    <select id="borrower_id" name="borrower_id" class="form-select" required>
                        <option value="">Select borrower type first...</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="due_date" class="form-label required">Due Date</label>
                    <input type="date" 
                           id="due_date" 
                           name="due_date" 
                           class="form-input" 
                           value="<?= date('Y-m-d', strtotime('+14 days')) ?>" 
                           min="<?= date('Y-m-d', strtotime('+1 day')) ?>" 
                           required>
                </div>
                
                <div class="form-group">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea id="notes" name="notes" class="form-input form-textarea" rows="3" 
                              placeholder="Optional notes..."></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary w-full">
                    <i class="fas fa-hand-holding"></i>
                    Borrow Book
                </button>
            </form>
        </div>
    </div>
    
    <!-- Return Book Form -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Return Book</h2>
            <div class="card-subtitle">Process book returns</div>
        </div>
        <div class="card-body">
            <form method="POST" id="return-form">
                <input type="hidden" name="action" value="return">
                <input type="hidden" name="csrf_token" value="<?= Security::generateCSRFToken() ?>">
                
                <div class="form-group">
                    <label for="borrow_select" class="form-label required">Select Borrowed Book</label>
                    <select id="borrow_select" name="borrow_id" class="form-select" required>
                        <option value="">Choose a borrowed book...</option>
                        <?php foreach ($borrowedBooks['borrowed'] as $borrowed): ?>
                            <option value="<?= $borrowed['id'] ?>"
                                    data-borrower="<?= htmlspecialchars($borrowed['borrower_name']) ?>"
                                    data-due="<?= $borrowed['due_date'] ?>"
                                    class="<?= $borrowed['status'] === 'overdue' ? 'overdue' : '' ?>">
                                <?= htmlspecialchars($borrowed['title']) ?> - 
                                <?= htmlspecialchars($borrowed['borrower_name']) ?>
                                (Due: <?= date('M j, Y', strtotime($borrowed['due_date'])) ?>)
                                <?php if ($borrowed['status'] === 'overdue'): ?>
                                    <span class="overdue-mark">OVERDUE</span>
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div id="return-details" class="return-details" style="display: none;">
                    <div class="form-group">
                        <label for="condition_notes" class="form-label">Book Condition</label>
                        <textarea id="condition_notes" name="condition_notes" class="form-input form-textarea" 
                                  rows="3" placeholder="Note any damage or condition issues..."></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="fine_amount" class="form-label">Fine Amount (TSH)</label>
                        <input type="number" 
                               id="fine_amount" 
                               name="fine_amount" 
                               class="form-input" 
                               min="0" 
                               step="0.01" 
                               value="0"
                               placeholder="0.00">
                    </div>
                    
                    <div class="borrowed-info">
                        <div class="info-item">
                            <strong>Borrower:</strong> <span id="borrower-name">-</span>
                        </div>
                        <div class="info-item">
                            <strong>Due Date:</strong> <span id="due-date">-</span>
                        </div>
                        <div class="info-item">
                            <strong>Status:</strong> <span id="status-badge">-</span>
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-secondary w-full">
                    <i class="fas fa-undo"></i>
                    Return Book
                </button>
            </form>
        </div>
    </div>
</div>

<!-- Currently Borrowed Books -->
<div class="card" style="margin-top: 2rem;">
    <div class="card-header">
        <h2 class="card-title">Currently Borrowed Books</h2>
        <div class="card-subtitle">
            <?= $borrowedBooks['totalCount'] ?> books currently borrowed
        </div>
    </div>
    <div class="card-body">
        <?php if (!empty($borrowedBooks['borrowed'])): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Book</th>
                            <th>Borrower</th>
                            <th>Borrow Date</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($borrowedBooks['borrowed'] as $borrowed): ?>
                            <tr class="<?= $borrowed['status'] === 'overdue' ? 'overdue-row' : '' ?>">
                                <td>
                                    <div class="book-info">
                                        <strong><?= htmlspecialchars($borrowed['title']) ?></strong>
                                        <div class="book-meta">
                                            <span class="author"><?= htmlspecialchars($borrowed['author']) ?></span>
                                            <span class="accession">(<?= $borrowed['accession_number'] ?>)</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="borrower-info">
                                        <strong><?= htmlspecialchars($borrowed['borrower_name']) ?></strong>
                                        <div class="borrower-meta">
                                            <span class="badge badge-<?= $borrowed['borrower_type'] === 'student' ? 'primary' : 'secondary' ?>">
                                                <?= ucfirst($borrowed['borrower_type']) ?>
                                            </span>
                                            <span class="borrower-number"><?= $borrowed['borrower_number'] ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><?= date('M j, Y', strtotime($borrowed['created_at'])) ?></td>
                                <td><?= date('M j, Y', strtotime($borrowed['due_date'])) ?></td>
                                <td>
                                    <?php if ($borrowed['status'] === 'overdue'): ?>
                                        <span class="badge badge-error">
                                            <i class="fas fa-exclamation-triangle"></i>
                                            Overdue
                                        </span>
                                    <?php elseif ($borrowed['status'] === 'due_today'): ?>
                                        <span class="badge badge-warning">
                                            <i class="fas fa-clock"></i>
                                            Due Today
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-success">
                                            <i class="fas fa-check"></i>
                                            Active
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-sm btn-secondary" 
                                                onclick="quickReturn(<?= $borrowed['id'] ?>)">
                                            <i class="fas fa-undo"></i>
                                            Return
                                        </button>
                                        <button class="btn btn-sm btn-outline" 
                                                onclick="extendDueDate(<?= $borrowed['id'] ?>)">
                                            <i class="fas fa-calendar-plus"></i>
                                            Extend
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-hand-holding fa-3x"></i>
                </div>
                <h3>No Books Currently Borrowed</h3>
                <p>All books are available in the library.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.borrowed-info {
    background: var(--bg-secondary);
    padding: 1rem;
    border-radius: 0.5rem;
    margin-top: 1rem;
}

.info-item {
    margin-bottom: 0.5rem;
}

.info-item:last-child {
    margin-bottom: 0;
}

.return-details {
    background: var(--bg-secondary);
    padding: 1rem;
    border-radius: 0.5rem;
    margin-bottom: 1rem;
}

.book-info, .borrower-info {
    line-height: 1.4;
}

.book-meta, .borrower-meta {
    font-size: 0.875rem;
    color: var(--text-tertiary);
    margin-top: 0.25rem;
}

.book-meta .author {
    color: var(--text-secondary);
}

.book-meta .accession {
    color: var(--text-tertiary);
}

.borrower-meta {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.overdue-row {
    background-color: rgba(239, 68, 68, 0.05);
}

.overdue-mark {
    color: var(--error-600);
    font-weight: bold;
    font-size: 0.75rem;
}

.w-full {
    width: 100%;
}

.action-buttons {
    display: flex;
    gap: 0.25rem;
}

.empty-state {
    text-align: center;
    padding: 3rem;
    color: var(--text-tertiary);
}

.empty-icon {
    margin-bottom: 1rem;
}

@media (max-width: 768px) {
    .grid {
        grid-template-columns: 1fr !important;
    }
    
    .action-buttons {
        flex-direction: column;
    }
}
</style>

<script>
// Students and teachers data for dynamic dropdown
const students = <?= json_encode($borrowData['students']) ?>;
const teachers = <?= json_encode($borrowData['teachers']) ?>;

// Handle borrower type change
document.getElementById('borrower_type').addEventListener('change', function() {
    const borrowerSelect = document.getElementById('borrower_id');
    const borrowerType = this.value;
    
    // Clear existing options
    borrowerSelect.innerHTML = '<option value="">Select ' + borrowerType + '...</option>';
    
    if (borrowerType === 'student') {
        students.forEach(student => {
            const option = document.createElement('option');
            option.value = student.id;
            option.textContent = `${student.firstname} ${student.lastname} (${student.admission_number})`;
            borrowerSelect.appendChild(option);
        });
    } else if (borrowerType === 'teacher') {
        teachers.forEach(teacher => {
            const option = document.createElement('option');
            option.value = teacher.id;
            option.textContent = `${teacher.firstname} ${teacher.lastname} (${teacher.employee_number})`;
            borrowerSelect.appendChild(option);
        });
    }
});

// Handle return book selection
document.getElementById('borrow_select').addEventListener('change', function() {
    const returnDetails = document.getElementById('return-details');
    const borrowerName = document.getElementById('borrower-name');
    const dueDate = document.getElementById('due-date');
    const statusBadge = document.getElementById('status-badge');
    
    if (this.value) {
        const selectedOption = this.options[this.selectedIndex];
        const borrower = selectedOption.getAttribute('data-borrower');
        const due = selectedOption.getAttribute('data-due');
        const isOverdue = selectedOption.classList.contains('overdue');
        
        borrowerName.textContent = borrower;
        dueDate.textContent = new Date(due).toLocaleDateString();
        
        if (isOverdue) {
            statusBadge.innerHTML = '<span class="badge badge-error">Overdue</span>';
            // Calculate fine for overdue books
            const daysOverdue = Math.ceil((new Date() - new Date(due)) / (1000 * 60 * 60 * 24));
            document.getElementById('fine_amount').value = daysOverdue * 500; // 500 TSH per day
        } else {
            statusBadge.innerHTML = '<span class="badge badge-success">On Time</span>';
            document.getElementById('fine_amount').value = 0;
        }
        
        returnDetails.style.display = 'block';
    } else {
        returnDetails.style.display = 'none';
    }
});

// Quick return function
function quickReturn(borrowId) {
    document.getElementById('borrow_select').value = borrowId;
    document.getElementById('borrow_select').dispatchEvent(new Event('change'));
    document.getElementById('return-form').scrollIntoView({ behavior: 'smooth' });
}

// Extend due date function
function extendDueDate(borrowId) {
    const newDueDate = prompt('Enter new due date (YYYY-MM-DD):');
    if (newDueDate && /^\d{4}-\d{2}-\d{2}$/.test(newDueDate)) {
        fetch('extend-due-date.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({
                borrow_id: borrowId,
                new_due_date: newDueDate,
                csrf_token: document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification(data.message, 'success');
                setTimeout(() => window.location.reload(), 1000);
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