<?php
// Poradce E-Bezpečí – chatbot pro seniory.
// Prohlížeč posílá otázky sem, tento skript je předá OpenAI.
// Klíč OpenAI je jen na serveru v souboru data/chat-nastaveni.php a na stránku se nikdy nedostane.
// Konverzace se nikam neukládají.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

function konec($kod, $data) { http_response_code($kod); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') konec(405, ['chyba' => 'metoda']);

// Dotazy jen z vlastního webu
$puvod = $_SERVER['HTTP_ORIGIN'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
if ($puvod !== '' && parse_url($puvod, PHP_URL_HOST) !== preg_replace('/:\d+$/', '', $host)) konec(403, ['chyba' => 'puvod']);

$nastaveniSoubor = __DIR__ . '/data/chat-nastaveni.php';
if (!is_file($nastaveniSoubor)) konec(503, ['chyba' => 'nenastaveno']);
$n = require $nastaveniSoubor;
$klic = getenv('OPENAI_API_KEY') ?: ($n['klic'] ?? '');
if (!$klic || strpos($klic, 'sk-') !== 0) konec(503, ['chyba' => 'nenastaveno']);
$model = $n['model'] ?? 'gpt-4o-mini';
$limit = (int) ($n['dotazu_za_hodinu'] ?? 30);
$denniLimit = (int) ($n['dotazu_za_den_celkem'] ?? 2000);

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
$vstup = json_decode((string) file_get_contents('php://input', false, null, 0, 40000), true);
$zpravy = [];
if (is_array($vstup['zpravy'] ?? null)) {
    foreach (array_slice($vstup['zpravy'], -12) as $z) {
        $role = ($z['role'] ?? '') === 'assistant' ? 'assistant' : 'user';
        $text = trim(mb_substr((string) ($z['text'] ?? ''), 0, 1500));
        if ($text !== '') $zpravy[] = ['role' => $role, 'content' => $text];
    }
}
if (!$zpravy || end($zpravy)['role'] !== 'user') konec(400, ['chyba' => 'prazdne']);

$pokyny = (string) @file_get_contents(__DIR__ . '/data/chat-pokyny.txt');
array_unshift($zpravy, ['role' => 'system', 'content' => $pokyny]);

$ch = curl_init('https://api.openai.com/v1/chat/completions');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 45,
    CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $klic],
    CURLOPT_POSTFIELDS => json_encode([
        'model' => $model,
        'messages' => $zpravy,
        'temperature' => 0.3,
        'max_tokens' => 600,
    ], JSON_UNESCAPED_UNICODE),
]);
$odpoved = curl_exec($ch);
$stav = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$d = json_decode((string) $odpoved, true);
$text = $d['choices'][0]['message']['content'] ?? '';
if ($stav !== 200 || $text === '') konec(502, ['chyba' => 'openai']);
konec(200, ['odpoved' => $text]);
