<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

/** PDO SQLite */
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DB_FILE, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        // inicializace tabulek
        $pdo->exec("
        CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT UNIQUE NOT NULL,
            pass_hash TEXT NOT NULL,
            totp_secret TEXT DEFAULT NULL
        );
        CREATE TABLE IF NOT EXISTS images (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            service TEXT NOT NULL,
            path TEXT NOT NULL,
            created_at TEXT NOT NULL
        );
        ");
        // vlož demo admina, pokud neexistuje
        $st = $pdo->prepare("SELECT COUNT(*) c FROM admins");
        if ((int)$st->execute() && $st->fetch()['c'] == 0) {
            $ins = $pdo->prepare("INSERT INTO admins(email, pass_hash) VALUES(?,?)");
            $ins->execute([DEFAULT_ADMIN_EMAIL, DEFAULT_ADMIN_PASS_HASH]);
        }
    }
    return $pdo;
}

/** CSRF */
function csrf_token(): string {
    return $_SESSION['csrf'] ?? '';
}

function csrf_check(string $token): bool {
    return hash_equals(csrf_token(), $token);
}

function regenerate_csrf_token(): void {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/** Sanitizace vstupů */
function s(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function clean_text(?string $s, int $max = 2000): string {
    $x = trim((string)$s);
    $x = strip_tags($x);
    return mb_substr($x, 0, $max, 'UTF-8');
}

/** Hashování hesel */
function hash_password(string $password): string {
    return password_hash($password, PASSWORD_DEFAULT);
}

function verify_password(string $password, string $hash): bool {
    return password_verify($password, $hash);
}

/** Jednoduchý mail přes mail() (na produkci raději PHPMailer / SMTP) */
function send_mail(string $to, string $subject, string $body, ?string $replyTo = null): bool {
    $headers = [];
    $headers[] = 'MIME-Version: 1.0';
    $headers[] = 'Content-type: text/plain; charset=UTF-8';
    $headers[] = 'From: ' . MAIL_FROM;
    if ($replyTo) $headers[] = 'Reply-To: ' . $replyTo;
    return mail($to, '=?UTF-8?B?'.base64_encode($subject).'?=', $body, implode("\r\n", $headers));
}

/** TOTP (Google Authenticator) */
function base32_decode_custom(string $b32): string {
    $b32 = strtoupper($b32);
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $out = '';
    $buffer = 0; $bitsLeft = 0;
    for ($i=0; $i<strlen($b32); $i++) {
        $val = strpos($alphabet, $b32[$i]);
        if ($val === false) continue;
        $buffer = ($buffer << 5) | $val;
        $bitsLeft += 5;
        if ($bitsLeft >= 8) {
            $bitsLeft -= 8;
            $out .= chr(($buffer >> $bitsLeft) & 0xFF);
        }
    }
    return $out;
}

function totp_verify(string $secret, string $code, int $window = TOTP_WINDOW): bool {
    $code = preg_replace('/\s+/', '', $code);
    for ($w = -$window; $w <= $window; $w++) {
        $t = floor(time() / TOTP_PERIOD) + $w;
        $key = base32_decode_custom($secret);
        $bin_counter = pack('N*', 0) . pack('N*', $t);
        $hash = hash_hmac('sha1', $bin_counter, $key, true);
        $offset = ord($hash[19]) & 0xf;
        $truncated = (ord($hash[$offset]) & 0x7f) << 24
                    | (ord($hash[$offset+1]) & 0xff) << 16
                    | (ord($hash[$offset+2]) & 0xff) << 8
                    | (ord($hash[$offset+3]) & 0xff);
        $calc = str_pad((string)($truncated % (10 ** TOTP_DIGITS)), TOTP_DIGITS, '0', STR_PAD_LEFT);
        if (hash_equals($calc, $code)) return true;
    }
    return false;
}

/** Generátor Base32 secretu */
function generate_base32_secret(int $length = 16): string {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $s = '';
    for ($i=0; $i<$length; $i++) $s .= $alphabet[random_int(0, strlen($alphabet)-1)];
    return $s;
}

/** Načti .env proměnné */
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        [$key, $value] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value);
    }
}
