<?php
declare(strict_types=1);

// DEBUG vypni na produkci
ini_set('display_errors', '0');
error_reporting(E_ALL);

session_start();

// Cesty
define('BASE_PATH', __DIR__);
define('DATA_PATH', BASE_PATH . '/data');
define('UPLOAD_PATH', BASE_PATH . '/admin/uploads');

// Vytvoř adresáře
if (!is_dir(DATA_PATH)) { mkdir(DATA_PATH, 0755, true); }
if (!is_dir(UPLOAD_PATH)) { mkdir(UPLOAD_PATH, 0755, true); }

// SQLite
define('DB_FILE', DATA_PATH . '/app.sqlite');

// E-mail (nastav si)
define('MAIL_TO', 'zuzana.mogyorosi@gmail.com');         // kam přijde poptávka============
define('MAIL_FROM', 'no-reply@domena.cz');    // odesílatel
define('MAIL_SUBJECT', 'Nová poptávka z webu');

// CSRF
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// Admin uživatel — pro demo 1 účet (změň v DB po prvním přihlášení)
define('DEFAULT_ADMIN_EMAIL', 'admin@domena.cz');
define('DEFAULT_ADMIN_PASS_HASH', password_hash('admin12345', PASSWORD_DEFAULT));

// 2FA nastavení (délka okna 30s, tolerance ±1 krok)
define('TOTP_PERIOD', 30);
define('TOTP_DIGITS', 6);
define('TOTP_WINDOW', 1);

// Bezpečnostní hlavičky (volitelně)
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer-when-downgrade');

// Načtení .env

if (file_exists(__DIR__ . '/.env')) {
    $env = parse_ini_file(__DIR__ . '/.env');
    foreach ($env as $k => $v) {
        $_ENV[$k] = $v;
    }
}


