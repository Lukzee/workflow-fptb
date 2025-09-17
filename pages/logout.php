<?php
/**
 * Logout Page
 * Workflow System for Tertiary Institution
 */

require_once '../config/config.php';
require_once '../includes/auth.php';

// Perform logout
Auth::logout();

// Redirect to login page
redirect('../index.php');
?>

