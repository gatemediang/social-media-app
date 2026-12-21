<?php
/**
 * ============================================================
 * AJAX HANDLER: Add a Comment to a Post
 * ============================================================
 * 
 * Handles comment submission via AJAX (XMLHttpRequest).
 * Called when a user types a comment and presses Enter or
 * clicks the send button.
 * 
 * Process:
 * 1. Verify user is logged in
 * 2. Validate post ID and comment content
 * 3. Insert comment into the comments table
 * 4. Return JSON success response
 * 
 * The JavaScript in main.js reloads the page after a successful
 * comment to display the new comment in the comments section.
 * 
 * Called by: submitComment() function in js/main.js
 * File: pattr/ajax/add_comment.php
 * ============================================================
 */

// Include database and auth helpers
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Set response type to JSON
header('Content-Type: application/json');

// Verify user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Get and validate input data
$postId = (int)($_POST['post_id'] ?? 0);
$content = trim($_POST['content'] ?? '');

// Both post ID and comment text are required
if ($postId <= 0 || empty($content)) {
    echo json_encode(['success' => false, 'message' => 'Invalid input']);
    exit;
}

// Insert the comment into the database
// Links the comment to both the post (post_id) and the user (user_id)
$stmt = $pdo->prepare("INSERT INTO Comments (post_id, user_id, content) VALUES (?, ?, ?)");
$stmt->execute([$postId, $_SESSION['user_id'], $content]);

// Return success response to JavaScript
echo json_encode(['success' => true]);
