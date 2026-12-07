<?php
// Počítadlo návštěv pro E-Bezpečí pro seniory.
// Stejný prohlížeč se během 30 minut započítá jen jednou.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
require __DIR__ . '/nastaveni.php';
$n = ebs_nastaveni();
if (!$n['pocitadlo_zapnuto']) { echo json_encode(['vypnuto' => true]); exit; }

$soubor = __DIR__ . '/data/pocitadlo.txt';
if (!is_dir(dirname($soubor))) { @mkdir(dirname($soubor), 0755, true); }

$fp = @fopen($soubor, 'c+');
if (!$fp) { http_response_code(500); echo json_encode(['chyba' => 'Počítadlo nelze otevřít.']); exit; }

flock($fp, LOCK_EX);
$pocet = (int) stream_get_contents($fp);

$jenCist = isset($_GET['jen_cist']);
if (!$jenCist && empty($_COOKIE['ebs_navsteva'])) {
    $pocet++;
    ftruncate($fp, 0);
    rewind($fp);
    fwrite($fp, (string) $pocet);
    fflush($fp);
    setcookie('ebs_navsteva', '1', [
        'expires' => time() + 60 * max(1, (int) $n['pocitadlo_minut']), 'path' => '/', 'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true,
    ]);
}
flock($fp, LOCK_UN);
fclose($fp);

echo json_encode(['pocet' => $pocet]);
