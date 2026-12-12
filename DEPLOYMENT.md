# Hostinger deployment and administration

This update adds a PHP backend. A GitHub push alone does not configure the database, credentials, or administrator, and cannot prove that the live website is deployed.

## 1. Back up and prepare

Back up existing `public_html`, the database (if any), and private uploads. Use a staging subdomain first. Confirm the destination domain in hPanel and the plan's PHP/database/SSH support. Do not overwrite an unrelated site.

Select PHP 8.2 or newer, and enable PDO MySQL, Fileinfo and OpenSSL. Use a MariaDB/MySQL database with `utf8mb4` encoding. Create a database user with access to that database only. Keep HTTPS enabled and force HTTP to HTTPS in hPanel.

## 2. Files and private storage

Suggested structure (replace account/domain paths with your actual ones):

```
/home/ACCOUNT/domains/nlfkarwar.org/
    nlf-private/
        config.php
        audio/       (created on first upload)
    public_html/
        index.html
        app/
        admin/
        api/
        ...other repository files
```

Deploy the repository contents into `public_html`, including `.htaccess` and `.user.ini`, but not `.git`. Never put `nlf-private` inside `public_html`. Copy `config.example.php` to `nlf-private/config.php` and edit only that private copy. The app automatically finds that sibling path. Set `NLF_CONFIG_PATH` if using another private absolute path. The config's `storage_path` must point to a writable private directory outside the site; the app rejects public storage paths.

Use owner-only access for private files/directories (0600 config/audio, 0700 directories, where compatible with the hosting PHP owner). Verify hPanel `open_basedir` permits this private sibling directory; otherwise use another permitted directory outside the document root and set the config path. Do not solve this by moving credentials into public storage.

In the private config:

- Generate `app_key` with `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'`.
- Enter database DSN, username and password.
- Leave `development` false on the live/staging server.
- Set `base_path` to `''` for domain root, or `/subfolder` when installed in a subfolder.
- Set SMTP details from hPanel for the existing `contact@nlfkarwar.org` mailbox. Hostinger Email normally uses `smtp.hostinger.com`, SSL/465; Titan or other providers have different settings. Verify rather than assuming.
- Enter the mailbox password **only in that private file**, never in GitHub or chat. TLS certificate verification remains enabled.

The sender is fixed as `contact@nlfkarwar.org`; authentication must be authorised for it. Configure/verify SPF, DKIM and DMARC using your mailbox provider's instructions, preserving existing DNS records.

Upload limits are 25 MB per audio recording; `.user.ini` requests a 28 MB total POST limit. hPanel settings can override these. The upload page displays the effective server limits. Use compact MP3s for short promise recordings.

## 3. Create tables and the administrator

From an SSH terminal in `public_html`:

```
php tools/setup.php nicholson@nlfkarwar.org
```

The command creates tables, seeds the primary recipient, and asks for a strong admin password with hidden input. It has no web-accessible installer or default password. If the account has no SSH, ask Hostinger support to execute this CLI command or enable SSH; do not expose the setup tool on the web.

Sign in at `https://YOUR-DOMAIN/admin/login.php`. Sessions expire after 30 minutes of inactivity or eight hours total. Password changes invalidate other sessions. For recovery, run:

```
php tools/setup.php nicholson@nlfkarwar.org --reset-password
```

Passwords are hashed. SMTP passwords remain in server config, not the admin interface.

## 4. Email recipients and message workflow

**Admin → Email settings** lets you change the primary recipient and add up to ten CCs, one per line or separated by commas. Defaults: To `nicholson@nlfkarwar.org`, CC none. Saving requires your current admin password.

All recipients receive the whole submission, including prayer requests, and see the recipient list. Only add authorised pastoral staff. The list is saved with each submission. Changing settings affects new messages only, including when retrying an older message.

**Admin → Messages** shows each enquiry and its notification state:

- `sent`: SMTP server accepted it; inbox delivery is not guaranteed.
- `failed`: message is safely stored but notification failed. Fix SMTP before retrying.
- `pending`: stored, notification not attempted.
- `sending`: notification in progress or interrupted. After five minutes the Retry action can reclaim it. Check the inbox first to avoid duplicates after ambiguous network failures.

Mark messages read or delete them when no longer needed. Deletion does not recall emailed copies. Adopt an appropriate retention schedule for the private message inbox and email inboxes.

## 5. Audio management

**Admin → Bible Promises**: upload a genuine MP3/WAV, title, reference, language (English/Kannada/Hindi), optional topic and approved verse text. Save a draft to preview privately, or check Publish. English recordings with a matching Bible reference appear under the corresponding day in the 31-day plan. Visitors can filter, play, seek and download published files. Edit to unpublish. Confirm the checkbox before permanent deletion.

**Admin → Promises booklet**: upload or replace the English 31-day PDF (maximum 15 MB). It is stored in the private storage directory, and the Promises page enables its download after upload.

Check copyright/recording permissions and use approved Bible translation wording. Audio files are on the hosting account, not GitHub. Back up the database and private audio directory together; code-only deployments must never erase them.

## 6. Live acceptance checks

1. Confirm `.htaccess` denies `/app/`, `/tools/`, `/tests/`, `.git`, and config paths; confirm private storage has no public URL.
2. Confirm all four pages render at phone and desktop sizes and navigation works.
3. Submit a synthetic contact enquiry, confirm it is stored, delivered to the primary mailbox and CC, and Reply reaches the entered visitor address. Remove test messages afterwards.
4. Upload a short test MP3, confirm draft privacy, publish it, play/seek/download on mobile and desktop, then unpublish and confirm public access stops.
5. Confirm changes to recipient settings require authentication/password and do not alter existing recipient snapshots.
6. Confirm HTTPS/session cookies, form spam controls, admin login limits, backups and server error logging.
7. Hindi/English is confirmed as 8:30–10:00 AM. Reconfirm the Kannada/Konkani service and map destination before public launch.

## Deployment/redeployment notes

No composer install is required: the official PHPMailer source (version in `app/mail/VERSION`) and license are included. Keep it maintained using upstream security releases. No cron job or recurring form-service subscription is introduced.

Keep the private config, database and audio directory on the server across future Git deployments. Do not run a repository cleanup against those directories. Standard hosting, storage and mailbox limits still apply.

## Translation phase

After English approval, prepare machine-assisted Kannada and Hindi drafts for human proofreading, then publish reviewed page versions and a language switcher. Use the chosen Bible translations for Scripture rather than machine-translating verses. Audio filters already distinguish recording language; they do not translate the recording or the page.
