<?php
/**
 * ============================================================
 * AJAX HANDLER: Send a Friend Request
 * ============================================================
 * 
 * Handles sending friend requests via AJAX. Creates a new record
 * in the friendships table with status = 'pending'.
 * 
 * Process:
 * 1. Verify user is logged in
 * 2. Validate the target user ID (can't friend yourself)
 * 3. Check if a friendship/request already exists between the two users
 * 4. Insert a new pending friendship record
 * 5. Return JSON response
 * 
 * The JavaScript in main.js updates the button text to
 * "Request Sent" and disables it after a successful request.
 * 
 * The receiver can accept the request on the Friends page
 * (friends.php), which calls accept_friend.php.
 * 
 * Called by: sendFriendRequest() function in js/main.js
 * File: pattr/ajax/friend_request.php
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

// Get the target user's ID
$receiverId = (int)($_POST['user_id'] ?? 0);

// Validate: can't send request to yourself or invalid ID
if ($receiverId <= 0 || $receiverId == $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

// Check if a friendship or pending request already exists
// Checks both directions: A->B and B->A
$stmt = $pdo->prepare("SELECT id FROM Friendships WHERE (requester_id = ? AND receiver_id = ?) OR (requester_id = ? AND receiver_id = ?)");
$stmt->execute([$_SESSION['user_id'], $receiverId, $receiverId, $_SESSION['user_id']]);

if ($stmt->fetch()) {
    // A relationship already exists (pending or accepted)
    echo json_encode(['success' => false, 'message' => 'Request already exists']);
    exit;
}

// Insert new friendship record with 'pending' status
// The requester is the current user, receiver is the target user
$stmt = $pdo->prepare("INSERT INTO Friendships (requester_id, receiver_id, status) VALUES (?, ?, 'pending')");
$stmt->execute([$_SESSION['user_id'], $receiverId]);

// Return success response
echo json_encode(['success' => true]);
