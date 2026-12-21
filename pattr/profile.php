<?php
/**
 * ============================================================
 * PROFILE PAGE
 * ============================================================
 * 
 * Displays a user's profile page, dynamically generated based
 * on the user ID passed in the URL (?id=X).
 * 
 * Two Views:
 * 1. OWN PROFILE: Shows edit buttons for cover photo, profile
 *    picture, and bio. Includes create post form.
 * 2. OTHER USER'S PROFILE: Shows friendship status button
 *    (Add Friend / Request Pending / Friends).
 * 
 * IMPORTANT: All POST handling (file uploads, bio updates) MUST
 * happen BEFORE require_once header.php because header.php outputs
 * HTML. PHP's header() function for redirects cannot be called
 * after HTML output has started ("headers already sent" error).
 * 
 * Profile Sections:
 * - Cover Photo: Full-width banner image with edit option
 * - Profile Avatar: Circular profile picture with camera edit icon
 * - User Info: Name, friend count, level badge
 * - Intro Card: Bio, username, join date, membership level
 * - Posts: All posts by this user (with like/comment/delete)
 * - Edit Profile Modal: Bootstrap modal for updating bio
 * 
 * File: pattr/profile.php
 * ============================================================
 */

// Include database and auth FIRST (without any HTML output)
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();

// Get current user and determine which profile to display
$currentUser = getCurrentUser($pdo);
$profileId = isset($_GET['id']) ? (int)$_GET['id'] : (int)$currentUser['id'];
$isOwnProfile = ($profileId == $currentUser['id']);

/**
 * Handle Profile Update POST Requests
 * 
 * CRITICAL: These must run BEFORE header.php is included because
 * they use header('Location: ...') redirects. PHP cannot send
 * HTTP headers after HTML output has begun.
 * 
 * Three possible updates (only for own profile):
 * 1. Bio update - from the Edit Profile modal form
 * 2. Profile picture upload - from the camera icon on avatar
 * 3. Cover photo upload - from the "Edit Cover" button
 * 
 * Each update saves to the database, then redirects back to the
 * profile page to show the updated data (POST-Redirect-GET pattern).
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $isOwnProfile) {

    // Handle bio update from the Edit Profile modal
    if (isset($_POST['update_bio'])) {
        $bio = trim($_POST['bio']);
        $stmt = $pdo->prepare("UPDATE User SET bio = ? WHERE id = ?");
        $stmt->execute([$bio, $currentUser['id']]);
        header('Location: ' . BASE_URL . '/profile.php?id=' . $currentUser['id']);
        exit;
    }

    // Handle profile picture upload
    if (isset($_FILES['profile_pic'])) {
        if ($_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
            $filename = 'profile_' . $currentUser['id'] . '_' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/uploads/profile/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $dest = $uploadDir . $filename;
            if (move_uploaded_file($_FILES['profile_pic']['tmp_name'], $dest)) {
                $url = BASE_URL . '/uploads/profile/' . $filename;
                $stmt = $pdo->prepare("UPDATE User SET profile_picture = ? WHERE id = ?");
                $stmt->execute([$url, $currentUser['id']]);
            }
        }
        header('Location: ' . BASE_URL . '/profile.php?id=' . $currentUser['id']);
        exit;
    }

    // Handle cover photo upload
    if (isset($_FILES['cover_pic'])) {
        if ($_FILES['cover_pic']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['cover_pic']['name'], PATHINFO_EXTENSION));
            $filename = 'cover_' . $currentUser['id'] . '_' . time() . '.' . $ext;
            $uploadDir = __DIR__ . '/uploads/cover/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            $dest = $uploadDir . $filename;
            if (move_uploaded_file($_FILES['cover_pic']['tmp_name'], $dest)) {
                $url = BASE_URL . '/uploads/cover/' . $filename;
                $stmt = $pdo->prepare("UPDATE User SET cover_picture = ? WHERE id = ?");
                $stmt->execute([$url, $currentUser['id']]);
            }
        }
        header('Location: ' . BASE_URL . '/profile.php?id=' . $currentUser['id']);
        exit;
    }
}

/**
 * Now include header.php (outputs HTML)
 * This is safe because all POST handling and redirects are done above.
 */
require_once __DIR__ . '/includes/header.php';

// Fetch the profile user's data from the database
$profileUser = getUserById($pdo, $profileId);

// Handle case where user ID doesn't exist in the database
if (!$profileUser) {
    echo '<div class="container mt-5"><div class="alert alert-danger">User not found.</div></div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

// Determine profile ownership and fetch related data
$isOwnProfile = ($profileUser['id'] == $currentUser['id']);
$friendCount = countFriends($pdo, $profileUser['id']);

// Only check friendship status if viewing another user's profile
$friendshipStatus = !$isOwnProfile ? getFriendshipStatus($pdo, $currentUser['id'], $profileUser['id']) : null;

/**
 * Fetch This User's Posts
 * 
 * Same query structure as home.php but filtered by user ID.
 * Includes subqueries for like and comment counts.
 */
$posts_stmt = $pdo->prepare("
    SELECT p.*, u.username, u.full_name, u.profile_picture, u.level,
        (SELECT COUNT(*) FROM Likes WHERE post_id = p.id) as like_count,
        (SELECT COUNT(*) FROM Comments WHERE post_id = p.id) as comment_count
    FROM Posts p
    JOIN User u ON p.user_id = u.id
    WHERE p.user_id = ?
    ORDER BY p.created_at DESC
");
$posts_stmt->execute([$profileId]);
$posts = $posts_stmt->fetchAll();

// Format the join date for display (e.g., "January 2024")
$joinedDate = date('F Y', strtotime($profileUser['created_at']));
?>

    <!-- ============================================================
         PROFILE PAGE LAYOUT
         Single centered column (max 960px width).
         Contains: Profile header (cover + avatar + info),
         Two-column body (intro sidebar + posts feed).
         ============================================================ -->
    <div class="container-fluid" style="max-width: 960px;">

        <!-- ============================================================
             PROFILE HEADER
             Full-width section with cover photo, profile avatar,
             user name, friend count, level badge, and action buttons.
             ============================================================ -->
        <div class="profile-header">
            <!-- Cover Photo - full-width banner with edit option (own profile only) -->
            <div class="cover-photo-container">
                <?php if ($profileUser['cover_picture']): ?>
                    <img src="<?= htmlspecialchars($profileUser['cover_picture']) ?>" alt="Cover photo of <?= htmlspecialchars($profileUser['full_name']) ?>" class="cover-photo">
                <?php endif; ?>
                <?php if ($isOwnProfile): ?>
                    <form id="coverForm" method="POST" action="<?= BASE_URL ?>/profile.php?id=<?= $currentUser['id'] ?>" enctype="multipart/form-data" style="display: inline;">
                        <label class="cover-edit-btn" title="Change cover photo" onclick="document.getElementById('cover_pic_input').click(); return false;">
                            <i class="bi bi-camera-fill"></i> Edit Cover
                        </label>
                        <input type="file" id="cover_pic_input" name="cover_pic" accept="image/*" style="display: none;" aria-label="Upload cover photo">
                    </form>
                    <script>document.getElementById('cover_pic_input').addEventListener('change', function() { document.getElementById('coverForm').submit(); });</script>
                <?php endif; ?>
            </div>

            <!-- Profile Info -->
            <div class="profile-info-section">
                <div class="d-flex flex-wrap align-items-end justify-content-between">
                    <div class="d-flex align-items-end gap-3 flex-wrap">
                        <!-- Profile Avatar -->
                        <div class="profile-avatar-container">
                            <?php if ($profileUser['profile_picture']): ?>
                                <img src="<?= htmlspecialchars($profileUser['profile_picture']) ?>" alt="Profile picture of <?= htmlspecialchars($profileUser['full_name']) ?>" class="profile-avatar">
                            <?php else: ?>
                                <div class="profile-avatar d-flex align-items-center justify-content-center" style="background: var(--pattr-pink-lighter);">
                                    <i class="bi bi-person-fill" style="font-size: 48px; color: var(--pattr-pink-dark);"></i>
                                </div>
                            <?php endif; ?>
                            <?php if ($isOwnProfile): ?>
                                <form id="profilePicForm" method="POST" action="<?= BASE_URL ?>/profile.php?id=<?= $currentUser['id'] ?>" enctype="multipart/form-data">
                                    <label class="profile-avatar-edit" title="Change profile picture" onclick="document.getElementById('profile_pic_input').click(); return false;">
                                        <i class="bi bi-camera-fill"></i>
                                    </label>
                                    <input type="file" id="profile_pic_input" name="profile_pic" accept="image/*" style="display: none;" aria-label="Upload profile picture">
                                </form>
                                <script>document.getElementById('profile_pic_input').addEventListener('change', function() { document.getElementById('profilePicForm').submit(); });</script>
                            <?php endif; ?>
                        </div>

                        <div class="pb-2">
                            <h1 class="profile-name"><?= htmlspecialchars($profileUser['full_name']) ?></h1>
                            <p class="profile-friends-count mb-0"><?= $friendCount ?> friend<?= $friendCount !== 1 ? 's' : '' ?></p>
                            <span class="user-level-badge <?= $profileUser['level'] === 'diamond' ? 'badge-diamond' : 'badge-platinum' ?>">
                                <i class="bi <?= $profileUser['level'] === 'diamond' ? 'bi-gem' : 'bi-person-circle' ?>"></i>
                                <?= ucfirst($profileUser['level']) ?> User
                            </span>
                        </div>
                    </div>

                    <div class="pb-2">
                        <?php if ($isOwnProfile): ?>
                            <button class="btn-edit-profile" data-bs-toggle="modal" data-bs-target="#editProfileModal">
                                <i class="bi bi-pencil-fill"></i> Edit Profile
                            </button>
                        <?php elseif (!$friendshipStatus): ?>
                            <button class="btn-add-friend" onclick="sendFriendRequest(<?= $profileUser['id'] ?>, this)" style="padding: 10px 24px; font-size: 14px;">
                                <i class="bi bi-person-plus-fill me-1"></i> Add Friend
                            </button>
                        <?php elseif ($friendshipStatus['status'] === 'pending'): ?>
                            <span class="btn-edit-profile" style="cursor: default;"><i class="bi bi-clock"></i> Request Pending</span>
                        <?php else: ?>
                            <span class="btn-edit-profile" style="cursor: default;"><i class="bi bi-check-circle-fill"></i> Friends</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================================
             PROFILE BODY (Two-Column Layout)
             Left: Intro card with bio, username, join date, level
             Right: Create post form (own profile) + user's posts
             ============================================================ -->
        <div class="row mt-3">
            <!-- Left Column - Intro Card -->
            <div class="col-md-4 mb-3">
                <div class="intro-card">
                    <h6><i class="bi bi-info-circle-fill"></i> Intro</h6>
                    <?php if ($profileUser['bio']): ?>
                        <p style="font-size: 14px; color: #374151; margin-bottom: 12px;"><?= htmlspecialchars($profileUser['bio']) ?></p>
                    <?php endif; ?>
                    <div class="intro-item">
                        <i class="bi bi-person-badge"></i>
                        <span>@<?= htmlspecialchars($profileUser['username']) ?></span>
                    </div>
                    <div class="intro-item">
                        <i class="bi bi-calendar-event"></i>
                        <span>Joined <?= $joinedDate ?></span>
                    </div>
                    <div class="intro-item">
                        <i class="bi bi-<?= $profileUser['level'] === 'diamond' ? 'gem' : 'person-circle' ?>"></i>
                        <span><?= ucfirst($profileUser['level']) ?> Member</span>
                    </div>
                </div>
            </div>

            <!-- Right Column - Posts -->
            <div class="col-md-8">
                <?php if ($isOwnProfile): ?>
                <!-- Create Post on Profile -->
                <div class="create-post-card">
                    <form method="POST" action="<?= BASE_URL ?>/ajax/create_post.php" enctype="multipart/form-data">
                        <div class="create-post-input">
                            <?php if ($currentUser['profile_picture']): ?>
                                <img src="<?= htmlspecialchars($currentUser['profile_picture']) ?>" alt="Your profile" class="create-post-avatar">
                            <?php else: ?>
                                <div class="create-post-avatar d-flex align-items-center justify-content-center" style="background: var(--pattr-pink-lighter);">
                                    <i class="bi bi-person-fill" style="font-size: 20px; color: var(--pattr-pink-dark);"></i>
                                </div>
                            <?php endif; ?>
                            <textarea class="create-post-textarea" name="content" rows="1" placeholder="What's on your mind?" aria-label="Create a post"></textarea>
                        </div>
                        <div class="create-post-actions">
                            <div class="d-flex gap-1">
                                <label class="post-action-btn">
                                    <i class="bi bi-image-fill"></i> Photo
                                    <input type="file" name="image" accept="image/*" style="display: none;" aria-label="Upload a photo">
                                </label>
                            </div>
                            <button type="submit" class="btn-post-submit">Post</button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>

                <!-- User's Posts -->
                <?php if (empty($posts)): ?>
                    <div class="post-card">
                        <div class="empty-state" style="padding: 40px;">
                            <i class="bi bi-newspaper"></i>
                            <p><strong>No posts yet</strong></p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($posts as $post): ?>
                        <?php
                        $liked_stmt = $pdo->prepare("SELECT id FROM Likes WHERE post_id = ? AND user_id = ?");
                        $liked_stmt->execute([$post['id'], $currentUser['id']]);
                        $isLiked = $liked_stmt->fetch() ? true : false;

                        // Fetch names of users who liked this post
                        $likers_stmt = $pdo->prepare("SELECT u.full_name FROM Likes l JOIN User u ON l.user_id = u.id WHERE l.post_id = ?");
                        $likers_stmt->execute([$post['id']]);
                        $likers = $likers_stmt->fetchAll();
                        $likerNames = array_map(function($l) { return $l['full_name']; }, $likers);

                        $comments_stmt = $pdo->prepare("
                            SELECT c.*, u.username, u.full_name, u.profile_picture
                            FROM Comments c
                            JOIN User u ON c.user_id = u.id
                            WHERE c.post_id = ?
                            ORDER BY c.created_at ASC
                        ");
                        $comments_stmt->execute([$post['id']]);
                        $comments = $comments_stmt->fetchAll();
                        ?>
                        <div class="post-card" id="post-<?= $post['id'] ?>">
                            <div class="post-header">
                                <a href="<?= BASE_URL ?>/profile.php?id=<?= $post['user_id'] ?>">
                                    <?php if ($post['profile_picture']): ?>
                                        <img src="<?= htmlspecialchars($post['profile_picture']) ?>" alt="<?= htmlspecialchars($post['full_name']) ?>" class="post-avatar">
                                    <?php else: ?>
                                        <div class="post-avatar d-flex align-items-center justify-content-center" style="background: var(--pattr-pink-lighter);">
                                            <i class="bi bi-person-fill" style="font-size: 20px; color: var(--pattr-pink-dark);"></i>
                                        </div>
                                    <?php endif; ?>
                                </a>
                                <div class="post-user-info">
                                    <a href="<?= BASE_URL ?>/profile.php?id=<?= $post['user_id'] ?>" class="post-username"><?= htmlspecialchars($post['full_name']) ?></a>
                                    <div class="post-time"><?= timeAgo($post['created_at']) ?></div>
                                </div>
                                <?php if ($currentUser['level'] === 'diamond'): ?>
                                    <button class="post-delete-btn" onclick="deletePost(<?= $post['id'] ?>)" title="Delete post" aria-label="Delete post">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                <?php endif; ?>
                            </div>

                            <?php if ($post['content']): ?>
                                <div class="post-content"><?= nl2br(htmlspecialchars($post['content'])) ?></div>
                            <?php endif; ?>

                            <?php if ($post['image_url']): ?>
                                <?php
                                    $imgSrc = $post['image_url'];
                                    if (!preg_match('/^https?:\/\//', $imgSrc) && strpos($imgSrc, BASE_URL) !== 0) {
                                        $imgSrc = BASE_URL . '/' . ltrim($imgSrc, '/');
                                    }
                                ?>
                                <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Post image by <?= htmlspecialchars($post['full_name']) ?>" class="post-image">
                            <?php endif; ?>

                            <div class="post-stats">
                                <span class="likes-count" <?php if (!empty($likerNames)): ?>title="Liked by: <?= htmlspecialchars(implode(', ', $likerNames)) ?>" style="cursor: pointer;" data-bs-toggle="tooltip" data-bs-placement="top"<?php endif; ?>>
                                    <i class="bi bi-heart-fill"></i> <?= $post['like_count'] ?>
                                    <?php if (!empty($likerNames)): ?>
                                        <small class="liked-by-names">&mdash; <?= htmlspecialchars(implode(', ', array_slice($likerNames, 0, 3))) ?><?= count($likerNames) > 3 ? ' and ' . (count($likerNames) - 3) . ' more' : '' ?></small>
                                    <?php endif; ?>
                                </span>
                                <span><?= $post['comment_count'] ?> Comments</span>
                            </div>

                            <div class="post-actions-bar">
                                <button class="post-action <?= $isLiked ? 'liked' : '' ?>" onclick="toggleLike(<?= $post['id'] ?>, this)" aria-label="Like">
                                    <i class="bi <?= $isLiked ? 'bi-heart-fill' : 'bi-heart' ?>"></i> Like
                                </button>
                                <button class="post-action" onclick="toggleComments(<?= $post['id'] ?>)" aria-label="Comment">
                                    <i class="bi bi-chat"></i> Comment
                                </button>
                                <button class="post-action" aria-label="Share">
                                    <i class="bi bi-share"></i> Share
                                </button>
                            </div>

                            <div class="comments-section" id="comments-<?= $post['id'] ?>" style="display: none;">
                                <?php foreach ($comments as $comment): ?>
                                    <div class="comment-item" id="comment-<?= $comment['id'] ?>">
                                        <a href="<?= BASE_URL ?>/profile.php?id=<?= $comment['user_id'] ?>">
                                            <?php if ($comment['profile_picture']): ?>
                                                <img src="<?= htmlspecialchars($comment['profile_picture']) ?>" alt="<?= htmlspecialchars($comment['full_name']) ?>" class="comment-avatar">
                                            <?php else: ?>
                                                <div class="comment-avatar d-flex align-items-center justify-content-center" style="background: var(--pattr-pink-lighter); width: 32px; height: 32px; border-radius: 50%;">
                                                    <i class="bi bi-person-fill" style="font-size: 14px; color: var(--pattr-pink-dark);"></i>
                                                </div>
                                            <?php endif; ?>
                                        </a>
                                        <div>
                                            <div class="comment-bubble">
                                                <span class="comment-author"><?= htmlspecialchars($comment['full_name']) ?></span>
                                                <p class="comment-text mb-0"><?= htmlspecialchars($comment['content']) ?></p>
                                            </div>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="comment-time"><?= timeAgo($comment['created_at']) ?></span>
                                                <?php if ($currentUser['level'] === 'diamond'): ?>
                                                    <button class="post-delete-btn" onclick="deleteComment(<?= $comment['id'] ?>, <?= $post['id'] ?>)" style="font-size: 11px;" aria-label="Delete comment">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                                <div class="comment-form">
                                    <?php if ($currentUser['profile_picture']): ?>
                                        <img src="<?= htmlspecialchars($currentUser['profile_picture']) ?>" alt="Your profile" class="comment-avatar">
                                    <?php else: ?>
                                        <div class="comment-avatar d-flex align-items-center justify-content-center" style="background: var(--pattr-pink-lighter); width: 32px; height: 32px; border-radius: 50%;">
                                            <i class="bi bi-person-fill" style="font-size: 14px; color: var(--pattr-pink-dark);"></i>
                                        </div>
                                    <?php endif; ?>
                                    <input type="text" class="comment-input" placeholder="Write a comment..." id="comment-input-<?= $post['id'] ?>" aria-label="Write a comment">
                                    <button class="btn-comment-send" onclick="submitComment(<?= $post['id'] ?>)" aria-label="Send comment">
                                        <i class="bi bi-send-fill"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($isOwnProfile): ?>
    <!-- ============================================================
         EDIT PROFILE MODAL (Bootstrap Modal Component)
         Opens when "Edit Profile" button is clicked.
         Uses data-bs-toggle="modal" and data-bs-target="#editProfileModal".
         Contains a form to update the user's bio text.
         Form submits via POST to this same page (profile.php).
         ============================================================ -->
    <div class="modal fade" id="editProfileModal" tabindex="-1" aria-labelledby="editProfileModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editProfileModalLabel">Edit Profile</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="<?= BASE_URL ?>/profile.php?id=<?= $currentUser['id'] ?>">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label" for="bioInput">Bio</label>
                            <textarea class="form-control" id="bioInput" name="bio" rows="3" placeholder="Tell people about yourself"><?= htmlspecialchars($profileUser['bio'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_bio" class="btn btn-pattr" style="width: auto; padding: 8px 24px;">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
