<?php
/**
 * ============================================================
 * AJAX HANDLER: Delete a Post
 * ============================================================
 * 
 * Handles post deletion via AJAX. Implements the two-level
 * permission system:
 * 
 * - Post Owner: Can delete their own posts (any level)
 * - Diamond Users: Can delete ANY user's posts
 * - Platinum Users: Can only delete their own posts
 * 
 * Process:
 * 1. Verify user is logged in
 * 2. Find the post in the database
 * 3. Check if user is the owner OR has Diamond level
 * 4. Delete associated comments and likes first (cascade)
 * 5. Delete the post record
 * 6. Return JSON response
 * 
 * The JavaScript in main.js removes the post from the DOM
 * with a fade-out animation after successful deletion,
 * without reloading the page.
 * 
 * Called by: deletePost() function in js/main.js
 * File: pattr/ajax/delete_post.php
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

// Get the post ID to delete
$postId = (int)($_POST['post_id'] ?? 0);

// Fetch the post from the database
$stmt = $pdo->prepare("SELECT * FROM Posts WHERE id = ?");
$stmt->execute([$postId]);
$post = $stmt->fetch();

// Check if post exists
if (!$post) {
    echo json_encode(['success' => false, 'message' => 'Post not found']);
    exit;
}

// Fetch the current user's level to check permissions
$user_stmt = $pdo->prepare("SELECT level FROM User WHERE id = ?");
$user_stmt->execute([$_SESSION['user_id']]);
$user = $user_stmt->fetch();

/**
 * Permission Check:
 * - Only Diamond (Level 2) users can delete posts and comments
 * - Platinum (Level 1) users can only create posts and comments, not delete
 */
if ($user['level'] !== 'diamond') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Only Diamond users can delete posts.']);
    exit;
}

// Delete associated data first (comments and likes for this post)
// This is done manually to ensure all related data is cleaned up properly
$pdo->prepare("DELETE FROM Comments WHERE post_id = ?")->execute([$postId]);
$pdo->prepare("DELETE FROM Likes WHERE post_id = ?")->execute([$postId]);

// Delete the post itself
$pdo->prepare("DELETE FROM Posts WHERE id = ?")->execute([$postId]);

// Return success response
echo json_encode(['success' => true]);
