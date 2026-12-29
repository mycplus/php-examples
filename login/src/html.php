<?php

function h(string $text): string
{
    return htmlspecialchars($text);
}

function input(string $name): string
{
    return is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
}

function redirect(string $to): never
{
    header("Location: $to", true, 303);
    exit;
}

function page(string $title, string $content, ?string $error = null): void
{
    $alert = $error === null ? '' : '<p role="alert">' . h($error) . '</p>';
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>' . h($title)
        . '</title></head><body><h1>' . h($title) . "</h1>$alert$content</body></html>";
}

function form(string $fields, string $button, string $action = ''): string
{
    $action = $action === '' ? '' : " action=\"$action\"";
    return "<form method=\"post\"$action><input type=\"hidden\" name=\"csrf\" value=\"" . csrf_token()
        . "\">$fields<button>$button</button></form>";
}

function email_field(): string
{
    return '<p><label>Email <input type="email" name="email" autocomplete="username" required></label></p>';
}
