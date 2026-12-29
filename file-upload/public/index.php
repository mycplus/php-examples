<?php

require __DIR__ . '/../src/start.php';

$messages = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (form_was_too_large()) {
        http_response_code(413);
        $messages[] = 'All files together are too large. The limit is ' . ini_get('post_max_size') . '.';
    } elseif (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(403);
        $messages[] = 'Please reload the page and send the form again.';
    } elseif (is_array($_FILES['files']['error'] ?? null)) {
        foreach (uploaded_files($_FILES['files']) as $file) {
            try {
                save_file($db, $file, current_user_id());
                $messages[] = "$file[name]: saved";
            } catch (UploadProblem $problem) {
                $messages[] = "$file[name]: " . $problem->getMessage();
            }
        }
    }
}

$files = $db->prepare('SELECT id, original_name, type, size FROM files WHERE user_id = ? ORDER BY id DESC');
$files->execute([current_user_id()]);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Upload files</title><script src="upload.js" defer></script></head>
<body>
<h1>Upload files</h1>
<ul id="messages" role="status">
<?php foreach ($messages as $message): ?>
    <li><?= h($message) ?></li>
<?php endforeach ?>
</ul>
<form method="post" enctype="multipart/form-data" data-max="<?= MAX_BYTES ?>">
    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
    <label>Pictures or PDF, up to 10 MB each
        <input type="file" name="files[]" multiple required accept="image/jpeg,image/png,image/webp,application/pdf"></label>
    <button>Upload</button>
    <progress max="1" value="0" hidden></progress>
</form>
<ul id="files">
<?php foreach ($files as $file): ?>
    <li><a href="file.php?id=<?= $file['id'] ?>"><?= h($file['original_name']) ?></a> <?= $file['type'] ?>, <?= number_format($file['size'] / 1024) ?> KB</li>
<?php endforeach ?>
</ul>
</body>
</html>
