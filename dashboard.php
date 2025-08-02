<?php
/**
 * Dashboard Page
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';
require_once 'controllers/DashboardController.php';

$currentPage = 'dashboard';
$pageTitle = 'Dashboard';

$dashboardController = new DashboardController();
$stats = $dashboardController->getDashboardStats();
$recentActivities = $dashboardController->getRecentActivities();
$chartData = $dashboardController->getChartData();

ob_start();
?>

<!-- Stats Grid -->
<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-book"></i>
            </div>
        </div>
        <div class="stat-value"><?= number_format($stats['books']['total_books']) ?></div>
        <div class="stat-label">Total Books</div>
        <div class="stat-change positive">
            <i class="fas fa-arrow-up"></i>
            <span><?= number_format($stats['books']['total_copies']) ?> copies</span>
        </div>
    </div>
    
    <div class="stat-card secondary">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-hand-holding"></i>
            </div>
        </div>
        <div class="stat-value"><?= number_format($stats['borrow']['total_borrowed']) ?></div>
        <div class="stat-label">Books Borrowed</div>
        <div class="stat-change <?= $stats['borrow']['borrowed_today'] > 0 ? 'positive' : 'negative' ?>">
            <i class="fas fa-arrow-<?= $stats['borrow']['borrowed_today'] > 0 ? 'up' : 'down' ?>"></i>
            <span><?= $stats['borrow']['borrowed_today'] ?> today</span>
        </div>
    </div>
    
    <div class="stat-card accent">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-user-graduate"></i>
            </div>
        </div>
        <div class="stat-value"><?= number_format($stats['students']['total_students']) ?></div>
        <div class="stat-label">Active Students</div>
        <div class="stat-change positive">
            <i class="fas fa-users"></i>
            <span>Registered</span>
        </div>
    </div>
    
    <div class="stat-card success">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-check-circle"></i>
            </div>
        </div>
        <div class="stat-value"><?= number_format($stats['books']['available_copies']) ?></div>
        <div class="stat-label">Available Books</div>
        <div class="stat-change positive">
            <i class="fas fa-arrow-up"></i>
            <span>Ready to borrow</span>
        </div>
    </div>
    
    <div class="stat-card warning">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
        </div>
        <div class="stat-value"><?= number_format($stats['borrow']['overdue_books']) ?></div>
        <div class="stat-label">Overdue Books</div>
        <div class="stat-change negative">
            <i class="fas fa-clock"></i>
            <span><?= $stats['borrow']['due_today'] ?> due today</span>
        </div>
    </div>
    
    <div class="stat-card error">
        <div class="stat-header">
            <div class="stat-icon">
                <i class="fas fa-undo"></i>
            </div>
        </div>
        <div class="stat-value"><?= number_format($stats['return']['returned_today']) ?></div>
        <div class="stat-label">Returned Today</div>
        <div class="stat-change positive">
            <i class="fas fa-arrow-up"></i>
            <span>Total: <?= number_format($stats['return']['total_returns']) ?></span>
        </div>
    </div>
</div>

<!-- Main Content Grid -->
<div class="grid" style="grid-template-columns: 2fr 1fr; gap: 2rem;">
    <!-- Recent Activities -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Recent Activities</h2>
            <div class="card-actions">
                <button class="btn btn-outline btn-sm">
                    <i class="fas fa-refresh"></i>
                    Refresh
                </button>
            </div>
        </div>
        <div class="card-body">
            <?php if (!empty($recentActivities)): ?>
                <div class="activity-list">
                    <?php foreach ($recentActivities as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i class="<?= $activity['icon'] ?>"></i>
                            </div>
                            <div class="activity-content">
                                <div class="activity-message"><?= htmlspecialchars($activity['message']) ?></div>
                                <div class="activity-time"><?= date('M j, Y g:i A', strtotime($activity['time'])) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="text-center text-tertiary">
                    <i class="fas fa-inbox fa-2x mb-4"></i>
                    <p>No recent activities</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Quick Actions</h2>
        </div>
        <div class="card-body">
            <div class="quick-actions">
                <a href="borrow.php" class="btn btn-primary w-full mb-3">
                    <i class="fas fa-hand-holding"></i>
                    Borrow Book
                </a>
                <a href="return.php" class="btn btn-secondary w-full mb-3">
                    <i class="fas fa-undo"></i>
                    Return Book
                </a>
                <a href="books.php?action=add" class="btn btn-accent w-full mb-3">
                    <i class="fas fa-plus"></i>
                    Add Book
                </a>
                <button onclick="syncStudents()" class="btn btn-success w-full mb-3 sync-students-btn">
                    <i class="fas fa-sync"></i>
                    Sync Students
                </button>
                <a href="reports.php" class="btn btn-warning w-full mb-3">
                    <i class="fas fa-chart-bar"></i>
                    Generate Report
                </a>
                <button onclick="printReport()" class="btn btn-outline w-full">
                    <i class="fas fa-print"></i>
                    Print Inventory
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Charts Section -->
<div class="grid" style="grid-template-columns: 1fr 1fr; gap: 2rem; margin-top: 2rem;">
    <!-- Monthly Borrowing Trends -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Monthly Borrowing Trends</h2>
        </div>
        <div class="card-body">
            <div class="chart" 
                 data-chart-type="line" 
                 data-chart-data='<?= json_encode($chartData['monthly_borrows']) ?>'
                 style="height: 300px;">
            </div>
        </div>
    </div>
    
    <!-- Book Categories -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Book Categories</h2>
        </div>
        <div class="card-body">
            <div class="chart" 
                 data-chart-type="pie" 
                 data-chart-data='<?= json_encode($chartData['category_distribution']) ?>'
                 style="height: 300px;">
            </div>
        </div>
    </div>
</div>

<!-- Most Borrowed Books -->
<div class="card" style="margin-top: 2rem;">
    <div class="card-header">
        <h2 class="card-title">Most Borrowed Books</h2>
        <div class="card-actions">
            <a href="reports.php?type=popular" class="btn btn-outline btn-sm">
                <i class="fas fa-external-link-alt"></i>
                View All
            </a>
        </div>
    </div>
    <div class="card-body">
        <?php if (!empty($stats['most_borrowed'])): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Book Title</th>
                            <th>Author</th>
                            <th>Times Borrowed</th>
                            <th>Popularity</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['most_borrowed'] as $book): ?>
                            <tr>
                                <td><?= htmlspecialchars($book['title']) ?></td>
                                <td><?= htmlspecialchars($book['author']) ?></td>
                                <td><?= $book['borrow_count'] ?></td>
                                <td>
                                    <div class="progress-bar" data-percentage="<?= min(100, ($book['borrow_count'] / max(1, $stats['most_borrowed'][0]['borrow_count'])) * 100) ?>">
                                        <div class="progress-fill"></div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="text-center text-tertiary">
                <i class="fas fa-book fa-2x mb-4"></i>
                <p>No borrowing data available</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Overdue Books Alert -->
<?php if ($stats['borrow']['overdue_books'] > 0): ?>
    <div class="alert alert-warning" style="margin-top: 2rem;">
        <i class="fas fa-exclamation-triangle"></i>
        <div>
            <strong>Attention:</strong> There are <?= $stats['borrow']['overdue_books'] ?> overdue books that need immediate attention.
            <a href="reports.php?type=overdue" class="btn btn-sm btn-warning" style="margin-left: 1rem;">
                View Overdue Books
            </a>
        </div>
    </div>
<?php endif; ?>

<style>
.activity-list {
    max-height: 400px;
    overflow-y: auto;
}

.activity-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    border-bottom: 1px solid var(--border-color);
    transition: background-color var(--transition-fast);
}

.activity-item:hover {
    background-color: var(--bg-secondary);
}

.activity-item:last-child {
    border-bottom: none;
}

.activity-icon {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: var(--primary-100);
    color: var(--primary-600);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.activity-content {
    flex: 1;
}

.activity-message {
    font-weight: 500;
    color: var(--text-primary);
    margin-bottom: 0.25rem;
}

.activity-time {
    font-size: var(--font-size-sm);
    color: var(--text-tertiary);
}

.quick-actions .btn {
    justify-content: flex-start;
}

.progress-bar {
    width: 100%;
    height: 8px;
    background-color: var(--bg-secondary);
    border-radius: 4px;
    overflow: hidden;
}

.progress-fill {
    height: 100%;
    background: linear-gradient(90deg, var(--primary-500), var(--secondary-500));
    width: 0%;
    transition: width 1s ease-in-out;
}
</style>

<?php
$content = ob_get_clean();
require_once 'views/layout.php';
?>