<?php

use PHPMailer\PHPMailer\PHPMailer;

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/MicrosoftToken.php';

$mailbox = 'shop@example.com';

$mail = new PHPMailer(true);
$mail->isSMTP();
$mail->Host = 'smtp.office365.com';
$mail->Port = 587;
$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
$mail->SMTPAuth = true;
$mail->AuthType = 'XOAUTH2';
$mail->setOAuth(new MicrosoftToken(
    getenv('MS_TENANT_ID'),
    getenv('MS_CLIENT_ID'),
    getenv('MS_CLIENT_SECRET'),
    $mailbox,
));

$mail->setFrom($mailbox, 'Example Shop');
$mail->addAddress('ada@example.org');
$mail->Subject = 'Test with OAuth';
$mail->Body = 'It works.';
$mail->send();
