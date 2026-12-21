<?php
session_start();
?>
<!DOCTYPE html>
<html>
<head><title>Upload Test</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
<div class="container" style="max-width: 600px;">
<h3>Pattr Upload Test</h3>

<h5>Server Info</h5>
<table class="table table-bordered table-sm">
<tr><td>PHP Version</td><td><?= phpversion() ?></td></tr>
<tr><td>upload_max_filesize</td><td><?= ini_get('upload_max_filesize') ?></td></tr>
<tr><td>post_max_size</td><td><?= ini_get('post_max_size') ?></td></tr>
<tr><td>file_uploads</td><td><?= ini_get('file_uploads') ? 'Yes' : 'No' ?></td></tr>
<tr><td>__DIR__</td><td><?= __DIR__ ?></td></tr>
</table>

<h5>Folder Status</h5>
<table class="table table-bordered table-sm">
<?php
$folders = ['uploads', 'uploads/profile', 'uploads/cover', 'uploads/posts'];
foreach ($folders as $folder) {
    $path = __DIR__ . '/' . $folder;
    $exists = is_dir($path);
    $writable = $exists ? is_writable($path) : false;
    $color = ($exists && $writable) ? 'text-success fw-bold' : 'text-danger fw-bold';
    echo "<tr><td>$folder/</td>";
    echo "<td class='$color'>" . ($exists ? 'EXISTS' : 'MISSING') . "</td>";
    echo "<td class='$color'>" . ($exists ? ($writable ? 'WRITABLE' : 'NOT WRITABLE') : '-') . "</td></tr>";
}
?>
</table>

<?php
if (!is_dir(__DIR__ . '/uploads/profile')) {
    echo '<div class="alert alert-warning">uploads/profile/ is MISSING - trying to create it...</div>';
    $result = @mkdir(__DIR__ . '/uploads/profile', 0777, true);
    if ($result) {
        echo '<div class="alert alert-success">Created uploads/profile/ successfully!</div>';
    } else {
        $err = error_get_last();
        echo '<div class="alert alert-danger">FAILED to create uploads/profile/: ' . ($err['message'] ?? 'Unknown error') . '</div>';
    }
}
?>

<h5 class="mt-3">Test File Upload</h5>
<form method="POST" enctype="multipart/form-data">
<div class="mb-2">
<label class="form-label">Pick a small image:</label>
<input type="file" name="test_file" class="form-control" accept="image/*">
</div>
<button type="submit" name="do_upload" class="btn btn-primary">Upload Test</button>
</form>

<?php
if (isset($_POST['do_upload'])) {
    echo '<div class="mt-3 p-3 bg-light border"><h6>Upload Result:</h6><pre>';
    
    if (!isset($_FILES['test_file'])) {
        echo "ERROR: No file received by PHP at all.\n";
        echo "This means the server may block file uploads.\n";
    } else {
        echo "File name: " . $_FILES['test_file']['name'] . "\n";
        echo "File size: " . $_FILES['test_file']['size'] . " bytes\n";
        echo "Error code: " . $_FILES['test_file']['error'] . "\n";
        echo "Temp file: " . $_FILES['test_file']['tmp_name'] . "\n\n";
        
        $errors = [
            0 => 'OK - No error',
            1 => 'FAILED - File too large (server limit: ' . ini_get('upload_max_filesize') . ')',
            2 => 'FAILED - File too large (form limit)',
            3 => 'FAILED - File only partially uploaded',
            4 => 'FAILED - No file was selected',
            6 => 'FAILED - No temp folder on server',
            7 => 'FAILED - Cannot write to disk',
            8 => 'FAILED - PHP extension blocked upload'
        ];
        echo "Status: " . ($errors[$_FILES['test_file']['error']] ?? 'Unknown') . "\n\n";
        
        if ($_FILES['test_file']['error'] === 0) {
            $testDir = __DIR__ . '/uploads/profile/';
            if (!is_dir($testDir)) {
                echo "Creating uploads/profile/... ";
                $mkResult = @mkdir($testDir, 0777, true);
                echo ($mkResult ? "OK\n" : "FAILED\n");
            }
            
            $testFile = $testDir . 'test_' . time() . '.jpg';
            echo "Trying move_uploaded_file to: $testFile\n";
            $moveResult = @move_uploaded_file($_FILES['test_file']['tmp_name'], $testFile);
            
            if ($moveResult) {
                echo "\n*** SUCCESS! File uploaded and saved! ***\n";
                echo "File exists: " . (file_exists($testFile) ? 'Yes' : 'No') . "\n";
                echo "File size on disk: " . filesize($testFile) . " bytes\n";
                @unlink($testFile);
                echo "(Test file cleaned up)\n";
            } else {
                $err = error_get_last();
                echo "\n*** FAILED to save file ***\n";
                echo "Error: " . ($err['message'] ?? 'Unknown') . "\n";
                echo "\nPossible causes:\n";
                echo "- Folder permissions not set correctly\n";
                echo "- open_basedir restriction\n";
                echo "- Server security policy blocks uploads\n";
            }
        }
    }
    echo '</pre></div>';
}
?>

<p class="mt-3 text-muted small">Delete this file after testing.</p>
</div>
</body>
</html>
