# New Life Fellowship Karwar

Four public pages with a private PHP admin backend, built for Hostinger PHP web hosting.

- **Home:** NLF source logo, prominent participation notice immediately after the hero, face-free Indian-context illustrative imagery, services and welcome.
- **Who We Are:** full source introduction, vision/mission, five commitments, six core values, and statement-of-faith introduction.
- **Bible Promises:** 31 English promises from the supplied reading plan, search, audio playback/downloads, and an optional downloadable PDF booklet. Published recordings support English, Kannada, and Hindi.
- **Contact:** enquiries/prayer requests stored privately, plus SMTP notifications.
- **Admin:** sign in, audio uploads/drafts/publishing/editing/deletion, English promises booklet upload, private messages, delivery status/retry, primary recipient and CC settings, password changes.

## Runtime and setup

PHP 8.2+, PDO MySQL, Fileinfo, OpenSSL, MariaDB/MySQL, HTTPS. Static pages can render independently, but forms/audio/admin require PHP and the configured database. No Node build, form subscription, or WordPress installation is required. Hosting/email storage and sending limits still apply.

**Read [DEPLOYMENT.md](DEPLOYMENT.md) before deploying.** Configuration, credentials and audio storage belong outside `public_html`; none are committed. PHPMailer 7.5.0 is vendored under `app/mail` with its license. Composer is not required on the host.

Notifications default to `nicholson@nlfkarwar.org`; sender is `contact@nlfkarwar.org`. CCs are initially empty and editable in admin. SMTP authentication must be configured server-side. Reply-To is the visitor's email. Recipient lists are captured on submission, so changing settings does not redirect older prayer requests. The form reports receipt only after database insertion, even if email fails; notification status/retry is visible in admin.

## Audio

Upload MP3 (recommended) or WAV, maximum 25 MB subject to PHP limits. Enter title, Bible reference, language, optional topic and verse text. New audio is a draft unless Publish is selected. Files live outside the public root and are served by `media.php` with range support; drafts require an admin session. Unpublishing prevents future public fetches, but cannot retract downloaded copies. Deleting a recording permanently removes its stored file.

## English first

Website copy remains English for approval. UTF-8 pages, data fields and the database support Kannada and Hindi. Audio language is independent of page language. Reviewed translations and a page-language switcher remain a later phase; no unreviewed auto-translation is published.

## Still to confirm

- Hindi/English service time confirmed by the church: 8:30–10:00 AM every Sunday (updated on Home and Contact).
- Reconfirm Kannada/Konkani 10:30 AM–12:00 PM and precise map pin.
- Public phone/WhatsApp/social links, if wanted. No invented details.
- Full doctrinal statements, if wanted; source only had the introductory paragraph.
- 2027 theme and reviewed translations.
- Hostinger database and private config, admin setup, SMTP credentials, and live delivery test.

## Validation

```
find . -name '*.php' -not -path './app/mail/*' -exec php -l {} \;
node --check script.js
python3 tests/integration.py
python3 tests/smtp.py
```

Tests need PHP CLI with PDO SQLite, Fileinfo and OpenSSL; `openssl` CLI is needed by the TLS mail fixture. Set `PHP_BIN` to a wrapper/executable if necessary. Tests use temporary local storage and synthetic messages, and never send internet email. They cover protected admin routes, CSRF, CC validation, consent, duplicate submissions, email failure persistence, escaped messages, upload validation, draft privacy, range playback/download, unpublishing/deletion, recipient snapshots and rate limiting. The SMTP fixture checks TLS, sender, CC, Reply-To and duplicate notification prevention. Production MySQL and Hostinger delivery still need staging verification.

See [ASSETS.md](ASSETS.md) for original logo and illustrative image provenance.

Browser checks (optional developer dependency): install Playwright outside production, then run `node tests/browser.cjs` from a development checkout. Set `PHP_BIN` or `CHROMIUM_PATH` if necessary. Checks cover four public pages at 1440/768/390px, five admin pages at 390px, images, mobile menu, form initialisation/submission, audio upload/publish/filter/play/download. Uses a temporary SQLite database on localhost:8187 and sends no internet email.
