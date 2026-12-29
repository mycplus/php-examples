<?php

use PHPMailer\PHPMailer\PHPMailer;

function setting(string $name, string $default = ''): string
{
    $value = getenv($name);
    return $value === false ? $default : $value;
}

function create_mailer(): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->CharSet = PHPMailer::CHARSET_UTF8;
    $mail->Host = setting('SMTP_HOST', 'localhost');
    $mail->Port = (int) setting('SMTP_PORT', '1025');
    $mail->Timeout = 10;

    if (setting('SMTP_USER') !== '') {
        $mail->SMTPAuth = true;
        $mail->Username = setting('SMTP_USER');
        $mail->Password = setting('SMTP_PASSWORD');
        $mail->SMTPSecure = $mail->Port === 465
            ? PHPMailer::ENCRYPTION_SMTPS
            : PHPMailer::ENCRYPTION_STARTTLS;
    }

    $mail->setFrom(setting('MAIL_FROM', 'shop@example.com'), setting('MAIL_FROM_NAME', 'Example Shop'));
    return $mail;
}
