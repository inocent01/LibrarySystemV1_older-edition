<?php
/**
 * Individual Student Overdue Report
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';
require_once 'models/Student.php';
require_once 'models/Book.php';
require_once 'core/Security.php';

// Check authentication
Security::requireAuth();

$studentModel = new Student();
$bookModel = new Book();

// Get student ID from URL
$studentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$format = isset($_GET['format']) ? $_GET['format'] : 'html';

if (!$studentId) {
    header('Location: students.php');
    exit;
}

// Get student details
$student = $studentModel->getById($studentId);

if (!$student) {
    header('Location: students.php');
    exit;
}

// Get overdue books for this student
$overdueBooks = $studentModel->getOverdueReport($studentId);

if ($format === 'pdf') {
    // Set headers for PDF download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="overdue_report_' . $student['admission_number'] . '.pdf"');
    
    // Simple PDF generation (you can integrate with libraries like TCPDF or FPDF)
    echo "PDF generation would be implemented here";
    exit;
}

if ($format === 'csv') {
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="overdue_report_' . $student['admission_number'] . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // CSV headers
    fputcsv($output, [
        'Student Name',
        'Admission Number',
        'Class',
        'Accession Number',
        'Book Title',
        'Borrow Date',
        'Due Date',
        'Days Late'
    ]);
    
    // CSV data
    foreach ($overdueBooks as $book) {
        fputcsv($output, [
            $book['firstname'] . ' ' . $book['lastname'],
            $book['admission_number'],
            $book['class_name'],
            $book['accession_number'],
            $book['title'],
            $book['borrow_date'],
            $book['due_date'],
            $book['days_late']
        ]);
    }
    
    fclose($output);
    exit;
}

// HTML format
$currentPage = 'students';
$pageTitle = 'Overdue Report - ' . $student['firstname'] . ' ' . $student['lastname'];

ob_start();
?>

<div class="page-header">
    <div class="page-header-left">
        <a href="student-details.php?id=<?= $student['id'] ?>" class="btn btn-outline">
            <i class="fas fa-arrow-left"></i>
            Back to Student
        </a>
    </div>
    <div class="page-header-right">
        <a href="?id=<?= $studentId ?>&format=csv" class="btn btn-success">
            <i class="fas fa-download"></i>
            Export CSV
        </a>
        <a href="?id=<?= $studentId ?>&format=pdf" class="btn btn-error">
            <i class="fas fa-file-pdf"></i>
            Export PDF
        </a>
        <button class="btn btn-outline" onclick="window.print()">
            <i class="fas fa-print"></i>
            Print Report
        </button>
    </div>
</div>

<!-- Student Information -->
<div class="card">
    <div class="card-header">
        <h2 class="card-title">Student Information</h2>
    </div>
    <div class="card-body">
        <div class="student-info-grid">
            <div class="info-item">
                <label>Name:</label>
                <span><?= htmlspecialchars($student['firstname'] . ' ' . $student['lastname']) ?></span>
            </div>
            <div class="info-item">
                <label>Admission Number:</label>
                <span><code><?= htmlspecialchars($student['admission_number']) ?></code></span>
            </div>
            <div class="info-item">
                <label>Class:</label>
                <span class="badge badge-primary"><?= htmlspecialchars($student['class_name']) ?></span>
            </div>
            <div class="info-item">
                <label>Report Date:</label>
                <span><?= date('F j, Y g:i A') ?></span>
            </div>
        </div>
    </div>
</div>

<!-- Overdue Books -->
<div class="card" style="margin-top: 2rem;">
    <div class="card-header">
        <h2 class="card-title">Overdue Books</h2>
        <div class="card-subtitle">
            <?= count($overdueBooks) ?> book(s) overdue
            <?php if (count($overdueBooks) > 0): ?>
                - Total fine: TSH <?= number_format(array_sum(array_column($overdueBooks, 'days_late')) * 500) ?>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-body">
        <?php if (!empty($overdueBooks)): ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Accession No.</th>
                            <th>Book Title</th>
                            <th>Borrow Date</th>
                            <th>Due Date</th>
                            <th>Days Late</th>
                            <th>Fine (TSH)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($overdueBooks as $book): ?>
                            <tr class="overdue-row">
                                <td><code><?= $book['accession_number'] ?></code></td>
                                <td>
                                    <strong><?= htmlspecialchars($book['title']) ?></strong>
                                </td>
                                <td><?= date('M j, Y', strtotime($book['borrow_date'])) ?></td>
                                <td><?= date('M j, Y', strtotime($book['due_date'])) ?></td>
                                <td>
                                    <span class="badge badge-error"><?= $book['days_late'] ?> days</span>
                                </td>
                                <td class="fine-amount">
                                    <?= number_format($book['days_late'] * 500) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="total-row">
                            <td colspan="4"><strong>Total</strong></td>
                            <td>
                                <strong><?= array_sum(array_column($overdueBooks, 'days_late')) ?> days</strong>
                            </td>
                            <td class="fine-amount">
                                <strong>TSH <?= number_format(array_sum(array_column($overdueBooks, 'days_late')) * 500) ?></strong>
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>
            
            <div class="report-footer">
                <div class="fine-notice">
                    <h4>Fine Calculation</h4>
                    <p>Standard fine rate: <strong>TSH 500 per day</strong> for each overdue book.</p>
                    <p>Please return all overdue books immediately to avoid additional charges.</p>
                </div>
                
                <div class="report-signature">
                    <div class="signature-line">
                        <span>Librarian Signature</span>
                        <div class="signature-space"></div>
                        <span>Date: <?= date('M j, Y') ?></span>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">
                    <i class="fas fa-check-circle fa-3x text-success"></i>
                </div>
                <h3>No Overdue Books</h3>
                <p>This student has no overdue books. All borrowed books are within the due date.</p>
            </div>
        <?php endif; ?>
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

.student-info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1rem;
}

.info-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem;
    background: var(--bg-secondary);
    border-radius: 0.5rem;
    border: 1px solid var(--border-color);
}

.info-item label {
    font-weight: 600;
    color: var(--text-secondary);
}

.overdue-row {
    background-color: rgba(239, 68, 68, 0.05);
}

.fine-amount {
    color: var(--error-600);
    font-weight: 600;
}

.total-row {
    background-color: var(--bg-secondary);
    font-weight: 600;
}

.report-footer {
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 1px solid var(--border-color);
}

.fine-notice {
    background: var(--warning-50);
    border: 1px solid var(--warning-200);
    border-radius: 0.5rem;
    padding: 1rem;
    margin-bottom: 2rem;
}

.fine-notice h4 {
    color: var(--warning-800);
    margin-bottom: 0.5rem;
}

.fine-notice p {
    color: var(--warning-700);
    margin-bottom: 0.5rem;
}

.fine-notice p:last-child {
    margin-bottom: 0;
}

.signature-line {
    display: flex;
    align-items: center;
    gap: 2rem;
    margin-top: 3rem;
}

.signature-space {
    flex: 1;
    height: 1px;
    border-bottom: 1px solid var(--border-color);
    min-width: 200px;
}

.empty-state {
    text-align: center;
    padding: 4rem 2rem;
}

.empty-icon {
    margin-bottom: 1rem;
}

@media (max-width: 768px) {
    .page-header {
        flex-direction: column;
        align-items: stretch;
        gap: 1rem;
    }
    
    .page-header-right {
        justify-content: center;
    }
    
    .student-info-grid {
        grid-template-columns: 1fr;
    }
    
    .signature-line {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
    
    .signature-space {
        min-width: 150px;
    }
}

@media print {
    .page-header {
        display: none !important;
    }
    
    .card {
        border: 1px solid #000 !important;
        break-inside: avoid;
    }
    
    .overdue-row {
        background-color: #f9f9f9 !important;
    }
}
</style>

<?php
$content = ob_get_clean();
require_once 'views/layout.php';
?>