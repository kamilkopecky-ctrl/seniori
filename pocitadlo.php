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
    $novaNavsteva = true;
}
flock($fp, LOCK_UN);
fclose($fp);

// denní statistika do databáze (když je nastavená)
if (!$jenCist && !empty($n['db_jmeno'])) {
    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (!preg_match('/bot|crawl|spider|slurp|preview|monitor/', $ua)) {
        ebs_stat('zobrazeni');
        if (!empty($novaNavsteva)) {
            ebs_stat('navstevy');
            ebs_stat(preg_match('/ipad|tablet/', $ua) ? 'zarizeni-tablet' : (preg_match('/mobi|android|iphone/', $ua) ? 'zarizeni-mobil' : 'zarizeni-pocitac'));
        }
    }
}
echo json_encode(['pocet' => $pocet]);
