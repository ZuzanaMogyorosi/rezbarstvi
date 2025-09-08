<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$secret = $_ENV['TWOFA_SECRET'] ?? null;
if (!$secret) {
    die('Chybí 2FA secret v .env souboru.');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $error = 'CSRF chyba.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $pass = $_POST['pass'] ?? '';
        $code = trim($_POST['code'] ?? '');

        $admin = db()->prepare("SELECT * FROM admins WHERE email = ?");
        $admin->execute([$email]);
        $user = $admin->fetch();

        if ($user && password_verify($pass, $user['pass_hash'])) {
            if (totp_verify($secret, $code)) {
                $_SESSION['admin_id'] = (int)$user['id'];
                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Neplatný 2FA kód.';
            }
        } else {
            $error = 'Neplatný e-mail nebo heslo.';
        }
    }
}
?>
<!doctype html>
<html lang="cs">
<meta charset="utf-8">
<title>Admin – přihlášení</title>
<link rel="stylesheet" href="../css/style.css">
<body>
<div class="kontejner" style="max-width:480px;padding:30px 20px">
  <h1>Admin – přihlášení</h1>
  <?php if ($error): ?>
    <div class="polozka" style="color:#b00020"><?= s($error) ?></div>
  <?php endif; ?>
  <form method="post" class="formular">
    <input type="hidden" name="csrf" value="<?= s(csrf_token()) ?>">
    <div class="pole">
      <label>E-mail</label>
      <input type="email" name="email" required>
    </div>
    <div class="pole">
      <label>Heslo</label>
      <input type="password" name="pass" required>
    </div>
    <div class="pole">
      <label>2FA kód</label>
      <input type="text" name="code" inputmode="numeric" required>
    </div>
    <div class="akcni">
      <button class="tlacitko akcent">Přihlásit</button>
    </div>
  </form>
  <div style="margin-top:12px">
    <a href="/index.html" class="btn-back">← Zpět na web</a>
  </div>
</div>
</body>
</html>
