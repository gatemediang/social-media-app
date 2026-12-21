<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';
requireLogin();
$currentUser = getCurrentUser($pdo);
?>
<!DOCTYPE html>
<html>
<head><title>Profile Upload Test</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
<div class="container" style="max-width: 600px;">
<h3>Profile Upload Test</h3>
<p>Logged in as: <strong><?= htmlspecialchars($currentUser['full_name']) ?></strong> (ID: <?= $currentUser['id'] ?>)</p>
<p>Current profile_picture in DB: <code><?= htmlspecialchars($currentUser['profile_picture'] ?? 'NULL') ?></code></p>

<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_pic'])) {
    echo '<div class="p-3 bg-light border mb-3"><h5>Debug Output:</h5><pre>';
    echo "FILES received: " . print_r($_FILES, true) . "\n";
    
    if ($_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION));
        $filename = 'profile_' . $currentUser['id'] . '_' . time() . '.' . $ext;
        $uploadDir = __DIR__ . '/uploads/profile/';
        
        echo "Upload dir: $uploadDir\n";
        echo "Dir exists: " . (is_dir($uploadDir) ? 'Yes' : 'No') . "\n";
        echo "Dir writable: " . (is_writable($uploadDir) ? 'Yes' : 'No') . "\n";
        
        if (!is_dir($uploadDir)) {
            $mkResult = @mkdir($uploadDir, 0777, true);
            echo "mkdir result: " . ($mkResult ? 'OK' : 'FAILED') . "\n";
        }
        
        $dest = $uploadDir . $filename;
        echo "Destination: $dest\n";
        
        $moveResult = @move_uploaded_file($_FILES['profile_pic']['tmp_name'], $dest);
        echo "move_uploaded_file result: " . ($moveResult ? 'SUCCESS' : 'FAILED') . "\n";
        
        if ($moveResult) {
            $url = BASE_URL . '/uploads/profile/' . $filename;
            echo "URL to store in DB: $url\n";
            
            $stmt = $pdo->prepare("UPDATE User SET profile_picture = ? WHERE id = ?");
            $dbResult = $stmt->execute([$url, $currentUser['id']]);
            echo "DB update result: " . ($dbResult ? 'SUCCESS' : 'FAILED') . "\n";
            echo "\n*** PROFILE PICTURE UPDATED SUCCESSFULLY ***\n";
            echo "Image saved at: $dest\n";
            echo "DB URL: $url\n";
        } else {
            $err = error_get_last();
            echo "Error: " . ($err['message'] ?? 'Unknown') . "\n";
        }
    } else {
        $errors = [1=>'File too large (max '.ini_get('upload_max_filesize').')', 2=>'File too large', 3=>'Partial upload', 4=>'No file selected', 6=>'No temp folder', 7=>'Disk write failed', 8=>'Extension blocked'];
        echo "Upload error: " . ($errors[$_FILES['profile_pic']['error']] ?? 'Unknown') . "\n";
    }
    echo '</pre></div>';
}
?>

<h5>Test Profile Picture Upload</h5>
<p class="text-muted">This uses the exact same field name (profile_pic) and form setup as profile.php</p>
<form method="POST" action="<?= BASE_URL ?>/test_profile_upload.php" enctype="multipart/form-data">
    <div class="mb-2">
        <input type="file" name="profile_pic" class="form-control" accept="image/*">
    </div>
    <button type="submit" class="btn btn-primary">Upload Profile Picture</button>
</form>

<hr>
<h5>Current Profile Picture</h5>
<?php
$refreshed = getUserById($pdo, $currentUser['id']);
if ($refreshed['profile_picture']): ?>
    <p>URL: <code><?= htmlspecialchars($refreshed['profile_picture']) ?></code></p>
    <img src="<?= htmlspecialchars($refreshed['profile_picture']) ?>" style="max-width: 200px; border-radius: 10px;">
<?php else: ?>
    <p>No profile picture set.</p>
<?php endif; ?>

<p class="mt-3 text-muted small">Delete this file after testing.</p>
</div>
</body>
</html>
