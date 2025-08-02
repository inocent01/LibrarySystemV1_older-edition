<?php
/**
 * Reports Page
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';
require_once 'controllers/DashboardController.php';
require_once 'models/Book.php';
require_once 'models/Borrow.php';
require_once 'models/Return.php';
require_once 'models/Student.php';
require_once 'models/Teacher.php';
require_once 'core/Security.php';

$currentPage = 'reports';
$pageTitle = 'Reports & Analytics';

$dashboardController = new DashboardController();
$bookModel = new Book();
$borrowModel = new Borrow();
$returnModel = new Return();
$studentModel = new Student();
$teacherModel = new Teacher();

// Get report type
$reportType = $_GET['type'] ?? 'overview';
$startDate = $_GET['start_date'] ?? date('Y-m-01');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Get data based on report type
$reportData = [];
switch ($reportType) {
    case 'overview':
        $reportData = $dashboardController->getDashboardStats();
        break;
    case 'borrowed':
        $reportData = $borrowModel->getAllBorrowed();
        break;
    case 'returned':
        $reportData = $returnModel->getByDateRange($startDate, $endDate);
        break;
    case 'overdue':
        $reportData = $borrowModel->getOverdueBooks();
        break;
    case 'popular':
        $reportData = $bookModel->getMostBorrowed(20);
        break;
    case 'students':
        $reportData = $studentModel->getStats();
        break;
    case 'teachers':
        $reportData = $teacherModel->getStats();
        break;
}

ob_start();
?>

<!-- Report Header -->
<div class="report-header">
    <div class="report-title">
        <h1><?= ucfirst(str_replace('_', ' ', $reportType)) ?> Report</h1>
        <p>Generated on <?= date('F j, Y \a\t g:i A') ?></p>
    </div>
    <div class="report-actions">
        <button class="btn btn-outline" onclick="window.print()">
            <i class="fas fa-print"></i>
            Print Report
        </button>
        <button class="btn btn-success" onclick="exportReport('csv')">
            <i class="fas fa-download"></i>
            Export CSV
        </button>
        <button class="btn btn-error" onclick="exportReport('pdf')">
            <i class="fas fa-file-pdf"></i>
            Export PDF
        </button>
    </div>
</div>

<!-- Report Navigation -->
<div class="report-nav">
    <div class="report-tabs">
        <a href="?type=overview" class="report-tab <?= $reportType === 'overview' ? 'active' : '' ?>">
            <i class="fas fa-chart-pie"></i>
            Overview
        </a>
        <a href="?type=borrowed" class="report-tab <?= $reportType === 'borrowed' ? 'active' : '' ?>">
            <i class="fas fa-hand-holding"></i>
            Borrowed Books
        </a>
        <a href="?type=returned" class="report-tab <?= $reportType === 'returned' ? 'active' : '' ?>">
            <i class="fas fa-undo"></i>
            Returned Books
        </a>
        <a href="?type=overdue" class="report-tab <?= $reportType === 'overdue' ? 'active' : '' ?>">
            <i class="fas fa-exclamation-triangle"></i>
            Overdue Books
        </a>
        <a href="?type=popular" class="report-tab <?= $reportType === 'popular' ? 'active' : '' ?>">
            <i class="fas fa-star"></i>
            Popular Books
        </a>
        <a href="?type=students" class="report-tab <?= $reportType === 'students' ? 'active' : '' ?>">
            <i class="fas fa-user-graduate"></i>
            Students
        </a>
        <a href="?type=teachers" class="report-tab <?= $reportType === 'teachers' ? 'active' : '' ?>">
            <i class="fas fa-chalkboard-teacher"></i>
            Teachers
        </a>
    </div>
    
    <?php if (in_array($reportType, ['returned', 'borrowed'])): ?>
        <div class="date-filter">
            <form method="GET" class="date-form">
                <input type="hidden" name="type" value="<?= $reportType ?>">
                <div class="date-group">
                    <label for="start_date">From:</label>
                    <input type="date" id="start_date" name="start_date" value="<?= $startDate ?>" class="form-input">
                    <label for="end_date">To:</label>
                    <input type="date" id="end_date" name="end_date" value="<?= $endDate ?>" class="form-input">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i>
                        Filter
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<!-- Report Content -->
<div class="report-content">
    <?php if ($reportType === 'overview'): ?>
        <!-- Overview Report -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-book"></i>
                    </div>
                </div>
                <div class="stat-value"><?= number_format($reportData['books']['total_books']) ?></div>
                <div class="stat-label">Total Books</div>
                <div class="stat-change positive">
                    <span><?= number_format($reportData['books']['total_copies']) ?> copies</span>
                </div>
            </div>
            
            <div class="stat-card secondary">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-hand-holding"></i>
                    </div>
                </div>
                <div class="stat-value"><?= number_format($reportData['borrow']['total_borrowed']) ?></div>
                <div class="stat-label">Currently Borrowed</div>
                <div class="stat-change">
                    <span><?= $reportData['borrow']['borrowed_today'] ?> today</span>
                </div>
            </div>
            
            <div class="stat-card warning">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                </div>
                <div class="stat-value"><?= number_format($reportData['borrow']['overdue_books']) ?></div>
                <div class="stat-label">Overdue Books</div>
                <div class="stat-change negative">
                    <span><?= $reportData['borrow']['due_today'] ?> due today</span>
                </div>
            </div>
            
            <div class="stat-card success">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="stat-value"><?= number_format($reportData['students']['total_students']) ?></div>
                <div class="stat-label">Active Students</div>
                <div class="stat-change positive">
                    <span><?= number_format($reportData['teachers']['total_teachers']) ?> teachers</span>
                </div>
            </div>
        </div>
        
        <!-- Charts Section -->
        <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2rem;">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Library Usage Trends</h3>
                </div>
                <div class="card-body">
                    <div class="chart-placeholder">
                        <i class="fas fa-chart-line fa-3x"></i>
                        <p>Monthly borrowing trends would be displayed here</p>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Book Categories Distribution</h3>
                </div>
                <div class="card-body">
                    <div class="chart-placeholder">
                        <i class="fas fa-chart-pie fa-3x"></i>
                        <p>Category distribution chart would be displayed here</p>
                    </div>
                </div>
            </div>
        </div>
        
    <?php elseif ($reportType === 'borrowed'): ?>
        <!-- Borrowed Books Report -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Currently Borrowed Books</h3>
                <div class="card-subtitle"><?= count($reportData['borrowed']) ?> books currently borrowed</div>
            </div>
            <div class="card-body">
                <?php if (!empty($reportData['borrowed'])): ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Book Title</th>
                                    <th>Author</th>
                                    <th>Borrower</th>
                                    <th>Borrow Date</th>
                                    <th>Due Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportData['borrowed'] as $item): ?>
                                    <tr class="<?= $item['status'] === 'overdue' ? 'overdue-row' : '' ?>">
                                        <td><?= htmlspecialchars($item['title']) ?></td>
                                        <td><?= htmlspecialchars($item['author']) ?></td>
                                        <td>
                                            <?= htmlspecialchars($item['borrower_name']) ?>
                                            <br><small>(<?= $item['borrower_number'] ?>)</small>
                                        </td>
                                        <td><?= date('M j, Y', strtotime($item['created_at'])) ?></td>
                                        <td><?= date('M j, Y', strtotime($item['due_date'])) ?></td>
                                        <td>
                                            <span class="badge badge-<?= $item['status'] === 'overdue' ? 'error' : ($item['status'] === 'due_today' ? 'warning' : 'success') ?>">
                                                <?= ucfirst(str_replace('_', ' ', $item['status'])) ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-hand-holding fa-3x"></i>
                        <h3>No Books Currently Borrowed</h3>
                        <p>All books are available in the library.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
    <?php elseif ($reportType === 'overdue'): ?>
        <!-- Overdue Books Report -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Overdue Books</h3>
                <div class="card-subtitle"><?= count($reportData) ?> books are overdue</div>
            </div>
            <div class="card-body">
                <?php if (!empty($reportData)): ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Book Title</th>
                                    <th>Author</th>
                                    <th>Borrower</th>
                                    <th>Due Date</th>
                                    <th>Days Overdue</th>
                                    <th>Fine (TSH)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportData as $item): ?>
                                    <tr class="overdue-row">
                                        <td><?= htmlspecialchars($item['title']) ?></td>
                                        <td><?= htmlspecialchars($item['author']) ?></td>
                                        <td>
                                            <?= htmlspecialchars($item['borrower_name']) ?>
                                            <br><small>(<?= $item['borrower_number'] ?>)</small>
                                        </td>
                                        <td><?= date('M j, Y', strtotime($item['due_date'])) ?></td>
                                        <td>
                                            <span class="badge badge-error"><?= $item['days_overdue'] ?> days</span>
                                        </td>
                                        <td class="fine-amount">
                                            <?= number_format($item['days_overdue'] * 500) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="report-summary">
                        <div class="summary-item">
                            <strong>Total Overdue Books:</strong> <?= count($reportData) ?>
                        </div>
                        <div class="summary-item">
                            <strong>Total Potential Fines:</strong> TSH <?= number_format(array_sum(array_column($reportData, 'days_overdue')) * 500) ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-check-circle fa-3x text-success"></i>
                        <h3>No Overdue Books</h3>
                        <p>All borrowed books are returned on time or still within due date.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
    <?php elseif ($reportType === 'popular'): ?>
        <!-- Popular Books Report -->
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Most Popular Books</h3>
                <div class="card-subtitle">Books ranked by borrowing frequency</div>
            </div>
            <div class="card-body">
                <?php if (!empty($reportData)): ?>
                    <div class="table-container">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Rank</th>
                                    <th>Book Title</th>
                                    <th>Author</th>
                                    <th>Times Borrowed</th>
                                    <th>Popularity</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportData as $index => $book): ?>
                                    <tr>
                                        <td>
                                            <span class="rank-badge rank-<?= $index + 1 ?>"><?= $index + 1 ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($book['title']) ?></td>
                                        <td><?= htmlspecialchars($book['author']) ?></td>
                                        <td>
                                            <span class="badge badge-primary"><?= $book['borrow_count'] ?></span>
                                        </td>
                                        <td>
                                            <div class="popularity-bar">
                                                <div class="popularity-fill" style="width: <?= ($book['borrow_count'] / max(1, $reportData[0]['borrow_count'])) * 100 ?>%"></div>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-star fa-3x"></i>
                        <h3>No Borrowing Data</h3>
                        <p>Start borrowing books to see popularity statistics.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<style>
.report-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--border-color);
}

.report-title h1 {
    margin: 0;
    color: var(--text-primary);
    font-size: 2rem;
}

.report-title p {
    margin: 0.5rem 0 0 0;
    color: var(--text-tertiary);
}

.report-actions {
    display: flex;
    gap: 0.5rem;
}

.report-nav {
    background: var(--bg-primary);
    border: 1px solid var(--border-color);
    border-radius: 0.75rem;
    padding: 1rem;
    margin-bottom: 2rem;
}

.report-tabs {
    display: flex;
    gap: 0.5rem;
    flex-wrap: wrap;
    margin-bottom: 1rem;
}

.report-tab {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1rem;
    border-radius: 0.5rem;
    text-decoration: none;
    color: var(--text-secondary);
    background: var(--bg-secondary);
    border: 1px solid var(--border-color);
    transition: all var(--transition-fast);
    font-size: 0.875rem;
    font-weight: 500;
}

.report-tab:hover {
    background: var(--bg-tertiary);
    color: var(--text-primary);
}

.report-tab.active {
    background: var(--primary-500);
    color: white;
    border-color: var(--primary-500);
}

.date-filter {
    border-top: 1px solid var(--border-color);
    padding-top: 1rem;
}

.date-form {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.date-group {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.date-group label {
    font-size: 0.875rem;
    color: var(--text-secondary);
    white-space: nowrap;
}

.date-group .form-input {
    width: 150px;
}

.report-content {
    min-height: 400px;
}

.chart-placeholder {
    text-align: center;
    padding: 4rem 2rem;
    color: var(--text-tertiary);
    background: var(--bg-secondary);
    border-radius: 0.5rem;
    border: 2px dashed var(--border-color);
}

.chart-placeholder i {
    margin-bottom: 1rem;
}

.overdue-row {
    background-color: rgba(239, 68, 68, 0.05);
}

.fine-amount {
    color: var(--error-600);
    font-weight: 600;
}

.report-summary {
    display: flex;
    justify-content: space-around;
    margin-top: 2rem;
    padding: 1rem;
    background: var(--bg-secondary);
    border-radius: 0.5rem;
    border: 1px solid var(--border-color);
}

.summary-item {
    text-align: center;
    color: var(--text-secondary);
}

.rank-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    font-weight: 600;
    color: white;
}

.rank-1 { background: #ffd700; color: #000; }
.rank-2 { background: #c0c0c0; color: #000; }
.rank-3 { background: #cd7f32; color: #fff; }
.rank-badge:not(.rank-1):not(.rank-2):not(.rank-3) {
    background: var(--gray-500);
}

.popularity-bar {
    width: 100%;
    height: 20px;
    background: var(--bg-secondary);
    border-radius: 10px;
    overflow: hidden;
    position: relative;
}

.popularity-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--primary-500), var(--secondary-500));
    transition: width 1s ease-in-out;
}

@media (max-width: 768px) {
    .report-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 1rem;
    }
    
    .report-actions {
        width: 100%;
        justify-content: center;
    }
    
    .report-tabs {
        flex-direction: column;
    }
    
    .date-form {
        flex-direction: column;
        align-items: stretch;
    }
    
    .date-group {
        flex-wrap: wrap;
    }
}

@media print {
    .report-actions,
    .report-nav {
        display: none !important;
    }
    
    .report-header {
        border-bottom: 2px solid #000;
    }
    
    .card {
        border: 1px solid #000;
        break-inside: avoid;
    }
}
</style>

<script>
function exportReport(format) {
    const reportType = '<?= $reportType ?>';
    const startDate = '<?= $startDate ?>';
    const endDate = '<?= $endDate ?>';
    
    const url = `export.php?type=${reportType}&format=${format}&start_date=${startDate}&end_date=${endDate}`;
    window.open(url, '_blank');
}
</script>

<?php
$content = ob_get_clean();
require_once 'views/layout.php';
?>