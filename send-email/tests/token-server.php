<?php

header('Content-Type: application/json');
$ok = $_SERVER['REQUEST_URI'] === '/tenant/oauth2/v2.0/token'
    && ($_POST['client_secret'] ?? '') === 'right'
    && ($_POST['scope'] ?? '') === 'https://outlook.office365.com/.default';
if (!$ok) {
    http_response_code(401);
}
echo json_encode($ok ? ['access_token' => 'abc', 'expires_in' => 3599] : ['error_description' => 'Invalid client secret']);
