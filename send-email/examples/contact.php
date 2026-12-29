<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/mailer.php';

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
$_SESSION['token'] ??= bin2hex(random_bytes(32));

$errors = [];
$sent = false;
$text = fn(string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
$name = $text('name');
$email = $text('email');
$message = $text('message');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['token'], $text('token'))) {
        $errors[] = 'The form has expired. Please send it again.';
    }
    if ($name === '' || mb_strlen($name) > 100 || preg_match('/[\r\n]/', $name)) {
        $errors[] = 'Please enter your name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($message === '' || mb_strlen($message) > 5000) {
        $errors[] = 'Please enter a message of up to 5000 characters.';
    }
    if (time() - ($_SESSION['last_mail'] ?? 0) < 60) {
        $errors[] = 'Please wait a minute before you send another message.';
    }

    $isBot = $text('website') !== '';
    if (!$errors && $isBot) {
        $sent = true;
    } elseif (!$errors) {
        try {
            $mail = create_mailer();
            $mail->addAddress(setting('CONTACT_TO', 'office@example.com'));
            $mail->addReplyTo($email, $name);
            $mail->Subject = 'Message from the contact form';
            $mail->Body = "Name: $name\nEmail: $email\n\n$message\n";
            $mail->send();
            $_SESSION['last_mail'] = time();
            $sent = true;
        } catch (PHPMailer\PHPMailer\Exception $e) {
            error_log('Contact form: ' . $e->getMessage());
            $errors[] = 'Sorry, the message could not be sent. Please try again later.';
        }
    }
}

$h = fn(string $value): string => htmlspecialchars($value);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>Contact</title></head>
<body>
<h1>Contact</h1>
<?php if ($sent): ?>
    <p>Thank you, your message has been sent.</p>
<?php else: ?>
    <?php foreach ($errors as $error): ?>
        <p role="alert"><?= $h($error) ?></p>
    <?php endforeach ?>
    <form method="post">
        <input type="hidden" name="token" value="<?= $h($_SESSION['token']) ?>">
        <p><label>Name <input name="name" value="<?= $h($name) ?>" maxlength="100" required></label></p>
        <p><label>Email <input type="email" name="email" value="<?= $h($email) ?>" required></label></p>
        <p style="position:absolute;left:-9999px" aria-hidden="true">
            <label>Website <input name="website" tabindex="-1" autocomplete="off"></label>
        </p>
        <p><label>Message <textarea name="message" maxlength="5000" required><?= $h($message) ?></textarea></label></p>
        <p><button>Send</button></p>
    </form>
<?php endif ?>
</body>
</html>
