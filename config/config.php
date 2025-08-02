<?php
/**
 * Library Management System Configuration
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'libsystem');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Application Configuration
define('APP_NAME', 'Library Management System');
define('APP_VERSION', '1.0.0');
define('APP_DEVELOPER', 'Wolfgang Pascal Kitange');
define('APP_COPYRIGHT', '2025 ©');

// Security Configuration
define('SESSION_TIMEOUT', 1800); // 30 minutes
define('CSRF_TOKEN_NAME', 'csrf_token');
define('PASSWORD_MIN_LENGTH', 8);

// API Configuration
define('SDS_API_URL', 'https://api.schooldata.co.tz/students');
define('SDS_API_KEY', 'your_api_key_here');
define('API_TIMEOUT', 30);

// File Upload Configuration
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('UPLOAD_DIR', 'uploads/');

// Pagination
define('RECORDS_PER_PAGE', 20);

// Date Format
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');

// Timezone
date_default_timezone_set('Africa/Dar_es_Salaam');

// Error Reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);