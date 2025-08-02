<?php
/**
 * Backup Script
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';
require_once 'core/Security.php';

// Check authentication
Security::requireAuth();

$action = $_GET['action'] ?? 'create';

if ($action === 'create') {
    // Create database backup
    $filename = 'library_backup_' . date('Y-m-d_H-i-s') . '.sql';
    
    $command = "mysqldump --host=" . DB_HOST . " --user=" . DB_USER . " --password=" . DB_PASS . " " . DB_NAME;
    
    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    system($command);
    
} elseif ($action === 'clear_logs') {
    // Clear log files
    header('Content-Type: application/json');
    
    try {
        $logFiles = glob('logs/*.log');
        foreach ($logFiles as $logFile) {
            file_put_contents($logFile, '');
        }
        
        echo json_encode(['success' => true, 'message' => 'Logs cleared successfully']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error clearing logs: ' . $e->getMessage()]);
    }
}
?>