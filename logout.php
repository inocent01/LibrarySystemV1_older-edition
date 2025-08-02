<?php
/**
 * Logout Script
 * Developed by Wolfgang Pascal Kitange — 2025 ©
 */

require_once 'config/config.php';
require_once 'models/Admin.php';

// Logout user
Admin::logout();

// Redirect to login page
header('Location: login.php');
exit;
?>