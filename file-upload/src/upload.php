<?php

class UploadProblem extends RuntimeException
{
}

// PHP throws the whole form away if it is larger than post_max_size.
function form_was_too_large(): bool
{
    $limit = ini_parse_quantity(ini_get('post_max_size'));
    return $limit > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit;
}

// Turns $_FILES['files'] into one array per file. The field must be named files[].
function uploaded_files(array $field): array
{
    $files = [];
    foreach ($field['error'] as $i => $error) {
        if ($error !== UPLOAD_ERR_NO_FILE) {
            $files[] = ['name' => $field['name'][$i], 'tmp_name' => $field['tmp_name'][$i],
                'error' => $error, 'size' => $field['size'][$i]];
        }
    }
    return $files;
}

// Returns the real type of the file, or throws an UploadProblem.
function check_file(array $file): string
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new UploadProblem(match ($file['error']) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is too large.',
            UPLOAD_ERR_PARTIAL => 'The connection broke off. Please try again.',
            default => 'The server could not save the file.',
        });
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new UploadProblem('This is not an uploaded file.');
    }
    if ($file['size'] === 0 || $file['size'] > MAX_BYTES) {
        throw new UploadProblem('The file is empty or too large.');
    }

    $type = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($type, IMAGE_TYPES, true) && !isset(OTHER_TYPES[$type])) {
        throw new UploadProblem('Only JPEG, PNG, WebP and PDF files are allowed.');
    }
    return $type;
}

function save_file(PDO $db, array $file, int $userId): int
{
    $type = check_file($file);
    $name = bin2hex(random_bytes(16));

    if (in_array($type, IMAGE_TYPES, true)) {
        $type = 'image/webp';
        $name .= '.webp';
        save_image($file['tmp_name'], storage() . "/$name");
    } else {
        $name .= '.' . OTHER_TYPES[$type];
        if (!move_uploaded_file($file['tmp_name'], storage() . "/$name")) {
            throw new UploadProblem('The server could not save the file.');
        }
    }

    $path = storage() . "/$name";
    chmod($path, 0640);
    $used = $db->prepare('SELECT COALESCE(SUM(size), 0) FROM files WHERE user_id = ?');
    $used->execute([$userId]);
    if ($used->fetchColumn() + filesize($path) > MAX_BYTES_PER_USER) {
        unlink($path);
        throw new UploadProblem('Your storage is full.');
    }

    $db->prepare('INSERT INTO files (user_id, stored_name, original_name, type, size) VALUES (?, ?, ?, ?, ?)')
        ->execute([$userId, $name, mb_substr(mb_scrub($file['name']), 0, 255), $type, filesize($path)]);
    return (int) $db->lastInsertId();
}
