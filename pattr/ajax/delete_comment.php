<?php
/**
 * ============================================================
 * AJAX HANDLER: Delete a Comment
 * ============================================================
 * 
 * Handles comment deletion via AJAX. Uses the same two-level
 * permission system as post deletion:
 * 
 * - Comment Owner: Can delete their own comments (any level)
 * - Diamond Users: Can delete ANY user's comments
 * - Platinum Users: Can only delete their own comments
 * 
 * The JavaScript in main.js removes the comment element from
 * the DOM with a fade-out animation after successful deletion.
 * 
 * Called by: deleteComment() function in js/main.js
 * File: pattr/ajax/delete_comment.php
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

// Get the comment ID to delete
$commentId = (int)($_POST['comment_id'] ?? 0);

// Fetch the comment from the database
$stmt = $pdo->prepare("SELECT * FROM Comments WHERE id = ?");
$stmt->execute([$commentId]);
$comment = $stmt->fetch();

// Check if comment exists
if (!$comment) {
    echo json_encode(['success' => false, 'message' => 'Comment not found']);
    exit;
}

// Fetch current user's level for permission check
$user_stmt = $pdo->prepare("SELECT level FROM User WHERE id = ?");
$user_stmt->execute([$_SESSION['user_id']]);
$user = $user_stmt->fetch();

// Permission check: only Diamond users can delete
if ($user['level'] !== 'diamond') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Only Diamond users can delete comments.']);
    exit;
}

// Delete the comment from the database
$pdo->prepare("DELETE FROM Comments WHERE id = ?")->execute([$commentId]);

// Return success response
echo json_encode(['success' => true]);
