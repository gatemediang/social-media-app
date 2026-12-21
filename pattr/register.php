<?php
/**
 * ============================================================
 * REGISTRATION PAGE
 * ============================================================
 * 
 * Allows new users to create a Pattr account. The form collects:
 * - Full name, username, email, password (with confirmation)
 * - Account type selection: Platinum or Diamond
 * 
 * Security Features:
 * - Server-side validation of all inputs
 * - Email format validation using filter_var()
 * - Password minimum length enforcement (6 characters)
 * - Password confirmation matching
 * - Unique username and email checks against database
 * - Password encryption using password_hash() with bcrypt
 * 
 * After successful registration, the user is automatically
 * logged in and redirected to the home page.
 * 
 * File: pattr/register.php
 * ============================================================
 */

// Include database connection and authentication helpers
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// Redirect to home if already logged in
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/home.php');
    exit;
}

// Variables for form messages
$error = '';
$success = '';

/**
 * Handle Registration Form Submission
 * 
 * Validates all form fields, checks for duplicate username/email,
 * encrypts the password, and creates the new user record in the database.
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Retrieve and sanitize form inputs
    $fullName = trim($_POST['full_name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $level = $_POST['level'] ?? 'platinum';  // Default to platinum if not selected

    // ---- Input Validation ----

    // Check all required fields are filled
    if (empty($fullName) || empty($username) || empty($email) || empty($password)) {
        $error = 'Please fill in all required fields.';
    }
    // Validate email format using PHP's built-in filter
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    }
    // Enforce minimum password length
    elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    }
    // Check password and confirmation match
    elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    }
    // Validate account type is one of the allowed values
    elseif (!in_array($level, ['platinum', 'diamond'])) {
        $error = 'Please select a valid account type.';
    }
    else {
        // ---- Database Uniqueness Checks ----

        // Check if username already exists
        $stmt = $pdo->prepare("SELECT id FROM User WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $error = 'Username is already taken.';
        } else {
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT id FROM User WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Email is already registered.';
            } else {
                // ---- Create New User ----

                // Hash the password using bcrypt (PASSWORD_DEFAULT)
                // This generates a secure one-way hash that cannot be reversed
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                // Insert new user record into the database
                $stmt = $pdo->prepare("INSERT INTO User (username, full_name, email, password, level) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$username, $fullName, $email, $hashedPassword, $level]);

                // Auto-login: store the new user's ID in the session
                // lastInsertId() returns the ID of the just-inserted row
                $_SESSION['user_id'] = $pdo->lastInsertId();

                // Redirect to home page
                header('Location: ' . BASE_URL . '/home.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pattr - Create Account</title>
    <meta name="description" content="Create a new Pattr account - Join and connect with friends.">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css?v=<?= time() ?>">
</head>
<body>
    <div class="auth-page">
        <div class="auth-container">
            <div class="row g-0">

                <!-- LEFT SIDE: Solid pink panel with site name and hero phone image -->
                <div class="col-md-5 auth-left-panel">
                    <h1 class="auth-site-name auth-site-name-top">Pattr.</h1>
                    <img src="<?= BASE_URL ?>/images/hero_phone_signup.png" alt="Pattr app preview" class="auth-hero-img">
                    <p class="auth-subtitle mt-3">Connect with friends and the world around you on Pattr.</p>
                </div>

                <!-- RIGHT SIDE: Registration Form on neutral background -->
                <div class="col-md-7 auth-right-panel">
                    <div class="auth-card" style="max-width: 360px; width: 100%;">
                        <div class="text-center mb-2">
                            <img src="<?= BASE_URL ?>/images/logo_main.png" alt="Pattr logo" style="width: 100px; height: 100px; object-fit: contain;">
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-pattr" role="alert"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="<?= BASE_URL ?>/register.php" novalidate>
                            <div class="mb-2">
                                <input type="text" class="form-control form-control-sm" id="full_name" name="full_name" placeholder="Full Name" required aria-label="Full name" value="<?= htmlspecialchars($fullName ?? '') ?>">
                            </div>
                            <div class="mb-2">
                                <input type="text" class="form-control form-control-sm" id="username" name="username" placeholder="Username" required aria-label="Username" value="<?= htmlspecialchars($username ?? '') ?>">
                            </div>
                            <div class="mb-2">
                                <input type="email" class="form-control form-control-sm" id="email" name="email" placeholder="Email Address" required aria-label="Email address" value="<?= htmlspecialchars($email ?? '') ?>">
                            </div>

                            <div class="mb-2">
                                <input type="password" class="form-control form-control-sm" id="password" name="password" placeholder="Password" required aria-label="Password">
                            </div>
                            <div class="mb-2">
                                <input type="password" class="form-control form-control-sm" id="confirm_password" name="confirm_password" placeholder="Confirm Password" required aria-label="Confirm password">
                            </div>

                            <div class="mb-2">
                                <label class="form-label">Account Type</label>
                                <div class="account-type-group">
                                    <div class="account-type-option">
                                        <input type="radio" name="level" id="level_platinum" value="platinum" <?= (!isset($level) || $level === 'platinum') ? 'checked' : '' ?>>
                                        <label for="level_platinum" class="account-type-label">
                                            <i class="bi bi-person-circle type-icon"></i>
                                            <span class="type-name">Platinum</span>
                                            <span class="type-desc">Create posts & comments</span>
                                        </label>
                                    </div>
                                    <div class="account-type-option">
                                        <input type="radio" name="level" id="level_diamond" value="diamond" <?= (isset($level) && $level === 'diamond') ? 'checked' : '' ?>>
                                        <label for="level_diamond" class="account-type-label">
                                            <i class="bi bi-gem type-icon"></i>
                                            <span class="type-name">Diamond</span>
                                            <span class="type-desc">Create & delete posts/comments</span>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-pattr btn-sm mb-2 w-100"><i class="bi bi-person-plus-fill me-1"></i> Sign Up</button>
                        </form>

                        <div class="text-center">
                            <span class="text-muted" style="font-size: 13px;">Already have an account?</span>
                            <a href="<?= BASE_URL ?>/index.php" style="font-size: 13px; font-weight: 600; color: var(--pattr-pink-dark);">Log In</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
