<?php
/**Author: Surajudeen Ologun
 * ============================================================
 * AUTHENTICATION HELPER FUNCTIONS
 * ============================================================
 * 
 * This file contains reusable functions for user authentication
 * and common database queries used across multiple pages.
 * 
 * Functions included:
 * - isLoggedIn()          : Check if a user session exists
 * - requireLogin()        : Redirect unauthenticated users to login
 * - getCurrentUser()      : Fetch current logged-in user's data
 * - getUserById()         : Fetch any user's data by their ID
 * - getFriendshipStatus() : Check friendship between two users
 * - countFriends()        : Count accepted friends for a user
 * - countPendingRequests(): Count pending friend requests
 * - timeAgo()             : Convert datetime to human-readable format
 * 
 * This file is included via require_once in every PHP page
 * after database.php to ensure $pdo and session are available.
 * ============================================================
 */

/**
 * Check if a user is currently logged in
 * 
 * Uses PHP sessions to determine login state. When a user logs in,
 * their user ID is stored in $_SESSION['user_id']. This function
 * checks if that session variable exists.
 * 
 * @return bool True if user is logged in, false otherwise
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

/**
 * Require user to be logged in - redirect if not
 * 
 * Called at the top of protected pages (home, profile, friends, etc.)
 * to ensure only authenticated users can access them. If the user
 * is not logged in, they are redirected to the login page.
 * 
 * Uses header('Location') for server-side redirect and exit() to
 * stop further PHP execution after the redirect.
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

/**
 * Get the currently logged-in user's data from the database
 * 
 * Fetches the user record matching the session's user_id.
 * The password field is deliberately excluded from the SELECT
 * for security - we never want password hashes in memory
 * longer than necessary.
 * 
 * @param  PDO $pdo  The database connection object
 * @return array|null User data as associative array, or null if not logged in
 */
function getCurrentUser($pdo) {
    if (!isLoggedIn()) return null;

    // Prepared statement prevents SQL injection by using ? placeholders
    $stmt = $pdo->prepare("SELECT id, username, full_name, email, level, profile_picture, cover_picture, bio, created_at FROM User WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch();
}

/**
 * Get any user's data by their ID
 * 
 * Used on profile pages and search results to display user info.
 * Like getCurrentUser(), the password is excluded from results.
 * 
 * @param  PDO $pdo  The database connection object
 * @param  int $id   The user's ID to look up
 * @return array|null User data as associative array, or null if not found
 */
function getUserById($pdo, $id) {
    $stmt = $pdo->prepare("SELECT id, username, full_name, email, level, profile_picture, cover_picture, bio, created_at FROM User WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Get the friendship status between two users
 * 
 * Checks the friendships table for any relationship (pending or accepted)
 * between two users, regardless of who sent the request. The OR condition
 * handles both directions (A->B or B->A).
 * 
 * @param  PDO $pdo     The database connection object
 * @param  int $userId1 First user's ID
 * @param  int $userId2 Second user's ID
 * @return array|null   Friendship record with status, or null if no relationship
 */
function getFriendshipStatus($pdo, $userId1, $userId2) {
    $stmt = $pdo->prepare("SELECT * FROM Friendships WHERE (requester_id = ? AND receiver_id = ?) OR (requester_id = ? AND receiver_id = ?)");
    $stmt->execute([$userId1, $userId2, $userId2, $userId1]);
    return $stmt->fetch();
}

/**
 * Count the number of accepted friends for a user
 * 
 * Counts rows in the friendships table where the user appears
 * as either requester or receiver AND the status is 'accepted'.
 * Used to display friend count on profile pages.
 * 
 * @param  PDO $pdo    The database connection object
 * @param  int $userId The user's ID
 * @return int         Number of accepted friends
 */
function countFriends($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM Friendships WHERE (requester_id = ? OR receiver_id = ?) AND status = 'accepted'");
    $stmt->execute([$userId, $userId]);
    $result = $stmt->fetch();
    return $result['count'];
}

/**
 * Count pending friend requests received by a user
 * 
 * Only counts requests where the user is the RECEIVER (not sender)
 * and the status is still 'pending'. Used to show the notification
 * badge count on the Friends icon in the navbar.
 * 
 * @param  PDO $pdo    The database connection object
 * @param  int $userId The user's ID
 * @return int         Number of pending requests
 */
function countPendingRequests($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM Friendships WHERE receiver_id = ? AND status = 'pending'");
    $stmt->execute([$userId]);
    $result = $stmt->fetch();
    return $result['count'];
}

/**
 * Convert a datetime string to a human-readable "time ago" format
 * 
 * Takes a datetime string (from the database) and returns a
 * relative time string like "5 min ago", "2 hours ago", etc.
 * Uses PHP's DateTime and DateInterval classes for accurate calculation.
 * 
 * @param  string $datetime A datetime string (e.g., "2024-01-15 14:30:00")
 * @return string           Human-readable time difference (e.g., "3 hrs ago")
 */
function timeAgo($datetime) {
    $now = new DateTime();              // Current date and time
    $ago = new DateTime($datetime);     // The timestamp to compare
    $diff = $now->diff($ago);           // Calculate the difference

    // Return the largest meaningful time unit
    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hr' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' min' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}
