<?php
/**
 * Real-time Book Search API
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once '../config/config.php';
require_once '../models/Book.php';
require_once '../core/Security.php';

// Check authentication
Security::requireAuth();

// Set content type
header('Content-Type: application/json');

// Only allow GET requests
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$term = isset($_GET['term']) ? Security::sanitize($_GET['term']) : '';
$type = isset($_GET['type']) ? Security::sanitize($_GET['type']) : 'borrow';

if (strlen($term) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $bookModel = new Book();
    
    if ($type === 'borrow') {
        // Search available books for borrowing
        $results = $bookModel->searchForBorrow($term);
    } else {
        // Search borrowed books for return
        $results = $bookModel->searchBorrowedBooks($term);
    }
    
    echo json_encode($results);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Search failed: ' . $e->getMessage()]);
}
?>