<?php
// Copy to a private sibling directory named nlf-private/config.php, NOT public_html.
// You may set NLF_CONFIG_PATH to another private absolute configuration path.
return [
 'app_key' => '', // Generate: php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
 'development' => false, // HTTPS required; true ONLY for local testing.
 'base_path' => '', // '' at domain root; '/church' if installed in that subdirectory.
 'storage_path' => __DIR__, // This config file must be outside the public website.
 'db_dsn' => 'mysql:host=localhost;dbname=YOUR_DATABASE;charset=utf8mb4',
 'db_user' => 'YOUR_DATABASE_USER',
 'db_password' => '',
 'max_audio_bytes' => 25 * 1024 * 1024,
 'smtp' => [
   'host' => 'smtp.hostinger.com', // Verify mailbox provider in hPanel (Hostinger/Titan/other).
   'port' => 465,
   'encryption' => 'ssl', // 'ssl' for implicit TLS, or 'tls' for STARTTLS (usually port 587).
   'username' => 'contact@nlfkarwar.org',
   'password' => '', // Set on server only; never commit this secret.
 ],
];
