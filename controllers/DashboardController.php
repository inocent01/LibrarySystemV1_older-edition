<?php
/**
 * Dashboard Controller
 * Handles dashboard operations and statistics
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'models/Book.php';
require_once 'models/Student.php';
require_once 'models/Teacher.php';
require_once 'models/Borrow.php';
require_once 'models/Return.php';

class DashboardController {
    private $bookModel;
    private $studentModel;
    private $teacherModel;
    private $borrowModel;
    private $returnModel;

    public function __construct() {
        $this->bookModel = new Book();
        $this->studentModel = new Student();
        $this->teacherModel = new Teacher();
        $this->borrowModel = new Borrow();
        $this->returnModel = new Return();
    }

    /**
     * Get dashboard statistics
     */
    public function getDashboardStats() {
        $stats = [];
        
        // Book statistics
        $bookStats = $this->bookModel->getStats();
        $stats['books'] = $bookStats;
        
        // Student statistics
        $studentStats = $this->studentModel->getStats();
        $stats['students'] = $studentStats;
        
        // Teacher statistics
        $teacherStats = $this->teacherModel->getStats();
        $stats['teachers'] = $teacherStats;
        
        // Borrow statistics
        $borrowStats = $this->borrowModel->getStats();
        $stats['borrow'] = $borrowStats;
        
        // Return statistics
        $returnStats = $this->returnModel->getStats();
        $stats['return'] = $returnStats;
        
        // Most borrowed books
        $stats['most_borrowed'] = $this->bookModel->getMostBorrowed(5);
        
        // Overdue books
        $stats['overdue_books'] = $this->borrowModel->getOverdueBooks();
        
        return $stats;
    }

    /**
     * Get recent activities
     */
    public function getRecentActivities() {
        $activities = [];
        
        // Recent borrows
        $recentBorrows = $this->borrowModel->getAllBorrowed(1, 5);
        foreach ($recentBorrows as $borrow) {
            $activities[] = [
                'type' => 'borrow',
                'message' => "{$borrow['borrower_name']} borrowed \"{$borrow['title']}\"",
                'time' => $borrow['created_at'],
                'icon' => 'fas fa-book'
            ];
        }
        
        // Recent returns
        $recentReturns = $this->returnModel->getAllReturns(1, 5);
        foreach ($recentReturns as $return) {
            $activities[] = [
                'type' => 'return',
                'message' => "{$return['borrower_name']} returned \"{$return['title']}\"",
                'time' => $return['created_at'],
                'icon' => 'fas fa-undo'
            ];
        }
        
        // Sort by time
        usort($activities, function($a, $b) {
            return strtotime($b['time']) - strtotime($a['time']);
        });
        
        return array_slice($activities, 0, 10);
    }

    /**
     * Get chart data for dashboard
     */
    public function getChartData() {
        $db = Database::getInstance();
        
        // Monthly borrowing trends
        $sql = "SELECT MONTHNAME(created_at) as month, COUNT(*) as count 
                FROM borrow 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                GROUP BY YEAR(created_at), MONTH(created_at)
                ORDER BY created_at";
        
        $monthlyBorrows = $db->fetchAll($sql);
        
        // Category distribution
        $sql = "SELECT c.name as category, COUNT(b.id) as count
                FROM category c
                LEFT JOIN books b ON c.id = b.category_id
                GROUP BY c.id
                ORDER BY count DESC";
        
        $categoryDistribution = $db->fetchAll($sql);
        
        return [
            'monthly_borrows' => $monthlyBorrows,
            'category_distribution' => $categoryDistribution
        ];
    }
}