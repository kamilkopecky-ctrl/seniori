<?php
// Odhlášení organizace z hromadných e-mailů E-Bezpečí pro seniory (odkaz v patičce každého e-mailu).
require __DIR__ . '/nastaveni.php';
header('X-Robots-Tag: noindex'); header('Cache-Control: no-store');
$t = preg_replace('/[^a-f0-9]/', '', (string) ($_GET['odhlasit'] ?? ''));
$ok = false; $nazev = '';
if (strlen($t) === 32 && ($db = ebs_db())) {
    $k = ebs_tabulka('kontakty');
    $q = $db->prepare("SELECT id, nazev FROM `$k` WHERE token=?"); $q->execute([$t]);
    if ($r = $q->fetch()) {
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') { $db->prepare("UPDATE `$k` SET stav='odhlaseno' WHERE id=?")->execute([$r['id']]); $ok = 'hotovo'; }
        else $ok = 'potvrdit';
        $nazev = $r['nazev'];
    }
}
$h = function ($x) { return htmlspecialchars((string) $x, ENT_QUOTES, 'UTF-8'); };
?><!DOCTYPE html><html lang="cs"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>Odhlášení z e-mailů – E-Bezpečí pro seniory</title>
<style>body{font:17px/1.6 system-ui,sans-serif;background:#F2F6FB;color:#16233a;margin:0;display:grid;place-items:center;min-height:100vh;padding:20px}main{max-width:520px;background:#fff;border:1px solid #dde5f0;border-radius:20px;padding:30px;text-align:center}h1{font-size:1.4rem}button{font:inherit;font-weight:700;padding:12px 22px;border-radius:999px;border:0;background:#1E5AA8;color:#fff;cursor:pointer}a{color:#1E5AA8}</style></head><body><main>
<?php if ($ok === 'hotovo'): ?><h1>Hotovo</h1><p>Adresu organizace <b><?= $h($nazev) ?></b> jsme odhlásili. Další hromadné e-maily od E-Bezpečí pro seniory už na ni nepřijdou.</p>
<?php elseif ($ok === 'potvrdit'): ?><h1>Odhlášení z e-mailů</h1><p>Opravdu už nechcete dostávat e-maily od projektu E-Bezpečí pro seniory na adresu organizace <b><?= $h($nazev) ?></b>?</p><form method="post"><button>Ano, odhlásit</button></form>
<?php else: ?><h1>Odkaz nefunguje</h1><p>Odkaz pro odhlášení je neplatný nebo už vypršel. Napište nám prosím na <a href="mailto:seniori@e-bezpeci.cz">seniori@e-bezpeci.cz</a>.</p><?php endif; ?>
<p><a href="./">E-Bezpečí pro seniory</a></p></main></body></html>
