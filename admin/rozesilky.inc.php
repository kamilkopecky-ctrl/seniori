<?php
// Administrace: seznamy kontaktů a rozesílky (koncept → zkouška → rozeslání → doposlání novým členům seznamu).
// Vkládá se z admin/index.php. AI pomocník pro psaní e-mailů běží přes stejné OpenAI API jako chatbot.

function rs_seznamy($db) {
    $se = ebs_tabulka('seznamy'); $sc = ebs_tabulka('seznamy_clenove'); $k = ebs_tabulka('kontakty');
    return $db->query("SELECT s.*, COUNT(c.kontakt) clenu, SUM(k.email<>'' AND k.stav='aktivni') adres, SUM(k.stav='odhlaseno') odhl
        FROM `$se` s LEFT JOIN `$sc` c ON c.seznam=s.id LEFT JOIN `$k` k ON k.id=c.kontakt GROUP BY s.id ORDER BY s.nazev")->fetchAll();
}
// Aktivní adresy seznamu, kterým rozesílka ještě nešla
function rs_zbyva($db, $rid, $sid) {
    $sc = ebs_tabulka('seznamy_clenove'); $k = ebs_tabulka('kontakty'); $rl = ebs_tabulka('rozesilky_log');
    $q = $db->prepare("SELECT k.* FROM `$sc` c JOIN `$k` k ON k.id=c.kontakt WHERE c.seznam=? AND k.email<>'' AND k.stav='aktivni'
        AND NOT EXISTS (SELECT 1 FROM `$rl` l WHERE l.rozesilka=? AND (l.kontakt=k.id OR l.email=k.email)) ORDER BY k.kraj, k.nazev");
    $q->execute([(int) $sid, (int) $rid]); return $q->fetchAll();
}

// Výchozí seznam a koncept při prvním spuštění
function rs_vychozi($db, $n) {
    $se = ebs_tabulka('seznamy'); $sc = ebs_tabulka('seznamy_clenove'); $k = ebs_tabulka('kontakty'); $ro = ebs_tabulka('rozesilky');
    // v e-mailech se fakulta ani univerzita nezmiňuje – oprava starších konceptů
    try { $db->exec("UPDATE `$ro` SET text=REPLACE(text, 'z projektu E-Bezpečí Pedagogické fakulty Univerzity Palackého v Olomouci.', 'z E-Bezpečí.') WHERE stav='koncept' AND text LIKE '%Pedagogické fakulty%'"); } catch (Throwable $e) {}
    $zn = __DIR__ . '/../data/seznamy-vychozi.hotovo'; if (is_file($zn)) return;
    $q = $db->prepare("SELECT COUNT(*) FROM `$se` WHERE nazev=?"); $q->execute(['Seniorské organizace – celá ČR']);
    if ((int) $q->fetchColumn() > 0) { @file_put_contents($zn, date('c')); return; }
    if ((int) $db->query("SELECT COUNT(*) FROM `$k` WHERE typ='organizace' AND email<>''")->fetchColumn() === 0) return;
    $db->prepare("INSERT INTO `$se` (nazev, popis, vytvoreno) VALUES (?, ?, NOW())")->execute(['Seniorské organizace – celá ČR', 'Rada seniorů ČR, krajské rady seniorů, Senioři ČR a další organizace s e-mailem']);
    $sid = (int) $db->lastInsertId(); @file_put_contents($zn, date('c'));
    $db->prepare("INSERT IGNORE INTO `$sc` (seznam, kontakt, pridano) SELECT ?, id, NOW() FROM `$k` WHERE typ='organizace' AND email<>'' AND zdroj NOT LIKE 'Rešerše%' AND zdroj NOT LIKE 'Adresář%' AND zdroj NOT LIKE 'Členské%'")->execute([$sid]);
    if ((int) $db->query("SELECT COUNT(*) FROM `$ro`")->fetchColumn() === 0)
        $db->prepare("INSERT INTO `$ro` (vytvoreno, upraveno, nazev, seznam, stav, predmet, text, odpovedet, popis) VALUES (NOW(), NOW(), ?, ?, 'koncept', ?, ?, '', '')")
           ->execute(['Představení nového webu', $sid, 'Nový web E-Bezpečí pro seniory – podvody a dezinformace srozumitelně', ko_vychozi_text($n)]);
}

// ---------- Záložka Seznamy ----------
function seznamy_stranka($db, $n, $h) {
    ko_auto($db); rs_vychozi($db, $n);
    $se = ebs_tabulka('seznamy'); $sc = ebs_tabulka('seznamy_clenove'); $k = ebs_tabulka('kontakty');
    $id = (int) ($_GET['id'] ?? 0); $zprava = '';
    $cs = '<input type="hidden" name="csrf" value="' . $h(ko_csrf()) . '">';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!ko_csrf_ok()) $zprava = 'Platnost formuláře vypršela, zkuste to znovu.';
        elseif (isset($_POST['novy'])) {
            $nz = trim((string) ($_POST['nazev'] ?? ''));
            if ($nz === '') $zprava = 'Vyplňte název seznamu.';
            else { $db->prepare("INSERT INTO `$se` (nazev, popis, vytvoreno) VALUES (?, ?, NOW())")->execute([$nz, trim((string) ($_POST['popis'] ?? ''))]); ko_presmeruj('?co=seznamy&id=' . (int) $db->lastInsertId() . '&ok=novy'); }
        } elseif ($id && isset($_POST['prejmenovat'])) {
            $db->prepare("UPDATE `$se` SET nazev=?, popis=? WHERE id=?")->execute([trim((string) $_POST['nazev']) ?: 'Bez názvu', trim((string) ($_POST['popis'] ?? '')), $id]); $zprava = 'Uloženo.';
        } elseif ($id && isset($_POST['smazat_seznam'])) {
            $db->prepare("DELETE FROM `$sc` WHERE seznam=?")->execute([$id]); $db->prepare("DELETE FROM `$se` WHERE id=?")->execute([$id]);
            ko_presmeruj('?co=seznamy&ok=smazano');
        } elseif ($id && isset($_POST['pridat_filtr'])) {
            $w = ["typ='organizace'", "email<>''"]; $p = [];
            $kraje = array_values(array_intersect((array) ($_POST['kraje'] ?? []), ko_kraje()));
            if ($kraje) { $w[] = 'kraj IN (' . implode(',', array_fill(0, count($kraje), '?')) . ')'; $p = array_merge($p, $kraje); }
            $hl = trim((string) ($_POST['q'] ?? '')); if ($hl !== '') { $w[] = '(nazev LIKE ? OR email LIKE ? OR poznamka LIKE ?)'; array_push($p, "%$hl%", "%$hl%", "%$hl%"); }
            $q = $db->prepare("INSERT IGNORE INTO `$sc` (seznam, kontakt, pridano) SELECT ?, id, NOW() FROM `$k` WHERE " . implode(' AND ', $w));
            $q->execute(array_merge([$id], $p)); $zprava = 'Přidáno kontaktů: ' . $q->rowCount() . '.';
        } elseif ($id && isset($_POST['pridat_vybrane'])) {
            $in = $db->prepare("INSERT IGNORE INTO `$sc` (seznam, kontakt, pridano) VALUES (?, ?, NOW())"); $c = 0;
            foreach ((array) ($_POST['k'] ?? []) as $kid) { $in->execute([$id, (int) $kid]); $c += $in->rowCount(); }
            $zprava = 'Přidáno kontaktů: ' . $c . '.';
        } elseif ($id && isset($_POST['odebrat'])) {
            $db->prepare("DELETE FROM `$sc` WHERE seznam=? AND kontakt=?")->execute([$id, (int) $_POST['odebrat']]); $zprava = 'Kontakt odebrán ze seznamu (v databázi kontaktů zůstává).';
        }
    }
    if (isset($_GET['ok']) && $zprava === '') $zprava = ['novy' => 'Seznam vytvořen. Teď do něj přidejte kontakty.', 'smazano' => 'Seznam smazán (kontakty v databázi zůstaly).'][$_GET['ok']] ?? '';
    if ($zprava) echo '<div class="ok-msg">' . $h($zprava) . '</div>';

    if (!$id) {
        echo '<div class="box intro c-zel"><h2>Seznamy příjemců</h2><p>Seznam je skupina kontaktů, které chcete poslat stejný e-mail – třeba „Krajské rady seniorů“ nebo „Organizace v Olomouckém kraji“. Když seznam později doplníte, v rozesílce uvidíte nové adresy a můžete jim e-mail doposlat.</p></div>';
        echo '<div class="box"><table><tr><th>Seznam</th><th>Kontaktů</th><th>Aktivních e-mailů</th><th>Odhlášených</th><th></th></tr>';
        $s = rs_seznamy($db);
        foreach ($s as $r) echo '<tr><td><a href="?co=seznamy&amp;id=' . (int) $r['id'] . '"><b>' . $h($r['nazev']) . '</b></a><div class="meta">' . $h($r['popis']) . '</div></td><td>' . (int) $r['clenu'] . '</td><td><span class="st ok">' . (int) $r['adres'] . '</span></td><td>' . ((int) $r['odhl'] ? '<span class="st od">' . (int) $r['odhl'] . '</span>' : '–') . '</td><td><a class="btn-s" href="?co=seznamy&amp;id=' . (int) $r['id'] . '">Otevřít</a></td></tr>';
        if (!$s) echo '<tr><td colspan="5">Zatím žádný seznam.</td></tr>';
        echo '</table></div>';
        echo '<form method="post" class="box kf c-mod">' . $cs . '<h2 class="w">+ Nový seznam</h2><label>Název<input name="nazev" required placeholder="např. Krajské rady seniorů"></label><label>Popis (nepovinný)<input name="popis"></label><div class="w"><button name="novy" value="1">Vytvořit seznam</button></div></form>';
        return;
    }
    $q = $db->prepare("SELECT * FROM `$se` WHERE id=?"); $q->execute([$id]); $s = $q->fetch();
    if (!$s) { echo '<div class="box">Seznam neexistuje. <a href="?co=seznamy">Zpět</a></div>'; return; }
    $q = $db->prepare("SELECT k.*, c.pridano FROM `$sc` c JOIN `$k` k ON k.id=c.kontakt WHERE c.seznam=? ORDER BY k.typ, FIELD(k.kraj,'Celostátní') DESC, k.kraj, k.nazev"); $q->execute([$id]); $cl = $q->fetchAll();
    $ve = array_column($cl, 'id');
    echo '<p><a href="?co=seznamy">← Všechny seznamy</a></p>';
    echo '<form method="post" class="box kf c-zel">' . $cs . '<label>Název seznamu<input name="nazev" value="' . $h($s['nazev']) . '"></label><label>Popis<input name="popis" value="' . $h($s['popis']) . '"></label><div class="w f"><button name="prejmenovat" value="1">Uložit</button> <a class="btn-s" href="?co=rozesilka&amp;nova=1&amp;seznam=' . $id . '">✉ Nová rozesílka pro tento seznam</a>'
        . ' <button name="smazat_seznam" value="1" class="danger" onclick="return confirm(\'Smazat seznam? Kontakty v databázi zůstanou.\')">Smazat seznam</button></div></form>';
    // přidání podle filtru
    echo '<details class="box c-mod"' . (!$cl ? ' open' : '') . '><summary><b>+ Přidat organizace podle kraje nebo hledání</b></summary><form method="post" class="kf">' . $cs . '<div class="w kr">';
    foreach (ko_kraje() as $kr) echo '<label><input type="checkbox" name="kraje[]" value="' . $h($kr) . '"> ' . $h($kr) . '</label>';
    echo '</div><label class="w">Hledat v názvu, e-mailu nebo poznámce (nepovinné)<input name="q" placeholder="např. krajská rada"></label><p class="w meta">Přidají se organizace s e-mailem, které odpovídají výběru. Nic nezaškrtnuté = všechny kraje. Kontakty, které už v seznamu jsou, se nezdvojí.</p><div class="w"><button name="pridat_filtr" value="1">Přidat do seznamu</button></div></form></details>';
    // ruční výběr
    $vse = $db->query("SELECT id, nazev, email, kraj, stav FROM `$k` WHERE typ='organizace' AND email<>'' ORDER BY FIELD(kraj,'Celostátní') DESC, kraj, nazev")->fetchAll();
    $mimo = array_filter($vse, function ($r) use ($ve) { return !in_array($r['id'], $ve); });
    if ($mimo) {
        echo '<details class="box c-mod"><summary><b>+ Vybrat organizace ručně (' . count($mimo) . ' mimo seznam)</b></summary><form method="post">' . $cs . '<div class="vyber">';
        foreach ($mimo as $r) echo '<label><input type="checkbox" name="k[]" value="' . (int) $r['id'] . '"> ' . $h($r['nazev']) . ' <span class="meta">' . $h($r['kraj']) . ' · ' . $h($r['email']) . '</span>' . ($r['stav'] !== 'aktivni' ? ' <span class="st od">odhlášený</span>' : '') . '</label>';
        echo '</div><button name="pridat_vybrane" value="1">Přidat vybrané</button></form></details>';
    }
    echo '<div class="box"><h2>V seznamu (' . count($cl) . ')</h2><table><tr><th>Název</th><th>E-mail</th><th>Kraj</th><th>Přidáno</th><th></th></tr>';
    foreach ($cl as $r) {
        $stav = $r['stav'] === 'aktivni' ? ($r['email'] === '' ? ' <span class="st sk">bez e-mailu</span>' : '') : ' <span class="st od">' . ($r['stav'] === 'odhlaseno' ? 'odhlášený – nic mu nepošleme' : 'neplatný e-mail') . '</span>';
        echo '<tr' . ($r['stav'] !== 'aktivni' ? ' class="tlum"' : '') . '><td>' . $h($r['nazev']) . $stav . '</td><td>' . $h($r['email']) . '</td><td>' . $h($r['kraj']) . '</td><td class="meta">' . $h(date('j. n. Y', strtotime($r['pridano']))) . '</td><td><form method="post">' . $cs . '<input type="hidden" name="odebrat" value="' . (int) $r['id'] . '"><button class="mini">Odebrat</button></form></td></tr>';
    }
    if (!$cl) echo '<tr><td colspan="5">Seznam je prázdný – přidejte kontakty výše.</td></tr>';
    echo '</table></div>';
}

// ---------- Záložka Rozesílky ----------
function rozesilka_stranka($db, $n, $h) {
    ko_auto($db); rs_vychozi($db, $n);
    $k = ebs_tabulka('kontakty'); $ro = ebs_tabulka('rozesilky'); $rl = ebs_tabulka('rozesilky_log'); $se = ebs_tabulka('seznamy');
    $odpVychozi = (string) ($n['rozesilka_odesilatel'] ?: ($n['vzkazy_prijemce'] ?: $n['odber_odesilatel']));
    $id = (int) ($_GET['id'] ?? 0); $zprava = ''; $spust = 0;
    $cs = '<input type="hidden" name="csrf" value="' . $h(ko_csrf()) . '">';
    $seznamy = rs_seznamy($db);

    if (isset($_GET['nova'])) {
        $sid = (int) ($_GET['seznam'] ?? ($seznamy[0]['id'] ?? 0)) ?: null;
        $db->prepare("INSERT INTO `$ro` (vytvoreno, upraveno, nazev, seznam, stav, predmet, text, odpovedet, popis) VALUES (NOW(), NOW(), ?, ?, 'koncept', ?, ?, '', '')")
           ->execute(['Nová rozesílka ' . date('j. n. Y'), $sid, '', "Dobrý den,\n\n\n\nS pozdravem\n\ntým E-Bezpečí"]);
        ko_presmeruj('?co=rozesilka&id=' . (int) $db->lastInsertId());
    }

    if (!$id) {
        if (isset($_GET['ok'])) echo '<div class="ok-msg">Rozesílka smazána.</div>';
        echo '<div class="box intro c-ora"><h2>Hromadné e-maily</h2><p><b>Jak na to:</b> 1. v záložce <a href="?co=seznamy">Seznamy</a> si připravte seznam příjemců → 2. založte rozesílku a vyberte seznam → 3. napište předmět a text (pomůže AI pomocník) → 4. pošlete si zkoušku → 5. rozešlete. Když seznam později doplníte, u rozesílky se objeví tlačítko <b>Doposlat</b> pro nové adresy.</p>'
            . '<p><a class="btn-s big" href="?co=rozesilka&amp;nova=1">+ Nová rozesílka</a></p></div>';
        echo '<div class="box"><table><tr><th>Rozesílka</th><th>Seznam</th><th>Stav</th><th>Odesláno</th><th>Čeká na doposlání</th><th></th></tr>';
        $rows = $db->query("SELECT r.*, s.nazev snazev, SUM(l.stav='odeslano') o, SUM(l.stav='chyba') ch, SUM(l.stav='ceka') c FROM `$ro` r LEFT JOIN `$se` s ON s.id=r.seznam LEFT JOIN `$rl` l ON l.rozesilka=r.id GROUP BY r.id ORDER BY COALESCE(r.upraveno, r.vytvoreno) DESC LIMIT 100")->fetchAll();
        foreach ($rows as $r) {
            $zb = $r['seznam'] ? count(rs_zbyva($db, $r['id'], $r['seznam'])) : 0;
            $odesl = (int) $r['o'] + (int) $r['ch'] + (int) $r['c'] > 0;
            $stav = !$odesl ? '<span class="st ko">koncept</span>' : ((int) $r['c'] ? '<span class="st bezi">rozesílá se</span>' : '<span class="st ok">rozesláno</span>');
            echo '<tr><td><a href="?co=rozesilka&amp;id=' . (int) $r['id'] . '"><b>' . $h($r['nazev'] ?: $r['predmet']) . '</b></a><div class="meta">' . $h($r['predmet']) . '</div></td><td>' . $h($r['snazev'] ?: ($r['popis'] ?: '–')) . '</td><td>' . $stav . '</td><td>' . (int) $r['o'] . ((int) $r['ch'] ? ' <span class="st od">' . (int) $r['ch'] . ' chyb</span>' : '') . '</td><td>' . ($zb && $odesl ? '<span class="st bezi">' . $zb . ' nových</span>' : '–') . '</td><td><a class="btn-s" href="?co=rozesilka&amp;id=' . (int) $r['id'] . '">' . ($odesl ? 'Otevřít' : 'Upravit') . '</a></td></tr>';
        }
        if (!$rows) echo '<tr><td colspan="6">Zatím žádná rozesílka.</td></tr>';
        echo '</table></div>'; return;
    }

    $q = $db->prepare("SELECT * FROM `$ro` WHERE id=?"); $q->execute([$id]); $r = $q->fetch();
    if (!$r) { echo '<div class="box">Rozesílka neexistuje. <a href="?co=rozesilka">Zpět</a></div>'; return; }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        require_once __DIR__ . '/../posta.php';
        if (!ko_csrf_ok()) $zprava = 'Platnost formuláře vypršela, zkuste to znovu.';
        else {
            if (isset($_POST['doplnit_vse']) || isset($_POST['doplnit_seznam'])) {
                $sc = ebs_tabulka('seznamy_clenove');
                if (!$r['seznam']) $zprava = 'Rozesílka nemá vybraný seznam příjemců.';
                elseif (isset($_POST['doplnit_vse'])) {
                    $q = $db->prepare("INSERT IGNORE INTO `$sc` (seznam, kontakt, pridano) SELECT ?, id, NOW() FROM `$k` WHERE typ='organizace' AND email<>'' AND stav='aktivni'");
                    $q->execute([$r['seznam']]); $zprava = 'Do seznamu jsem přidal ' . $q->rowCount() . ' organizací. Komu už e-mail odešel, ten se při doposílání přeskočí.';
                } else {
                    $z = (int) $_POST['ze_seznamu'];
                    $q = $db->prepare("INSERT IGNORE INTO `$sc` (seznam, kontakt, pridano) SELECT ?, c.kontakt, NOW() FROM `$sc` c JOIN `$k` k ON k.id=c.kontakt WHERE c.seznam=? AND k.email<>'' AND k.stav='aktivni'");
                    $q->execute([$r['seznam'], $z]); $zprava = 'Ze seznamu jsem přidal ' . $q->rowCount() . ' kontaktů. Komu už e-mail odešel, ten se při doposílání přeskočí.';
                }
                $seznamy = rs_seznamy($db);
            } else {
            if (isset($_POST['smazat'])) { $db->prepare("DELETE FROM `$rl` WHERE rozesilka=?")->execute([$id]); $db->prepare("DELETE FROM `$ro` WHERE id=?")->execute([$id]); ko_presmeruj('?co=rozesilka&ok=1'); }
            $r['nazev'] = trim((string) ($_POST['nazev'] ?? $r['nazev']));
            $r['seznam'] = (int) ($_POST['seznam'] ?? $r['seznam']) ?: null;
            $r['predmet'] = trim((string) ($_POST['predmet'] ?? $r['predmet']));
            $r['text'] = trim(str_replace("\r", '', (string) ($_POST['text'] ?? $r['text'])));
            $r['odpovedet'] = trim((string) ($_POST['odpovedet'] ?? $r['odpovedet']));
            if ($r['odpovedet'] !== '' && !filter_var($r['odpovedet'], FILTER_VALIDATE_EMAIL)) { $zprava = 'Adresa pro odpovědi nemá správný tvar.'; $r['odpovedet'] = ''; }
            $db->prepare("UPDATE `$ro` SET nazev=?, seznam=?, predmet=?, text=?, odpovedet=?, upraveno=NOW() WHERE id=?")->execute([$r['nazev'], $r['seznam'], $r['predmet'], $r['text'], $r['odpovedet'], $id]);
            $odp = $r['odpovedet'] ?: $odpVychozi;
            if (!$zprava) $zprava = 'Uloženo.';
            if (isset($_POST['zkouska'])) {
                $kam = trim((string) ($_POST['zkouska_na'] ?? '')); $_SESSION['zkouska_na'] = $kam;
                if (!filter_var($kam, FILTER_VALIDATE_EMAIL)) $zprava = 'Zadejte e-mail pro zkušební odeslání.';
                elseif ($r['predmet'] === '' || mb_strlen($r['text']) < 20) $zprava = 'Vyplňte předmět a text e-mailu.';
                else {
                    $vz = ['nazev' => 'Krajská rada seniorů (ukázka)', 'kraj' => 'Olomoucký'];
                    $err = ebs_posli_mail($kam, '[ZKOUŠKA] ' . ko_text($r['predmet'], $vz), ko_text($r['text'], $vz) . ko_paticka($n, str_repeat('0', 32)), $odp, ['prosty' => true]);
                    $zprava = $err ? 'Zkušební e-mail se nepodařilo odeslat: ' . $err : 'Zkušební e-mail odešel na ' . $kam . '. Zkontrolujte ho, než rozešlete.';
                }
            } elseif (isset($_POST['rozeslat'])) {
                $zb = $r['seznam'] ? rs_zbyva($db, $id, $r['seznam']) : [];
                if (!$r['seznam']) $zprava = 'Vyberte seznam příjemců.';
                elseif ($r['predmet'] === '' || mb_strlen($r['text']) < 20) $zprava = 'Vyplňte předmět a text e-mailu.';
                elseif (!$zb) $zprava = 'Všem aktivním adresám ze seznamu už e-mail odešel. Nikdo nečeká.';
                elseif ((int) ($_POST['potvrzeni'] ?? 0) !== count($zb)) $zprava = 'Počet příjemců se mezitím změnil. Zkontrolujte ho a potvrďte znovu.';
                else {
                    $db->prepare("UPDATE `$ro` SET odpovedet=?, stav='odeslano' WHERE id=?")->execute([$odp, $id]);
                    $in = $db->prepare("INSERT INTO `$rl` (rozesilka, kontakt, email) VALUES (?, ?, ?)");
                    foreach ($zb as $c) $in->execute([$id, $c['id'], $c['email']]);
                    $spust = $id; $zprava = '';
                }
            }
            }
        }
    }
    if (isset($_GET['pokracovat'])) $spust = $id;
    $st = ['ceka' => 0, 'odeslano' => 0, 'chyba' => 0];
    $s = $db->prepare("SELECT stav, COUNT(*) c FROM `$rl` WHERE rozesilka=? GROUP BY stav"); $s->execute([$id]); foreach ($s as $x) $st[$x['stav']] = (int) $x['c'];
    $odeslana = array_sum($st) > 0;
    $zb = $r['seznam'] ? rs_zbyva($db, $id, $r['seznam']) : [];
    if ($zprava) echo '<div class="ok-msg">' . $h($zprava) . '</div>';
    echo '<p><a href="?co=rozesilka">← Všechny rozesílky</a></p>';
    if ($spust) {
        $q = $db->prepare("SELECT l.id lid, l.stav, l.email, k.nazev, k.kraj FROM `$rl` l LEFT JOIN `$k` k ON k.id=l.kontakt WHERE l.rozesilka=? ORDER BY l.stav='ceka', l.id");
        $q->execute([$spust]); $polozky = $q->fetchAll();
        echo '<div class="box odes" id="odes"><div class="odes-hl"><div class="obalka" aria-hidden="true"><span>✉️</span></div><div><h2 id="odT">Odesílám e-maily…</h2><p class="meta" id="odM">Nezavírejte prosím tuto stránku, dokud odesílání neskončí.</p></div>'
            . '<div class="odes-cis"><b id="odN">0</b><span>z <b id="odC">' . count($polozky) . '</b></span><small id="odP">0 %</small></div></div>'
            . '<div class="pb2"><i id="pbI"></i></div><p class="odes-info"><span id="odOk">✓ 0 odesláno</span><span id="odErr" hidden>✗ 0 chyb</span><span id="odCas"></span></p><ul class="odes-sez" id="odS">';
        foreach ($polozky as $pl) echo '<li data-lid="' . (int) $pl['lid'] . '" class="' . ($pl['stav'] === 'ceka' ? 'ceka' : ($pl['stav'] === 'odeslano' ? 'ok' : 'err')) . '"><i></i><span>' . $h($pl['nazev'] ?: $pl['email']) . ' <small>' . $h($pl['email']) . '</small></span><em></em></li>';
        echo '</ul></div>';
        $odJs = <<<'JS'
(function(){
var cel=document.getElementById("odC"),N=document.getElementById("odN"),P=document.getElementById("odP"),bar=document.getElementById("pbI"),box=document.getElementById("odes"),
 ok=document.getElementById("odOk"),er=document.getElementById("odErr"),cas=document.getElementById("odCas"),S=document.getElementById("odS"),start=Date.now(),start0=null,zac=null;
function anim(el,cil){var od=+el.textContent||0;if(od===cil)return;var t0=performance.now();(function f(t){var k=Math.min(1,(t-t0)/500);el.textContent=Math.round(od+(cil-od)*k);if(k<1)requestAnimationFrame(f)})(t0)}
function oznac(){var li=S.querySelector("li.ceka");S.querySelectorAll("li.bezi").forEach(function(x){x.classList.remove("bezi")});if(li){li.classList.add("bezi");var top=li.offsetTop-S.offsetTop-S.clientHeight/2;S.scrollTo({top:top,behavior:"smooth"})}}
var odeslanoTed=0,pauzaT=null;
function odhad(zbyva){var s=Math.round(zbyva*(ROZ+0.5)+Math.floor(zbyva/PPO)*PAU);return s>=60?Math.floor(s/60)+" min "+(s%60)+" s":s+" s"}
function pauza(sek,pak){var t=sek;box.classList.add("pauza");function tik(){document.getElementById("odT").textContent="☕ Pauza, aby e-maily nepadaly do spamu";document.getElementById("odM").textContent="Pokračuji za "+t+" s – stránku nechte otevřenou.";if(t--<=0){box.classList.remove("pauza");document.getElementById("odT").textContent="Odesílám e-maily…";document.getElementById("odM").textContent="Nezavírejte prosím tuto stránku, dokud odesílání neskončí.";pak();return}pauzaT=setTimeout(tik,1000)}tik()}
function krok(){
 oznac();var f=new FormData();f.append("csrf",CSRF);f.append("id",RID);f.append("po",1);
 fetch("?co=rozesilka&akce=davka",{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(d){
  if(typeof d.chyba==="string"){document.getElementById("odT").textContent=d.chyba;box.classList.add("stop");return}
  (d.hotove||[]).forEach(function(h,i){setTimeout(function(){var li=S.querySelector('li[data-lid="'+h.lid+'"]');if(!li)return;li.classList.remove("ceka","bezi");li.classList.add(h.ok?"ok":"err","nove");if(!h.ok)li.querySelector("em").textContent=h.chyba},i*180)});
  var c=d.ceka+d.odeslano+d.chyba,hot=d.odeslano+d.chyba,pr=c?Math.round(hot/c*100):100;
  cel.textContent=c;anim(N,d.odeslano);P.textContent=pr+" %";bar.style.width=pr+"%";
  ok.textContent="✓ "+d.odeslano+" odesláno";if(d.chyba){er.hidden=false;er.textContent="✗ "+d.chyba+" chyb"}
  odeslanoTed+=(d.hotove||[]).length;
  if(d.ceka)cas.textContent="zbývá asi "+odhad(d.ceka);
  if(d.ceka){if(odeslanoTed%PPO===0)pauza(PAU,krok);else setTimeout(krok,Math.max(300,Math.round(ROZ*1000)))}
  else{cas.textContent="";box.classList.add("hotovo");document.getElementById("odT").textContent=d.chyba?"Hotovo, ale s chybami":"Hotovo! Všechny e-maily odešly 🎉";
   document.getElementById("odM").textContent="Odesláno "+d.odeslano+" z "+c+" za "+Math.max(1,Math.round((Date.now()-start)/1000))+" s."+(d.chyba?" U chybných adres najdete důvod v seznamu.":"");
   if(!d.chyba&&!(window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches))konfety();
   setTimeout(function(){var a=document.createElement("a");a.href="?co=rozesilka&id="+RID;a.className="btn-s big";a.textContent="Pokračovat";document.getElementById("odM").after(a)},600)}
 }).catch(function(){document.getElementById("odT").textContent="Spojení se přerušilo";document.getElementById("odM").innerHTML='Nic se neztratilo – <a href="?co=rozesilka&id='+RID+'&pokracovat=1">pokračovat v odesílání</a>.';box.classList.add("stop")});
}
function konfety(){var b=["#EE7D1A","#2F6FDB","#1F9D63","#7B5CE0","#D6457A","#F2C230"];for(var i=0;i<90;i++){var s=document.createElement("i");s.className="konf";s.style.left=Math.random()*100+"vw";s.style.background=b[i%b.length];s.style.animationDelay=Math.random()*.6+"s";s.style.animationDuration=1.6+Math.random()*1.4+"s";s.style.transform="rotate("+Math.random()*360+"deg)";document.body.appendChild(s);setTimeout(function(x){return function(){x.remove()}}(s),3600)}}
box.scrollIntoView({behavior:"smooth",block:"start"});krok();
})();
JS;
        echo '<script>var CSRF=' . json_encode(ko_csrf()) . ',RID=' . (int) $spust . ',ROZ=' . max(0, (float) $n['rozesilka_rozestup']) . ',PPO=' . max(1, (int) $n['rozesilka_pauza_po']) . ',PAU=' . max(0, (int) $n['rozesilka_pauza']) . ';' . $odJs . '</script>';
    }
    // stav
    if (!$spust) echo '<div class="cards">'
        . '<div class="card c-mod"><b>' . count($zb) . '</b>' . ($odeslana ? 'nových adres k doposlání' : 'příjemců v seznamu') . '</div>'
        . '<div class="card c-zel"><b>' . $st['odeslano'] . '</b>odesláno</div>'
        . ($st['chyba'] ? '<div class="card c-cer"><b>' . $st['chyba'] . '</b>chyb</div>' : '')
        . ($st['ceka'] ? '<div class="card c-ora"><b>' . $st['ceka'] . '</b>čeká · <a href="?co=rozesilka&amp;id=' . $id . '&amp;pokracovat=1">Pokračovat</a></div>' : '')
        . '</div>';
    if ($odeslana && !$spust) echo '<div class="box upoz">Tahle rozesílka už odešla. Když text upravíte, změna se projeví jen u e-mailů, které teprve doposíláte.</div>';
    // doplnění příjemců
    if ($r['seznam']) {
        $sc = ebs_tabulka('seznamy_clenove');
        $q = $db->prepare("SELECT COUNT(*) FROM `$k` k WHERE k.typ='organizace' AND k.email<>'' AND k.stav='aktivni' AND NOT EXISTS (SELECT 1 FROM `$sc` c WHERE c.seznam=? AND c.kontakt=k.id)");
        $q->execute([$r['seznam']]); $mimo = (int) $q->fetchColumn();
        $q = $db->prepare("SELECT s.id, s.nazev, (SELECT COUNT(*) FROM `$sc` c JOIN `$k` k ON k.id=c.kontakt WHERE c.seznam=s.id AND k.email<>'' AND k.stav='aktivni' AND NOT EXISTS (SELECT 1 FROM `$sc` c2 WHERE c2.seznam=? AND c2.kontakt=c.kontakt)) nove FROM `$se` s WHERE s.id<>? ORDER BY s.nazev");
        $q->execute([$r['seznam'], $r['seznam']]); $jine = array_filter($q->fetchAll(), function ($x) { return $x['nove'] > 0; });
        if ($mimo) {
            echo '<form method="post" class="box doplnit c-zel">' . $cs . '<div><h2>➕ Doplnit příjemce</h2><p class="meta">Do seznamu <b>' . $h(array_column($seznamy, 'nazev', 'id')[$r['seznam']] ?? '') . '</b> přidáte další kontakty. Kdo už e-mail dostal, tomu se znovu nepošle.</p></div><div class="doplnit-akce">'
                . '<button name="doplnit_vse" value="1" class="go" onclick="return confirm(\'Přidat do seznamu všech ' . $mimo . ' ostatních organizací s e-mailem?\')">Přidat všechny ostatní organizace (' . $mimo . ')</button>';
            if ($jine) {
                echo '<span class="meta">nebo jen</span><select name="ze_seznamu">';
                foreach ($jine as $x) echo '<option value="' . (int) $x['id'] . '">' . $h($x['nazev']) . ' (+' . (int) $x['nove'] . ')</option>';
                echo '</select><button name="doplnit_seznam" value="1" class="sec">Přidat ze seznamu</button>';
            }
            echo '</div></form>';
        }
    }
    // formulář
    echo '<div class="roz"><form method="post" class="box kf" id="rf">' . $cs
        . '<label>Název rozesílky (vidíte jen vy)<input name="nazev" value="' . $h($r['nazev']) . '"></label>'
        . '<label>Seznam příjemců<select name="seznam"><option value="">– vyberte –</option>';
    foreach ($seznamy as $sz) echo '<option value="' . (int) $sz['id'] . '"' . ((int) $r['seznam'] === (int) $sz['id'] ? ' selected' : '') . '>' . $h($sz['nazev']) . ' (' . (int) $sz['adres'] . ' adres)</option>';
    echo '</select><a class="meta" href="?co=seznamy' . ($r['seznam'] ? '&amp;id=' . (int) $r['seznam'] : '') . '">Upravit seznam →</a></label>'
        . '<label class="w">Předmět<input name="predmet" id="rPredmet" maxlength="200" value="' . $h($r['predmet']) . '"></label>'
        . '<label class="w">Text e-mailu <span class="meta">(prostý text; odkazy budou klikací; <code>{nazev}</code> = název organizace; patička s odhlášením se přidá sama)</span><textarea name="text" id="rText" rows="18">' . $h($r['text']) . '</textarea></label>'
        . '<label class="w">Odpovědi chodí na <span class="meta">(prázdné = ' . $h($odpVychozi) . ')</span><input name="odpovedet" type="email" value="' . $h($r['odpovedet']) . '"></label>'
        . '<div class="w f"><button name="ulozit" value="1">Uložit koncept</button></div>'
        . '<div class="w f krok"><input type="email" name="zkouska_na" placeholder="váš e-mail pro zkoušku" value="' . $h($_SESSION['zkouska_na'] ?? '') . '"><button name="zkouska" value="1" class="sec">Poslat si zkušební e-mail</button></div>'
        . '<div class="w f krok"><input type="hidden" name="potvrzeni" value="' . count($zb) . '">'
        . ($zb ? '<span class="meta tempo">Aby e-maily nepadaly do spamu, po každých ' . (int) $n['rozesilka_pauza_po'] . ' e-mailech se udělá pauza ' . (int) $n['rozesilka_pauza'] . ' s' . ((float) $n['rozesilka_rozestup'] > 0 ? ', mezi e-maily ' . (float) $n['rozesilka_rozestup'] . ' s' : '') . '. ' . count($zb) . ' e-mailů potrvá asi ' . max(1, (int) round((count($zb) * (0.5 + (float) $n['rozesilka_rozestup']) + floor(count($zb) / max(1, (int) $n['rozesilka_pauza_po'])) * (int) $n['rozesilka_pauza']) / 60)) . ' min.</span><button name="rozeslat" value="1" class="go" onclick="return confirm(\'Opravdu ' . ($odeslana ? 'doposlat' : 'poslat') . ' e-mail ' . count($zb) . ' adresám? Odeslání nejde vrátit.\')">' . ($odeslana ? 'Doposlat ' . count($zb) . ' novým adresám' : 'Rozeslat ' . count($zb) . ' adresám') . '</button>' : '<span class="meta">' . ($r['seznam'] ? 'Všem aktivním adresám ze seznamu už e-mail odešel.' : 'Nejdřív vyberte seznam a uložte.') . '</span>')
        . '</div>'
        . '<div class="w"><button name="smazat" value="1" class="mini danger" onclick="return confirm(\'Smazat rozesílku i s historií odeslání?\')">Smazat rozesílku</button></div></form>';
    // AI pomocník
    echo '<aside class="box ai c-fia"><h2>✨ Pomocník pro psaní</h2><p class="meta">Napište, o čem má e-mail být, nebo co na textu změnit. Návrh se vloží do předmětu a textu vlevo – pak ho zkontrolujte a uložte.</p>'
        . '<div id="aiLog" class="ai-log"></div><textarea id="aiIn" rows="4" placeholder="Např.: Pozvi krajské rady seniorů na bezplatnou online besedu o podvodech 20. ledna. Krátce a vlídně."></textarea>'
        . '<div class="f"><button type="button" id="aiGo">Napsat návrh</button></div>'
        . '<div class="ai-rychle"><span class="meta">Rychlé úpravy textu</span><div><button type="button" class="ai-q">✂️ Zkrať to</button><button type="button" class="ai-q">🎩 Formálněji</button><button type="button" class="ai-q">🙂 Vlídněji a jednodušeji</button><button type="button" class="ai-q">✔️ Oprav pravopis</button></div></div></aside></div>';
    $aiJs = <<<'JS'
(function(){
var hist=[],log=document.getElementById("aiLog"),inp=document.getElementById("aiIn"),btn=document.getElementById("aiGo"),
 pr=document.getElementById("rPredmet"),tx=document.getElementById("rText"),panel=document.querySelector(".ai"),
 klid=window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches,bezi=false,preskoc=null;
function pis(t,c){var p=document.createElement("p");p.className=c;p.textContent=t;log.appendChild(p);log.scrollTop=log.scrollHeight;return p}
var FAZE=["Čtu zadání…","Přemýšlím, komu píšeme…","Vybírám vhodný tón…","Skládám osnovu…","Píšu text…","Ještě ladím formulace…","Kontroluji pravopis…"];
function premysli(){
 var p=document.createElement("p");p.className="ai mysli";
 p.innerHTML='<span class="kolo" aria-hidden="true"></span><span class="mt"></span><span class="tecky" aria-hidden="true"><i></i><i></i><i></i></span>';
 log.appendChild(p);log.scrollTop=log.scrollHeight;var mt=p.querySelector(".mt"),i=0;mt.textContent=FAZE[0];
 var t=setInterval(function(){i=Math.min(i+1,FAZE.length-1);mt.style.opacity=0;setTimeout(function(){mt.textContent=FAZE[i];mt.style.opacity=1},200)},2600);
 panel.classList.add("pracuje");tx.classList.add("ceka");pr.classList.add("ceka");
 return {el:p,stop:function(){clearInterval(t);panel.classList.remove("pracuje");tx.classList.remove("ceka");pr.classList.remove("ceka")}};
}
// Vypíše text po slovech (celé to trvá zhruba 2–4 s bez ohledu na délku)
function vypis(el,cil,hotovo){
 var slova=cil.match(/\S+\s*|\s+/g)||[];if(klid||!slova.length){el.value!==undefined?el.value=cil:el.textContent=cil;hotovo&&hotovo();return}
 var krok=Math.max(1,Math.ceil(slova.length/160)),i=0,jeVstup=el.value!==undefined;
 if(jeVstup)el.value="";else el.textContent="";
 el.classList.add("pise");
 function dalsi(){
  if(preskoc){if(jeVstup)el.value=cil;else el.textContent=cil;i=slova.length}
  else{var kus=slova.slice(i,i+krok).join("");i+=krok;if(jeVstup){el.value+=kus;el.scrollTop=el.scrollHeight}else el.textContent+=kus}
  if(i<slova.length)setTimeout(dalsi,18+Math.random()*22);else{el.classList.remove("pise");if(jeVstup)el.scrollTop=0;hotovo&&hotovo()}
 }
 dalsi();
}
function posli(zad){
 if(!zad.trim()||bezi)return;bezi=true;preskoc=null;pis(zad,"ja");
 var m=premysli();btn.disabled=true;btn.textContent="Pomocník píše…";
 var f=new FormData();f.append("csrf",CSRF);f.append("zadani",zad);f.append("predmet",pr.value);f.append("text",tx.value);f.append("historie",JSON.stringify(hist.slice(-6)));
 function konec(){bezi=false;btn.disabled=false;btn.textContent="Napsat návrh";var s=document.getElementById("aiSkip");if(s)s.remove()}
 fetch("?co=rozesilka&akce=ai",{method:"POST",body:f,credentials:"same-origin"}).then(function(r){return r.json()}).then(function(d){
  m.stop();m.el.remove();
  if(d.chyba){pis(d.chyba,"ai chyba");konec();return}
  var odp=pis("","ai");btn.textContent="Vypisuji návrh…";
  var sk=document.createElement("button");sk.type="button";sk.id="aiSkip";sk.className="mini sec";sk.textContent="Zobrazit hned celé";sk.onclick=function(){preskoc=true};btn.after(sk);
  var pozn=d.poznamka||"Hotovo – návrh je vlevo. Zkontrolujte ho a uložte.";
  hist.push({zadani:zad,poznamka:pozn});
  vypis(pr,d.predmet||pr.value,function(){vypis(tx,d.text||tx.value,function(){
   tx.classList.add("blik");setTimeout(function(){tx.classList.remove("blik")},1200);
   preskoc=null;vypis(odp,"✓ "+pozn,konec);
  })});
 }).catch(function(){m.stop();m.el.remove();pis("Pomocník teď neodpovídá. Zkuste to za chvíli.","ai chyba");konec()});
}
btn.onclick=function(){var v=inp.value;inp.value="";posli(v)};
inp.addEventListener("keydown",function(e){if(e.key==="Enter"&&(e.ctrlKey||e.metaKey)){btn.click()}});
document.querySelectorAll(".ai-q").forEach(function(b){b.onclick=function(){posli(b.textContent.replace(/^[^A-Za-zÁ-ž]+/,""))}});
})();
JS;
    echo '<script>var CSRF=' . json_encode(ko_csrf()) . ';' . $aiJs . '</script>';
    if ($zb) { echo '<details class="box"><summary>Kdo e-mail dostane (' . count($zb) . ')</summary><ul class="sl">'; foreach ($zb as $c) echo '<li>' . $h($c['nazev']) . ' – ' . $h($c['email']) . ' <span class="meta">' . $h($c['kraj']) . '</span></li>'; echo '</ul></details>'; }
    if ($odeslana) {
        $q = $db->prepare("SELECT l.*, k.nazev FROM `$rl` l LEFT JOIN `$k` k ON k.id=l.kontakt WHERE l.rozesilka=? ORDER BY l.cas DESC, l.id DESC"); $q->execute([$id]);
        echo '<details class="box"><summary>Komu už odešlo (' . array_sum($st) . ')</summary><table><tr><th>Kdy</th><th>Komu</th><th>Stav</th></tr>';
        foreach ($q as $l) echo '<tr><td class="meta">' . $h($l['cas'] ? date('j. n. Y H:i', strtotime($l['cas'])) : '') . '</td><td>' . $h($l['nazev']) . ' <span class="meta">' . $h($l['email']) . '</span></td><td>' . ($l['stav'] === 'odeslano' ? '<span class="st ok">odesláno</span>' : ($l['stav'] === 'ceka' ? '<span class="st bezi">čeká</span>' : '<span class="st od">' . $h($l['chyba'] ?: 'chyba') . '</span>')) . '</td></tr>';
        echo '</table></details>';
    }
}

// ---------- AI pomocník (JSON, volá se z kontakty_pred_html) ----------
function rs_ai($n) {
    header('Content-Type: application/json; charset=utf-8');
    if (!ko_csrf_ok()) { http_response_code(403); exit('{"chyba":"Platnost stránky vypršela, obnovte ji."}'); }
    $klic = (string) $n['openai_klic']; if ($klic === '') exit(json_encode(['chyba' => 'V config.php chybí openai_klic (stejný jako pro chatbota).'], JSON_UNESCAPED_UNICODE));
    $zad = trim(mb_substr((string) ($_POST['zadani'] ?? ''), 0, 2000)); if ($zad === '') exit('{"chyba":"Napište zadání."}');
    $hist = json_decode((string) ($_POST['historie'] ?? '[]'), true); $hist = is_array($hist) ? array_slice($hist, -6) : [];
    $web = rtrim((string) $n['web_adresa'], '/') . '/';
    $sys = "Jsi pomocník týmu E-Bezpečí. Píšeš e-maily, které tým rozesílá seniorským organizacím v Česku (Rada seniorů ČR, krajské rady seniorů, Senioři ČR, kluby seniorů, neziskovky). "
        . "Projekt provozuje web E-Bezpečí pro seniory: $web – srozumitelně vysvětluje podvody (telefonáty, SMS, e-maily, falešné e-shopy, podvody s umělou inteligencí), hoaxy a dezinformace; má ukázky, nahrávky podvodných hovorů, kvízy, slovníček a chatbota dědu Láďu. Online poradna: https://www.napisnam.cz.\n"
        . "Pravidla: piš česky, spisovně, vlídně a stručně; oslovení „Dobrý den,“; podpis „tým E-Bezpečí“. Prostý text bez markdownu, bez hvězdiček a nadpisů; odstavce odděluj prázdným řádkem; odkazy piš celé (https://…). "
        . "Nepřidávej patičku s odhlášením – doplní se sama. Můžeš použít zástupný text {nazev} pro název organizace (jen tam, kde se hodí, např. ve větě, ne v oslovení). Nevymýšlej si fakta, termíny, ceny ani sliby, které zadání neobsahuje – když něco chybí, napiš do textu [DOPLNIT: …]. "
        . "V e-mailu nikdy nezmiňuj Pedagogickou fakultu, Univerzitu Palackého ani Olomouc jako sídlo projektu – odesílatel je jen „E-Bezpečí“ / „tým E-Bezpečí“. Nepoužívej slova „prokouknout/prokoukli“; místo „SMS“ v běžném textu můžeš psát „esemeska“. Nejmenuj politiky ani politické strany.\n"
        . "Odpověz výhradně JSON objektem: {\"predmet\": \"…\", \"text\": \"…\", \"poznamka\": \"jedna krátká věta pro uživatele, co jsi udělal\"}.";
    $msgs = [['role' => 'system', 'content' => $sys]];
    foreach ($hist as $x) if (!empty($x['zadani'])) { $msgs[] = ['role' => 'user', 'content' => mb_substr((string) $x['zadani'], 0, 1000)]; $msgs[] = ['role' => 'assistant', 'content' => json_encode(['poznamka' => mb_substr((string) ($x['poznamka'] ?? ''), 0, 300)], JSON_UNESCAPED_UNICODE)]; }
    $msgs[] = ['role' => 'user', 'content' => "Současný předmět: " . mb_substr((string) ($_POST['predmet'] ?? ''), 0, 300) . "\n\nSoučasný text:\n" . mb_substr((string) ($_POST['text'] ?? ''), 0, 8000) . "\n\nZadání: " . $zad];
    $model = (string) $n['openai_model'];
    $telo = ['model' => $model, 'messages' => $msgs, 'response_format' => ['type' => 'json_object']];
    if (preg_match('/^gpt-4|^gpt-3/', $model)) $telo['max_tokens'] = 2500; else $telo['max_completion_tokens'] = 6000;
    $volej = function ($telo) use ($klic) {
        $ch = curl_init('https://api.openai.com/v1/chat/completions');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 90, CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $klic], CURLOPT_POSTFIELDS => json_encode($telo, JSON_UNESCAPED_UNICODE)]);
        $o = curl_exec($ch); $s = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch); return [$s, (string) $o];
    };
    @set_time_limit(120);
    [$s, $o] = $volej($telo);
    if ($s === 400) {
        if (stripos($o, 'response_format') !== false) unset($telo['response_format']);
        if (stripos($o, 'max_completion_tokens') !== false && isset($telo['max_completion_tokens'])) { $telo['max_tokens'] = 2500; unset($telo['max_completion_tokens']); }
        elseif (stripos($o, 'max_tokens') !== false && isset($telo['max_tokens'])) { $telo['max_completion_tokens'] = 6000; unset($telo['max_tokens']); }
        [$s, $o] = $volej($telo);
    }
    $d = json_decode($o, true); $c = (string) ($d['choices'][0]['message']['content'] ?? '');
    if ($s !== 200 || $c === '') { error_log('E-Bezpečí admin AI: ' . $s . ' ' . substr($o, 0, 300)); exit(json_encode(['chyba' => 'Pomocník teď neodpověděl (' . $s . '). Zkuste to znovu.'], JSON_UNESCAPED_UNICODE)); }
    if (preg_match('/\{.*\}/s', $c, $m)) $c = $m[0];
    $j = json_decode($c, true);
    if (!is_array($j) || empty($j['text'])) exit(json_encode(['chyba' => 'Návrh se nepodařilo přečíst, zkuste to znovu.'], JSON_UNESCAPED_UNICODE));
    echo json_encode(['predmet' => trim((string) ($j['predmet'] ?? '')), 'text' => trim(str_replace("\r", '', (string) $j['text'])), 'poznamka' => trim((string) ($j['poznamka'] ?? ''))], JSON_UNESCAPED_UNICODE); exit;
}
