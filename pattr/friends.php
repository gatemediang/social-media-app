<?php
/**Author: Surajudeen Ologun
 * ============================================================
 * FRIENDS PAGE
 * ============================================================
 * 
 * Displays the current user's friends list and any pending
 * friend requests waiting for them to accept.
 * 
 * Two Sections:
 * 1. Friend Requests (top): Shows pending requests where the
 *    current user is the receiver. Each request has a "Confirm"
 *    button that calls acceptFriendRequest() via AJAX.
 * 
 * 2. All Friends (bottom): Shows all accepted friendships.
 *    Each friend card links to their profile page.
 * 
 * Database Queries:
 * - Friends query: Joins users + friendships where status = 'accepted'
 *   and current user is either requester or receiver
 * - Requests query: Joins users + friendships where status = 'pending'
 *   and current user is the receiver
 * 
 * File: pattr/friends.php
 * ============================================================
 */

// Include header (provides navbar, CSS, $pdo, $currentUser)
require_once __DIR__ . '/includes/header.php';

// Redirect to login if not authenticated
requireLogin();

/**
 * Fetch Accepted Friends
 * 
 * Query joins the users table with friendships table to get
 * friend details. The OR condition handles both directions:
 * - Current user sent the request (requester_id = current user)
 * - Current user received the request (receiver_id = current user)
 * Only returns friendships with 'accepted' status.
 */
$friends_stmt = $pdo->prepare("
    SELECT u.id, u.username, u.full_name, u.profile_picture, u.level
    FROM User u
    INNER JOIN Friendships f ON (
        (f.requester_id = ? AND f.receiver_id = u.id) OR
        (f.receiver_id = ? AND f.requester_id = u.id)
    )
    WHERE f.status = 'accepted'
");
$friends_stmt->execute([$currentUser['id'], $currentUser['id']]);
$friends = $friends_stmt->fetchAll();

/**
 * Fetch Pending Friend Requests
 * 
 * Only fetches requests where the current user is the RECEIVER
 * (someone else sent them a request). Joins with users table
 * to get the requester's profile info for display.
 */
$requests_stmt = $pdo->prepare("
    SELECT f.id as friendship_id, u.id, u.username, u.full_name, u.profile_picture, u.level
    FROM User u
    INNER JOIN Friendships f ON f.requester_id = u.id
    WHERE f.receiver_id = ? AND f.status = 'pending'
");
$requests_stmt->execute([$currentUser['id']]);
$requests = $requests_stmt->fetchAll();
?>

    <!-- Main Content Container -->
    <div class="container main-content" style="max-width: 960px;">

        <!-- ============================================================
             FRIEND REQUESTS SECTION
             Only displayed if there are pending requests.
             Each request card has a Confirm button that triggers
             acceptFriendRequest() JavaScript function via AJAX.
             ============================================================ -->
        <?php if (!empty($requests)): ?>
        <div class="friends-page-header mb-3">
            <h3><i class="bi bi-person-plus-fill me-2" style="color: var(--pattr-pink-dark);"></i>Friend Requests</h3>
        </div>
        <div class="row g-3 mb-4">
            <?php foreach ($requests as $req): ?>
                <div class="col-md-4 col-sm-6">
                    <!-- Each request card has a unique ID for DOM manipulation after accepting -->
                    <div class="friend-card" id="request-<?= $req['friendship_id'] ?>">
                        <!-- Profile picture links to the requester's profile -->
                        <a href="<?= BASE_URL ?>/profile.php?id=<?= $req['id'] ?>">
                            <?php if ($req['profile_picture']): ?>
                                <img src="<?= htmlspecialchars($req['profile_picture']) ?>" alt="<?= htmlspecialchars($req['full_name']) ?>" class="friend-card-avatar">
                            <?php else: ?>
                                <!-- Placeholder icon if no profile picture -->
                                <div class="friend-card-avatar d-flex align-items-center justify-content-center mx-auto" style="background: var(--pattr-pink-lighter);">
                                    <i class="bi bi-person-fill" style="font-size: 28px; color: var(--pattr-pink-dark);"></i>
                                </div>
                            <?php endif; ?>
                        </a>
                        <div class="friend-card-name"><?= htmlspecialchars($req['full_name']) ?></div>
                        <div class="friend-card-username">@<?= htmlspecialchars($req['username']) ?></div>
                        <!-- Confirm button calls AJAX handler to accept the request -->
                        <button class="btn btn-pattr btn-sm mb-2" style="width: 100%; padding: 8px;" onclick="acceptFriendRequest(<?= $req['friendship_id'] ?>, this)">
                            Confirm
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <hr class="my-4" style="border-color: var(--pattr-border);">
        <?php endif; ?>

        <!-- ============================================================
             ALL FRIENDS SECTION
             Displays all accepted friends in a responsive grid.
             Shows a count in the heading and an empty state message
             if the user has no friends yet.
             ============================================================ -->
        <div class="friends-page-header">
            <h3><i class="bi bi-people-fill me-2" style="color: var(--pattr-pink-dark);"></i>All Friends (<?= count($friends) ?>)</h3>
        </div>

        <?php if (empty($friends)): ?>
            <!-- Empty state - shown when user has no friends -->
            <div class="empty-state">
                <i class="bi bi-people"></i>
                <p>No friends yet. Start connecting!</p>
            </div>
        <?php else: ?>
            <!-- Friends grid - responsive 3-column on desktop, 2-column on tablet -->
            <div class="row g-3 mt-2">
                <?php foreach ($friends as $friend): ?>
                    <div class="col-md-4 col-sm-6">
                        <div class="friend-card">
                            <!-- Profile picture links to friend's profile page -->
                            <a href="<?= BASE_URL ?>/profile.php?id=<?= $friend['id'] ?>">
                                <?php if ($friend['profile_picture']): ?>
                                    <img src="<?= htmlspecialchars($friend['profile_picture']) ?>" alt="<?= htmlspecialchars($friend['full_name']) ?>" class="friend-card-avatar">
                                <?php else: ?>
                                    <div class="friend-card-avatar d-flex align-items-center justify-content-center mx-auto" style="background: var(--pattr-pink-lighter);">
                                        <i class="bi bi-person-fill" style="font-size: 28px; color: var(--pattr-pink-dark);"></i>
                                    </div>
                                <?php endif; ?>
                            </a>
                            <div class="friend-card-name"><?= htmlspecialchars($friend['full_name']) ?></div>
                            <div class="friend-card-username">@<?= htmlspecialchars($friend['username']) ?></div>
                            <a href="<?= BASE_URL ?>/profile.php?id=<?= $friend['id'] ?>" class="btn btn-pattr-outline btn-sm" style="width: 100%;">View Profile</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
