<?php
/**
 * Student Sync API
 * Handles syncing students from external API
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once '../config/config.php';
require_once '../models/Student.php';
require_once '../core/Security.php';

// Check authentication
Security::requireAuth();

// Set content type
header('Content-Type: application/json');

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// Verify CSRF token
if (!isset($_POST['csrf_token']) || !Security::verifyCSRFToken($_POST['csrf_token'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid CSRF token']);
    exit;
}

try {
    $studentModel = new Student();
    $result = $studentModel->syncFromAPI();
    
    // Log the sync operation
    $logMessage = "Student sync completed - Added: {$result['added']}, Updated: {$result['updated']}, Deactivated: {$result['deactivated']}";
    Security::logSecurityEvent('Student Sync', $logMessage);
    
    echo json_encode([
        'success' => $result['success'],
        'message' => $result['success'] ? 'Students synced successfully' : 'Sync failed',
        'data' => [
            'added' => $result['added'],
            'updated' => $result['updated'],
            'deactivated' => $result['deactivated']
        ],
        'errors' => $result['errors']
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Sync failed: ' . $e->getMessage()
    ]);
}