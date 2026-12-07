<?php
// Statistiky pro administraci (vkládá se z admin/index.php; $db, $n, $h jsou připravené).
if (!isset($db)) { http_response_code(404); exit; }
$st = ebs_tabulka('stat');
$obdobi = ['dnes' => 'Dnes', '7' => '7 dní', '30' => '30 dní', 'rok' => '12 měsíců', 'vse' => 'Celkem'];
$per = $_GET['p'] ?? '30'; if (!isset($obdobi[$per])) $per = '30';
$dnes = date('Y-m-d');
$od = ['dnes' => $dnes, '7' => date('Y-m-d', strtotime('-6 days')), '30' => date('Y-m-d', strtotime('-29 days')), 'rok' => date('Y-m-01', strtotime('-11 months')), 'vse' => '2000-01-01'][$per];
$fmt = function ($x) { return number_format((int) $x, 0, ',', ' '); };

$soucet = function ($klic) use ($db, $st, $od) { $q = $db->prepare("SELECT COALESCE(SUM(pocet),0) FROM `$st` WHERE klic=? AND den>=?"); $q->execute([$klic, $od]); return (int) $q->fetchColumn(); };
$celkemNavstev = (int) @file_get_contents(dirname(__DIR__) . '/data/pocitadlo.txt');

echo '<div class="per">'; foreach ($obdobi as $k => $v) echo '<a href="?p=' . $k . '"' . ($k === $per ? ' class="on"' : '') . '>' . $v . '</a>'; echo '</div>';

$nav = $soucet('navstevy'); $zobr = $soucet('zobrazeni'); $chat = $soucet('chat-dotazy');
$esh = $soucet('eshop-dotazy'); $eshN = $soucet('eshop-nalezeno'); $odb = $soucet('odber-prihlaseni');
echo '<div class="cards">'
   . '<div class="card"><span>Návštěvy</span><b>' . $fmt($nav) . '</b><small>od spuštění celkem ' . $fmt($celkemNavstev) . '</small></div>'
   . '<div class="card"><span>Zobrazení stránky</span><b>' . $fmt($zobr) . '</b></div>'
   . '<div class="card"><span>Dotazy dědovi Láďovi (AI)</span><b>' . $fmt($chat) . '</b></div>'
   . '<div class="card"><span>Prověřené e-shopy</span><b>' . $fmt($esh) . '</b><small>' . $fmt($eshN) . '× rizikový</small></div>'
   . '<div class="card"><span>Nové odběry novinek</span><b>' . $fmt($odb) . '</b></div>'
   . '</div>';

// Sloupcový graf (SVG)
$graf = function ($popisky, $hodnoty, $tooltip, $trida = 'b', $W = 960) {
    $H = $W < 900 ? 260 : 230; $pl = 36; $pb = 26; $pt = 10; $n = max(1, count($hodnoty)); $max = max(1, max($hodnoty ?: [0]));
    $krok = $max <= 5 ? 1 : pow(10, floor(log10($max))) * (($max / pow(10, floor(log10($max)))) > 5 ? 2 : 1); $top = ceil($max / $krok) * $krok;
    $bw = ($W - $pl) / $n; $o = '<svg class="graf" viewBox="0 0 ' . $W . ' ' . $H . '" role="img">';
    for ($y = 0; $y <= $top; $y += $krok) { $yy = $H - $pb - ($H - $pb - $pt) * $y / $top; $o .= '<line x1="' . $pl . '" x2="' . $W . '" y1="' . $yy . '" y2="' . $yy . '" stroke="#eef2f7"/><text x="' . ($pl - 6) . '" y="' . ($yy + 4) . '" text-anchor="end">' . $y . '</text>'; }
    $kazdy = max(1, (int) ceil($n / ($W < 900 ? 8 : 16)));
    foreach (array_values($hodnoty) as $i => $v) {
        $hh = ($H - $pb - $pt) * $v / $top; $x = $pl + $i * $bw + $bw * 0.15;
        $o .= '<rect class="' . $trida . '" x="' . round($x, 1) . '" y="' . round($H - $pb - $hh, 1) . '" width="' . round($bw * 0.7, 1) . '" height="' . round(max($hh, $v ? 1 : 0), 1) . '" rx="3"><title>' . htmlspecialchars($tooltip[$i] . ': ' . $v) . '</title></rect>';
        if ($i % $kazdy === 0) $o .= '<text x="' . round($pl + $i * $bw + $bw / 2, 1) . '" y="' . ($H - 8) . '" text-anchor="middle">' . htmlspecialchars($popisky[$i]) . '</text>';
    }
    return $o . '</svg>';
};

// Návštěvy v čase
$mesice = ['led','úno','bře','dub','kvě','čer','čvc','srp','zář','říj','lis','pro'];
if ($per === 'dnes') {
    $q = $db->prepare("SELECT hodina, SUM(pocet) FROM `$st` WHERE klic='navstevy' AND den=? GROUP BY hodina"); $q->execute([$dnes]); $r = $q->fetchAll(PDO::FETCH_KEY_PAIR);
    $p = []; $v = []; $t = []; for ($i = 0; $i < 24; $i++) { $p[] = $i; $v[] = (int) ($r[$i] ?? 0); $t[] = $i . ':00–' . $i . ':59'; }
    $nadpis = 'Návštěvy dnes po hodinách';
} elseif ($per === 'rok' || $per === 'vse') {
    $q = $db->prepare("SELECT DATE_FORMAT(den,'%Y-%m') m, SUM(pocet) FROM `$st` WHERE klic='navstevy' AND den>=? GROUP BY m"); $q->execute([$per === 'rok' ? $od : date('Y-m-01', strtotime('-11 months'))]); $r = $q->fetchAll(PDO::FETCH_KEY_PAIR);
    $p = []; $v = []; $t = []; for ($i = 11; $i >= 0; $i--) { $m = date('Y-m', strtotime("first day of -$i months")); $p[] = $mesice[(int) substr($m, 5) - 1]; $v[] = (int) ($r[$m] ?? 0); $t[] = $m; }
    $nadpis = 'Návštěvy po měsících';
} else {
    $dni = $per === '7' ? 7 : 30;
    $q = $db->prepare("SELECT den, SUM(pocet) FROM `$st` WHERE klic='navstevy' AND den>=? GROUP BY den"); $q->execute([$od]); $r = $q->fetchAll(PDO::FETCH_KEY_PAIR);
    $p = []; $v = []; $t = []; $dny = ['ne','po','út','st','čt','pá','so'];
    for ($i = $dni - 1; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i days")); $p[] = $dni === 7 ? $dny[(int) date('w', strtotime($d))] . ' ' . date('j.', strtotime($d)) : date('j.n.', strtotime($d)); $v[] = (int) ($r[$d] ?? 0); $t[] = date('j. n. Y', strtotime($d)); }
    $nadpis = 'Návštěvy po dnech';
}
echo '<div class="box"><h2>' . $nadpis . '</h2>' . $graf($p, $v, $t) . '</div>';

// Hodinový profil za období + zařízení
$q = $db->prepare("SELECT hodina, SUM(pocet) FROM `$st` WHERE klic='navstevy' AND den>=? GROUP BY hodina"); $q->execute([$od]); $r = $q->fetchAll(PDO::FETCH_KEY_PAIR);
$hp = []; $hv = []; $ht = []; for ($i = 0; $i < 24; $i++) { $hp[] = $i; $hv[] = (int) ($r[$i] ?? 0); $ht[] = $i . ':00–' . $i . ':59'; }
echo '<div class="two"><div class="box"><h2>V kolik hodin lidé chodí (' . $obdobi[$per] . ')</h2>' . $graf($hp, $hv, $ht, 'b2', 480) . '</div>';
$q = $db->prepare("SELECT klic, SUM(pocet) FROM `$st` WHERE klic LIKE 'zarizeni-%' AND den>=? GROUP BY klic"); $q->execute([$od]); $z = $q->fetchAll(PDO::FETCH_KEY_PAIR);
$zs = max(1, array_sum($z)); $jm = ['zarizeni-mobil' => 'Mobil', 'zarizeni-pocitac' => 'Počítač', 'zarizeni-tablet' => 'Tablet'];
echo '<div class="box"><h2>Zařízení</h2>'; foreach ($jm as $k => $v2) { $c = (int) ($z[$k] ?? 0); echo '<div class="bar"><span>' . $v2 . '</span><i style="width:' . round(100 * $c / $zs) . '%"></i><em>' . round(100 * $c / $zs) . ' %</em></div>'; } echo '</div></div>';

// Kapitoly a funkce
$nazvy = ['uvod' => 'Úvod', 'podvody' => 'Druhy podvodů', 'ukazky' => 'Ukázky zpráv', 'telefon' => 'Telefonát', 'ai' => 'Umělá inteligence', 'pripady' => 'Případy', 'dezinformace' => 'Dezinformace', 'kviz' => 'Kvíz', 'novinky' => 'Novinky', 'slovnicek' => 'Slovníček', 'pomoc' => 'Potřebuji pomoc',
          'kviz-hotovo' => 'Dokončený kvíz', 'telefonat-prehran' => 'Přehraný telefonát', 'hlas-pusten' => 'Pustili hlas dědy', 'napoveda' => 'Zapnutá nápověda u ukázky', 'lupa' => 'Použili lupu', 'chat-otevren' => 'Otevřeli chat', 'hledani' => 'Hledali na webu'];
$q = $db->prepare("SELECT klic, SUM(pocet) s FROM `$st` WHERE klic LIKE 'k-%' AND den>=? GROUP BY klic ORDER BY s DESC"); $q->execute([$od]); $k = $q->fetchAll(PDO::FETCH_KEY_PAIR);
$kap = []; $fun = []; foreach ($k as $kl => $c) { $id = substr($kl, 2); if (!isset($nazvy[$id])) continue; if (in_array($id, ['kviz-hotovo','telefonat-prehran','hlas-pusten','napoveda','lupa','chat-otevren','hledani'], true)) $fun[$id] = $c; else $kap[$id] = $c; }
$vypis = function ($pole, $nadpis) use ($nazvy, $fmt) { $m = max(1, max($pole ?: [0])); $o = '<div class="box"><h2>' . $nadpis . '</h2>'; if (!$pole) $o .= '<p class="meta">Zatím žádná data.</p>'; foreach ($pole as $id => $c) $o .= '<div class="bar"><span>' . $nazvy[$id] . '</span><i style="width:' . round(100 * $c / $m) . '%"></i><em>' . $fmt($c) . '</em></div>'; return $o . '</div>'; };
echo '<div class="two">' . $vypis($kap, 'Nejnavštěvovanější kapitoly') . $vypis($fun, 'Co lidé na webu dělali') . '</div>';
echo '<p class="meta">Statistiky se počítají bez cookies třetích stran a bez osobních údajů – jen počty po hodinách. Návštěva = jeden prohlížeč během ' . (int) $n['pocitadlo_minut'] . ' minut. Data se sbírají od nahrání verze 1.33.</p>';
