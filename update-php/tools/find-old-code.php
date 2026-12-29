<?php
// Lists code that newer PHP versions reject, warn about or treat differently.
// Usage: php find-old-code.php /path/to/project

$removed = ['each', 'create_function', 'money_format', 'is_real', 'fgetss',
    'get_magic_quotes_gpc', 'get_magic_quotes_runtime', 'convert_cyr_string',
    'mysql_connect', 'mysql_query', 'mysql_fetch_array', 'mysql_fetch_assoc',
    'mysql_real_escape_string', 'ereg', 'eregi', 'split', 'mcrypt_encrypt', 'mcrypt_decrypt'];

$deprecated = ['utf8_encode', 'utf8_decode', 'strftime', 'gmstrftime',
    'is_integer', 'is_long', 'is_double', 'doubleval',
    'spl_object_hash', 'metaphone', 'strcoll'];

function scan(string $file, array $removed, array $deprecated): array
{
    $tokens = [];
    foreach (token_get_all(file_get_contents($file)) as $token) {
        $line = is_array($token) ? $token[2] : ($line ?? 1);
        [$id, $text] = is_array($token) ? $token : [0, $token];
        if (!in_array($id, [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
            $tokens[] = [$id, $text, $line];
        }
    }

    $found = [];
    foreach ($tokens as $i => [$id, $text, $line]) {
        $before = $tokens[$i - 1] ?? [0, '', 0];
        $after = $tokens[$i + 1] ?? [0, '', 0];
        $name = strtolower(ltrim($text, '\\'));

        $isMethod = in_array($before[0], [T_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW], true);
        if ($after[1] === '(' && !$isMethod) {
            if (in_array($name, $removed, true)) {
                $found[] = [$line, "$name() was removed"];
            } elseif (in_array($name, $deprecated, true)) {
                $found[] = [$line, "$name() is deprecated"];
            }
        }
        if (in_array($id, [T_INT_CAST, T_DOUBLE_CAST, T_BOOL_CAST], true)
            && preg_match('/integer|double|boolean/i', $text)) {
            $found[] = [$line, "old cast $text"];
        }
        if ($id === T_VARIABLE && $after[1] === '{') {
            $found[] = [$line, "curly braces after $text"];
        }
        if (in_array($id, [T_IS_EQUAL, T_IS_NOT_EQUAL], true) && in_array('0', [$before[1], $after[1]], true)) {
            $found[] = [$line, "comparison $before[1] $text $after[1]: can the value be text?"];
        }
    }
    return $found;
}

$folder = $argv[1] ?? '.';
if (!is_dir($folder)) {
    exit("Not a folder: $folder\n");
}

$total = 0;
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS));
foreach ($files as $file) {
    if (strtolower($file->getExtension()) !== 'php') {
        continue;
    }
    foreach (scan($file->getPathname(), $removed, $deprecated) as [$line, $message]) {
        echo $file->getPathname(), ":$line  $message\n";
        $total++;
    }
}
echo "$total places to check\n";
