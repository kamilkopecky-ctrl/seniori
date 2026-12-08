<?php
// Vzkaz redakci z formuláře na stránce Zdroje. Uloží se do databáze (administrace → Vzkazy)
// a pokud je v config.php vyplněný 'vzkazy_prijemce', přijde i e-mailem.
require __DIR__ . '/posta.php';
$n = ebs_nastaveni();
header('X-Content-Type-Options: nosniff'); header('Cache-Control: no-store');
function vz_konec($kod, $d) { http_response_code($kod); header('Content-Type: application/json; charset=utf-8'); echo json_encode($d, JSON_UNESCAPED_UNICODE); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') vz_konec(405, ['chyba' => 'metoda']);
$puvod = $_SERVER['HTTP_ORIGIN'] ?? ''; $host = $_SERVER['HTTP_HOST'] ?? '';
if ($puvod !== '' && parse_url($puvod, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', $host)) vz_konec(403, ['chyba' => 'puvod']);
if (empty($n['vzkazy_zapnuto'])) vz_konec(503, ['chyba' => 'vypnuto']);
$v = json_decode((string) file_get_contents('php://input', false, null, 0, 12000), true) ?: [];
if (!empty($v['web'])) vz_konec(200, ['ok' => true]);                  // past na roboty
$zprava = trim(mb_substr(str_replace("\r", '', (string) ($v['zprava'] ?? '')), 0, 3000));
$email = mb_strtolower(trim((string) ($v['email'] ?? '')));
$stranka = mb_substr(preg_replace('/[^#a-z0-9_-]/i', '', (string) ($v['stranka'] ?? '')), 0, 80);
if (mb_strlen($zprava) < 5) vz_konec(400, ['chyba' => 'kratky']);
if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190)) vz_konec(400, ['chyba' => 'email']);
// čísla karet a rodná čísla se neuloží (roky, částky a odkazy ve zprávě zůstanou)
$zprava = preg_replace('/\b(?:\d[ -]?){13,19}\b/u', '[číslo karty]', $zprava);
$zprava = preg_replace('/\b\d{6}\s*\/\s*\d{3,4}\b/u', '[rodné číslo]', $zprava);

// max 5 vzkazů za hodinu z jedné IP
$sl = __DIR__ . '/data/chat-limity'; if (!is_dir($sl)) @mkdir($sl, 0755, true);
$f = $sl . '/vzkaz-' . hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . 'ebs') . '.txt'; $ted = time();
$casy = is_file($f) ? array_filter(array_map('intval', explode("\n", (string) @file_get_contents($f))), function ($t) use ($ted) { return $t > $ted - 3600; }) : [];
if (count($casy) >= 5) vz_konec(429, ['chyba' => 'limit']);
$casy[] = $ted; @file_put_contents($f, implode("\n", $casy), LOCK_EX);

$ulozeno = false;
if ($db = ebs_db()) {
    try { $q = $db->prepare('INSERT INTO `' . ebs_tabulka('vzkazy') . '` (cas, zprava, email, stranka) VALUES (NOW(), ?, ?, ?)'); $q->execute([$zprava, $email, $stranka]); $ulozeno = true; ebs_stat('vzkaz'); }
    catch (Throwable $e) { error_log('E-Bezpečí pro seniory: vzkaz se neuložil: ' . $e->getMessage()); }
}
$odeslano = false;
if ($n['vzkazy_prijemce'] !== '') {
    $text = "Nový vzkaz z webu E-Bezpečí pro seniory (" . date('j. n. Y H:i') . ")\n\n" . $zprava . "\n\n"
          . 'E-mail pisatele: ' . ($email !== '' ? $email : '(nevyplnil)') . "\nStránka: " . ($stranka ?: '-') . "\n";
    $chyba = ebs_posli_mail($n['vzkazy_prijemce'], 'Vzkaz z webu E-Bezpečí pro seniory', $text, $email);
    if ($chyba) error_log('E-Bezpečí pro seniory: vzkaz e-mailem neodešel: ' . $chyba); else $odeslano = true;
}
if (!$ulozeno && !$odeslano) vz_konec(503, ['chyba' => 'neulozeno']);
vz_konec(200, ['ok' => true]);
