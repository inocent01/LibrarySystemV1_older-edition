-- Library Management System Database
-- Developed by Wolfgang Pascal Kitange — 2025 ©

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Database: libsystem
CREATE DATABASE IF NOT EXISTS `libsystem` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `libsystem`;

-- Table structure for table `admin`
CREATE TABLE `admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `category`
CREATE TABLE `category` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `course`
CREATE TABLE `course` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `classes`
CREATE TABLE `classes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `books`
CREATE TABLE `books` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `isbn` varchar(20) DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `publisher` varchar(255) DEFAULT NULL,
  `publication_year` year(4) DEFAULT NULL,
  `pages` int(11) DEFAULT NULL,
  `language` varchar(50) DEFAULT 'English',
  `location` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','deleted') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category_id`),
  KEY `idx_title` (`title`),
  KEY `idx_author` (`author`),
  KEY `idx_isbn` (`isbn`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`category_id`) REFERENCES `category` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `books_register`
CREATE TABLE `books_register` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `accession_number` varchar(50) NOT NULL,
  `condition_note` text DEFAULT NULL,
  `status` enum('available','borrowed','damaged','lost') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `accession_number` (`accession_number`),
  KEY `idx_book_id` (`book_id`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `students`
CREATE TABLE `students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admission_number` varchar(50) NOT NULL,
  `firstname` varchar(100) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive','graduated') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `admission_number` (`admission_number`),
  KEY `idx_class_id` (`class_id`),
  KEY `idx_course_id` (`course_id`),
  KEY `idx_status` (`status`),
  KEY `idx_fullname` (`firstname`, `lastname`),
  FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  FOREIGN KEY (`course_id`) REFERENCES `course` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `teachers`
CREATE TABLE `teachers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `employee_number` varchar(50) NOT NULL,
  `firstname` varchar(100) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `subject` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_number` (`employee_number`),
  KEY `idx_status` (`status`),
  KEY `idx_fullname` (`firstname`, `lastname`),
  KEY `idx_department` (`department`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `borrow`
CREATE TABLE `borrow` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `register_id` int(11) NOT NULL,
  `borrower_type` enum('student','teacher') NOT NULL,
  `borrower_id` int(11) NOT NULL,
  `due_date` date NOT NULL,
  `issued_by` int(11) NOT NULL,
  `extended_by` int(11) DEFAULT NULL,
  `extended_at` datetime DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_register_id` (`register_id`),
  KEY `idx_borrower` (`borrower_type`, `borrower_id`),
  KEY `idx_due_date` (`due_date`),
  KEY `idx_issued_by` (`issued_by`),
  KEY `idx_returned_at` (`returned_at`),
  KEY `idx_created_at` (`created_at`),
  FOREIGN KEY (`register_id`) REFERENCES `books_register` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`issued_by`) REFERENCES `admin` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  FOREIGN KEY (`extended_by`) REFERENCES `admin` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table structure for table `returns`
CREATE TABLE `returns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `borrow_id` int(11) NOT NULL,
  `returned_by` int(11) NOT NULL,
  `condition_notes` text DEFAULT NULL,
  `fine_amount` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_borrow_id` (`borrow_id`),
  KEY `idx_returned_by` (`returned_by`),
  KEY `idx_created_at` (`created_at`),
  FOREIGN KEY (`borrow_id`) REFERENCES `borrow` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`returned_by`) REFERENCES `admin` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default data

-- Insert default admin user
INSERT INTO `admin` (`username`, `password`, `fullname`, `email`, `phone`, `status`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@library.com', '+255123456789', 'active');

-- Insert default categories
INSERT INTO `category` (`name`, `description`) VALUES
('Fiction', 'Fictional books and novels'),
('Non-Fiction', 'Non-fictional books and reference materials'),
('Science', 'Science and technology books'),
('History', 'Historical books and documents'),
('Literature', 'Literature and poetry books'),
('Education', 'Educational and academic books'),
('Biography', 'Biographical books and memoirs'),
('Religious', 'Religious and spiritual books'),
('Children', 'Children and young adult books'),
('Reference', 'Reference books and dictionaries');

-- Insert default classes
INSERT INTO `classes` (`name`, `description`) VALUES
('Form 1', 'First year secondary education'),
('Form 2', 'Second year secondary education'),
('Form 3', 'Third year secondary education'),
('Form 4', 'Fourth year secondary education'),
('Form 5', 'Fifth year secondary education'),
('Form 6', 'Sixth year secondary education');

-- Insert default courses
INSERT INTO `course` (`name`, `code`, `description`) VALUES
('Science', 'PCM', 'Physics, Chemistry, Mathematics'),
('Arts', 'HGL', 'History, Geography, Literature'),
('Commerce', 'CBK', 'Commerce, Book Keeping, Economics'),
('General', 'GEN', 'General curriculum');

-- Insert sample teachers
INSERT INTO `teachers` (`employee_number`, `firstname`, `lastname`, `email`, `phone`, `department`, `subject`) VALUES
('EMP001', 'John', 'Mwalimu', 'john.mwalimu@school.ac.tz', '+255701234567', 'Mathematics', 'Mathematics'),
('EMP002', 'Mary', 'Shujaa', 'mary.shujaa@school.ac.tz', '+255702345678', 'English', 'English Literature'),
('EMP003', 'David', 'Mkuu', 'david.mkuu@school.ac.tz', '+255703456789', 'Science', 'Physics'),
('EMP004', 'Grace', 'Mwalimu', 'grace.mwalimu@school.ac.tz', '+255704567890', 'History', 'History');

-- Insert sample students
INSERT INTO `students` (`admission_number`, `firstname`, `lastname`, `email`, `phone`, `class_id`, `course_id`) VALUES
('STD001', 'Abdul', 'Hassan', 'abdul.hassan@student.ac.tz', '+255711234567', 1, 1),
('STD002', 'Fatma', 'Said', 'fatma.said@student.ac.tz', '+255712345678', 1, 2),
('STD003', 'James', 'Mwangi', 'james.mwangi@student.ac.tz', '+255713456789', 2, 1),
('STD004', 'Aisha', 'Mwalimu', 'aisha.mwalimu@student.ac.tz', '+255714567890', 2, 3),
('STD005', 'Peter', 'Mwangi', 'peter.mwangi@student.ac.tz', '+255715678901', 3, 1);

-- Insert sample books
INSERT INTO `books` (`title`, `author`, `isbn`, `category_id`, `publisher`, `publication_year`, `pages`, `language`, `location`) VALUES
('To Kill a Mockingbird', 'Harper Lee', '9780061120084', 1, 'HarperCollins', 1960, 376, 'English', 'A-1-001'),
('1984', 'George Orwell', '9780451524935', 1, 'Penguin Books', 1949, 328, 'English', 'A-1-002'),
('Pride and Prejudice', 'Jane Austen', '9780141439518', 1, 'Penguin Classics', 1813, 432, 'English', 'A-1-003'),
('The Great Gatsby', 'F. Scott Fitzgerald', '9780743273565', 1, 'Scribner', 1925, 180, 'English', 'A-1-004'),
('A Brief History of Time', 'Stephen Hawking', '9780553380163', 3, 'Bantam Books', 1988, 256, 'English', 'B-2-001'),
('The Origin of Species', 'Charles Darwin', '9780140436174', 3, 'Penguin Classics', 1859, 544, 'English', 'B-2-002'),
('Sapiens', 'Yuval Noah Harari', '9780062316097', 4, 'Harper', 2015, 443, 'English', 'C-3-001'),
('The Art of War', 'Sun Tzu', '9780486425559', 4, 'Dover Publications', 500, 112, 'English', 'C-3-002'),
('Mathematics Form 1', 'Tanzania Institute of Education', '9789987123456', 6, 'TIE', 2018, 280, 'English', 'D-4-001'),
('English Form 1', 'Tanzania Institute of Education', '9789987123457', 6, 'TIE', 2018, 320, 'English', 'D-4-002');

-- Insert sample book copies
INSERT INTO `books_register` (`book_id`, `accession_number`, `status`) VALUES
(1, 'ACC001', 'available'),
(1, 'ACC002', 'available'),
(1, 'ACC003', 'available'),
(2, 'ACC004', 'available'),
(2, 'ACC005', 'available'),
(3, 'ACC006', 'available'),
(3, 'ACC007', 'available'),
(4, 'ACC008', 'available'),
(5, 'ACC009', 'available'),
(5, 'ACC010', 'available'),
(6, 'ACC011', 'available'),
(7, 'ACC012', 'available'),
(8, 'ACC013', 'available'),
(9, 'ACC014', 'available'),
(9, 'ACC015', 'available'),
(9, 'ACC016', 'available'),
(10, 'ACC017', 'available'),
(10, 'ACC018', 'available'),
(10, 'ACC019', 'available'),
(10, 'ACC020', 'available');

-- Create indexes for better performance
CREATE INDEX idx_books_title_author ON books(title, author);
CREATE INDEX idx_students_name ON students(firstname, lastname);
CREATE INDEX idx_teachers_name ON teachers(firstname, lastname);
CREATE INDEX idx_borrow_dates ON borrow(created_at, due_date);
CREATE INDEX idx_returns_date ON returns(created_at);

-- Create views for commonly used queries
CREATE VIEW v_available_books AS
SELECT 
    b.id,
    b.title,
    b.author,
    b.isbn,
    c.name as category_name,
    b.publisher,
    b.publication_year,
    COUNT(br.id) as total_copies,
    SUM(CASE WHEN br.status = 'available' THEN 1 ELSE 0 END) as available_copies
FROM books b
LEFT JOIN category c ON b.category_id = c.id
LEFT JOIN books_register br ON b.id = br.book_id
WHERE b.status = 'active'
GROUP BY b.id;

CREATE VIEW v_borrowed_books AS
SELECT 
    bo.id,
    bo.created_at as borrow_date,
    bo.due_date,
    br.accession_number,
    b.title,
    b.author,
    CASE 
        WHEN bo.borrower_type = 'student' THEN CONCAT(s.firstname, ' ', s.lastname)
        WHEN bo.borrower_type = 'teacher' THEN CONCAT(t.firstname, ' ', t.lastname)
    END as borrower_name,
    CASE 
        WHEN bo.borrower_type = 'student' THEN s.admission_number
        WHEN bo.borrower_type = 'teacher' THEN t.employee_number
    END as borrower_number,
    bo.borrower_type,
    a.fullname as issued_by,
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
JOIN admin a ON bo.issued_by = a.id
WHERE bo.returned_at IS NULL;

-- Create triggers for automatic updates
DELIMITER $$

CREATE TRIGGER update_book_register_status 
AFTER INSERT ON borrow 
FOR EACH ROW
BEGIN
    UPDATE books_register 
    SET status = 'borrowed' 
    WHERE id = NEW.register_id;
END$$

CREATE TRIGGER restore_book_register_status 
AFTER INSERT ON returns 
FOR EACH ROW
BEGIN
    UPDATE books_register 
    SET status = 'available' 
    WHERE id = (SELECT register_id FROM borrow WHERE id = NEW.borrow_id);
    
    UPDATE borrow 
    SET returned_at = NOW() 
    WHERE id = NEW.borrow_id;
END$$

DELIMITER ;

COMMIT;