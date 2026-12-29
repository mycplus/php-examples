<?php

// Stands in for Have I Been Pwned, so that the tests need no internet.
$hash = strtoupper(sha1('correct horse battery staple'));
if (basename($_SERVER['REQUEST_URI']) === substr($hash, 0, 5)) {
    echo "0000000000000000000000000000000000A:3\r\n", substr($hash, 5), ":384\r\n";
}
echo "FFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFFF:0\r\n";
