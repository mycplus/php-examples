# Send email

| Path | Content |
|---|---|
| `examples/first-mail.php` | The shortest complete PHPMailer script |
| `examples/html-mail.php` | HTML, text version, embedded picture, attachments |
| `examples/contact.php` | Contact form with protection against spam and header injection |
| `examples/microsoft365.php` | Microsoft 365 with OAuth, using `src/MicrosoftToken.php` |
| `examples/symfony-mail.php` | The same mail with Symfony Mailer |
| `examples/send-queue.php` | Sends waiting mails from a queue, for a cron job |
| `examples/check-domain.php` | Looks up SPF, DKIM and DMARC of a domain |
| `tests/run.php` | Tests against a local mail server |

## Run the tests on Linux or in WSL

```bash
sudo apt install php8.5-cli php8.5-curl php8.5-mbstring php8.5-sqlite3 php8.5-xml composer unzip curl
bash tests/local.sh php8.5
```

The script copies the folder to `~/.cache` first, because Composer often fails on a Windows drive such as `/mnt/d`. It then downloads [Mailpit](https://mailpit.axllent.org/), a mail server that keeps all messages and sends nothing out. While it runs, the messages are at http://localhost:8025.

The settings come from environment variables: `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASSWORD`, `MAIL_FROM`, `MAIL_FROM_NAME`, `CONTACT_TO` and `MAIL_QUEUE`.
