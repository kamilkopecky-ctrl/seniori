<?php
// Administrace: databáze kontaktů (seniorské organizace a skupiny na sociálních sítích) a hromadné e-maily.
// Vkládá se z admin/index.php. Funkce kontakty_pred_html() obsluhuje export a dávkové odesílání ještě před výpisem stránky.

function ko_csrf() { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function ko_csrf_ok() { return isset($_POST['csrf']) && hash_equals(ko_csrf(), (string) $_POST['csrf']); }
function ko_kraje() { return ['Celostátní', 'Praha', 'Středočeský', 'Jihočeský', 'Plzeňský', 'Karlovarský', 'Ústecký', 'Liberecký', 'Královéhradecký', 'Pardubický', 'Vysočina', 'Jihomoravský', 'Olomoucký', 'Zlínský', 'Moravskoslezský']; }
function ko_token() { return bin2hex(random_bytes(16)); }

// Patička každého hromadného e-mailu (s odkazem na odhlášení).
function ko_paticka($n, $token) {
    $web = rtrim((string) $n['web_adresa'], '/') . '/';
    return "\n\n—\nE-Bezpečí pro seniory · " . $web . "\nProjekt E-Bezpečí, Pedagogická fakulta Univerzity Palackého v Olomouci\n"
        . "Tento e-mail jsme poslali na veřejně uvedenou adresu vaší organizace. Pokud od nás další zprávy nechcete, odhlaste se zde: " . $web . 'kontakty.php?odhlasit=' . $token;
}
function ko_text($tpl, $k) { return strtr($tpl, ['{nazev}' => $k['nazev'], '{kraj}' => $k['kraj']]); }

// Výchozí kontakty ze souboru data/kontakty-vychozi.json (přidá jen ty, které v databázi ještě nejsou).
function ko_nacti_vychozi($db) {
    $k = ebs_tabulka('kontakty'); $f = __DIR__ . '/../data/kontakty-vychozi.json';
    $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null; if (!$d) return 0;
    $n = 0; $ex = $db->prepare("SELECT COUNT(*) FROM `$k` WHERE (email<>'' AND email=?) OR (odkaz<>'' AND odkaz=? AND email='')");
    $in = $db->prepare("INSERT INTO `$k` (typ,nazev,email,kraj,odkaz,sit,clenu,poznamka,zdroj,token,vytvoreno) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())");
    foreach ($d['kontakty'] as $r) {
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
    if ($co === 'rozesilka' && ($_GET['akce'] ?? '') === 'davka') {
        header('Content-Type: application/json; charset=utf-8');
        if (!ko_csrf_ok()) { http_response_code(403); exit('{"chyba":"Platnost formuláře vypršela, obnovte stránku."}'); }
        $db = ebs_db(); if (!$db) exit('{"chyba":"Databáze není dostupná."}');
        require_once __DIR__ . '/../posta.php';
        $k = ebs_tabulka('kontakty'); $ro = ebs_tabulka('rozesilky'); $rl = ebs_tabulka('rozesilky_log');
        $id = (int) ($_POST['id'] ?? 0);
        $q = $db->prepare("SELECT * FROM `$ro` WHERE id=?"); $q->execute([$id]); $r = $q->fetch(); if (!$r) exit('{"chyba":"Rozesílka neexistuje."}');
        $davka = max(1, min(30, (int) $n['rozesilka_davka']));
        @set_time_limit(120);
        $q = $db->prepare("SELECT l.id lid, l.email, c.* FROM `$rl` l JOIN `$k` c ON c.id=l.kontakt WHERE l.rozesilka=? AND l.stav='ceka' ORDER BY l.id LIMIT $davka");
        $q->execute([$id]);
        $up = $db->prepare("UPDATE `$rl` SET stav=?, cas=NOW(), chyba=? WHERE id=?");
        $kup = $db->prepare("UPDATE `$k` SET naposledy=NOW() WHERE id=?");
        foreach ($q->fetchAll() as $c) {
            if ($c['stav'] !== 'aktivni') { $up->execute(['chyba', 'kontakt je odhlášený', $c['lid']]); continue; }
            $text = ko_text($r['text'], $c) . ko_paticka($n, $c['token']);
            $err = ebs_posli_mail($c['email'], ko_text($r['predmet'], $c), $text, $r['odpovedet']);
            $up->execute([$err ? 'chyba' : 'odeslano', $err ? mb_substr($err, 0, 250) : '', $c['lid']]);
            if (!$err) $kup->execute([$c['id']]);
            usleep(300000);
        }
        $s = $db->prepare("SELECT stav, COUNT(*) c FROM `$rl` WHERE rozesilka=? GROUP BY stav"); $s->execute([$id]);
        $st = ['ceka' => 0, 'odeslano' => 0, 'chyba' => 0]; foreach ($s as $x) $st[$x['stav']] = (int) $x['c'];
        echo json_encode($st); exit;
    }
}

// Při prvním otevření (prázdná tabulka) se výchozí kontakty načtou samy. Značka v data/ zabrání opětovnému načtení, když je později smažete.
function ko_auto($db) {
    $znacka = __DIR__ . '/../data/kontakty-vychozi.nacteno';
    if (is_file($znacka)) return 0;
    $k = ebs_tabulka('kontakty');
    try { if ((int) $db->query("SELECT COUNT(*) FROM `$k`")->fetchColumn() > 0) { @file_put_contents($znacka, date('c')); return 0; } } catch (Throwable $e) { return 0; }
    $pocet = ko_nacti_vychozi($db);
    if ($pocet > 0) @file_put_contents($znacka, date('c'));
    return $pocet;
}

// Záložka Kontakty
function kontakty_stranka($db, $n, $h) {
    $k = ebs_tabulka('kontakty'); $zprava = '';
    if ($auto = ko_auto($db)) $zprava = 'Načetl jsem výchozí kontakty: ' . $auto . ' (seniorské organizace a skupiny na Facebooku).';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!ko_csrf_ok()) $zprava = 'Platnost formuláře vypršela, zkuste to znovu.';
        elseif (isset($_POST['vychozi'])) $zprava = 'Přidáno výchozích kontaktů: ' . ko_nacti_vychozi($db) . '.';
        elseif (isset($_POST['smazat'])) { $db->prepare("DELETE FROM `$k` WHERE id=?")->execute([(int) $_POST['smazat']]); $zprava = 'Kontakt smazán.'; }
        elseif (isset($_POST['uloz'])) {
            $v = []; foreach (['typ', 'nazev', 'email', 'kraj', 'odkaz', 'sit', 'clenu', 'poznamka', 'stav'] as $f) $v[$f] = trim((string) ($_POST[$f] ?? ''));
            $v['typ'] = $v['typ'] === 'skupina' ? 'skupina' : 'organizace';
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
                $in->execute([($d['typ'] ?? '') === 'skupina' ? 'skupina' : 'organizace', $d['nazev'], $em, $d['kraj'] ?? '', $d['odkaz'] ?? '', $d['sit'] ?? '', $d['clenu'] ?? '', $d['poznamka'] ?? '', ko_token()]); $pocet++;
            }
            $zprava = 'Z CSV přidáno kontaktů: ' . $pocet . '.';
        }
    }
    $typ = in_array($_GET['typ'] ?? '', ['organizace', 'skupina'], true) ? $_GET['typ'] : '';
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
    echo '<div class="box">Seniorské organizace: <b>' . (int) ($poc['organizace']['c'] ?? 0) . '</b> (s aktivním e-mailem ' . (int) ($poc['organizace']['e'] ?? 0) . ') · skupiny na sociálních sítích: <b>' . (int) ($poc['skupina']['c'] ?? 0) . '</b>'
        . ' · <a href="?co=kontakty&amp;export=1">Stáhnout vše jako CSV</a> · <a href="?co=rozesilka">Poslat hromadný e-mail →</a>'
        . '<form method="post" style="display:inline;margin-left:10px">' . $cs . '<button name="vychozi" value="1" style="padding:6px 12px">Doplnit výchozí kontakty</button></form></div>';
    // filtr
    echo '<form class="f box" method="get"><input type="hidden" name="co" value="kontakty"><select name="typ"><option value="">Všechny typy</option><option value="organizace"' . ($typ === 'organizace' ? ' selected' : '') . '>Organizace</option><option value="skupina"' . ($typ === 'skupina' ? ' selected' : '') . '>Skupiny na sítích</option></select>'
        . '<select name="kraj"><option value="">Všechny kraje</option>'; foreach (ko_kraje() as $kr) echo '<option' . ($kraj === $kr ? ' selected' : '') . '>' . $h($kr) . '</option>';
    echo '</select><input name="q" placeholder="Hledat název, e-mail, poznámku" value="' . $h($hledat) . '"><button>Filtrovat</button></form>';
    // formulář
    $e = $edit ?: ['id' => '', 'typ' => 'organizace', 'nazev' => '', 'email' => '', 'kraj' => '', 'odkaz' => '', 'sit' => '', 'clenu' => '', 'poznamka' => '', 'stav' => 'aktivni'];
    echo '<details class="box"' . ($edit ? ' open' : '') . '><summary><b>' . ($edit ? 'Upravit kontakt' : '+ Přidat kontakt') . '</b></summary><form method="post" class="kf">' . $cs . '<input type="hidden" name="id" value="' . $h($e['id']) . '">'
        . '<label>Typ<select name="typ"><option value="organizace">Organizace</option><option value="skupina"' . ($e['typ'] === 'skupina' ? ' selected' : '') . '>Skupina na sociální síti</option></select></label>'
        . '<label>Název<input name="nazev" required value="' . $h($e['nazev']) . '"></label><label>E-mail<input name="email" type="email" value="' . $h($e['email']) . '"></label>'
        . '<label>Kraj<select name="kraj"><option value=""></option>'; foreach (ko_kraje() as $kr) echo '<option' . ($e['kraj'] === $kr ? ' selected' : '') . '>' . $h($kr) . '</option>';
    echo '</select></label><label>Web / odkaz na skupinu<input name="odkaz" value="' . $h($e['odkaz']) . '"></label><label>Sociální síť<input name="sit" value="' . $h($e['sit']) . '" placeholder="Facebook"></label><label>Členů<input name="clenu" value="' . $h($e['clenu']) . '"></label>'
        . '<label>Stav<select name="stav"><option value="aktivni">aktivní</option><option value="odhlaseno"' . ($e['stav'] === 'odhlaseno' ? ' selected' : '') . '>odhlášený</option><option value="neplatny"' . ($e['stav'] === 'neplatny' ? ' selected' : '') . '>neplatný e-mail</option></select></label>'
        . '<label class="w">Poznámka<textarea name="poznamka" rows="2">' . $h($e['poznamka']) . '</textarea></label><div class="w"><button name="uloz" value="1">Uložit</button>' . ($edit ? ' <a href="?co=kontakty">Zrušit</a>' : '') . '</div></form></details>';
    echo '<details class="box"><summary><b>Nahrát kontakty z CSV</b></summary><form method="post" enctype="multipart/form-data" class="f">' . $cs . '<input type="file" name="csv" accept=".csv,text/csv" required><button>Nahrát</button></form><p class="meta">Oddělovač středník, první řádek s názvy sloupců: typ;nazev;email;kraj;odkaz;sit;clenu;poznamka (typ = organizace nebo skupina). Kontakty se stejným e-mailem se přeskočí.</p></details>';
    // tabulka
    echo '<div class="box"><table><tr><th>Název</th><th>E-mail</th><th>Kraj</th><th>Poznámka</th><th>Naposledy</th><th></th></tr>';
    foreach ($rows as $r) {
        $nazev = $r['odkaz'] ? '<a href="' . $h($r['odkaz']) . '" target="_blank" rel="noopener">' . $h($r['nazev']) . '</a>' : $h($r['nazev']);
        $stit = $r['typ'] === 'skupina' ? '<span class="st sk">' . $h($r['sit'] ?: 'skupina') . ($r['clenu'] ? ' · ' . $h($r['clenu']) : '') . '</span>' : '';
        $stav = $r['stav'] === 'aktivni' ? '' : ' <span class="st od">' . ($r['stav'] === 'odhlaseno' ? 'odhlášený' : 'neplatný') . '</span>';
        echo '<tr' . ($r['stav'] !== 'aktivni' ? ' style="opacity:.55"' : '') . '><td>' . $nazev . ' ' . $stit . $stav . '</td><td>' . ($r['email'] ? '<a href="mailto:' . $h($r['email']) . '">' . $h($r['email']) . '</a>' : '–') . '</td><td>' . $h($r['kraj']) . '</td><td class="meta">' . $h($r['poznamka']) . '</td><td class="meta">' . $h($r['naposledy'] ? date('j. n. Y', strtotime($r['naposledy'])) : '') . '</td>'
            . '<td style="white-space:nowrap"><a href="?co=kontakty&amp;upravit=' . (int) $r['id'] . '">Upravit</a> <form method="post" style="display:inline" onsubmit="return confirm(\'Smazat kontakt ' . $h(addslashes($r['nazev'])) . '?\')">' . $cs . '<input type="hidden" name="smazat" value="' . (int) $r['id'] . '"><button>Smazat</button></form></td></tr>';
    }
    if (!$rows) echo '<tr><td colspan="6">Žádné kontakty. Klikněte nahoře na „Doplnit výchozí kontakty“.</td></tr>';
    echo '</table></div>';
}

// Záložka Hromadný e-mail
function rozesilka_stranka($db, $n, $h) {
    $k = ebs_tabulka('kontakty'); $ro = ebs_tabulka('rozesilky'); $rl = ebs_tabulka('rozesilky_log');
    $odp = (string) ($n['rozesilka_odesilatel'] ?: ($n['vzkazy_prijemce'] ?: $n['odber_odesilatel']));
    $zprava = ''; $spust = 0;
    if ($auto = ko_auto($db)) $zprava = 'Načetl jsem výchozí kontakty: ' . $auto . '.';
    $predmet = trim((string) ($_POST['predmet'] ?? '')); $text = trim(str_replace("\r", '', (string) ($_POST['text'] ?? '')));
    $kraje = array_values(array_intersect((array) ($_POST['kraje'] ?? []), ko_kraje()));
    $vyber = function () use ($db, $k, $kraje) {
        $sql = "SELECT * FROM `$k` WHERE typ='organizace' AND email<>'' AND stav='aktivni'"; $p = [];
        if ($kraje) { $sql .= ' AND kraj IN (' . implode(',', array_fill(0, count($kraje), '?')) . ')'; $p = $kraje; }
        $q = $db->prepare($sql . ' ORDER BY kraj, nazev'); $q->execute($p); return $q->fetchAll();
    };
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_once __DIR__ . '/../posta.php';
        if (!ko_csrf_ok()) $zprava = 'Platnost formuláře vypršela, zkuste to znovu.';
        elseif ($predmet === '' || mb_strlen($text) < 20) $zprava = 'Vyplňte předmět a text e-mailu (aspoň pár vět).';
        elseif (isset($_POST['zkouska'])) {
            $kam = trim((string) ($_POST['zkouska_na'] ?? ''));
            if (!filter_var($kam, FILTER_VALIDATE_EMAIL)) $zprava = 'Zadejte e-mail pro zkušební odeslání.';
            else {
                $vz = ['nazev' => 'Ukázková organizace', 'kraj' => 'Olomoucký'];
                $err = ebs_posli_mail($kam, '[ZKOUŠKA] ' . ko_text($predmet, $vz), ko_text($text, $vz) . ko_paticka($n, str_repeat('0', 32)), $odp);
                $zprava = $err ? 'Zkušební e-mail se nepodařilo odeslat: ' . $err : 'Zkušební e-mail odešel na ' . $kam . '. Zkontrolujte ho, než pošlete všem.';
            }
        } elseif (isset($_POST['odeslat'])) {
            $prij = $vyber();
            if (!$prij) $zprava = 'Pro zvolené kraje nejsou žádné organizace s aktivním e-mailem.';
            elseif ((int) ($_POST['potvrzeni'] ?? 0) !== count($prij)) $zprava = 'Počet příjemců nesouhlasí s potvrzením. Zkontrolujte výběr a potvrďte znovu.';
            else {
                $db->prepare("INSERT INTO `$ro` (vytvoreno,predmet,text,odpovedet,popis) VALUES (NOW(),?,?,?,?)")->execute([$predmet, $text, $odp, $kraje ? implode(', ', $kraje) : 'všechny kraje']);
                $spust = (int) $db->lastInsertId();
                $in = $db->prepare("INSERT INTO `$rl` (rozesilka,kontakt,email) VALUES (?,?,?)");
                foreach ($prij as $c) $in->execute([$spust, $c['id'], $c['email']]);
                $zprava = 'Rozesílka připravena pro ' . count($prij) . ' adres. Odesílání běží níže – nezavírejte stránku.';
            }
        }
    }
    if (isset($_GET['pokracovat'])) $spust = (int) $_GET['pokracovat'];
    $prij = $vyber();
    $cs = '<input type="hidden" name="csrf" value="' . $h(ko_csrf()) . '">';
    if ($zprava) echo '<div class="box" style="border-color:#9BD3B8;background:#EEFAF3">' . $h($zprava) . '</div>';
    if ($spust) {
        echo '<div class="box"><h2>Odesílání</h2><div class="pb"><i id="pbI"></i></div><p id="pbT">Začínám…</p></div>'
            . '<script>(function(){var id=' . $spust . ',cs=' . json_encode(ko_csrf()) . ';function krok(){var f=new FormData();f.append("csrf",cs);f.append("id",id);'
            . 'fetch("?co=rozesilka&akce=davka",{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(d){if(d.chyba){document.getElementById("pbT").textContent=d.chyba;return}'
            . 'var c=d.ceka+d.odeslano+d.chyba,hot=d.odeslano+d.chyba;document.getElementById("pbI").style.width=(c?hot/c*100:100)+"%";'
            . 'document.getElementById("pbT").textContent="Odesláno "+d.odeslano+" z "+c+(d.chyba?", chyb: "+d.chyba:"")+(d.ceka?" … pokračuji":" – hotovo.");if(d.ceka)setTimeout(krok,1500);else setTimeout(function(){location.href="?co=rozesilka"},2500)})'
            . '.catch(function(){document.getElementById("pbT").textContent="Spojení se přerušilo. Odesílání můžete dokončit tlačítkem Pokračovat v historii níže.";})}krok();})();</script>';
    }
    echo '<div class="box"><p>E-mail půjde jednotlivě každé organizaci zvlášť (příjemci se navzájem neuvidí), s patičkou E-Bezpečí a odkazem na odhlášení. Odpovědi přijdou na <b>' . $h($odp) . '</b> (v config.php <code>rozesilka_odesilatel</code>). Skupiny na sociálních sítích e-mail nemají – do nich se příspěvky vkládají ručně.</p></div>';
    echo '<form method="post" class="box kf" id="rf">' . $cs
        . '<label class="w">Komu – kraje (nic nezaškrtnuto = všechny organizace)<span class="kr">';
    foreach (ko_kraje() as $kr) echo '<label><input type="checkbox" name="kraje[]" value="' . $h($kr) . '"' . (in_array($kr, $kraje, true) ? ' checked' : '') . '> ' . $h($kr) . '</label>';
    echo '</span></label><p class="w"><b>Příjemců podle výběru: ' . count($prij) . '</b> <button type="submit" name="prepocet" value="1" style="padding:5px 12px;background:#fff;color:#16233a">Přepočítat</button></p>'
        . '<label class="w">Předmět<input name="predmet" maxlength="200" value="' . $h($predmet ?: 'Nový web E-Bezpečí pro seniory – podvody a dezinformace srozumitelně') . '"></label>'
        . '<label class="w">Text e-mailu (prostý text; odkazy budou klikací; <code>{nazev}</code> = název organizace)<textarea name="text" rows="16">' . $h($text ?: ko_vychozi_text($n)) . '</textarea></label>'
        . '<div class="w f"><input type="email" name="zkouska_na" placeholder="váš e-mail pro zkoušku" value="' . $h($_POST['zkouska_na'] ?? '') . '"><button name="zkouska" value="1" style="background:#fff;color:#1E5AA8">Poslat zkušební e-mail</button></div>'
        . '<div class="w f" style="margin-top:10px;padding-top:12px;border-top:1px solid #eef2f7"><input type="hidden" name="potvrzeni" value="' . count($prij) . '"><button name="odeslat" value="1" style="background:#C7382F;border-color:#C7382F" onclick="return confirm(\'Opravdu poslat e-mail ' . count($prij) . ' organizacím? Odeslání nejde vrátit.\')">Odeslat ' . count($prij) . ' organizacím</button></div></form>';
    if ($prij) { echo '<details class="box"><summary>Seznam příjemců (' . count($prij) . ')</summary><ul>'; foreach ($prij as $c) echo '<li>' . $h($c['nazev']) . ' – ' . $h($c['email']) . ' <span class="meta">' . $h($c['kraj']) . '</span></li>'; echo '</ul></details>'; }
    echo '<div class="box"><h2>Historie rozesílek</h2><table><tr><th>Kdy</th><th>Předmět</th><th>Komu</th><th>Odesláno</th><th>Chyby</th><th></th></tr>';
    foreach ($db->query("SELECT r.*, SUM(l.stav='odeslano') o, SUM(l.stav='chyba') ch, SUM(l.stav='ceka') c FROM `$ro` r LEFT JOIN `$rl` l ON l.rozesilka=r.id GROUP BY r.id ORDER BY r.id DESC LIMIT 50") as $r)
        echo '<tr><td>' . $h($r['vytvoreno']) . '</td><td>' . $h($r['predmet']) . '</td><td class="meta">' . $h($r['popis']) . '</td><td>' . (int) $r['o'] . '</td><td>' . (int) $r['ch'] . '</td><td>' . ((int) $r['c'] ? '<a href="?co=rozesilka&amp;pokracovat=' . (int) $r['id'] . '">Pokračovat (' . (int) $r['c'] . ')</a>' : '') . '</td></tr>';
    echo '</table></div>';
}

function ko_vychozi_text($n) {
    $web = rtrim((string) $n['web_adresa'], '/') . '/';
    return "Dobrý den,\n\nobracíme se na vás z projektu E-Bezpečí Pedagogické fakulty Univerzity Palackého v Olomouci. Spustili jsme bezplatný web E-Bezpečí pro seniory:\n" . $web
        . "\n\nSrozumitelně a bez odborných slov na něm vysvětlujeme, jak poznat podvodné telefonáty, falešné SMS a e-maily, podvody s umělou inteligencí, hoaxy a dezinformace. Najdete tam ukázky skutečných podvodných zpráv, nahrávky podvodných hovorů, kvízy a rady, co dělat, když se podvod už stal. Webem provází kreslený děda Láďa, kterému se dá napsat i dotaz.\n\n"
        . "Budeme moc rádi, když web doporučíte svým členům a klientům – třeba na schůzce, v klubovém zpravodaji nebo na nástěnce. Pokud byste měli zájem o besedu nebo tištěné materiály, stačí odpovědět na tento e-mail.\n\nDěkujeme a přejeme hezký den\n\ntým E-Bezpečí";
}
