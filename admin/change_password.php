<?php
declare(strict_types=1);
require_once __DIR__ . '/../functions.php';

if (empty($_SESSION['admin_id'])) { header('Location: index.php'); exit; }

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $error = 'CSRF chyba.';
    } else {
        $old = $_POST['old_pass'] ?? '';
        $new = $_POST['new_pass'] ?? '';
        $confirm = $_POST['new_pass2'] ?? '';

        $st = db()->prepare("SELECT * FROM admins WHERE id = ?");
        $st->execute([$_SESSION['admin_id']]);
        $admin = $st->fetch();

        if (!$admin || !password_verify($old, $admin['pass_hash'])) {
            $error = 'Staré heslo není správně.';
        } elseif (strlen($new) < 8) {
            $error = 'Nové heslo musí mít alespoň 8 znaků.';
        } elseif ($new !== $confirm) {
            $error = 'Nové heslo a potvrzení se neshodují.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $upd = db()->prepare("UPDATE admins SET pass_hash = ? WHERE id = ?");
            $upd->execute([$hash, $admin['id']]);
            $success = 'Heslo bylo úspěšně změněno.';
        }
    }
}
?>
<!doctype html>
<html lang="cs">
<meta charset="utf-8">
<title>Změna hesla</title>
<link rel="stylesheet" href="../css/style.css">
<body>
<div class="kontejner" style="max-width:480px;padding:30px 20px">
  <h1>Změna hesla</h1>
  <?php if ($error): ?>
    <div class="polozka" style="color:#b00020"><?= s($error) ?></div>
  <?php elseif ($success): ?>
    <div class="polozka" style="color:green"><?= s($success) ?></div>
  <?php endif; ?>
  <form method="post" class="formular">
    <input type="hidden" name="csrf" value="<?= s(csrf_token()) ?>">
    <div class="pole">
      <label>Staré heslo</label>
      <input type="password" name="old_pass" required>
    </div>
    <div class="pole">
      <label>Nové heslo</label>
      <input type="password" name="new_pass" required>
    </div>
    <div class="pole">
      <label>Potvrzení nového hesla</label>
      <input type="password" name="new_pass2" required>
    </div>
    <div class="akcni">
      <button class="tlacitko akcent">Změnit heslo</button>
    </div>
  </form>
  <div style="margin-top:12px">
    <a href="dashboard.php">← Zpět do administrace</a>
  </div>
</div>
</body>
</html>
