<?php
/**
 * ============================================================
 * AJAX HANDLER: Create a New Post
 * ============================================================
 * 
 * Handles the creation of new posts submitted from the home page
 * or profile page. Supports text-only posts, image-only posts,
 * or posts with both text and an image.
 * 
 * Process:
 * 1. Verify user is logged in
 * 2. Get post content from form data
 * 3. If image attached: validate file type and size, then upload
 * 4. Insert post record into database with content and/or image URL
 * 5. Redirect back to the page the user came from
 * 
 * Security:
 * - Requires active login session
 * - File type validation (only jpg, png, gif, webp allowed)
 * - File size limit (5MB maximum)
 * - Unique filenames prevent overwriting (timestamp-based)
 * 
 * Called by: Create post form (POST method with multipart/form-data)
 * File: pattr/ajax/create_post.php
 * ============================================================
 */

// Include database connection and authentication helpers
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Ensure user is logged in
requireLogin();

// Only accept POST requests - redirect GET requests back to home
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/home.php');
    exit;
}

// Get the text content of the post (may be empty if image-only)
$content = trim($_POST['content'] ?? '');
$imageUrl = null;

/**
 * Handle Image Upload
 * 
 * If a file was attached to the post, validate it and move it
 * from PHP's temporary upload directory to the permanent uploads folder.
 * The image URL (relative path) is stored in the database.
 */
if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
    // Check for upload errors first
    if ($_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload limit (max 2MB).',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds form upload limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'Upload blocked by server extension.',
        ];
        $_SESSION['error'] = $uploadErrors[$_FILES['image']['error']] ?? 'Unknown upload error.';
        header('Location: ' . BASE_URL . '/home.php');
        exit;
    }

    // Define allowed file extensions for security
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));

    // Reject files with disallowed extensions
    if (!in_array($ext, $allowed)) {
        $_SESSION['error'] = 'Invalid file type. Only JPG, PNG, GIF, WEBP allowed.';
        header('Location: ' . BASE_URL . '/home.php');
        exit;
    }

    // Reject files larger than 2MB (university server limit)
    if ($_FILES['image']['size'] > 2 * 1024 * 1024) {
        $_SESSION['error'] = 'File too large. Maximum size is 2MB.';
        header('Location: ' . BASE_URL . '/home.php');
        exit;
    }

    // Generate unique filename using user ID and timestamp
    $filename = 'post_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
    $uploadDir = __DIR__ . '/../uploads/posts/';

    // Auto-create the uploads/posts/ directory if it does not exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $dest = $uploadDir . $filename;

    // Move the uploaded file from temp directory to uploads/posts/
    if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
        $imageUrl = 'uploads/posts/' . $filename;
    } else {
        $_SESSION['error'] = 'Failed to save uploaded image. Check folder permissions.';
        header('Location: ' . BASE_URL . '/home.php');
        exit;
    }
}

// Ensure the post has at least some content (text or image)
if (empty($content) && !$imageUrl) {
    header('Location: ' . BASE_URL . '/home.php');
    exit;
}

/**
 * Insert Post into Database
 * 
 * Stores the post with the current user's ID, text content,
 * and optional image URL. The created_at timestamp is set
 * automatically by the database (DEFAULT CURRENT_TIMESTAMP).
 */
$stmt = $pdo->prepare("INSERT INTO Posts (user_id, content, image_url) VALUES (?, ?, ?)");
$stmt->execute([$_SESSION['user_id'], $content ?: null, $imageUrl]);

// Redirect back to the page the user came from (home or profile)
// HTTP_REFERER contains the URL of the page that submitted the form
$referer = $_SERVER['HTTP_REFERER'] ?? BASE_URL . '/home.php';
header('Location: ' . $referer);
exit;
