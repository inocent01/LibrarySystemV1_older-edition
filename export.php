<?php
/**
 * Export Data Script
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';
require_once 'core/Database.php';
require_once 'core/Security.php';

// Check authentication
Security::requireAuth();

$type = $_GET['type'] ?? 'books';
$format = $_GET['format'] ?? 'csv';
$startDate = $_GET['start_date'] ?? '';
$endDate = $_GET['end_date'] ?? '';

$db = Database::getInstance();

// Set headers based on format
if ($format === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $type . '_export_' . date('Y-m-d') . '.csv"');
} else {
    header('Content-Type: application/json');
}

// Get data based on type
$data = [];
switch ($type) {
    case 'books':
        $sql = "SELECT b.title, b.author, b.isbn, c.name as category, b.publisher, 
                b.publication_year, COUNT(br.id) as total_copies,
                SUM(CASE WHEN br.status = 'available' THEN 1 ELSE 0 END) as available_copies
                FROM books b
                LEFT JOIN category c ON b.category_id = c.id
                LEFT JOIN books_register br ON b.id = br.book_id
                WHERE b.status = 'active'
                GROUP BY b.id
                ORDER BY b.title";
        $data = $db->fetchAll($sql);
        break;
        
    case 'students':
        $sql = "SELECT s.admission_number, s.firstname, s.lastname, s.email, s.phone,
                cl.name as class_name, co.name as course_name, s.status, s.created_at
                FROM students s
                LEFT JOIN classes cl ON s.class_id = cl.id
                LEFT JOIN course co ON s.course_id = co.id
                ORDER BY s.firstname, s.lastname";
        $data = $db->fetchAll($sql);
        break;
        
    case 'teachers':
        $sql = "SELECT employee_number, firstname, lastname, email, phone, department, 
                subject, status, created_at
                FROM teachers
                ORDER BY firstname, lastname";
        $data = $db->fetchAll($sql);
        break;
        
    case 'borrowed':
        $sql = "SELECT b.title, b.author, br.accession_number,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN CONCAT(s.firstname, ' ', s.lastname)
                    WHEN bo.borrower_type = 'teacher' THEN CONCAT(t.firstname, ' ', t.lastname)
                END as borrower_name,
                bo.borrower_type, bo.created_at as borrow_date, bo.due_date,
                CASE 
                    WHEN bo.due_date < CURDATE() THEN 'overdue'
                    WHEN bo.due_date = CURDATE() THEN 'due_today'
                    ELSE 'active'
                END as status
                FROM borrow bo
                JOIN books_register br ON bo.register_id = br.id
                JOIN books b ON br.book_id = b.id
                LEFT JOIN students s ON bo.borrower_type = 'student' AND bo.borrower_id = s.id
                LEFT JOIN teachers t ON bo.borrower_type = 'teacher' AND bo.borrower_id = t.id
                WHERE bo.returned_at IS NULL
                ORDER BY bo.created_at DESC";
        $data = $db->fetchAll($sql);
        break;
        
    case 'returns':
        $whereClause = '';
        $params = [];
        
        if ($startDate && $endDate) {
            $whereClause = "WHERE DATE(r.created_at) BETWEEN ? AND ?";
            $params = [$startDate, $endDate];
        }
        
        $sql = "SELECT b.title, b.author, br.accession_number,
                CASE 
                    WHEN bo.borrower_type = 'student' THEN CONCAT(s.firstname, ' ', s.lastname)
                    WHEN bo.borrower_type = 'teacher' THEN CONCAT(t.firstname, ' ', t.lastname)
                END as borrower_name,
                bo.created_at as borrow_date, bo.due_date, r.created_at as return_date,
                DATEDIFF(r.created_at, bo.due_date) as days_late, r.fine_amount,
                r.condition_notes
                FROM returns r
                JOIN borrow bo ON r.borrow_id = bo.id
                JOIN books_register br ON bo.register_id = br.id
                JOIN books b ON br.book_id = b.id
                LEFT JOIN students s ON bo.borrower_type = 'student' AND bo.borrower_id = s.id
                LEFT JOIN teachers t ON bo.borrower_type = 'teacher' AND bo.borrower_id = t.id
                $whereClause
                ORDER BY r.created_at DESC";
        $data = $db->fetchAll($sql, $params);
        break;
}

if ($format === 'csv') {
    // Output CSV
    if (!empty($data)) {
        $output = fopen('php://output', 'w');
        
        // Write headers
        fputcsv($output, array_keys($data[0]));
        
        // Write data
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        
        fclose($output);
    }
} else {
    // Output JSON
    echo json_encode($data, JSON_PRETTY_PRINT);
}
?>