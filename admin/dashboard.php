<?php
require_once __DIR__ . '/../functions.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

// Vždy nastav token (nový při každém načtení stránky)
$_SESSION['csrf'] = bin2hex(random_bytes(32));

$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['akce'] ?? '') === 'upload') {
    if (!csrf_check($_POST['csrf'] ?? '')) {
        $notice = 'CSRF chyba.';
    } else {
        $service = clean_text($_POST['service'] ?? '', 60);
        if (!$service) { $notice = 'Vyber službu.'; }
        if (empty($_FILES['files'])) { $notice = 'Vyber soubory.'; }

        if ($notice === '') {
            foreach (($_FILES['files']['error'] ?? []) as $i => $err) {
                if ($err !== UPLOAD_ERR_OK) { continue; }

                $tmp  = $_FILES['files']['tmp_name'][$i] ?? null;
                $name = basename($_FILES['files']['name'][$i] ?? '');

                if (!$tmp || !$name) { continue; }

                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime  = $finfo ? finfo_file($finfo, $tmp) : null;
                if ($finfo) { finfo_close($finfo); }
                if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) { continue; }

                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) { continue; }

                $safe = bin2hex(random_bytes(8)) . '.' . $ext;
                $uploadDir = rtrim(UPLOAD_PATH, '/');
                $dest = $uploadDir . '/' . $safe;

                if (move_uploaded_file($tmp, $dest)) {
                    $st = db()->prepare("INSERT INTO images(service, path, created_at) VALUES(?,?,datetime('now'))");
                    $st->execute([$service, 'admin/uploads/' . $safe]);
                }
            }
            $notice = 'Nahráno.';
            $_SESSION['csrf'] = bin2hex(random_bytes(32)); // obnova tokenu
        }
    }
}

$images = db()->query("SELECT * FROM images ORDER BY id DESC LIMIT 24")->fetchAll();
?>
<!doctype html>
<html lang="cs">
<meta charset="utf-8">
<title>Admin – Dashboard</title>
<link rel="stylesheet" href="../css/style.css">
<style>
.btn-back{display:inline-block;padding:8px 12px;border-radius:8px;text-decoration:none;border:1px solid #ccc;font-weight:600;}
.btn-back:hover{background:#f6f6f6;}
.galerie{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:12px;margin-top:12px;}
.galerie img{width:100%;height:120px;object-fit:cover;border-radius:8px;}
</style>
<body>
<div class="kontejner" style="padding:30px 20px">
  <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
    <h1 style="margin:0">Administrace</h1>
    <div style="display:flex;gap:12px;align-items:center">
      <a href="/index.html" class="btn-back">← Zpět na web</a>
      <a href="change_password.php">Změna hesla</a>
      <a href="logout.php">Odhlásit</a>
    </div>
  </div>

  <?php if ($notice !== ''): ?>
    <div class="polozka"><?= s($notice) ?></div>
  <?php endif; ?>

  <form class="formular" method="post" enctype="multipart/form-data">
    <input type="hidden" name="csrf" value="<?= s(csrf_token()) ?>">
    <input type="hidden" name="akce" value="upload">
    <div class="radka">
      <div class="pole">
        <label>Služba</label>
        <select name="service" required>
          <option value="">Vyber…</option>
          <option>Pergola na míru</option><option>Přístřešek pro auto</option>
          <option>Zahradní stavba / domek</option><option>Terasa / posezení</option>
          <option>Dětské hřiště / houpačka</option><option>Udírna</option>
          <option>Venkovní kuchyně</option><option>Nábytek z masivu</option><option>Jiné</option>
        </select>
      </div>
      <div class="pole">
        <label>Obrázky (JPG/PNG/WebP)</label>
        <input type="file" name="files[]" accept=".jpg,.jpeg,.png,.webp" multiple required>
      </div>
    </div>
    <div class="akcni"><button class="tlacitko akcent" type="submit">Nahrát</button></div>
  </form>

  <h2>Poslední nahrané</h2>
  <div class="galerie">
    <?php foreach ($images as $img): ?>
      <img src="/<?= s($img['path']) ?>" alt="<?= s($img['service']) ?>">
    <?php endforeach; ?>
  </div>
</div>
</body>
</html>