<?php
/** Author: Surajudeen Ologun
 * ============================================================
 * SEARCH PAGE
 * ============================================================
 * 
 * Allows users to search for other users by username, full name,
 * or email address. The search is triggered from the navbar search
 * bar (GET request with ?q= parameter).
 * 
 * Search Logic:
 * - Uses SQL LIKE with wildcards for partial matching
 * - Searches across three fields: username, full_name, email
 * - Results sorted alphabetically by full_name
 * - Each result links to the user's profile page
 * 
 * Three Display States:
 * 1. No search term: Shows "Use the search bar" prompt
 * 2. No results found: Shows "No results" message
 * 3. Results found: Shows user cards with avatars and level badges
 * 
 * File: pattr/search.php
 * ============================================================
 */

// Include header (provides navbar, CSS, $pdo, $currentUser)
require_once __DIR__ . '/includes/header.php';

// Redirect to login if not authenticated
requireLogin();

// Get the search query from the URL parameter (?q=searchterm)
$query = trim($_GET['q'] ?? '');
$results = [];

/**
 * Execute Search Query
 * 
 * If a search term was provided, query the users table using
 * LIKE with wildcards (%) for partial matching. This allows
 * finding users even with incomplete search terms.
 * 
 * Example: searching "john" matches "John Doe", "johnson", etc.
 */
if (!empty($query)) {
    // Add SQL wildcards for partial matching
    $searchTerm = '%' . $query . '%';

    // Search across username, full_name, and email fields
    $stmt = $pdo->prepare("
        SELECT id, username, full_name, profile_picture, bio, level
        FROM User
        WHERE username LIKE ? OR full_name LIKE ? OR email LIKE ?
        ORDER BY full_name ASC
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
    $results = $stmt->fetchAll();
}
?>

    <!-- Main Content Container -->
    <div class="container main-content" style="max-width: 700px;">
        <div class="friends-page-header mb-3">
            <h3><i class="bi bi-search me-2" style="color: var(--pattr-pink-dark);"></i>Search Results</h3>
        </div>

        <?php if (empty($query)): ?>
            <!-- State 1: No search term entered yet -->
            <div class="empty-state">
                <i class="bi bi-search"></i>
                <p>Use the search bar above to find other users.</p>
            </div>
        <?php elseif (empty($results)): ?>
            <!-- State 2: Search performed but no matching users found -->
            <div class="empty-state">
                <i class="bi bi-emoji-frown"></i>
                <p>No results found for "<?= htmlspecialchars($query) ?>"</p>
            </div>
        <?php else: ?>
            <!-- State 3: Search results found -->
            <!-- Result count with correct singular/plural grammar -->
            <p class="text-muted mb-3"><?= count($results) ?> result<?= count($results) !== 1 ? 's' : '' ?> for "<?= htmlspecialchars($query) ?>"</p>

            <?php foreach ($results as $user): ?>
                <!-- Each result is a clickable card linking to the user's profile -->
                <a href="<?= BASE_URL ?>/profile.php?id=<?= $user['id'] ?>" class="search-result-item">
                    <!-- User avatar (profile picture or placeholder) -->
                    <?php if ($user['profile_picture']): ?>
                        <img src="<?= htmlspecialchars($user['profile_picture']) ?>" alt="<?= htmlspecialchars($user['full_name']) ?>" class="search-result-avatar">
                    <?php else: ?>
                        <div class="search-result-avatar d-flex align-items-center justify-content-center" style="background: var(--pattr-pink-lighter);">
                            <i class="bi bi-person-fill" style="font-size: 24px; color: var(--pattr-pink-dark);"></i>
                        </div>
                    <?php endif; ?>

                    <!-- User info: name, username, and bio excerpt -->
                    <div class="flex-grow-1">
                        <div style="font-weight: 600; font-size: 16px; color: var(--pattr-text);"><?= htmlspecialchars($user['full_name']) ?></div>
                        <div style="font-size: 13px; color: #9CA3AF;">@<?= htmlspecialchars($user['username']) ?></div>
                        <?php if ($user['bio']): ?>
                            <!-- Show first 80 characters of bio -->
                            <div style="font-size: 13px; color: #6B7280; margin-top: 2px;"><?= htmlspecialchars(substr($user['bio'], 0, 80)) ?></div>
                        <?php endif; ?>
                    </div>

                    <!-- User level badge (Platinum or Diamond) -->
                    <span class="user-level-badge <?= $user['level'] === 'diamond' ? 'badge-diamond' : 'badge-platinum' ?>" style="font-size: 11px;">
                        <i class="bi <?= $user['level'] === 'diamond' ? 'bi-gem' : 'bi-person-circle' ?>"></i> <?= ucfirst($user['level']) ?>
                    </span>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
