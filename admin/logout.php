<?php
/**
 * Admin Logout
 * 
 * Logs out the admin and redirects to admin login page.
 */

require_once __DIR__ . '/../includes/auth.php';

// Logout admin
logoutAdmin();

// Redirect to admin login
header('Location: ../admin-login.php');
exit;