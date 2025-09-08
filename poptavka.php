<?php
declare(strict_types=1);
require_once __DIR__ . '/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

// CSRF
if (!csrf_check($_POST['csrf'] ?? '')) {
    http_response_code(400); exit('Neplatný CSRF token.');
}

// Anti-bot: honeypot + čas
if (!empty($_POST['web'] ?? '')) {
  // chovej se jako OK, ale nic nedělej
    header('Location: /?ok=1'); exit;
}
$formTime = (int)($_POST['form_time'] ?? 0);
if ($formTime > 0 && (time()*1000 - $formTime) < 3000) {
    http_response_code(400); exit('Příliš rychlé odeslání.');
}

// Vstupy
$jmeno   = clean_text($_POST['jmeno'] ?? '', 80);
$email   = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL) ? $_POST['email'] : '';
$telefon = clean_text($_POST['telefon'] ?? '', 30);
$sluzba  = clean_text($_POST['sluzba'] ?? '', 60);
$lokalita= clean_text($_POST['lokalita'] ?? '', 80);
$rozpocet= clean_text($_POST['rozpocet'] ?? '', 40);
$zprava  = clean_text($_POST['zprava'] ?? '', 2000);
$kopie   = !empty($_POST['kopie']);
$souhlas = !empty($_POST['souhlas']);

// Validace
if (!$jmeno || !$email || !$sluzba || !$zprava || !$souhlas) {
    http_response_code(400); exit('Vyplňte povinná pole.');
}

// Slož e-maily
$bodyAdmin = "Nová poptávka z webu:\n\n".
    "Jméno: $jmeno\nE-mail: $email\nTelefon: $telefon\nSlužba: $sluzba\nLokalita: $lokalita\nRozpočet: $rozpocet\n\n".
    "Zpráva:\n$zprava\n\n---\nOdesláno: ".date('Y-m-d H:i:s');

$bodyUser  = "Dobrý den,\n\nděkujeme za Vaši poptávku. Níže je její rekapitulace:\n\n".
    "Služba: $sluzba\nLokalita: $lokalita\nRozpočet: $rozpocet\n\n".
    "Zpráva:\n$zprava\n\nBrzy se Vám ozveme.\n";

// Odešli (na produkci spíš SMTP/PHPMailer)
$ok1 = send_mail(MAIL_TO, MAIL_SUBJECT, $bodyAdmin, $email);
$ok2 = $kopie ? send_mail($email, 'Kopie: '.$_SERVER['HTTP_HOST'].' – poptávka', $bodyUser) : true;

if ($ok1 && $ok2) {
    header('Location: /?odeslano=1#poptavka'); 
    exit;
}
http_response_code(500);
exit('Něco se nepovedlo.');
