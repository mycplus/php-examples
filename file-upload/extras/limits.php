<?php

// Open it in the browser: the command line often uses a different php.ini.
header('Content-Type: text/plain');
echo 'php.ini: ', php_ini_loaded_file() ?: 'none', PHP_EOL;
foreach (['file_uploads', 'upload_max_filesize', 'post_max_size', 'max_file_uploads', 'max_input_time', 'memory_limit', 'upload_tmp_dir'] as $name) {
    echo str_pad($name, 20), ini_get($name), PHP_EOL;
}
$folder = ini_get('upload_tmp_dir') ?: sys_get_temp_dir();
echo str_pad('temp folder', 20), $folder, is_writable($folder) ? ' (writable)' : ' (NOT writable)', PHP_EOL;
