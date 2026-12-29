<?php

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../src/mailer.php';

$name = 'Ada <Lovelace>';
$safeName = htmlspecialchars($name);

$mail = create_mailer();
$mail->addAddress('ada@example.org', 'Ada Lovelace');
$mail->Subject = 'Your invoice: 49.90 €';

$mail->isHTML(true);
$mail->addEmbeddedImage(__DIR__ . '/logo.png', 'logo');
$mail->Body = <<<HTML
    <p><img src="cid:logo" alt="Example Shop" width="120" height="40"></p>
    <p>Hello $safeName,</p>
    <p>your invoice is attached. The total is <strong>49.90 €</strong>.</p>
    HTML;
$mail->AltBody = "Hello $name,\n\nyour invoice is attached. The total is 49.90 €.\n";

$mail->addAttachment(__DIR__ . '/invoice.txt', 'invoice-4711.txt');
$mail->addStringAttachment("Item,Price\nBook,49.90\n", 'items.csv', 'base64', 'text/csv');

$mail->send();
echo 'Sent ', $mail->getLastMessageID(), "\n";
