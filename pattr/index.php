<?php
/**
 * ============================================================
 * LOGIN PAGE (Landing Page)
 * ============================================================
 * 
 * This is the first page users see when they visit the Pattr
 * website. It provides a login form for existing users and a
 * link to the registration page for new users.
 * 
 * Features:
 * - Login form with username/email and password fields
 * - Form validation and error messages
 * - Automatic redirect to home if already logged in
 * - Secure password verification using password_verify()
 * - Session-based authentication (stores user_id in session)
 * 
 * Layout:
 * - Left side: Hero phone mockup image with tagline
 * - Right side: Login form with Pattr logo
 * 
 * File: pattr/index.php
 * ============================================================
 */

// Include database connection (provides $pdo) and authentication helpers
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

// If user is already logged in, redirect them to the home page
// No need to show login form to authenticated users
if (isLoggedIn()) {
    header('Location: ' . BASE_URL . '/home.php');
    exit;
}

// Variable to store error messages displayed on the form
$error = '';

/**
 * Handle Login Form Submission
 * 
 * When the form is submitted via POST method:
 * 1. Retrieve and sanitize the username and password from form data
 * 2. Validate that both fields are filled in
 * 3. Query the database for a matching username OR email
 * 4. Verify the entered password against the stored hash
 * 5. If valid: create session and redirect to home page
 * 6. If invalid: set error message and re-display the form
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form input, trim whitespace from username
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Basic validation - ensure both fields are filled
    if (empty($username) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        // Query database for user matching username OR email
        // This allows users to log in with either their username or email
        $stmt = $pdo->prepare("SELECT * FROM User WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        // Verify password using PHP's password_verify() function
        // This compares the plain-text password against the bcrypt hash stored in DB
        if ($user && password_verify($password, $user['password'])) {
            // Login successful - store user ID in session
            $_SESSION['user_id'] = $user['id'];

            // Redirect to home page using HTTP 302 redirect
            header('Location: ' . BASE_URL . '/home.php');
            exit;
        } else {
            // Login failed - show generic error (don't reveal which field was wrong)
            $error = 'Invalid username or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pattr - Login</title>

    <!-- SEO Meta Tags -->
    <meta name="description" content="Log in to Pattr - Connect with friends and the world around you.">
    <meta property="og:title" content="Pattr - Login">
    <meta property="og:description" content="Explore the things you love on Pattr.">

    <!-- Bootstrap 5 CSS Framework -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts - Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/style.css?v=<?= time() ?>">
</head>
<body>
    <div class="auth-page">
        <div class="auth-container">
            <div class="row g-0">

                <!-- LEFT SIDE: Solid pink panel with site name and hero phone image -->
                <div class="col-md-6 auth-left-panel">
                    <h1 class="auth-site-name auth-site-name-top">Pattr.</h1>
                    <img src="<?= BASE_URL ?>/images/hero_phone.png" alt="Pattr app preview" class="auth-hero-img">
                    <p class="auth-subtitle mt-3">Explore the things <em>you love.</em></p>
                </div>

                <!-- RIGHT SIDE: Login Form on neutral background -->
                <div class="col-md-6 auth-right-panel">
                    <div class="auth-card" style="max-width: 340px; width: 100%;">
                        <div class="text-center mb-3">
                            <img src="<?= BASE_URL ?>/images/logo_main.png" alt="Pattr logo" style="width: 140px; height: 140px; object-fit: contain;">
                        </div>
                        <h2 class="text-center mb-4" style="font-size: 24px; font-weight: 700; color: #1F2937;">Log In</h2>

                        <?php if ($error): ?>
                            <div class="alert alert-danger alert-pattr" role="alert"><?= htmlspecialchars($error) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="<?= BASE_URL ?>/index.php" novalidate>
                            <div class="mb-3">
                                <input type="text" class="form-control" name="username" placeholder="Email address or username" required aria-label="Email address or username" value="<?= htmlspecialchars($username ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <input type="password" class="form-control" name="password" placeholder="Password" required aria-label="Password">
                            </div>
                            <button type="submit" class="btn btn-pattr mb-3"><i class="bi bi-box-arrow-in-right me-1"></i> Log In</button>
                        </form>

                        <div class="text-center mb-3">
                            <a href="#" class="text-muted" style="font-size: 13px;">Forgotten password?</a>
                        </div>

                        <hr>

                        <div class="text-center">
                            <a href="<?= BASE_URL ?>/register.php" class="btn btn-pattr-outline"><i class="bi bi-person-plus-fill me-1"></i> Create new account</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS (needed for responsive components) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
