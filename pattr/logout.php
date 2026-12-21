<?php
/**
 * ============================================================
 * LOGOUT HANDLER
 * ============================================================
 * 
 * Destroys the current user session and redirects to the login page.
 * 
 * How it works:
 * 1. Include database.php (which calls session_start())
 * 2. session_destroy() removes all session data, effectively
 *    logging the user out by removing $_SESSION['user_id']
 * 3. Redirect to the login page (index.php)
 * 
 * This file has no HTML output - it only processes the logout
 * action and redirects immediately.
 * 
 * Accessed via: Navbar dropdown menu -> Logout link
 * File: pattr/logout.php
 * ============================================================
 */

// Include database config (starts session)
require_once __DIR__ . '/config/database.php';

// Destroy the session - removes all session variables including user_id
session_destroy();

// Redirect to login page
header('Location: ' . BASE_URL . '/index.php');
exit;
