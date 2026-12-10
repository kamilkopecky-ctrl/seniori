<?php
// Administrace: databáze kontaktů (seniorské organizace a skupiny na sociálních sítích) a hromadné e-maily.
// Vkládá se z admin/index.php. Funkce kontakty_pred_html() obsluhuje export a dávkové odesílání ještě před výpisem stránky.

function ko_csrf() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function ko_csrf_ok() { return isset($_POST['csrf']) && hash_equals(ko_csrf(), (string) $_POST['csrf']); }
function ko_kraje() { return ['Celostátní', 'Praha', 'Středočeský', 'Jihočeský', 'Plzeňský', 'Karlovarský', 'Ústecký', 'Liberecký', 'Královéhradecký', 'Pardubický', 'Vysočina', 'Jihomoravský', 'Olomoucký', 'Zlínský', 'Moravskoslezský']; }
function ko_presmeruj($url) {
    if (!headers_sent()) { header('Location: ' . $url); exit; }
    $u = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
    exit('<meta http-equiv="refresh" content="0;url=' . $u . '"><script>location.replace(' . json_encode($url) . ')</script><p><a href="' . $u . '">Pokračovat</a></p></main></body></html>');
}
function ko_token() { return bin2hex(random_bytes(16)); }

// Patička každého hromadného e-mailu (s odkazem na odhlášení).
function ko_paticka($n, $token) {
    $web = rtrim((string) $n['web_adresa'], '/') . '/';
    return "\n\n—\nE-Bezpečí pro seniory · " . $web . "\n"
        . "Tento e-mail jsme poslali na veřejně uvedenou adresu vaší organizace. Pokud od nás další zprávy nechcete, odhlaste se zde: " . $web . 'kontakty.php?odhlasit=' . $token;
}
function ko_text($tpl, $k) { return strtr($tpl, ['{nazev}' => $k['nazev'], '{kraj}' => $k['kraj']]); }

// Výchozí kontakty ze souboru data/kontakty-vychozi.json (přidá jen ty, které v databázi ještě nejsou).
function ko_nacti_vychozi($db, $jenDavka = 0) {
    $k = ebs_tabulka('kontakty'); $f = __DIR__ . '/../data/kontakty-vychozi.json';
    $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null; if (!$d) return 0;
    $n = 0; $ex = $db->prepare("SELECT COUNT(*) FROM `$k` WHERE (email<>'' AND email=?) OR (odkaz<>'' AND odkaz=? AND email='')");
    $in = $db->prepare("INSERT INTO `$k` (typ,nazev,email,kraj,odkaz,sit,clenu,poznamka,zdroj,token,vytvoreno) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())");
    foreach ($d['kontakty'] as $r) {
        if ($jenDavka && (int) ($r['davka'] ?? 1) !== $jenDavka) continue;
        $ex->execute([$r['email'] ?? '', $r['odkaz'] ?? '']); if ($ex->fetchColumn()) continue;
        $in->execute([$r['typ'], $r['nazev'], $r['email'] ?? '', $r['kraj'] ?? '', $r['odkaz'] ?? '', $r['sit'] ?? '', $r['clenu'] ?? '', $r['poznamka'] ?? '', $r['zdroj'] ?? '', ko_token()]); $n++;
    }
    return $n;
}

// Export CSV a dávkové odesílání – před jakýmkoli HTML.
function kontakty_pred_html($n) {
    if (empty($_SESSION['ok'])) return;
    $co = $_GET['co'] ?? '';
    if ($co === 'kontakty' && isset($_GET['export'])) {
        $db = ebs_db(); if (!$db) return; $k = ebs_tabulka('kontakty');
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="kontakty-' . date('Y-m-d') . '.csv"');
        $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
        fputcsv($o, ['typ', 'nazev', 'email', 'kraj', 'odkaz', 'sit', 'clenu', 'poznamka', 'stav', 'naposledy'], ';');
        foreach ($db->query("SELECT typ,nazev,email,kraj,odkaz,sit,clenu,poznamka,stav,naposledy FROM `$k` ORDER BY typ, kraj, nazev") as $r) fputcsv($o, array_values($r), ';');
        exit;
    }
    if ($co === 'rozesilka' && ($_GET['akce'] ?? '') === 'ai') { rs_ai($n); }
    if ($co === 'rozesilka' && ($_GET['akce'] ?? '') === 'davka') {
        header('Content-Type: application/json; charset=utf-8');
        if (!ko_csrf_ok()) { http_response_code(403); exit('{"chyba":"Platnost formuláře vypršela, obnovte stránku."}'); }
        $db = ebs_db(); if (!$db) exit('{"chyba":"Databáze není dostupná."}');
        require_once __DIR__ . '/../posta.php';
        $k = ebs_tabulka('kontakty'); $ro = ebs_tabulka('rozesilky'); $rl = ebs_tabulka('rozesilky_log');
        $id = (int) ($_POST['id'] ?? 0);
        $q = $db->prepare("SELECT * FROM `$ro` WHERE id=?"); $q->execute([$id]); $r = $q->fetch(); if (!$r) exit('{"chyba":"Rozesílka neexistuje."}');
        $davka = max(1, min(30, (int) $n['rozesilka_davka'])); if (isset($_POST['po'])) $davka = max(1, min($davka, (int) $_POST['po']));
        @set_time_limit(120);
        $q = $db->prepare("SELECT l.id lid, l.email, c.* FROM `$rl` l JOIN `$k` c ON c.id=l.kontakt WHERE l.rozesilka=? AND l.stav='ceka' ORDER BY l.id LIMIT $davka");
        $q->execute([$id]);
        $up = $db->prepare("UPDATE `$rl` SET stav=?, cas=NOW(), chyba=? WHERE id=?");
        $kup = $db->prepare("UPDATE `$k` SET naposledy=NOW() WHERE id=?");
        $hotove = [];
        foreach ($q->fetchAll() as $c) {
            if ($c['stav'] !== 'aktivni') { $up->execute(['chyba', 'kontakt je odhlášený', $c['lid']]); $hotove[] = ['lid' => (int) $c['lid'], 'ok' => false, 'chyba' => 'kontakt je odhlášený']; continue; }
            $text = ko_text($r['text'], $c) . ko_paticka($n, $c['token']);
            $err = ebs_posli_mail($c['email'], ko_text($r['predmet'], $c), $text, $r['odpovedet'], ['prosty' => true]);
            $up->execute([$err ? 'chyba' : 'odeslano', $err ? mb_substr($err, 0, 250) : '', $c['lid']]);
            if (!$err) $kup->execute([$c['id']]);
            $hotove[] = ['lid' => (int) $c['lid'], 'ok' => !$err, 'chyba' => $err ? mb_substr($err, 0, 120) : ''];
            usleep(300000);
        }
        $s = $db->prepare("SELECT stav, COUNT(*) c FROM `$rl` WHERE rozesilka=? GROUP BY stav"); $s->execute([$id]);
        $st = ['ceka' => 0, 'odeslano' => 0, 'chyba' => 0]; foreach ($s as $x) $st[$x['stav']] = (int) $x['c'];
        $st['hotove'] = $hotove; echo json_encode($st, JSON_UNESCAPED_UNICODE); exit;
    }
}

// Při prvním otevření (prázdná tabulka) se výchozí kontakty načtou samy. Značka v data/ zabrání opětovnému načtení, když je později smažete.
// Další várky (pole „davka“ v JSON) se doplní jednou, každá má vlastní značku.
function ko_auto($db) {
    $znacka = __DIR__ . '/../data/kontakty-vychozi.nacteno';
    $k = ebs_tabulka('kontakty'); $pocet = 0;
    if (!is_file($znacka)) {
        try { $je = (int) $db->query("SELECT COUNT(*) FROM `$k`")->fetchColumn() > 0; } catch (Throwable $e) { return 0; }
        if ($je) @file_put_contents($znacka, date('c'));
        else { $pocet = ko_nacti_vychozi($db, 1); if ($pocet > 0) @file_put_contents($znacka, date('c')); }
    }
    for ($v = 2; $v <= 9; $v++) {
        $zn = __DIR__ . '/../data/kontakty-vychozi-' . $v . '.nacteno';
        if (is_file($zn) || !is_file($znacka)) continue;
        $f = __DIR__ . '/../data/kontakty-vychozi.json'; $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        if (!$d || !array_filter($d['kontakty'], function ($r) use ($v) { return (int) ($r['davka'] ?? 1) === $v; })) continue;
        $pocet += ko_nacti_vychozi($db, $v);
        ko_seznamy_davky($db, $d, $v);
        @file_put_contents($zn, date('c'));
    }
    return $pocet;
}
// Seznamy příjemců z várky (seznamy_davkaN v JSON; kontakty s polem „seznam“)
function ko_seznamy_davky($db, $d, $v) {
    $def = $d['seznamy_davka' . $v] ?? []; if (!$def) return;
    $se = ebs_tabulka('seznamy'); $sc = ebs_tabulka('seznamy_clenove'); $k = ebs_tabulka('kontakty');
    $najdi = $db->prepare("SELECT id FROM `$se` WHERE nazev=?"); $nov = $db->prepare("INSERT INTO `$se` (nazev, popis, vytvoreno) VALUES (?, ?, NOW())");
    $kid = $db->prepare("SELECT id FROM `$k` WHERE email=? LIMIT 1"); $add = $db->prepare("INSERT IGNORE INTO `$sc` (seznam, kontakt, pridano) VALUES (?, ?, NOW())");
    $ids = [];
    foreach ($def as $klic => [$nazev, $popis]) { $najdi->execute([$nazev]); $id = $najdi->fetchColumn(); if (!$id) { $nov->execute([$nazev, $popis]); $id = $db->lastInsertId(); } $ids[$klic] = (int) $id; }
    foreach ($d['kontakty'] as $r) if (!empty($r['seznam']) && isset($ids[$r['seznam']]) && ($r['email'] ?? '') !== '') { $kid->execute([$r['email']]); if ($x = $kid->fetchColumn()) $add->execute([$ids[$r['seznam']], $x]); }
}

// Záložka Kontakty
function kontakty_stranka($db, $n, $h, $rezim = 'organizace') {
    $rezim = $rezim === 'skupina' ? 'skupina' : 'organizace'; $base = $rezim === 'skupina' ? '?co=skupiny' : '?co=kontakty'; $ba = str_replace('&', '&amp;', $base);
    $k = ebs_tabulka('kontakty'); $zprava = '';
    if ($auto = ko_auto($db)) $zprava = 'Doplnil jsem nové kontakty z připravené databáze: ' . $auto . '.';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!ko_csrf_ok()) $zprava = 'Platnost formuláře vypršela, zkuste to znovu.';
        elseif (isset($_POST['vychozi'])) $zprava = 'Přidáno výchozích kontaktů: ' . ko_nacti_vychozi($db) . '.';
        elseif (isset($_POST['smazat'])) { $db->prepare("DELETE FROM `$k` WHERE id=?")->execute([(int) $_POST['smazat']]); $zprava = 'Kontakt smazán.'; }
        elseif (isset($_POST['uloz'])) {
            $v = []; foreach (['typ', 'nazev', 'email', 'kraj', 'odkaz', 'sit', 'clenu', 'poznamka', 'stav'] as $f) $v[$f] = trim((string) ($_POST[$f] ?? ''));
            $v['typ'] = $rezim;
            $v['stav'] = in_array($v['stav'], ['aktivni', 'odhlaseno', 'neplatny'], true) ? $v['stav'] : 'aktivni';
            $v['email'] = mb_strtolower($v['email']);
            if ($v['nazev'] === '') $zprava = 'Vyplňte název.';
            elseif ($v['email'] !== '' && !filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $zprava = 'E-mail nemá správný tvar.';
            elseif (!empty($_POST['id'])) {
                $db->prepare("UPDATE `$k` SET typ=?,nazev=?,email=?,kraj=?,odkaz=?,sit=?,clenu=?,poznamka=?,stav=? WHERE id=?")->execute(array_merge(array_values($v), [(int) $_POST['id']]));
                $zprava = 'Kontakt uložen.';
            } else {
                $db->prepare("INSERT INTO `$k` (typ,nazev,email,kraj,odkaz,sit,clenu,poznamka,stav,token,vytvoreno) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())")->execute(array_merge(array_values($v), [ko_token()]));
                $zprava = 'Kontakt přidán.';
            }
        } elseif (isset($_FILES['csv']) && is_uploaded_file($_FILES['csv']['tmp_name'])) {
            $f = fopen($_FILES['csv']['tmp_name'], 'r'); $hl = null; $pocet = 0;
            $in = $db->prepare("INSERT INTO `$k` (typ,nazev,email,kraj,odkaz,sit,clenu,poznamka,token,vytvoreno) VALUES (?,?,?,?,?,?,?,?,?,NOW())");
            $ex = $db->prepare("SELECT COUNT(*) FROM `$k` WHERE email<>'' AND email=?");
            while (($r = fgetcsv($f, 0, ';')) !== false) {
                if ($hl === null) { $r[0] = preg_replace('/^\xEF\xBB\xBF/', '', $r[0]); $hl = array_map('trim', $r); continue; }
                $d = []; foreach ($hl as $i => $c) $d[$c] = trim((string) ($r[$i] ?? ''));
                if (($d['nazev'] ?? '') === '') continue;
                $em = mb_strtolower($d['email'] ?? ''); if ($em !== '' && !filter_var($em, FILTER_VALIDATE_EMAIL)) continue;
                if ($em !== '') { $ex->execute([$em]); if ($ex->fetchColumn()) continue; }
                $in->execute([$rezim, $d['nazev'], $em, $d['kraj'] ?? '', $d['odkaz'] ?? '', $d['sit'] ?? '', $d['clenu'] ?? '', $d['poznamka'] ?? '', ko_token()]); $pocet++;
            }
            $zprava = 'Z CSV přidáno kontaktů: ' . $pocet . '.';
        }
    }
    $typ = $rezim;
    $kraj = in_array($_GET['kraj'] ?? '', ko_kraje(), true) ? $_GET['kraj'] : '';
    $hledat = trim((string) ($_GET['q'] ?? ''));
    $w = []; $p = [];
    if ($typ) { $w[] = 'typ=?'; $p[] = $typ; }
    if ($kraj) { $w[] = 'kraj=?'; $p[] = $kraj; }
    if ($hledat !== '') { $w[] = '(nazev LIKE ? OR email LIKE ? OR poznamka LIKE ?)'; array_push($p, "%$hledat%", "%$hledat%", "%$hledat%"); }
    $q = $db->prepare("SELECT * FROM `$k`" . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . " ORDER BY typ, FIELD(kraj,'Celostátní') DESC, kraj, nazev"); $q->execute($p); $rows = $q->fetchAll();
    $poc = []; foreach ($db->query("SELECT typ, COUNT(*) c, SUM(email<>'' AND stav='aktivni') e FROM `$k` GROUP BY typ") as $r) $poc[$r['typ']] = $r;
    $edit = null; if (isset($_GET['upravit'])) { $e = $db->prepare("SELECT * FROM `$k` WHERE id=?"); $e->execute([(int) $_GET['upravit']]); $edit = $e->fetch() ?: null; }
    $cs = '<input type="hidden" name="csrf" value="' . $h(ko_csrf()) . '">';
    if ($zprava) echo '<div class="box" style="border-color:#9BD3B8;background:#EEFAF3">' . $h($zprava) . '</div>';
    if ($rezim === 'organizace')     echo '<div class="box intro c-zel">Seniorské organizace: <b>' . (int) ($poc['organizace']['c'] ?? 0) . '</b> (s aktivním e-mailem ' . (int) ($poc['organizace']['e'] ?? 0) . ') · skupiny na sociálních sítích najdete v záložce <a href="?co=skupiny">Sociální sítě</a>'
        . ' · <a href="?co=kontakty&amp;export=1">Stáhnout vše jako CSV</a> · <a href="?co=seznamy">Seznamy příjemců →</a> · <a href="?co=rozesilka">Hromadné e-maily →</a>'
        . '<form method="post" style="display:inline;margin-left:10px">' . $cs . '<button name="vychozi" value="1" style="padding:6px 12px">Doplnit výchozí kontakty</button></form></div>';
    if ($rezim === 'organizace') echo ko_mapa($db, $h, 'organizace');
    // filtr
    echo '<form class="f box" method="get"><input type="hidden" name="co" value="' . ($rezim === 'skupina' ? 'skupiny' : 'kontakty') . '"><input type="hidden" name="sprava" value="1">'
        . '<select name="kraj"><option value="">Všechny kraje</option>'; foreach (ko_kraje() as $kr) echo '<option' . ($kraj === $kr ? ' selected' : '') . '>' . $h($kr) . '</option>';
    echo '</select><input name="q" placeholder="Hledat název, e-mail, poznámku" value="' . $h($hledat) . '"><button>Filtrovat</button></form>';
    // formulář
    $e = $edit ?: ['id' => '', 'typ' => 'organizace', 'nazev' => '', 'email' => '', 'kraj' => '', 'odkaz' => '', 'sit' => '', 'clenu' => '', 'poznamka' => '', 'stav' => 'aktivni'];
    echo '<details class="box"' . ($edit ? ' open' : '') . '><summary><b>' . ($edit ? 'Upravit kontakt' : ($rezim === 'skupina' ? '+ Přidat skupinu' : '+ Přidat organizaci')) . '</b></summary><form method="post" class="kf">' . $cs . '<input type="hidden" name="id" value="' . $h($e['id']) . '">'
        . '<label>Název<input name="nazev" required value="' . $h($e['nazev']) . '"></label><label>E-mail<input name="email" type="email" value="' . $h($e['email']) . '"></label>'
        . '<label>Kraj<select name="kraj"><option value=""></option>'; foreach (ko_kraje() as $kr) echo '<option' . ($e['kraj'] === $kr ? ' selected' : '') . '>' . $h($kr) . '</option>';
    echo '</select></label><label>Web / odkaz na skupinu<input name="odkaz" value="' . $h($e['odkaz']) . '"></label><label>Sociální síť<input name="sit" value="' . $h($e['sit']) . '" placeholder="Facebook"></label><label>Členů<input name="clenu" value="' . $h($e['clenu']) . '"></label>'
        . '<label>Stav<select name="stav"><option value="aktivni">aktivní</option><option value="odhlaseno"' . ($e['stav'] === 'odhlaseno' ? ' selected' : '') . '>odhlášený</option><option value="neplatny"' . ($e['stav'] === 'neplatny' ? ' selected' : '') . '>neplatný e-mail</option></select></label>'
        . '<label class="w">Poznámka<textarea name="poznamka" rows="2">' . $h($e['poznamka']) . '</textarea></label><div class="w"><button name="uloz" value="1">Uložit</button>' . ($edit ? ' <a href="' . $ba . '&amp;sprava=1">Zrušit</a>' : '') . '</div></form></details>';
    echo '<details class="box"><summary><b>Nahrát kontakty z CSV</b></summary><form method="post" enctype="multipart/form-data" class="f">' . $cs . '<input type="file" name="csv" accept=".csv,text/csv" required><button>Nahrát</button></form><p class="meta">Oddělovač středník, první řádek s názvy sloupců: typ;nazev;email;kraj;odkaz;sit;clenu;poznamka (typ = organizace nebo skupina). Kontakty se stejným e-mailem se přeskočí.</p></details>';
    // tabulka
    echo '<div class="box"><table><tr><th>Název</th><th>E-mail</th><th>Kraj</th><th>Poznámka</th><th>Naposledy</th><th></th></tr>';
    foreach ($rows as $r) {
        $nazev = $r['odkaz'] ? '<a href="' . $h($r['odkaz']) . '" target="_blank" rel="noopener">' . $h($r['nazev']) . '</a>' : $h($r['nazev']);
        $stit = $r['typ'] === 'skupina' ? '<span class="st sk">' . $h($r['sit'] ?: 'skupina') . ($r['clenu'] ? ' · ' . $h($r['clenu']) : '') . '</span>' : '';
        $stav = $r['stav'] === 'aktivni' ? '' : ' <span class="st od">' . ($r['stav'] === 'odhlaseno' ? 'odhlášený' : 'neplatný') . '</span>';
        echo '<tr' . ($r['stav'] !== 'aktivni' ? ' style="opacity:.55"' : '') . '><td>' . $nazev . ' ' . $stit . $stav . '</td><td>' . ($r['email'] ? '<a href="mailto:' . $h($r['email']) . '">' . $h($r['email']) . '</a>' : '–') . '</td><td>' . $h($r['kraj']) . '</td><td class="meta">' . $h($r['poznamka']) . '</td><td class="meta">' . $h($r['naposledy'] ? date('j. n. Y', strtotime($r['naposledy'])) : '') . '</td>'
            . '<td style="white-space:nowrap"><a href="' . $ba . '&amp;sprava=1&amp;upravit=' . (int) $r['id'] . ($rezim === 'skupina' ? '#sprava' : '') . '">Upravit</a> <form method="post" style="display:inline" onsubmit="return confirm(\'Smazat kontakt ' . $h(addslashes($r['nazev'])) . '?\')">' . $cs . '<input type="hidden" name="smazat" value="' . (int) $r['id'] . '"><button>Smazat</button></form></td></tr>';
    }
    if (!$rows) echo '<tr><td colspan="6">Žádné kontakty. Klikněte nahoře na „Doplnit výchozí kontakty“.</td></tr>';
    echo '</table></div>';
}

function ko_vychozi_text($n) {
    $web = rtrim((string) $n['web_adresa'], '/') . '/';
    return "Dobrý den,\n\nobracíme se na vás z E-Bezpečí. Spustili jsme bezplatný web E-Bezpečí pro seniory:\n" . $web
        . "\n\nSrozumitelně a bez odborných slov na něm vysvětlujeme, jak poznat podvodné telefonáty, falešné SMS a e-maily, podvody s umělou inteligencí, hoaxy a dezinformace. Najdete tam ukázky skutečných podvodných zpráv, nahrávky podvodných hovorů, kvízy a rady, co dělat, když se podvod už stal. Webem provází kreslený děda Láďa, kterému se dá napsat i dotaz.\n\n"
        . "Budeme moc rádi, když web doporučíte svým členům a klientům – třeba na schůzce, v klubovém zpravodaji nebo na nástěnce. Pokud byste měli zájem o besedu nebo tištěné materiály, stačí odpovědět na tento e-mail.\n\nDěkujeme a přejeme hezký den\n\ntým E-Bezpečí";
}
