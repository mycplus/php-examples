<?php

use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

require __DIR__ . '/../vendor/autoload.php';

$mailer = new Mailer(Transport::fromDsn(getenv('MAILER_DSN') ?: 'smtp://localhost:1025'));

$email = (new Email())
    ->from(new Address('shop@example.com', 'Example Shop'))
    ->to(new Address('ada@example.org', 'Ada Lovelace'))
    ->subject('Your order 4711')
    ->text("Hello Ada,\n\nyour order is on its way.\n")
    ->html('<p>Hello Ada,</p><p>your order is <strong>on its way</strong>.</p>')
    ->attachFromPath(__DIR__ . '/invoice.txt', 'invoice-4711.txt');

$mailer->send($email);
echo "Sent\n";
