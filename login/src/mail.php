<?php

// Writes the mail to a file. Replace this with PHPMailer on a real site.
function send_mail(string $to, string $subject, string $text): void
{
    $file = getenv('MAIL_FILE') ?: sys_get_temp_dir() . '/login-example-mails.txt';
    file_put_contents($file, "To: $to\nSubject: $subject\n\n$text\n----\n", FILE_APPEND | LOCK_EX);
}
