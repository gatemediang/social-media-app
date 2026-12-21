<?php
/**
 * ============================================================
 * AJAX HANDLER: Accept a Friend Request
 * ============================================================
 * 
 * Handles accepting a pending friend request via AJAX.
 * Updates the friendship record status from 'pending' to 'accepted'.
 * 
 * Security:
 * - Verifies the request belongs to the current user (receiver_id check)
 * - Only processes requests with 'pending' status
 * - Prevents accepting requests meant for other users
 * 
 * After acceptance, both users appear in each other's friends list
 * on the Friends page (friends.php).
 * 
 * The JavaScript in main.js changes the button text to "Accepted!"
 * and reloads the page after a short delay.
 * 
 * Called by: acceptFriendRequest() function in js/main.js
 * File: pattr/ajax/accept_friend.php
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

// Get the friendship record ID
$friendshipId = (int)($_POST['friendship_id'] ?? 0);

// Verify this request:
// 1. Exists in the database
// 2. Is addressed to the current user (receiver_id matches)
// 3. Has 'pending' status (hasn't been accepted already)
$stmt = $pdo->prepare("SELECT * FROM Friendships WHERE id = ? AND receiver_id = ? AND status = 'pending'");
$stmt->execute([$friendshipId, $_SESSION['user_id']]);
$friendship = $stmt->fetch();

if (!$friendship) {
    echo json_encode(['success' => false, 'message' => 'Request not found']);
    exit;
}

// Update the friendship status from 'pending' to 'accepted'
$stmt = $pdo->prepare("UPDATE Friendships SET status = 'accepted' WHERE id = ?");
$stmt->execute([$friendshipId]);

// Return success response
echo json_encode(['success' => true]);
