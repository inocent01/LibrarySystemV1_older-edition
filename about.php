<?php
/**
 * About Page
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';

$currentPage = 'about';
$pageTitle = 'About';

ob_start();
?>

<div class="about-container">
    <div class="about-header">
        <div class="about-logo">
            <i class="fas fa-book"></i>
        </div>
        <h1><?= APP_NAME ?></h1>
        <p class="version">Version <?= APP_VERSION ?></p>
    </div>
    
    <div class="grid" style="grid-template-columns: 2fr 1fr; gap: 2rem;">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">About the System</h2>
            </div>
            <div class="card-body">
                <p>
                    The Library Management System is a comprehensive solution designed specifically for Tanzanian schools 
                    to efficiently manage their library resources. Built with modern web technologies and following 
                    industry best practices, this system provides a complete solution for book management, borrowing, 
                    returning, and reporting.
                </p>
                
                <h3>Key Features</h3>
                <ul>
                    <li><strong>Book Management:</strong> Complete catalog management with ISBN support, categories, and detailed book information</li>
                    <li><strong>User Management:</strong> Support for students and teachers with automatic synchronization capabilities</li>
                    <li><strong>Borrowing System:</strong> Streamlined book borrowing and returning process with due date tracking</li>
                    <li><strong>Reports & Analytics:</strong> Comprehensive reporting with charts and statistical analysis</li>
                    <li><strong>Security:</strong> Role-based access control with secure authentication</li>
                    <li><strong>Responsive Design:</strong> Works seamlessly on desktop, tablet, and mobile devices</li>
                </ul>
                
                <h3>Technical Specifications</h3>
                <div class="tech-specs">
                    <div class="tech-item">
                        <strong>Backend:</strong> PHP 8.2+ with Object-Oriented Programming
                    </div>
                    <div class="tech-item">
                        <strong>Database:</strong> MySQL/MariaDB with normalized schema
                    </div>
                    <div class="tech-item">
                        <strong>Frontend:</strong> HTML5, CSS3, JavaScript (ES6+)
                    </div>
                    <div class="tech-item">
                        <strong>Icons:</strong> FontAwesome 6.0
                    </div>
                    <div class="tech-item">
                        <strong>Security:</strong> PDO prepared statements, CSRF protection
                    </div>
                </div>
                
                <h3>Benefits</h3>
                <ul>
                    <li>Reduces librarian workload by up to 95%</li>
                    <li>Eliminates manual record keeping</li>
                    <li>Provides real-time book availability</li>
                    <li>Tracks overdue books automatically</li>
                    <li>Generates comprehensive reports</li>
                    <li>Supports offline operations</li>
                </ul>
            </div>
        </div>
        
        <div class="sidebar-content">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Developer Information</h2>
                </div>
                <div class="card-body">
                    <div class="developer-info">
                        <div class="developer-avatar">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <h3><?= APP_DEVELOPER ?></h3>
                        <p>Full Stack Developer</p>
                        <p>Software Engineer specializing in web applications and educational technology solutions.</p>
                    </div>
                    
                    <div class="contact-info">
                        <h4>Contact Information</h4>
                        <div class="contact-item">
                            <i class="fas fa-envelope"></i>
                            <span>wolfgang.kitange@example.com</span>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-phone"></i>
                            <span>+255 123 456 789</span>
                        </div>
                        <div class="contact-item">
                            <i class="fas fa-map-marker-alt"></i>
                            <span>Dar es Salaam, Tanzania</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">System Statistics</h2>
                </div>
                <div class="card-body">
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value">January 2025</div>
                            <div class="stat-label">Release Date</div>
                        </div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-code"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value">PHP 8.2+</div>
                            <div class="stat-label">Language</div>
                        </div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-database"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value">MySQL</div>
                            <div class="stat-label">Database</div>
                        </div>
                    </div>
                    
                    <div class="stat-item">
                        <div class="stat-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-value">Enterprise</div>
                            <div class="stat-label">Security Level</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card" style="margin-top: 2rem;">
        <div class="card-header">
            <h2 class="card-title">Installation Requirements</h2>
        </div>
        <div class="card-body">
            <div class="requirements-grid">
                <div class="requirement-item">
                    <div class="requirement-icon">
                        <i class="fas fa-server"></i>
                    </div>
                    <div class="requirement-content">
                        <h4>Server Requirements</h4>
                        <ul>
                            <li>PHP 8.2 or higher</li>
                            <li>MySQL 5.7+ or MariaDB 10.4+</li>
                            <li>Apache/Nginx web server</li>
                            <li>SSL certificate (recommended)</li>
                        </ul>
                    </div>
                </div>
                
                <div class="requirement-item">
                    <div class="requirement-icon">
                        <i class="fas fa-puzzle-piece"></i>
                    </div>
                    <div class="requirement-content">
                        <h4>PHP Extensions</h4>
                        <ul>
                            <li>PDO MySQL extension</li>
                            <li>cURL extension</li>
                            <li>JSON extension</li>
                            <li>OpenSSL extension</li>
                        </ul>
                    </div>
                </div>
                
                <div class="requirement-item">
                    <div class="requirement-icon">
                        <i class="fas fa-desktop"></i>
                    </div>
                    <div class="requirement-content">
                        <h4>Client Requirements</h4>
                        <ul>
                            <li>Modern web browser</li>
                            <li>JavaScript enabled</li>
                            <li>1024x768 minimum resolution</li>
                            <li>Internet connection (for API sync)</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="copyright-notice">
        <p>
            <strong><?= APP_NAME ?></strong> — Developed by <?= APP_DEVELOPER ?> — <?= APP_COPYRIGHT ?>
        </p>
        <p>
            <small>
                This software is designed to enhance educational library management in Tanzania. 
                All rights reserved. No part of this software may be reproduced or transmitted 
                without prior written permission from the developer.
            </small>
        </p>
    </div>
</div>

<style>
.about-container {
    max-width: 1200px;
    margin: 0 auto;
}

.about-header {
    text-align: center;
    margin-bottom: 3rem;
}

.about-logo {
    width: 120px;
    height: 120px;
    background: linear-gradient(135deg, var(--primary-500), var(--secondary-500));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 2rem;
    color: white;
    font-size: 3rem;
    box-shadow: var(--shadow-lg);
}

.about-header h1 {
    font-size: 2.5rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.version {
    background: linear-gradient(135deg, var(--primary-500), var(--secondary-500));
    color: white;
    padding: 0.5rem 1rem;
    border-radius: 2rem;
    font-size: 0.875rem;
    font-weight: 500;
    display: inline-block;
}

.sidebar-content {
    display: flex;
    flex-direction: column;
    gap: 2rem;
}

.developer-info {
    text-align: center;
}

.developer-avatar {
    width: 80px;
    height: 80px;
    background: linear-gradient(135deg, var(--accent-500), var(--accent-600));
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 1rem;
    color: white;
    font-size: 2rem;
}

.developer-info h3 {
    font-size: 1.25rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.5rem;
}

.contact-info {
    margin-top: 2rem;
}

.contact-info h4 {
    font-size: 1rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 1rem;
}

.contact-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
    font-size: 0.875rem;
    color: var(--text-secondary);
}

.contact-item i {
    color: var(--primary-500);
    width: 16px;
}

.stat-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    margin-bottom: 1.5rem;
}

.stat-icon {
    width: 40px;
    height: 40px;
    background: var(--primary-100);
    color: var(--primary-600);
    border-radius: 0.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.stat-content {
    flex: 1;
}

.stat-value {
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.25rem;
}

.stat-label {
    font-size: 0.875rem;
    color: var(--text-tertiary);
}

.tech-specs {
    display: grid;
    gap: 1rem;
    margin: 1.5rem 0;
}

.tech-item {
    padding: 1rem;
    background: var(--bg-secondary);
    border-radius: 0.5rem;
    border-left: 4px solid var(--primary-500);
}

.requirements-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 2rem;
}

.requirement-item {
    display: flex;
    gap: 1rem;
}

.requirement-icon {
    width: 60px;
    height: 60px;
    background: var(--secondary-100);
    color: var(--secondary-600);
    border-radius: 0.75rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    flex-shrink: 0;
}

.requirement-content {
    flex: 1;
}

.requirement-content h4 {
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--text-primary);
    margin-bottom: 0.75rem;
}

.requirement-content ul {
    list-style: none;
    padding: 0;
}

.requirement-content li {
    padding: 0.25rem 0;
    color: var(--text-secondary);
    font-size: 0.875rem;
}

.requirement-content li:before {
    content: "✓";
    color: var(--success-500);
    font-weight: bold;
    margin-right: 0.5rem;
}

.copyright-notice {
    text-align: center;
    margin-top: 4rem;
    padding: 2rem;
    background: var(--bg-secondary);
    border-radius: 1rem;
    border: 1px solid var(--border-color);
}

.copyright-notice p {
    margin-bottom: 1rem;
    color: var(--text-secondary);
}

.copyright-notice p:last-child {
    margin-bottom: 0;
}

@media (max-width: 768px) {
    .grid {
        grid-template-columns: 1fr !important;
    }
    
    .about-header h1 {
        font-size: 2rem;
    }
    
    .requirements-grid {
        grid-template-columns: 1fr;
    }
    
    .requirement-item {
        flex-direction: column;
        text-align: center;
    }
}
</style>

<?php
$content = ob_get_clean();
require_once 'views/layout.php';
?>