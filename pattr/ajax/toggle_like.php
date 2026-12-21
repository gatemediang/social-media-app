<?php
/**
 * ============================================================
 * AJAX HANDLER: Toggle Like on a Post
 * ============================================================
 * 
 * Handles the like/unlike action on posts. This is called via
 * JavaScript XMLHttpRequest (AJAX) from main.js when the user
 * clicks the Like button. The page does NOT reload.
 * 
 * Toggle Logic:
 * - If user has NOT liked the post: INSERT a new like record
 * - If user HAS liked the post: DELETE the existing like record
 * 
 * Response Format (JSON):
 * {
 *   "success": true/false,
 *   "liked": true/false,     // Current like state after toggle
 *   "count": 5               // Updated total like count for the post
 * }
 * 
 * The JavaScript in main.js uses this response to:
 * - Toggle the heart icon (filled/outline) via DOM manipulation
 * - Update the like count number displayed on the post
 * - Add a brief scale animation for visual feedback
 * 
 * Called by: toggleLike() function in js/main.js
 * File: pattr/ajax/toggle_like.php
 * ============================================================
 */

// Include database and auth helpers
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Set response type to JSON for AJAX communication
header('Content-Type: application/json');

// Verify user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Not logged in']);
    exit;
}

// Get the post ID from the POST data
$postId = (int)($_POST['post_id'] ?? 0);
if ($postId <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid post ID']);
    exit;
}

// Check if the user has already liked this post
$stmt = $pdo->prepare("SELECT id FROM Likes WHERE post_id = ? AND user_id = ?");
$stmt->execute([$postId, $_SESSION['user_id']]);
$existing = $stmt->fetch();

if ($existing) {
    // User already liked it -> UNLIKE (remove the like record)
    $stmt = $pdo->prepare("DELETE FROM Likes WHERE id = ?");
    $stmt->execute([$existing['id']]);
    $liked = false;
} else {
    // User hasn't liked it -> LIKE (insert a new like record)
    $stmt = $pdo->prepare("INSERT INTO Likes (post_id, user_id) VALUES (?, ?)");
    $stmt->execute([$postId, $_SESSION['user_id']]);
    $liked = true;
}

// Get the updated total like count for the post
$stmt = $pdo->prepare("SELECT COUNT(*) as count FROM Likes WHERE post_id = ?");
$stmt->execute([$postId]);
$count = $stmt->fetch()['count'];

// Fetch updated liker names for display
$likers_stmt = $pdo->prepare("SELECT u.full_name FROM Likes l JOIN User u ON l.user_id = u.id WHERE l.post_id = ? ORDER BY l.id DESC");
$likers_stmt->execute([$postId]);
$likers = $likers_stmt->fetchAll();
$likerNames = array_map(function($l) { return $l['full_name']; }, $likers);

// Return JSON response to JavaScript
echo json_encode(['success' => true, 'liked' => $liked, 'count' => $count, 'likerNames' => $likerNames]);
