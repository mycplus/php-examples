<?php

use phpseclib4\Exception\ConnectionClosedException;
use phpseclib4\Exception\ServiceUnavailableException;
use phpseclib4\Exception\TimeoutException;
use phpseclib4\Net\SFTP;

// The other side sees the file only when it is complete.
function upload_file(SFTP $sftp, string $local, string $remote): void
{
    $temporary = "$remote.part";
    $sftp->put($temporary, $local, SFTP::SOURCE_LOCAL_FILE);

    $sftp->clearStatCache();
    if ($sftp->filesize($temporary) !== filesize($local)) {
        throw new RuntimeException("Upload of $local is incomplete");
    }
    replace_file($sftp, $temporary, $remote);
}

// rename() fails if the target exists. OpenSSH can replace it in one step, some other servers cannot.
function replace_file(SFTP $sftp, string $old, string $new): void
{
    try {
        $sftp->posix_rename($old, $new);
    } catch (ServiceUnavailableException) {
        if ($sftp->file_exists($new)) {
            $sftp->delete($new, false);
        }
        $sftp->rename($old, $new);
    }
}

function download_file(SFTP $sftp, string $remote, string $local): void
{
    $temporary = "$local.part";
    $sftp->get($remote, $temporary);

    clearstatcache(true, $temporary);
    if ($sftp->filesize($remote) !== filesize($temporary)) {
        throw new RuntimeException("Download of $remote is incomplete");
    }
    rename($temporary, $local);
}

// Finished files only: no folders, no .part files, nothing that changed in the last minute.
function finished_files(SFTP $sftp, string $folder, int $minimumAge = 60): array
{
    $names = [];
    foreach ($sftp->rawlist($folder) as $name => $file) {
        $name = (string) $name;
        $isFile = $file['type'] === 1;
        if ($isFile && !str_starts_with($name, '.') && !str_ends_with($name, '.part') && $file['mtime'] <= time() - $minimumAge) {
            $names[] = $name;
        }
    }
    sort($names);
    return $names;
}

// Tries again only when the network is to blame. A wrong password does not get better.
function with_retry(callable $task, int $attempts = 3, int $pause = 30): mixed
{
    for ($attempt = 1; ; $attempt++) {
        try {
            return $task();
        } catch (ServiceUnavailableException | ConnectionClosedException | TimeoutException $problem) {
            if ($attempt === $attempts) {
                throw $problem;
            }
            fwrite(STDERR, "Attempt $attempt failed: {$problem->getMessage()}\n");
            sleep($pause * $attempt);
        }
    }
}
