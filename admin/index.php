<?php
// Jednoduchá administrace webu: uložené rozhovory s chatbotem a odběratelé novinek.
// Přístup jen s heslem 'admin_heslo' z config.php. Bez nastaveného hesla je stránka vypnutá.
require __DIR__ . '/../nastaveni.php';
$n = ebs_nastaveni();
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
if (!$n['admin_heslo']) { http_response_code(404); exit('Stránka není zapnutá.'); }
session_name('ebsadmin');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
$h = function ($x) { return htmlspecialchars((string) $x, ENT_QUOTES, 'UTF-8'); };
if (isset($_POST['heslo'])) {
    usleep(400000);
    if (hash_equals((string) $n['admin_heslo'], (string) $_POST['heslo'])) { session_regenerate_id(true); $_SESSION['ok'] = 1; }
    else $chyba = 'Špatné heslo.';
}
if (isset($_GET['odhlasit'])) { $_SESSION = []; session_destroy(); header('Location: ./'); exit; }
require __DIR__ . '/kontakty.inc.php';
kontakty_pred_html($n);
?><!DOCTYPE html><html lang="cs"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Administrace – E-Bezpečí pro seniory</title><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&amp;family=Space+Grotesk:wght@600;700&amp;display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}body{font:15px/1.55 Inter,system-ui,sans-serif;margin:0;color:#16233a;background:#F2F6FB}
.top{background:#0F2747;color:#fff;padding:14px 24px;display:flex;align-items:center;gap:12px}.top b{font-family:"Space Grotesk",sans-serif;font-size:1.1rem}.top b span{color:#FFB25C}
.top .odh{margin-left:auto;color:#cfe0f7}.mark{width:34px;height:34px;border-radius:10px;background:linear-gradient(135deg,#2F6FDB,#1B4FA8);display:grid;place-items:center}
.mark svg{width:20px;height:20px;fill:none;stroke:#fff;stroke-width:2}
main{max-width:1050px;margin:24px auto;padding:0 18px}
h1{font-family:"Space Grotesk",sans-serif;font-size:1.5rem}
.box{background:#fff;border:1px solid #dde5f0;border-radius:14px;padding:14px 18px;margin:12px 0;box-shadow:0 6px 18px -12px rgba(13,43,82,.25)}
.m{margin:6px 0;padding:8px 12px;border-radius:10px;white-space:pre-wrap}.user{background:#E8F0FD}.assistant{background:#FFF4E8}
.meta{color:#6b7a90;font-size:.85rem}a{color:#2F6FDB}input,button{font:inherit;padding:9px 13px;border-radius:10px;border:1px solid #c9d5e5}button{background:#2F6FDB;color:#fff;border-color:#2F6FDB;cursor:pointer;font-weight:600}
form.f{display:flex;gap:8px;flex-wrap:wrap}.nav{display:flex;gap:8px;margin:0 0 6px}.nav a{padding:8px 16px;border-radius:999px;background:#fff;border:1px solid #dde5f0;text-decoration:none;font-weight:600;color:#16233a}.nav a.on{background:#0F2747;color:#fff;border-color:#0F2747}
table{border-collapse:collapse;width:100%}td,th{padding:8px;border-bottom:1px solid #eef2f7;text-align:left}td form button{background:#fff;color:#C7382F;border-color:#F0C5C1;padding:5px 10px}
.login{min-height:100vh;display:grid;place-items:center;padding:20px}
.login form{width:min(380px,100%);background:#fff;border:1px solid #dde5f0;border-radius:22px;padding:34px 30px;box-shadow:0 24px 60px -24px rgba(13,43,82,.4);display:grid;gap:14px;text-align:center}
.login .mark{width:56px;height:56px;border-radius:16px;margin:0 auto}.login .mark svg{width:30px;height:30px}
.login h1{margin:4px 0 0;font-size:1.35rem}.login h1 span{color:#E0700F}.login p{margin:0;color:#5A6B82}
.login input{font-size:1.05rem;padding:13px 15px}.login button{font-size:1.05rem;padding:13px}.login .chyba{color:#C7382F;font-weight:600}
.per{display:flex;gap:6px;flex-wrap:wrap;margin:6px 0 4px}.per a{padding:7px 14px;border-radius:999px;background:#fff;border:1px solid #dde5f0;text-decoration:none;color:#16233a;font-weight:600;font-size:.9rem}.per a.on{background:#2F6FDB;border-color:#2F6FDB;color:#fff}
.cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(170px,1fr));gap:12px;margin:12px 0}.card{background:#fff;border:1px solid #dde5f0;border-radius:14px;padding:14px 16px}.card b{display:block;font-family:"Space Grotesk",sans-serif;font-size:1.8rem;line-height:1.1}.card span{color:#5A6B82;font-size:.88rem}.card small{color:#179E73;font-weight:600}
.graf{width:100%;height:auto;display:block}.graf text{font:11px Inter,system-ui,sans-serif;fill:#6b7a90}.graf rect.b{fill:#2F6FDB}.graf rect.b2{fill:#EE7D1A}.graf rect.b:hover,.graf rect.b2:hover{opacity:.75}
h2{font-family:"Space Grotesk",sans-serif;font-size:1.1rem;margin:0 0 8px}.two{display:grid;grid-template-columns:1fr 1fr;gap:12px}@media(max-width:800px){.two{grid-template-columns:1fr}}
.kf{display:grid;grid-template-columns:1fr 1fr;gap:10px 14px}.kf label{display:grid;gap:4px;font-weight:600;font-size:.9rem}.kf .w{grid-column:1/-1}.kf input,.kf select,.kf textarea,select,textarea{font:inherit;padding:9px 12px;border-radius:10px;border:1px solid #c9d5e5;font-weight:400}.kf textarea{font-family:inherit;line-height:1.5}.kr{display:flex;flex-wrap:wrap;gap:6px 14px;font-weight:400}.kr label{display:inline-flex;gap:5px;align-items:center;font-weight:400}.st{display:inline-block;font-size:.75rem;padding:2px 8px;border-radius:999px;background:#E8F0FD;color:#1E5AA8;font-weight:600}.st.od{background:#FDECEA;color:#C7382F}.pb{height:14px;border-radius:7px;background:#eef2f7;overflow:hidden}.pb i{display:block;height:100%;width:0;background:#179E73;transition:width .4s}details summary{cursor:pointer}@media(max-width:700px){.kf{grid-template-columns:1fr}}
.bar{display:grid;grid-template-columns:150px 1fr 60px;gap:10px;align-items:center;margin:5px 0}.bar i{display:block;height:12px;border-radius:6px;background:#2F6FDB}.bar em{font-style:normal;text-align:right;font-weight:600}
</style></head><body>
<?php if (empty($_SESSION['ok'])): ?>
<div class="login"><form method="post"><span class="mark"><svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg></span><h1>E-Bezpečí <span>pro seniory</span></h1><p>Administrace webu</p>
<input type="password" name="heslo" placeholder="Heslo" aria-label="Heslo" autofocus required><button>Přihlásit se</button><?= isset($chyba) ? '<p class="chyba">' . $h($chyba) . '</p>' : '' ?></form></div>
<?php exit('</body></html>'); endif; ?>
<div class="top"><span class="mark"><svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg></span><b>E-Bezpečí <span>pro seniory</span> · administrace</b><a class="odh" href="?odhlasit=1">Odhlásit</a></div><main>
<?php
$db = ebs_db();
if (!$db) { echo '<main><div class="box">Databáze není dostupná. Zkontrolujte v config.php volby db_host, db_jmeno, db_uzivatel a db_heslo.<br><small>Hláška serveru: ' . $h($GLOBALS['ebs_db_chyba'][1] ?? '') . '</small></div></main></body></html>'; exit; }
$co = in_array($_GET['co'] ?? '', ['odber', 'chat', 'vzkazy', 'kontakty', 'rozesilka'], true) ? $_GET['co'] : 'stat';
$o = ebs_tabulka('odber');
if ($co === 'odber' && isset($_GET['export'])) {
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="odberatele-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF"); fputcsv($out, ['email', 'prihlaseno', 'potvrzeno', 'odkaz_na_odhlaseni'], ';');
    $base = rtrim((string) $n['web_adresa'], '/') . '/odber.php?odhlasit=';
    foreach ($db->query("SELECT email, prihlaseno, potvrzeno, token FROM `$o` WHERE stav='potvrzeno' ORDER BY potvrzeno") as $r) fputcsv($out, [$r['email'], $r['prihlaseno'], $r['potvrzeno'], $base . $r['token']], ';');
    exit;
}
if ($co === 'odber' && isset($_POST['smazat'])) { $q = $db->prepare("DELETE FROM `$o` WHERE id=?"); $q->execute([(int) $_POST['smazat']]); }
echo '<p class="nav"><a href="./"' . ($co === 'stat' ? ' class="on"' : '') . '>Statistiky</a><a href="?co=chat"' . ($co === 'chat' ? ' class="on"' : '') . '>Rozhovory s chatbotem</a><a href="?co=odber"' . ($co === 'odber' ? ' class="on"' : '') . '>Odběratelé novinek</a><a href="?co=vzkazy"' . ($co === 'vzkazy' ? ' class="on"' : '') . '>Vzkazy z webu</a><a href="?co=kontakty"' . ($co === 'kontakty' ? ' class="on"' : '') . '>Kontakty</a><a href="?co=rozesilka"' . ($co === 'rozesilka' ? ' class="on"' : '') . '>Hromadný e-mail</a></p>';
if ($co === 'stat') { require __DIR__ . '/statistiky.inc.php'; echo '</main></body></html>'; exit; }
if ($co === 'kontakty') { kontakty_stranka($db, $n, $h); echo '</main></body></html>'; exit; }
if ($co === 'rozesilka') { rozesilka_stranka($db, $n, $h); echo '</main></body></html>'; exit; }
if ($co === 'vzkazy') {
    $vz = ebs_tabulka('vzkazy');
    if (isset($_POST['smazat'])) { $q = $db->prepare("DELETE FROM `$vz` WHERE id=?"); $q->execute([(int) $_POST['smazat']]); }
    if (isset($_POST['vyrizeno'])) { $q = $db->prepare("UPDATE `$vz` SET vyrizeno = 1 - vyrizeno WHERE id=?"); $q->execute([(int) $_POST['vyrizeno']]); }
    echo '<div class="box">Vzkazy z formuláře na stránce Zdroje. ' . ($n['vzkazy_prijemce'] !== '' ? 'Nové vzkazy chodí také e-mailem na <b>' . $h($n['vzkazy_prijemce']) . '</b>.' : 'E-mailem zatím nechodí – v config.php vyplňte <code>vzkazy_prijemce</code>.') . '</div>';
    echo '<div class="box"><table><tr><th>Kdy</th><th>Vzkaz</th><th>E-mail</th><th></th></tr>';
    foreach ($db->query("SELECT id, cas, zprava, email, stranka, vyrizeno FROM `$vz` ORDER BY cas DESC LIMIT 300") as $r)
        echo '<tr' . ($r['vyrizeno'] ? ' style="opacity:.5"' : '') . '><td>' . $h($r['cas']) . '</td><td style="white-space:pre-wrap">' . $h($r['zprava']) . '</td><td>' . ($r['email'] !== '' ? '<a href="mailto:' . $h($r['email']) . '">' . $h($r['email']) . '</a>' : '–') . '</td><td><form method="post"><input type="hidden" name="vyrizeno" value="' . (int) $r['id'] . '"><button style="color:#16233a;border-color:#cfd9e8">' . ($r['vyrizeno'] ? 'Vrátit' : 'Vyřízeno') . '</button></form><form method="post" onsubmit="return confirm(\'Smazat tento vzkaz?\')"><input type="hidden" name="smazat" value="' . (int) $r['id'] . '"><button>Smazat</button></form></td></tr>';
    echo '</table></div></main></body></html>'; exit;
}
if ($co === 'odber') {
    $pot = (int) $db->query("SELECT COUNT(*) FROM `$o` WHERE stav='potvrzeno'")->fetchColumn();
    $ceka = (int) $db->query("SELECT COUNT(*) FROM `$o` WHERE stav='ceka'")->fetchColumn();
    echo '<div class="box">Potvrzených odběratelů: <b>' . $pot . '</b> · čeká na potvrzení: <b>' . $ceka . '</b> · <a href="?co=odber&amp;export=1">Stáhnout potvrzené jako CSV</a> (i s odkazem na odhlášení pro každý e-mail)</div>';
    echo '<div class="box"><table><tr><th>E-mail</th><th>Stav</th><th>Přihlášeno</th><th></th></tr>';
    foreach ($db->query("SELECT id, email, stav, prihlaseno FROM `$o` ORDER BY prihlaseno DESC LIMIT 500") as $r)
        echo '<tr><td>' . $h($r['email']) . '</td><td>' . ($r['stav'] === 'potvrzeno' ? 'potvrzeno' : 'čeká') . '</td><td>' . $h($r['prihlaseno']) . '</td><td><form method="post" onsubmit="return confirm(\'Smazat tuto adresu?\')"><input type="hidden" name="smazat" value="' . (int) $r['id'] . '"><button>Smazat</button></form></td></tr>';
    echo '</table></div></main></body></html>'; exit;
}
if (empty($n['chat_ukladat'])) echo '<div class="box">Ukládání rozhovorů je vypnuté (v config.php nastavte <code>chat_ukladat => true</code>). Níže jsou jen dříve uložené rozhovory.</div>';
$t = ebs_tabulka();
$hledat = trim((string) ($_GET['q'] ?? ''));
$strana = max(1, (int) ($_GET['s'] ?? 1)); $naStranu = 30;
$celkem = (int) $db->query("SELECT COUNT(DISTINCT relace) FROM `$t`")->fetchColumn();
$zprav = (int) $db->query("SELECT COUNT(*) FROM `$t` WHERE role='user'")->fetchColumn();
$dnes = (int) $db->query("SELECT COUNT(*) FROM `$t` WHERE role='user' AND cas >= CURDATE()")->fetchColumn();
echo '<div class="box">Rozhovorů celkem: <b>' . $celkem . '</b> · otázek: <b>' . $zprav . '</b> · dnes otázek: <b>' . $dnes . '</b> · ukládá se ' . (int) $n['chat_ukladat_dni'] . ' dní</div>';
echo '<form class="box f" method="get"><input name="q" value="' . $h($hledat) . '" placeholder="Hledat v otázkách a odpovědích"><input type="hidden" name="co" value="chat"><button>Hledat</button></form>';
if ($hledat !== '') {
    $q = $db->prepare("SELECT DISTINCT relace FROM `$t` WHERE text LIKE ? ORDER BY relace LIMIT 200");
    $q->execute(['%' . $hledat . '%']); $relace = $q->fetchAll(PDO::FETCH_COLUMN);
} else {
    $q = $db->prepare("SELECT relace FROM `$t` GROUP BY relace ORDER BY MAX(cas) DESC LIMIT ? OFFSET ?");
    $q->bindValue(1, $naStranu, PDO::PARAM_INT); $q->bindValue(2, ($strana - 1) * $naStranu, PDO::PARAM_INT); $q->execute();
    $relace = $q->fetchAll(PDO::FETCH_COLUMN);
}
$zq = $db->prepare("SELECT cas, role, text FROM `$t` WHERE relace = ? ORDER BY id");
foreach ($relace as $r) {
    $zq->execute([$r]); $zz = $zq->fetchAll(PDO::FETCH_ASSOC); if (!$zz) continue;
    echo '<div class="box"><div class="meta">Rozhovor ' . $h(substr($r, 0, 6)) . ' · ' . $h($zz[0]['cas']) . ' · ' . (int) ceil(count($zz) / 2) . ' otázek</div>';
    foreach ($zz as $z) echo '<div class="m ' . $h($z['role']) . '"><b>' . ($z['role'] === 'user' ? 'Senior' : 'Děda Láďa (AI)') . ':</b> ' . $h($z['text']) . '</div>';
    echo '</div>';
}
if ($hledat === '' && $celkem > $strana * $naStranu) echo '<p><a href="?co=chat&amp;s=' . ($strana + 1) . '">Starší rozhovory →</a></p>';
?>
</main></body></html>
