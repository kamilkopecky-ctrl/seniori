<?php
// Poradce E-Bezpečí – chatbot pro seniory.
// Prohlížeč posílá otázky sem, tento skript je předá OpenAI.
// Klíč OpenAI a další nastavení jsou v souboru config.php; na stránku se klíč nikdy nedostane.
// Rozhovory se ukládají jen když je v config.php zapnuté 'chat_ukladat' (anonymizovaně, bez IP adresy).
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function konec($kod, $data) { http_response_code($kod); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }

require __DIR__ . '/nastaveni.php';
$n = ebs_nastaveni();

// Stav pro stránku: má se tlačítko poradce ukázat?
if (isset($_GET['stav'])) konec(200, ['zapnuto' => (bool) $n['chat_zapnuto'], 'ukladani' => (bool) $n['chat_ukladat']]);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') konec(405, ['chyba' => 'metoda']);

// Dotazy jen z vlastního webu
$puvod = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
if ($puvod !== '' && parse_url($puvod, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', $host)) konec(403, ['chyba' => 'puvod']);

if (!$n['chat_zapnuto']) konec(503, ['chyba' => 'vypnuto']);
$klic = (string) $n['openai_klic'];
if (!$klic || strpos($klic, 'sk-') !== 0) konec(503, ['chyba' => 'nenastaveno']);
$model = (string) $n['openai_model'];
$limit = max(1, (int) $n['dotazu_za_hodinu']);
$denniLimit = max(1, (int) $n['dotazu_za_den_celkem']);
$maxOtazka = max(100, (int) $n['max_delka_otazky']);
$pamet = max(2, (int) $n['pamet_zprav']);

// Omezení počtu dotazů: na jednu IP adresu za hodinu a celkem za den (ochrana před zneužitím klíče)
$slozka = __DIR__ . '/data/chat-limity';
if (!is_dir($slozka)) @mkdir($slozka, 0755, true);
$ted = time();
$ipSoubor = $slozka . '/' . hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . 'ebs') . '.txt';
$casy = is_file($ipSoubor) ? array_filter(array_map('intval', explode("\n", (string) @file_get_contents($ipSoubor))), function ($t) use ($ted) { return $t > $ted - 3600; }) : [];
if (count($casy) >= $limit) konec(429, ['chyba' => 'limit']);
$casy[] = $ted;
@file_put_contents($ipSoubor, implode("\n", $casy), LOCK_EX);
$denSoubor = $slozka . '/den-' . date('Y-m-d') . '.txt';
$fp = @fopen($denSoubor, 'c+');
if ($fp) {
    flock($fp, LOCK_EX);
    $dnes = (int) stream_get_contents($fp);
    if ($dnes >= $denniLimit) { flock($fp, LOCK_UN); fclose($fp); konec(429, ['chyba' => 'denni-limit']); }
    ftruncate($fp, 0); rewind($fp); fwrite($fp, (string) ($dnes + 1)); flock($fp, LOCK_UN); fclose($fp);
}
// staré soubory s limity občas uklidit
if (mt_rand(1, 50) === 1) foreach (glob($slozka . '/*.txt') as $f) if (filemtime($f) < $ted - 172800) @unlink($f);

// Zpráva z prohlížeče
$vstup = json_decode((string) file_get_contents('php://input', false, null, 0, 200000), true);
$zpravy = [];
if (is_array($vstup['zpravy'] ?? null)) {
    foreach (array_slice($vstup['zpravy'], -$pamet) as $z) {
        $role = ($z['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
        $text = trim(mb_substr((string) ($z['text'] ?? ''), 0, $maxOtazka));
        if ($text !== '') $zpravy[] = ['role' => $role, 'content' => $text];
    }
}
if (!$zpravy || end($zpravy)['role'] !== 'user') konec(400, ['chyba' => 'prazdne']);

$pokyny = (string) @file_get_contents(__DIR__ . '/' . ltrim((string) $n['pokyny_soubor'], '/'));
array_unshift($zpravy, ['role' => 'system', 'content' => $pokyny]);

// Starší modely (gpt-4…) chtějí max_tokens a temperature, novější (gpt-5 a výš) max_completion_tokens a reasoning_effort
$stary = (bool) preg_match('/^gpt-4|^gpt-3/', $model);
$telo = ['model' => $model, 'messages' => $zpravy];
if ($stary) {
    $telo['max_tokens'] = max(50, (int) $n['max_delka_odpovedi']);
    $telo['temperature'] = (float) $n['teplota'];
} else {
    $telo['max_completion_tokens'] = max(200, (int) $n['max_delka_odpovedi']);
    if (!empty($n['premysleni'])) $telo['reasoning_effort'] = (string) $n['premysleni'];
}
function ebs_openai($klic, $telo) {
    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $klic],
        CURLOPT_POSTFIELDS => json_encode($telo, JSON_UNESCAPED_UNICODE),
    ]);
    $odpoved = curl_exec($ch);
    $stav = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$stav, (string) $odpoved];
}
[$stav, $odpoved] = ebs_openai($klic, $telo);
// Když model některou volbu nepodporuje, zkusí se dotaz jednou znovu bez ní
if ($stav === 400) {
    $zmena = false;
    foreach (['reasoning_effort', 'temperature'] as $volba) {
        if (isset($telo[$volba]) && stripos($odpoved, $volba) !== false) { unset($telo[$volba]); $zmena = true; }
    }
    if (stripos($odpoved, 'max_completion_tokens') !== false && isset($telo['max_completion_tokens'])) { $telo['max_tokens'] = $telo['max_completion_tokens']; unset($telo['max_completion_tokens']); $zmena = true; }
    elseif (stripos($odpoved, 'max_tokens') !== false && isset($telo['max_tokens'])) { $telo['max_completion_tokens'] = $telo['max_tokens']; unset($telo['max_tokens']); $zmena = true; }
    if ($zmena) [$stav, $odpoved] = ebs_openai($klic, $telo);
}
if ($stav !== 200) error_log('Poradce E-Bezpečí: OpenAI vrátilo ' . $stav . ': ' . substr($odpoved, 0, 300));

$d = json_decode((string) $odpoved, true);
$text = $d['choices'][0]['message']['content'] ?? '';
if ($stav !== 200 || $text === '') konec(502, ['chyba' => 'openai']);
if (!empty($n['db_jmeno'])) ebs_stat('chat-dotazy');
// Uložení otázky a odpovědi (jen když je to zapnuté)
if (!empty($n['chat_ukladat']) && ($db = ebs_db())) {
    try {
        $relace = preg_replace('/[^a-f0-9]/', '', strtolower((string) ($vstup['relace'] ?? '')));
        if (strlen($relace) !== 16) $relace = bin2hex(random_bytes(8));
        $t = ebs_tabulka();
        $q = $db->prepare("INSERT INTO `$t` (relace, cas, role, text, model) VALUES (?, NOW(), ?, ?, ?)");
        $posledni = end($zpravy);
        $q->execute([$relace, 'user', ebs_anonymizuj((string) $posledni['content']), $model]);
        $q->execute([$relace, 'assistant', $text, $model]);
        if (mt_rand(1, 50) === 1) $db->exec("DELETE FROM `$t` WHERE cas < NOW() - INTERVAL " . max(1, (int) $n['chat_ukladat_dni']) . " DAY");
    } catch (Throwable $e) { error_log('E-Bezpečí: uložení rozhovoru selhalo: ' . $e->getMessage()); }
}
konec(200, ['odpoved' => $text]);
