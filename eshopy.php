<?php
// Prověření e-shopu v seznamu rizikových e-shopů České obchodní inspekce (otevřená data ČOI).
// Seznam se stahuje přímo z ČOI nejvýš jednou denně a ukládá do data/rizikove-eshopy.json.
// Když stažení nevyjde, použije se poslední uložená verze, případně záloha data/rizikove-eshopy-zaloha.txt.
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
function konec($kod, $data) { http_response_code($kod); echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }

$cache = __DIR__ . '/data/rizikove-eshopy.json';
$zaloha = __DIR__ . '/data/rizikove-eshopy-zaloha.txt';
$zdroje = [
    'https://coi.gov.cz/userdata/files/dokumenty-ke-stazeni/open-data/rizikove.csv',
    'https://www.coi.cz/userdata/files/dokumenty-ke-stazeni/open-data/rizikove.csv',
];

function ebs_domena($s) {
    $s = mb_strtolower(trim((string) $s));
    $s = preg_replace('#^[a-z]+://#', '', $s);
    $s = preg_replace('#^www\.#', '', $s);
    $s = rtrim($s, "/ \t");
    return $s;
}
function ebs_host($s) { $s = ebs_domena($s); $p = strpos($s, '/'); return $p === false ? $s : substr($s, 0, $p); }

function ebs_stahni($url) {
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 20, CURLOPT_USERAGENT => 'E-Bezpeci pro seniory (e-bezpeci.cz/seniori)']);
        $t = curl_exec($ch); $kod = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
        return ($kod === 200 && $t) ? $t : null;
    }
    $t = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 20]]));
    return $t ?: null;
}

// Rozebere CSV ČOI: u každého řádku najde adresu webu, datum a důvod (nezávisle na pořadí sloupců)
function ebs_rozeber($csv) {
    if (!mb_check_encoding($csv, 'UTF-8')) $csv = @iconv('WINDOWS-1250', 'UTF-8//IGNORE', $csv);
    $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv);
    $radky = preg_split('/\r\n|\n|\r/', $csv);
    $prvni = $radky[0] ?? '';
    $odd = substr_count($prvni, ';') >= substr_count($prvni, ',') ? ';' : ',';
    $out = [];
    foreach ($radky as $r) {
        if (trim($r) === '') continue;
        $pole = str_getcsv($r, $odd);
        $web = ''; $datum = ''; $duvod = '';
        foreach ($pole as $p) {
            $p = trim($p);
            if ($web === '' && preg_match('#^(https?://)?(www\.)?[a-z0-9-]+(\.[a-z0-9-]+)+(/\S*)?$#i', $p)) { $web = ebs_domena($p); continue; }
            if ($datum === '' && preg_match('#^\d{1,2}\.\s?\d{1,2}\.\s?\d{4}|^\d{4}-\d{2}-\d{2}#', $p)) { $datum = $p; continue; }
            if (mb_strlen($p) > mb_strlen($duvod) && mb_strlen($p) > 25) $duvod = $p;
        }
        if ($web !== '') $out[$web] = ['web' => $web, 'datum' => $datum, 'duvod' => $duvod];
    }
    return array_values($out);
}

function ebs_seznam($cache, $zaloha, $zdroje, $vynutit = false) {
    $data = is_file($cache) ? json_decode((string) @file_get_contents($cache), true) : null;
    $stary = !$data || (time() - (int) ($data['cas'] ?? 0)) > 86400;
    if ($stary || $vynutit) {
        $lock = @fopen($cache . '.lock', 'c');
        if ($lock && flock($lock, LOCK_EX | LOCK_NB)) {
            foreach ($zdroje as $u) {
                $t = ebs_stahni($u); if (!$t) continue;
                $polozky = ebs_rozeber($t);
                if (count($polozky) > 100) { $data = ['cas' => time(), 'zdroj' => $u, 'polozky' => $polozky]; @file_put_contents($cache, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX); break; }
            }
            if ($data && $stary && (time() - (int) ($data['cas'] ?? 0)) > 86400) { $data['cas'] = time() - 86400 + 3600; @file_put_contents($cache, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX); } // zkusit znovu za hodinu
            flock($lock, LOCK_UN);
        }
        if ($lock) fclose($lock);
    }
    if (!$data && is_file($zaloha)) {
        $pol = [];
        foreach (file($zaloha, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $r) { $d = ebs_domena($r); if ($d) $pol[] = ['web' => $d, 'datum' => '', 'duvod' => '']; }
        $data = ['cas' => filemtime($zaloha), 'zdroj' => 'zaloha', 'polozky' => $pol];
    }
    return $data ?: ['cas' => 0, 'zdroj' => '', 'polozky' => []];
}

require __DIR__ . '/nastaveni.php';
$data = ebs_seznam($cache, $zaloha, $zdroje);
$info = ['pocet' => count($data['polozky']), 'aktualizace' => $data['cas'] ? date('j. n. Y', (int) $data['cas']) : ''];
if (isset($_GET['stav'])) konec(200, $info);

$q = ebs_domena(mb_substr((string) ($_GET['q'] ?? ''), 0, 300));
$q = preg_replace('#[?\#].*$#', '', $q);
if ($q === '' || !preg_match('#[a-z0-9-]+\.[a-z0-9.-]+#', $q)) konec(400, ['chyba' => 'adresa'] + $info);
$qHost = ebs_host($q);

$presne = null; $podobne = [];
foreach ($data['polozky'] as $p) {
    $w = $p['web']; $wHost = ebs_host($w);
    if ($w === $q || $wHost === $q || $w === $qHost) { $presne = $p; break; }
    if ($wHost === $qHost) $podobne[] = $p;                                   // stejný web, jiná podstránka
    elseif (substr($wHost, -strlen('.' . $qHost)) === '.' . $qHost || substr($qHost, -strlen('.' . $wHost)) === '.' . $wHost) $podobne[] = $p; // subdoména
}
if (!$presne && count($podobne) && ebs_host($podobne[0]['web']) === $qHost) $presne = $podobne[0];
if (!empty(ebs_nastaveni()['db_jmeno'])) { ebs_stat('eshop-dotazy'); if ($presne) ebs_stat('eshop-nalezeno'); }
konec(200, ['dotaz' => $qHost, 'nalezeno' => (bool) $presne, 'zaznam' => $presne, 'podobne' => $presne ? [] : array_slice($podobne, 0, 3)] + $info);
