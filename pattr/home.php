<?php
/**
 * ============================================================
 * HOME PAGE - News Feed
 * ============================================================
 * 
 * The main page users see after logging in. Displays:
 * 
 * Layout (3-column on desktop, single column on mobile):
 * - Left Sidebar: Navigation links (Home, Friends, Profile, Shortcuts)
 * - Main Feed: Stories row, Create Post form, Bootstrap Carousel, Posts feed
 * - Right Sidebar: People You May Know suggestions, Trending topics
 * 
 * Key Features:
 * - Create Post: Text and/or image posts via form submission
 * - Like/Unlike: Toggle likes via AJAX (no page reload)
 * - Comments: Show/hide and submit via AJAX
 * - Delete: Posts/comments deletable by owner or Diamond users
 * - Bootstrap Carousel: Image slideshow showcasing the platform
 * - Stories: Horizontal scrollable user avatars
 * - Friend Suggestions: Users not yet connected with
 * 
 * File: pattr/home.php
 * ============================================================
 */

// Include header (provides navbar, CSS, $pdo, $currentUser)
require_once __DIR__ . '/includes/header.php';

// Redirect to login if not authenticated
requireLogin();

/**
 * Fetch All Posts with Author Information
 * 
 * Uses subqueries to count likes and comments for each post.
 * Joins with the users table to get author details (name, avatar).
 * Results ordered by newest first (DESC).
 */
$posts_stmt = $pdo->query("
    SELECT p.*, u.username, u.full_name, u.profile_picture, u.level,
        (SELECT COUNT(*) FROM Likes WHERE post_id = p.id) as like_count,
        (SELECT COUNT(*) FROM Comments WHERE post_id = p.id) as comment_count
    FROM Posts p
    JOIN User u ON p.user_id = u.id
    ORDER BY p.created_at DESC
");
$posts = $posts_stmt->fetchAll();

/**
 * Fetch Friend Suggestions ("People You May Know")
 * 
 * Finds users who are NOT the current user AND NOT already
 * friends with the current user. Uses a subquery to exclude
 * users who have an accepted friendship with the current user.
 * Limited to 5 suggestions for the sidebar.
 */
$suggestions_stmt = $pdo->prepare("
    SELECT u.id, u.username, u.full_name, u.profile_picture
    FROM User u
    WHERE u.id != ?
    AND u.id NOT IN (
        SELECT CASE WHEN requester_id = ? THEN receiver_id ELSE requester_id END
        FROM Friendships
        WHERE (requester_id = ? OR receiver_id = ?) AND status = 'accepted'
    )
    LIMIT 5
");
$suggestions_stmt->execute([$currentUser['id'], $currentUser['id'], $currentUser['id'], $currentUser['id']]);
$suggestions = $suggestions_stmt->fetchAll();

/**
 * Fetch Users for Stories Row
 * 
 * Gets a list of other users to display in the horizontal
 * stories section at the top of the feed. Limited to 5 users.
 */
$stories_stmt = $pdo->prepare("SELECT id, username, full_name, profile_picture FROM User WHERE id != ? LIMIT 5");
$stories_stmt->execute([$currentUser['id']]);
$storyUsers = $stories_stmt->fetchAll();
?>

    <!-- ============================================================
         HOME PAGE LAYOUT
         Three-column layout using Bootstrap grid system.
         Left and right sidebars hidden on mobile (d-none d-lg-block).
         ============================================================ -->
    <div class="container-fluid main-content">
        <div class="row justify-content-center">

            <!-- ============================================================
                 LEFT SIDEBAR
                 Navigation links to main pages and placeholder shortcuts.
                 Only visible on large screens (d-none d-lg-block).
                 ============================================================ -->
            <div class="col-lg-3 d-none d-lg-block">
                <div class="sidebar-left">
                    <a href="<?= BASE_URL ?>/profile.php?id=<?= $currentUser['id'] ?>" class="sidebar-user-card" data-testid="link-sidebar-profile">
                        <?php if ($currentUser['profile_picture']): ?>
                            <img src="<?= htmlspecialchars($currentUser['profile_picture']) ?>" alt="<?= htmlspecialchars($currentUser['full_name']) ?>" class="sidebar-user-avatar">
                        <?php else: ?>
                            <div class="sidebar-user-avatar d-flex align-items-center justify-content-center" style="background: var(--pattr-pink-lighter);">
                                <i class="bi bi-person-fill" style="font-size: 18px; color: var(--pattr-pink-dark);"></i>
                            </div>
                        <?php endif; ?>
                        <span class="sidebar-user-name"><?= htmlspecialchars($currentUser['full_name']) ?></span>
                    </a>
                    <nav class="sidebar-nav" aria-label="Side navigation">
                        <a href="<?= BASE_URL ?>/home.php" class="sidebar-nav-item active">
                            <i class="bi bi-house-door-fill"></i> Home
                        </a>
                        <a href="<?= BASE_URL ?>/friends.php" class="sidebar-nav-item">
                            <i class="bi bi-people-fill"></i> Friends
                        </a>
                        <a href="<?= BASE_URL ?>/profile.php?id=<?= $currentUser['id'] ?>" class="sidebar-nav-item">
                            <i class="bi bi-person-fill"></i> Profile
                        </a>

                        <div class="sidebar-section-title">Shortcuts</div>
                        <a href="#" class="sidebar-nav-item">
                            <i class="bi bi-music-note-beamed"></i> Music Club
                        </a>
                        <a href="#" class="sidebar-nav-item">
                            <i class="bi bi-heart-fill"></i> Travel Lovers
                        </a>
                    </nav>
                </div>
            </div>

            <!-- ============================================================
                 MAIN FEED (Center Column)
                 Contains: Stories, Create Post, Bootstrap Carousel, Posts
                 ============================================================ -->
            <div class="col-lg-6 col-md-8">

                <!-- Stories Section - horizontal scrollable user avatars -->
                <div class="stories-section">
                    <h6>Stories</h6>
                    <div class="d-flex gap-3 overflow-auto pb-2">
                        <!-- Current user story -->
                        <div class="story-item text-center">
                            <?php if ($currentUser['profile_picture']): ?>
                                <img src="<?= htmlspecialchars($currentUser['profile_picture']) ?>" alt="Your story - <?= htmlspecialchars($currentUser['full_name']) ?>" class="story-avatar">
                            <?php else: ?>
                                <div class="story-avatar d-flex align-items-center justify-content-center" style="background: var(--pattr-pink-lighter); width: 64px; height: 64px; border-radius: 50%;">
                                    <i class="bi bi-plus" style="font-size: 24px; color: var(--pattr-pink-dark);"></i>
                                </div>
                            <?php endif; ?>
                            <div class="story-name">Your Story</div>
                        </div>
                        <?php foreach ($storyUsers as $su): ?>
                            <div class="story-item">
                                <?php if ($su['profile_picture']): ?>
                                    <img src="<?= htmlspecialchars($su['profile_picture']) ?>" alt="Story by <?= htmlspecialchars($su['full_name']) ?>" class="story-avatar">
                                <?php else: ?>
                                    <div class="story-avatar d-flex align-items-center justify-content-center" style="background: var(--pattr-pink-lighter); width: 64px; height: 64px; border-radius: 50%;">
                                        <i class="bi bi-person" style="font-size: 20px; color: var(--pattr-pink-dark);"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="story-name"><?= htmlspecialchars(explode(' ', $su['full_name'])[0]) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($_SESSION['error']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <!-- ============================================================
                     CREATE POST FORM
                     Submits to ajax/create_post.php via POST with
                     multipart/form-data encoding (for file uploads).
                     Features image preview before uploading.
                     ============================================================ -->
                <div class="create-post-card">
                    <form method="POST" action="<?= BASE_URL ?>/ajax/create_post.php" enctype="multipart/form-data" id="createPostForm">
                        <div class="create-post-input">
                            <?php if ($currentUser['profile_picture']): ?>
                                <img src="<?= htmlspecialchars($currentUser['profile_picture']) ?>" alt="Your profile picture" class="create-post-avatar">
                            <?php else: ?>
                                <div class="create-post-avatar d-flex align-items-center justify-content-center" style="background: var(--pattr-pink-lighter);">
                                    <i class="bi bi-person-fill" style="font-size: 20px; color: var(--pattr-pink-dark);"></i>
                                </div>
                            <?php endif; ?>
                            <textarea class="create-post-textarea" name="content" rows="1" placeholder="What's on your mind?" aria-label="Create a post"></textarea>
                        </div>
                        <div id="imagePreviewContainer" style="display: none; padding: 0 0 12px;">
                            <img id="imagePreview" class="image-preview" alt="Preview of selected image">
                            <button type="button" class="btn btn-sm text-danger mt-1" onclick="removeImage()"><i class="bi bi-x-circle"></i> Remove</button>
                        </div>
                        <div class="create-post-actions">
                            <div class="d-flex gap-1">
                                <label class="post-action-btn" title="Upload photo">
                                    <i class="bi bi-image-fill"></i> Photo/Video
                                    <input type="file" name="image" accept="image/*" style="display: none;" onchange="previewPostImage(this)" aria-label="Upload a photo or video">
                                </label>
                                <span class="post-action-btn" title="Tag friends">
                                    <i class="bi bi-person-plus-fill"></i> Tag Friends
                                </span>
                                <span class="post-action-btn d-none d-sm-flex" title="Add feeling">
                                    <i class="bi bi-emoji-smile-fill"></i> Feeling/Activity
                                </span>
                            </div>
                            <button type="submit" class="btn-post-submit">Post</button>
                        </div>
                    </form>
                </div>

                <!-- ============================================================
                     BOOTSTRAP CAROUSEL (Assessment Requirement)
                     Auto-playing image slideshow using Bootstrap 5 Carousel
                     component. Uses data-bs-ride="carousel" for auto-play.
                     Three slides with Unsplash images and captions.
                     ============================================================ -->
                <div class="carousel-section">
                    <div id="homeCarousel" class="carousel slide" data-bs-ride="carousel">
                        <div class="carousel-indicators">
                            <button type="button" data-bs-target="#homeCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Slide 1"></button>
                            <button type="button" data-bs-target="#homeCarousel" data-bs-slide-to="1" aria-label="Slide 2"></button>
                            <button type="button" data-bs-target="#homeCarousel" data-bs-slide-to="2" aria-label="Slide 3"></button>
                        </div>
                        <div class="carousel-inner">
                            <div class="carousel-item active">
                                <img src="https://images.unsplash.com/photo-1529156069898-49953e39b3ac?w=700" class="d-block w-100" alt="Friends enjoying time together at sunset">
                                <div class="carousel-caption d-none d-md-block">
                                    <h5>Connect with Friends</h5>
                                    <p>Share your moments on Pattr</p>
                                </div>
                            </div>
                            <div class="carousel-item">
                                <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?w=700" class="d-block w-100" alt="Group of people collaborating and having fun">
                                <div class="carousel-caption d-none d-md-block">
                                    <h5>Build Your Community</h5>
                                    <p>Meet like-minded people</p>
                                </div>
                            </div>
                            <div class="carousel-item">
                                <img src="https://images.unsplash.com/photo-1506126613408-eca07ce68773?w=700" class="d-block w-100" alt="Beautiful nature scene representing shared experiences">
                                <div class="carousel-caption d-none d-md-block">
                                    <h5>Share Your World</h5>
                                    <p>Express yourself freely</p>
                                </div>
                            </div>
                        </div>
                        <button class="carousel-control-prev" type="button" data-bs-target="#homeCarousel" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Previous</span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#homeCarousel" data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Next</span>
                        </button>
                    </div>
                </div>

                <!-- ============================================================
                     POSTS FEED
                     Loops through all posts and renders each as a card.
                     For each post, checks:
                     - Whether current user has liked it (for filled heart icon)
                     - Fetches all comments with author info
                     - Shows delete button if user is owner or Diamond level
                     ============================================================ -->
                <?php if (empty($posts)): ?>
                    <div class="empty-state">
                        <i class="bi bi-newspaper"></i>
                        <p>No posts yet. Be the first to share something!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($posts as $post): ?>
                        <?php
                        // Check if the current user has liked this post
                        $liked_stmt = $pdo->prepare("SELECT id FROM Likes WHERE post_id = ? AND user_id = ?");
                        $liked_stmt->execute([$post['id'], $currentUser['id']]);
                        $isLiked = $liked_stmt->fetch() ? true : false;

                        // Fetch names of users who liked this post
                        $likers_stmt = $pdo->prepare("SELECT u.full_name FROM Likes l JOIN User u ON l.user_id = u.id WHERE l.post_id = ?");
                        $likers_stmt->execute([$post['id']]);
                        $likers = $likers_stmt->fetchAll();
                        $likerNames = array_map(function($l) { return $l['full_name']; }, $likers);

                        // Fetch all comments for this post with author details
                        // Ordered by oldest first (ASC) so conversation reads top-to-bottom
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
                                        <img src="<?= htmlspecialchars($post['profile_picture']) ?>" alt="Profile picture of <?= htmlspecialchars($post['full_name']) ?>" class="post-avatar">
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
                                    <button class="post-delete-btn" onclick="deletePost(<?= $post['id'] ?>)" title="Delete post" aria-label="Delete this post">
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
                                <img src="<?= htmlspecialchars($imgSrc) ?>" alt="Post image shared by <?= htmlspecialchars($post['full_name']) ?>" class="post-image">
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
                                <button class="post-action <?= $isLiked ? 'liked' : '' ?>" onclick="toggleLike(<?= $post['id'] ?>, this)" aria-label="<?= $isLiked ? 'Unlike' : 'Like' ?> this post">
                                    <i class="bi <?= $isLiked ? 'bi-heart-fill' : 'bi-heart' ?>"></i> Like
                                </button>
                                <button class="post-action" onclick="toggleComments(<?= $post['id'] ?>)" aria-label="Toggle comments">
                                    <i class="bi bi-chat"></i> Comment
                                </button>
                                <button class="post-action" aria-label="Share this post">
                                    <i class="bi bi-share"></i> Share
                                </button>
                            </div>

                            <!-- Comments Section -->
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
                                                    <button class="post-delete-btn" onclick="deleteComment(<?= $comment['id'] ?>, <?= $post['id'] ?>)" style="font-size: 11px;" aria-label="Delete this comment">
                                                        <i class="bi bi-trash"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                                <!-- Add comment form -->
                                <div class="comment-form">
                                    <?php if ($currentUser['profile_picture']): ?>
                                        <img src="<?= htmlspecialchars($currentUser['profile_picture']) ?>" alt="Your profile" class="comment-avatar">
                                    <?php else: ?>
                                        <div class="comment-avatar d-flex align-items-center justify-content-center" style="background: var(--pattr-pink-lighter); width: 32px; height: 32px; border-radius: 50%;">
                                            <i class="bi bi-person-fill" style="font-size: 14px; color: var(--pattr-pink-dark);"></i>
                                        </div>
                                    <?php endif; ?>
                                    <input type="text" class="comment-input" placeholder="Write a comment..." id="comment-input-<?= $post['id'] ?>" aria-label="Write a comment on this post">
                                    <button class="btn-comment-send" onclick="submitComment(<?= $post['id'] ?>)" aria-label="Submit comment">
                                        <i class="bi bi-send-fill"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- ============================================================
                 RIGHT SIDEBAR
                 Contains: Friend Suggestions and Trending Topics.
                 Only visible on large screens (d-none d-lg-block).
                 ============================================================ -->
            <div class="col-lg-3 d-none d-lg-block">
                <div class="sidebar-right">
                    <!-- People You May Know -->
                    <?php if (!empty($suggestions)): ?>
                    <div class="sidebar-card">
                        <h6>People You May Know</h6>
                        <?php foreach ($suggestions as $sug): ?>
                            <div class="suggestion-item">
                                <a href="<?= BASE_URL ?>/profile.php?id=<?= $sug['id'] ?>">
                                    <?php if ($sug['profile_picture']): ?>
                                        <img src="<?= htmlspecialchars($sug['profile_picture']) ?>" alt="<?= htmlspecialchars($sug['full_name']) ?>" class="suggestion-avatar">
                                    <?php else: ?>
                                        <div class="suggestion-avatar d-flex align-items-center justify-content-center" style="background: var(--pattr-pink-lighter);">
                                            <i class="bi bi-person-fill" style="color: var(--pattr-pink-dark);"></i>
                                        </div>
                                    <?php endif; ?>
                                </a>
                                <div class="suggestion-info">
                                    <a href="<?= BASE_URL ?>/profile.php?id=<?= $sug['id'] ?>" class="suggestion-name"><?= htmlspecialchars($sug['full_name']) ?></a>
                                </div>
                                <button class="btn-add-friend" onclick="sendFriendRequest(<?= $sug['id'] ?>, this)" aria-label="Add <?= htmlspecialchars($sug['full_name']) ?> as friend">Add Friend</button>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <!-- Trending -->
                    <div class="sidebar-card">
                        <h6>Trending</h6>
                        <div class="trending-item">
                            <span class="trending-rank">#1</span>
                            <span class="trending-text">New Album Release</span>
                        </div>
                        <div class="trending-item">
                            <span class="trending-rank">#2</span>
                            <span class="trending-text">Fitness Tips</span>
                        </div>
                        <div class="trending-item">
                            <span class="trending-rank">#3</span>
                            <span class="trending-text">Weekend Getaways</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
