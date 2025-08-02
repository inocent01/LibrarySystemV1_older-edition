<?php
/**
 * Main Layout Template
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'core/Security.php';
require_once 'controllers/DashboardController.php';

// Check authentication
Security::requireAuth();

// Get dashboard stats for header
$dashboardController = new DashboardController();
$stats = $dashboardController->getDashboardStats();
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= Security::generateCSRFToken() ?>">
    <title><?= $pageTitle ?? 'Dashboard' ?> - <?= APP_NAME ?></title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/favicon.ico">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <i class="fas fa-book"></i>
                </div>
                <div class="sidebar-title"><?= APP_NAME ?></div>
            </div>
            
            <nav class="sidebar-nav">
                <ul>
                    <li>
                        <a href="dashboard.php" class="<?= ($currentPage ?? '') === 'dashboard' ? 'active' : '' ?>">
                            <i class="fas fa-tachometer-alt"></i>
                            <span>Dashboard</span>
                        </a>
                    </li>
                    <li>
                        <a href="books.php" class="<?= ($currentPage ?? '') === 'books' ? 'active' : '' ?>">
                            <i class="fas fa-book"></i>
                            <span>Books</span>
                        </a>
                    </li>
                    <li>
                        <a href="borrow.php" class="<?= ($currentPage ?? '') === 'borrow' ? 'active' : '' ?>">
                            <i class="fas fa-hand-holding"></i>
                            <span>Borrow</span>
                        </a>
                    </li>
                    <li>
                        <a href="return.php" class="<?= ($currentPage ?? '') === 'return' ? 'active' : '' ?>">
                            <i class="fas fa-undo"></i>
                            <span>Return</span>
                        </a>
                    </li>
                    <li>
                        <a href="students.php" class="<?= ($currentPage ?? '') === 'students' ? 'active' : '' ?>">
                            <i class="fas fa-user-graduate"></i>
                            <span>Students</span>
                        </a>
                    </li>
                    <li>
                        <a href="teachers.php" class="<?= ($currentPage ?? '') === 'teachers' ? 'active' : '' ?>">
                            <i class="fas fa-chalkboard-teacher"></i>
                            <span>Teachers</span>
                        </a>
                    </li>
                    <li>
                        <a href="reports.php" class="<?= ($currentPage ?? '') === 'reports' ? 'active' : '' ?>">
                            <i class="fas fa-chart-bar"></i>
                            <span>Reports</span>
                        </a>
                    </li>
                    <li>
                        <a href="settings.php" class="<?= ($currentPage ?? '') === 'settings' ? 'active' : '' ?>">
                            <i class="fas fa-cog"></i>
                            <span>Settings</span>
                        </a>
                    </li>
                </ul>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <header class="header">
                <div class="header-left">
                    <button class="sidebar-toggle">
                        <i class="fas fa-bars"></i>
                    </button>
                    <h1 class="header-title"><?= $pageTitle ?? 'Dashboard' ?></h1>
                </div>
                
                <div class="header-right">
                    <div class="header-stats">
                        <div class="header-stat">
                            <div class="header-stat-value"><?= $stats['books']['total_books'] ?></div>
                            <div class="header-stat-label">Books</div>
                        </div>
                        <div class="header-stat">
                            <div class="header-stat-value"><?= $stats['borrow']['total_borrowed'] ?></div>
                            <div class="header-stat-label">Borrowed</div>
                        </div>
                        <div class="header-stat">
                            <div class="header-stat-value"><?= $stats['students']['total_students'] ?></div>
                            <div class="header-stat-label">Students</div>
                        </div>
                    </div>
                    
                    <button class="theme-toggle">
                        <i class="fas fa-moon"></i>
                    </button>
                    
                    <div class="user-menu">
                        <div class="user-avatar">
                            <?= strtoupper(substr($_SESSION['admin_name'], 0, 2)) ?>
                        </div>
                        <div class="user-dropdown">
                            <a href="profile.php">
                                <i class="fas fa-user"></i>
                                <span>Profile</span>
                            </a>
                            <a href="about.php">
                                <i class="fas fa-info-circle"></i>
                                <span>About</span>
                            </a>
                            <a href="logout.php">
                                <i class="fas fa-sign-out-alt"></i>
                                <span>Logout</span>
                            </a>
                        </div>
                    </div>
                </div>
            </header>
            
            <!-- Content Area -->
            <div class="content">
                <?php if (isset($content)) echo $content; ?>
            </div>
        </main>
    </div>
    
    <!-- Custom JavaScript -->
    <script src="assets/js/app.js"></script>
    
    <!-- Additional JavaScript -->
    <?php if (isset($additionalJS)) echo $additionalJS; ?>
</body>
</html>