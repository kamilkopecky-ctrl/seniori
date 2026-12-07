<?php
// Odběr novinek e-mailem: přihlášení (s potvrzením e-mailem), potvrzení a odhlášení.
// Adresy se ukládají do databáze (tabulka s prefixem z config.php). Nikomu se nepředávají.
require __DIR__ . '/nastaveni.php';
$n = ebs_nastaveni();
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
$h = function ($x) { return htmlspecialchars((string) $x, ENT_QUOTES, 'UTF-8'); };
$web = rtrim((string) $n['web_adresa'], '/') . '/';
$zapnuto = !empty($n['odber_zapnuto']) && $n['db_jmeno'];

function json_konec($kod, $data) { http_response_code($kod); header('Content-Type: application/json; charset=utf-8'); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }
function stranka($nadpis, $text, $web) {
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="cs"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . htmlspecialchars($nadpis) . ' – E-Bezpečí pro seniory</title>'
       . '<style>body{font:18px/1.6 system-ui,sans-serif;max-width:640px;margin:60px auto;padding:0 20px;color:#16233a;background:#f4f7fb}div{background:#fff;border:1px solid #dde5f0;border-radius:18px;padding:28px}h1{font-size:1.5rem;margin-top:0}a{display:inline-block;margin-top:12px;padding:12px 22px;border-radius:999px;background:#2F6FDB;color:#fff;text-decoration:none;font-weight:700}</style></head>'
       . '<body><div><h1>' . htmlspecialchars($nadpis) . '</h1><p>' . $text . '</p><a href="' . htmlspecialchars($web) . '#novinky">Zpět na web E-Bezpečí pro seniory</a></div></body></html>';
    exit;
}

if (isset($_GET['stav'])) { $ok = $zapnuto && ebs_db(); json_konec(200, ['zapnuto' => (bool) $ok, 'db' => $ok ? 'ok' : (empty($n['odber_zapnuto']) ? 'odber-vypnuty' : ($GLOBALS['ebs_db_chyba'][0] ?? 'nenastaveno'))]); }

// Potvrzení a odhlášení přes odkaz z e-mailu
if (isset($_GET['potvrdit']) || isset($_GET['odhlasit'])) {
    $token = preg_replace('/[^a-f0-9]/', '', (string) ($_GET['potvrdit'] ?? $_GET['odhlasit']));
    $db = ebs_db(); $o = ebs_tabulka('odber');
    if (!$db || strlen($token) !== 32) stranka('Odkaz nefunguje', 'Odkaz je neplatný nebo už vypršel.', $web);
    if (isset($_GET['potvrdit'])) {
        $q = $db->prepare("UPDATE `$o` SET stav='potvrzeno', potvrzeno=NOW() WHERE token=?"); $q->execute([$token]);
        $ok = $q->rowCount() > 0 || (int) $db->query("SELECT COUNT(*) FROM `$o` WHERE token=" . $db->quote($token) . " AND stav='potvrzeno'")->fetchColumn() > 0;
        if ($ok) stranka('Hotovo, odběr je potvrzený', 'Děkujeme. Nové informace o podvodech vám budeme posílat e-mailem. Odhlásit se můžete kdykoli odkazem na konci každého e-mailu.', $web);
        stranka('Odkaz nefunguje', 'Tuto adresu jsme nenašli. Možná jste se mezitím odhlásili.', $web);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $q = $db->prepare("DELETE FROM `$o` WHERE token=?"); $q->execute([$token]);
        stranka('Odhlášeno', 'Vaši e-mailovou adresu jsme z odběru smazali. Už vám nic nepošleme.', $web);
    }
    stranka('Odhlásit odběr?', 'Opravdu už nechcete dostávat novinky o podvodech?<form method="post"><button style="font:inherit;margin-top:14px;padding:12px 22px;border-radius:999px;border:0;background:#D23D86;color:#fff;font-weight:700;cursor:pointer">Ano, odhlásit</button></form>', $web);
}

// Přihlášení (z formuláře na webu)
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') json_konec(405, ['chyba' => 'metoda']);
$puvod = $_SERVER['HTTP_ORIGIN'] ?? ''; $host = $_SERVER['HTTP_HOST'] ?? '';
if ($puvod !== '' && parse_url($puvod, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', $host)) json_konec(403, ['chyba' => 'puvod']);
if (!$zapnuto || !($db = ebs_db())) json_konec(503, ['chyba' => 'vypnuto']);
$vstup = json_decode((string) file_get_contents('php://input', false, null, 0, 5000), true) ?: [];
if (!empty($vstup['web'])) json_konec(200, ['ok' => true]);           // past na roboty (skryté pole)
$email = mb_strtolower(trim((string) ($vstup['email'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) json_konec(400, ['chyba' => 'email']);

// max 5 přihlášení za hodinu z jedné IP
$slozka = __DIR__ . '/data/chat-limity'; if (!is_dir($slozka)) @mkdir($slozka, 0755, true);
$f = $slozka . '/odber-' . hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . 'ebs') . '.txt'; $ted = time();
$casy = is_file($f) ? array_filter(array_map('intval', explode("\n", (string) @file_get_contents($f))), function ($t) use ($ted) { return $t > $ted - 3600; }) : [];
if (count($casy) >= 5) json_konec(429, ['chyba' => 'limit']);
$casy[] = $ted; @file_put_contents($f, implode("\n", $casy), LOCK_EX);

$o = ebs_tabulka('odber');
$q = $db->prepare("SELECT token, stav FROM `$o` WHERE email=?"); $q->execute([$email]); $byl = $q->fetch(PDO::FETCH_ASSOC);
if ($byl && $byl['stav'] === 'potvrzeno') json_konec(200, ['ok' => true, 'uz' => true]);
$token = $byl ? $byl['token'] : bin2hex(random_bytes(16));
if (!$byl) { $q = $db->prepare("INSERT INTO `$o` (email, token, prihlaseno) VALUES (?, ?, NOW())"); $q->execute([$email, $token]); ebs_stat('odber-prihlaseni'); }

if (empty($n['odber_potvrzovat'])) json_konec(200, ['ok' => true, 'odeslano' => false, 'bez_potvrzeni' => true]);
$base = rtrim((string) $n['web_adresa'], '/') . '/odber.php';
$predmet = '=?UTF-8?B?' . base64_encode('Potvrďte odběr novinek – E-Bezpečí pro seniory') . '?=';
$telo = "Dobrý den,\n\nněkdo (nejspíš vy) přihlásil tuto e-mailovou adresu k odběru novinek o podvodech z webu E-Bezpečí pro seniory.\n\n"
      . "Odběr potvrdíte kliknutím na tento odkaz:\n" . $base . '?potvrdit=' . $token . "\n\n"
      . "Pokud jste se nepřihlašovali vy, tento e-mail prostě smažte. Bez potvrzení vám nic posílat nebudeme.\n\n"
      . "Děda Láďa a tým projektu E-Bezpečí\nPedagogická fakulta Univerzity Palackého v Olomouci\n" . $web;
$od = (string) $n['odber_odesilatel'];
$hlavicky = 'From: =?UTF-8?B?' . base64_encode('E-Bezpečí pro seniory') . "?= <$od>\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\nMIME-Version: 1.0";
$odeslano = function_exists('mail') ? @mail($email, $predmet, $telo, $hlavicky, '-f' . $od) : false;
if (!$odeslano) error_log('E-Bezpečí: potvrzovací e-mail se nepodařilo odeslat na ' . $email);
json_konec(200, ['ok' => true, 'odeslano' => (bool) $odeslano]);
