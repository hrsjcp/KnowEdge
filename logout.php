<?php
/**
 * Logout Page
 * 
 * Handles user logout and session destruction.
 */

require_once 'includes/auth.php';

// Perform logout
logoutUser();

// Redirect to home page
header('Location: index.php');
exit;