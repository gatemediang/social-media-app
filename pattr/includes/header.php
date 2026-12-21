<?php
/**
 * ============================================================
 * HEADER INCLUDE FILE
 * ============================================================
 * 
 * This file generates the top portion of every logged-in page:
 * - HTML document head (meta tags, CSS, fonts)
 * - Navigation bar with logo, search, and user menu
 * - Mobile-responsive search bar
 * 
 * Included by: home.php, profile.php, friends.php, search.php
 * NOT used by: index.php (login), register.php (standalone pages)
 * 
 * This file outputs HTML, so it must NOT be included before
 * any PHP header() redirect calls (would cause "headers already sent" error).
 * ============================================================
 */

// Include database connection and authentication helpers
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/auth.php';

// Fetch the current logged-in user's data for the navbar display
$currentUser = getCurrentUser($pdo);

// Count pending friend requests to show notification badge on Friends icon
$pendingCount = $currentUser ? countPendingRequests($pdo, $currentUser['id']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pattr - Connect with Friends</title>

    <!-- SEO Meta Tags -->
    <meta name="description" content="Pattr - A social media platform to connect with friends, share posts, and explore the world around you.">

    <!-- Open Graph Tags for Social Media Sharing -->
    <meta property="og:title" content="Pattr - Connect with Friends">
    <meta property="og:description" content="A social media platform to connect with friends and share your world.">
    <meta property="og:type" content="website">

    <!-- Bootstrap 5 CSS Framework - provides responsive grid, components, and utilities -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons - icon library used for UI elements (heart, home, search, etc.) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <!-- Google Fonts - Poppins font family for modern, clean typography -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Custom CSS - Pattr's pink theme and custom component styles -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css?v=<?= time() ?>">

    <!-- Pass PHP BASE_URL to JavaScript so AJAX calls use the correct path -->
    <script>var BASE_URL = '<?= BASE_URL ?>';</script>
</head>
<body>

    <!-- ============================================================
         NAVIGATION BAR
         Bootstrap navbar component with sticky-top positioning.
         Contains: Logo, Search bar, Navigation icons, Profile dropdown
         ============================================================ -->
    <nav class="navbar navbar-expand-lg navbar-pattr sticky-top" aria-label="Main navigation">
        <div class="container-fluid px-3 px-lg-4">

            <!-- Logo and Site Name - links to home page -->
            <a class="navbar-brand d-flex align-items-center" href="<?= BASE_URL ?>/home.php">
                <img src="<?= BASE_URL ?>/images/logo_navbar.png" alt="Pattr Logo" style="width: 63px; height: 63px; object-fit: cover;">
                <span class="ms-2 fw-bold" style="color: white; font-size: 1.4rem; letter-spacing: 0.5px;">Pattr</span>
            </a>

            <!-- Search Bar - Hidden on mobile (d-none), visible on medium+ screens (d-md-flex) -->
            <!-- Submits as GET request to search.php with query parameter ?q= -->
            <form class="d-none d-md-flex search-form mx-auto" action="<?= BASE_URL ?>/search.php" method="GET" role="search">
                <div class="input-group search-input-group">
                    <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="search" class="form-control border-start-0" name="q" placeholder="Search Pattr" aria-label="Search Pattr" value="<?= isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '' ?>">
                </div>
            </form>

            <!-- Navigation Icons - Home, Friends (with notification badge), Profile dropdown -->
            <div class="d-flex align-items-center nav-icons">

                <!-- Home Icon - highlights when on home.php -->
                <a href="<?= BASE_URL ?>/home.php" class="nav-icon-link <?= basename($_SERVER['PHP_SELF']) == 'home.php' ? 'active' : '' ?>" title="Home" aria-label="Home">
                    <i class="bi bi-house-door-fill"></i>
                </a>

                <!-- Friends Icon - shows red badge if there are pending friend requests -->
                <a href="<?= BASE_URL ?>/friends.php" class="nav-icon-link position-relative <?= basename($_SERVER['PHP_SELF']) == 'friends.php' ? 'active' : '' ?>" title="Friends" aria-label="Friends">
                    <i class="bi bi-people-fill"></i>
                    <?php if ($pendingCount > 0): ?>
                        <!-- Bootstrap badge showing number of pending requests -->
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge"><?= $pendingCount ?></span>
                    <?php endif; ?>
                </a>

                <!-- Profile Dropdown Menu - Bootstrap dropdown component -->
                <div class="dropdown">
                    <a href="#" class="nav-profile-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Profile menu">
                        <?php if ($currentUser && $currentUser['profile_picture']): ?>
                            <!-- Show user's profile picture if uploaded -->
                            <img src="<?= htmlspecialchars($currentUser['profile_picture']) ?>" alt="Profile picture of <?= htmlspecialchars($currentUser['full_name']) ?>" class="nav-profile-img">
                        <?php else: ?>
                            <!-- Show placeholder icon if no profile picture -->
                            <div class="nav-profile-placeholder"><i class="bi bi-person-fill"></i></div>
                        <?php endif; ?>
                    </a>
                    <!-- Dropdown menu items -->
                    <ul class="dropdown-menu dropdown-menu-end pattr-dropdown">
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/profile.php?id=<?= $currentUser['id'] ?>"><i class="bi bi-person me-2"></i>My Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <!-- ============================================================
         MOBILE SEARCH BAR
         Separate search bar visible only on small screens (d-md-none)
         Provides same functionality as the desktop search in the navbar
         ============================================================ -->
    <div class="d-md-none p-2 bg-white border-bottom">
        <form action="<?= BASE_URL ?>/search.php" method="GET" role="search">
            <div class="input-group search-input-group">
                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                <input type="search" class="form-control border-start-0" name="q" placeholder="Search Pattr" aria-label="Search Pattr on mobile">
            </div>
        </form>
    </div>
