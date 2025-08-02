<?php
/**
 * Return Books Page
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';
require_once 'controllers/BorrowController.php';
require_once 'models/Return.php';
require_once 'core/Security.php';

$currentPage = 'return';
$pageTitle = 'Return Books';

$borrowController = new BorrowController();
$returnModel = new Return();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'return') {
        $result = $borrowController->returnBook($_POST);
        $message = $result['message'];
        $messageType = $result['success'] ? 'success' : 'error';
    }
}

// Get data
$borrowedBooks = $borrowController->index();
$recentReturns = $returnModel->getAllReturns(1, 10);
$returnStats = $returnModel->getStats();

ob_start();
?>

<?php if (isset($message)): ?>
    <div class="alert alert-<?= $messageType ?>">
        <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
        <?= htmlspecialchars($message) ?>
    </div>
<?php endif; ?>

<!-- Return Statistics -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-undo"></i>
            </div>
        </div>
        <div class="stat-value"><?= number_format($returnStats['total_returns']) ?></div>
        <div class="stat-label">Total Returns</div>
        <div class="stat-change positive">
            <i class="fas fa-arrow-up"></i>
            <span>All time</span>
        </div>
    </div>
    
    <div class="stat-card secondary">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-calendar-day"></i>
            </div>
        </div>
        <div class="stat-value"><?= number_format($returnStats['returned_today']) ?></div>
        <div class="stat-label">Returned Today</div>
        <div class="stat-change positive">
            <i class="fas fa-clock"></i>
            <span>Today</span>
        </div>
    </div>
    
    <div class="stat-card warning">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
        </div>
        <div class="stat-value"><?= number_format($returnStats['late_returns']) ?></div>
        <div class="stat-label">Late Returns</div>
        <div class="stat-change negative">
            <i class="fas fa-clock"></i>
            <span>Overdue</span>
        </div>
    </div>
    
    <div class="stat-card success">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-money-bill"></i>
            </div>
        </div>
        <div class="stat-value">TSH <?= number_format($returnStats['total_fines']) ?></div>
        <div class="stat-label">Total Fines</div>
        <div class="stat-change positive">
            <i class="fas fa-coins"></i>
            <span>Collected</span>
        </div>
    </div>
</div>

<div class="grid" style="grid-template-columns: 1fr 1fr; gap: 2rem;">
    <!-- Return Book Form -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Return Book</h2>
            <div class="card-subtitle">Process book returns and calculate fines</div>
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
                                    data-borrow-date="<?= $borrowed['created_at'] ?>"
                                    class="<?= $borrowed['status'] === 'overdue' ? 'overdue' : '' ?>">
                                <?= htmlspecialchars($borrowed['title']) ?> - 
                                <?= htmlspecialchars($borrowed['borrower_name']) ?>
                                (Due: <?= date('M j, Y', strtotime($borrowed['due_date'])) ?>)
                                <?php if ($borrowed['status'] === 'overdue'): ?>
                                    - OVERDUE
                                <?php endif; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div id="return-details" class="return-details" style="display: none;">
                    <div class="borrowed-info">
                        <div class="info-row">
                            <div class="info-item">
                                <strong>Borrower:</strong> <span id="borrower-name">-</span>
                            </div>
                            <div class="info-item">
                                <strong>Borrow Date:</strong> <span id="borrow-date">-</span>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-item">
                                <strong>Due Date:</strong> <span id="due-date">-</span>
                            </div>
                            <div class="info-item">
                                <strong>Status:</strong> <span id="status-badge">-</span>
                            </div>
                        </div>
                        <div class="info-row">
                            <div class="info-item">
                                <strong>Days Borrowed:</strong> <span id="days-borrowed">-</span>
                            </div>
                            <div class="info-item">
                                <strong>Days Overdue:</strong> <span id="days-overdue">-</span>
                            </div>
                        </div>
                    </div>
                    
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
                               step="100" 
                               value="0"
                               placeholder="0">
                        <div class="form-help">
                            Standard fine: TSH 500 per day overdue
                        </div>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-secondary w-full">
                    <i class="fas fa-undo"></i>
                    Process Return
                </button>
            </form>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Quick Actions</h2>
        </div>
        <div class="card-body">
            <div class="quick-actions">
                <button class="btn btn-primary w-full mb-3" onclick="showOverdueBooks()">
                    <i class="fas fa-exclamation-triangle"></i>
                    View Overdue Books
                </button>
                <button class="btn btn-accent w-full mb-3" onclick="generateReturnReport()">
                    <i class="fas fa-chart-line"></i>
                    Return Report
                </button>
                <button class="btn btn-success w-full mb-3" onclick="exportReturns()">
                    <i class="fas fa-download"></i>
                    Export Returns
                </button>
                <button class="btn btn-outline w-full" onclick="printReturnSlip()">
                    <i class="fas fa-print"></i>
                    Print Return Slip
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Recent Returns -->
<div class="card" style="margin-top: 2rem;">
    <div class="card-header">
        <h2 class="card-title">Recent Returns</h2>
        <div class="card-actions">
            <button class="btn btn-outline btn-sm" onclick="refreshReturns()">
                <i class="fas fa-refresh"></i>
                Refresh
            </button>
        </div>
    </div>
    <div class="card-body">
        <?php if (!empty($recentReturns['returns'])): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Book</th>
                            <th>Borrower</th>
                            <th>Return Date</th>
                            <th>Days Late</th>
                            <th>Fine</th>
                            <th>Condition</th>
                            <th>Returned By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentReturns['returns'] as $return): ?>
                            <tr>
                                <td>
                                    <div class="book-info">
                                        <strong><?= htmlspecialchars($return['title']) ?></strong>
                                        <div class="book-meta">
                                            <span class="author"><?= htmlspecialchars($return['author']) ?></span>
                                            <span class="accession">(<?= $return['accession_number'] ?>)</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="borrower-info">
                                        <strong><?= htmlspecialchars($return['borrower_name']) ?></strong>
                                        <div class="borrower-meta">
                                            <span class="borrower-number"><?= $return['borrower_number'] ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><?= date('M j, Y g:i A', strtotime($return['created_at'])) ?></td>
                                <td>
                                    <?php if ($return['days_late'] > 0): ?>
                                        <span class="badge badge-error"><?= $return['days_late'] ?> days</span>
                                    <?php else: ?>
                                        <span class="badge badge-success">On time</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($return['fine_amount'] > 0): ?>
                                        <span class="fine-amount">TSH <?= number_format($return['fine_amount']) ?></span>
                                    <?php else: ?>
                                        <span class="text-tertiary">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($return['condition_notes']): ?>
                                        <span class="condition-note" title="<?= htmlspecialchars($return['condition_notes']) ?>">
                                            <i class="fas fa-info-circle"></i>
                                            Notes
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-success">Good</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($return['returned_by_name']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-undo fa-3x"></i>
                </div>
                <h3>No Returns Yet</h3>
                <p>Book returns will appear here once processed.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.return-details {
    background: var(--bg-secondary);
    padding: 1.5rem;
    border-radius: 0.75rem;
    margin-bottom: 1.5rem;
    border: 1px solid var(--border-color);
}

.borrowed-info {
    margin-bottom: 1.5rem;
}

.info-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
    margin-bottom: 0.75rem;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.5rem;
    background: var(--bg-primary);
    border-radius: 0.5rem;
    border: 1px solid var(--border-color);
}

.info-item strong {
    color: var(--text-secondary);
    font-size: 0.875rem;
}

.info-item span {
    color: var(--text-primary);
    font-weight: 500;
}

.quick-actions .btn {
    justify-content: flex-start;
}

.book-info, .borrower-info {
    line-height: 1.4;
}

.book-meta, .borrower-meta {
    font-size: 0.875rem;
    color: var(--text-tertiary);
    margin-top: 0.25rem;
}

.fine-amount {
    color: var(--error-600);
    font-weight: 600;
}

.condition-note {
    color: var(--warning-600);
    cursor: help;
}

.w-full {
    width: 100%;
}

.mb-3 {
    margin-bottom: 1rem;
}

@media (max-width: 768px) {
    .grid {
        grid-template-columns: 1fr !important;
    }
    
    .info-row {
        grid-template-columns: 1fr;
    }
}
</style>

<script>
// Handle return book selection
document.getElementById('borrow_select').addEventListener('change', function() {
    const returnDetails = document.getElementById('return-details');
    const borrowerName = document.getElementById('borrower-name');
    const borrowDate = document.getElementById('borrow-date');
    const dueDate = document.getElementById('due-date');
    const statusBadge = document.getElementById('status-badge');
    const daysBorrowed = document.getElementById('days-borrowed');
    const daysOverdue = document.getElementById('days-overdue');
    const fineAmount = document.getElementById('fine_amount');
    
    if (this.value) {
        const selectedOption = this.options[this.selectedIndex];
        const borrower = selectedOption.getAttribute('data-borrower');
        const due = selectedOption.getAttribute('data-due');
        const borrowDateStr = selectedOption.getAttribute('data-borrow-date');
        const isOverdue = selectedOption.classList.contains('overdue');
        
        const borrowDateObj = new Date(borrowDateStr);
        const dueDateObj = new Date(due);
        const today = new Date();
        
        const daysBorrowedCount = Math.ceil((today - borrowDateObj) / (1000 * 60 * 60 * 24));
        const daysOverdueCount = Math.max(0, Math.ceil((today - dueDateObj) / (1000 * 60 * 60 * 24)));
        
        borrowerName.textContent = borrower;
        borrowDate.textContent = borrowDateObj.toLocaleDateString();
        dueDate.textContent = dueDateObj.toLocaleDateString();
        daysBorrowed.textContent = daysBorrowedCount + ' days';
        daysOverdue.textContent = daysOverdueCount > 0 ? daysOverdueCount + ' days' : 'None';
        
        if (isOverdue) {
            statusBadge.innerHTML = '<span class="badge badge-error">Overdue</span>';
            fineAmount.value = daysOverdueCount * 500; // 500 TSH per day
        } else {
            statusBadge.innerHTML = '<span class="badge badge-success">On Time</span>';
            fineAmount.value = 0;
        }
        
        returnDetails.style.display = 'block';
    } else {
        returnDetails.style.display = 'none';
    }
});

// Quick action functions
function showOverdueBooks() {
    window.location.href = 'reports.php?type=overdue';
}

function generateReturnReport() {
    window.location.href = 'reports.php?type=returns';
}

function exportReturns() {
    window.open('export.php?type=returns&format=csv', '_blank');
}

function printReturnSlip() {
    window.print();
}

function refreshReturns() {
    window.location.reload();
}
</script>

<?php
$content = ob_get_clean();
require_once 'views/layout.php';
?>