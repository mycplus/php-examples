<?php

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

require __DIR__ . '/../vendor/autoload.php';

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = 'smtp.example.com';
    $mail->Port = 587;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->SMTPAuth = true;
    $mail->Username = 'shop@example.com';
    $mail->Password = getenv('SMTP_PASSWORD');
    $mail->CharSet = PHPMailer::CHARSET_UTF8;

    $mail->setFrom('shop@example.com', 'Example Shop');
    $mail->addAddress('ada@example.org', 'Ada Lovelace');
    $mail->Subject = 'Your order 4711';
    $mail->Body = "Hello Ada,\n\nyour order is on its way.\n";

    $mail->send();
    echo "Sent\n";
} catch (Exception $e) {
    echo 'Not sent: ', $e->getMessage(), "\n";
}
