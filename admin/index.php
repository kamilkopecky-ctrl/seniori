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
require __DIR__ . '/rozesilky.inc.php';
require __DIR__ . '/skupiny.inc.php';
require __DIR__ . '/posta.inc.php';
require __DIR__ . '/mapa.inc.php';
kontakty_pred_html($n);
posta_pred_html($n);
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

/* ---- barevný vzhled ---- */
html{background:#F8F9FB}body{min-height:100vh;background:linear-gradient(180deg,#EAF2FF 0,#F6F9FF 320px,#F8F9FB 100%)}
.top{background:linear-gradient(100deg,#0F2747 0%,#1E5AA8 55%,#2F86D6 100%);box-shadow:0 6px 24px -12px rgba(15,39,71,.6)}
main{max-width:1180px}
.nav{flex-wrap:wrap;gap:8px;margin:0 0 14px}
.nav a{--c:#2F6FDB;display:inline-flex;align-items:center;gap:7px;padding:9px 16px;border-radius:999px;background:#fff;border:2px solid color-mix(in srgb,var(--c) 30%,#fff);color:#16233a;text-decoration:none;font-weight:600;transition:transform .15s,box-shadow .15s}
.nav a span{font-size:1.05rem}.nav a:hover{transform:translateY(-2px);box-shadow:0 8px 18px -10px var(--c)}
.nav a.on{background:var(--c);border-color:var(--c);color:#fff;box-shadow:0 10px 22px -12px var(--c)}
.nav .c1{--c:#2F6FDB}.nav .c2{--c:#0E9DB0}.nav .c3{--c:#7B5CE0}.nav .c4{--c:#5B6B85}.nav .c5{--c:#1F9D63}.nav .c6{--c:#13A38B}.nav .c7{--c:#EE7D1A}.nav .c8{--c:#1877F2}.nav .c9{--c:#D6457A}
.box{border-radius:18px;border:1px solid #dde7f3}
.box.c-zel,.card.c-zel{border-left:6px solid #1F9D63}.box.c-mod,.card.c-mod{border-left:6px solid #2F6FDB}.box.c-ora,.card.c-ora{border-left:6px solid #EE7D1A}.box.c-fia,.card.c-fia{border-left:6px solid #7B5CE0}.box.c-cer,.card.c-cer{border-left:6px solid #C7382F}
.box.intro{background:linear-gradient(120deg,#fff 0,#F3F8FF 100%)}.box.intro.c-ora{background:linear-gradient(120deg,#fff 0,#FFF5EA 100%)}.box.intro.c-fia{background:linear-gradient(120deg,#fff 0,#F4F0FF 100%)}.box.intro.c-zel{background:linear-gradient(120deg,#fff 0,#EDFAF3 100%)}
.ok-msg{margin:12px 0;padding:12px 18px;border-radius:14px;background:#E9F9F0;border:1px solid #9BD3B8;color:#145C3C;font-weight:600}
.upoz{background:#FFF7E8;border-color:#F3CF94}
.st{display:inline-block;padding:2px 10px;border-radius:999px;font-size:.78rem;font-weight:700;vertical-align:middle;background:#E8F0FD;color:#1E5AA8}
.st.ok{background:#DDF5E8;color:#14784A}.st.od{background:#FDE3E1;color:#B3261E}.st.sk{background:#E7F0FF;color:#1E5AA8}.st.ko{background:#EEF1F6;color:#4A5A72}.st.bezi{background:#FFEBD2;color:#A5520B}
tr.tlum td{opacity:.55}
button.sec{background:#fff;color:#1E5AA8}button.go{background:#1F9D63;border-color:#1F9D63;font-size:1.05rem;padding:11px 20px}button.danger{background:#fff;color:#C7382F;border-color:#F0C5C1}
button.mini,.mini{padding:4px 10px;font-size:.85rem}
.btn-s{display:inline-block;padding:6px 14px;border-radius:999px;background:#EAF2FF;color:#1E5AA8;font-weight:700;text-decoration:none;font-size:.9rem;border:1px solid #CFE0F7}.btn-s:hover{background:#1E5AA8;color:#fff}.btn-s.big{padding:10px 20px;font-size:1rem;background:#EE7D1A;color:#fff;border-color:#EE7D1A}
.cards .card b{font-size:1.8rem}
.krok{margin-top:10px;padding-top:12px;border-top:1px dashed #dde5f0}
.roz{display:grid;grid-template-columns:minmax(0,1fr) 340px;gap:14px;align-items:start}.roz>.box{margin:0}@media(max-width:980px){.roz{grid-template-columns:1fr}}
.ai{position:sticky;top:12px;background:linear-gradient(180deg,#fff,#F7F3FF)}.ai textarea{width:100%;margin:8px 0}
.ai-log{max-height:300px;overflow:auto;display:grid;gap:6px;margin:8px 0}.ai-log p{margin:0;padding:8px 12px;border-radius:12px;font-size:.9rem;white-space:pre-wrap}
.ai-log .ja{background:#EAF2FF;justify-self:end;max-width:90%}.ai-log .ai{background:#F1EBFF;position:static}.ai-log .cek{opacity:.7}.ai-log .chyba{background:#FDE3E1}
textarea.blik{animation:blik 1.2s ease-out}@keyframes blik{0%{box-shadow:0 0 0 4px #B9A4F5}100%{box-shadow:0 0 0 0 transparent}}
.vyber{display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:4px 14px;max-height:360px;overflow:auto;margin:8px 0}.vyber label{font-weight:400}
.kr{display:flex;flex-wrap:wrap;gap:6px 14px}.kr label{font-weight:400}
ul.sl{columns:2;font-size:.92rem}@media(max-width:700px){ul.sl{columns:1}}
.posta-hl{display:flex;flex-wrap:wrap;gap:10px;align-items:center}.slozky{display:flex;flex-wrap:wrap;gap:6px}.slozky a{padding:5px 12px;border-radius:999px;background:#F2F6FB;text-decoration:none;color:#16233a;font-weight:600;font-size:.9rem}.slozky a.on{background:#0E9DB0;color:#fff}
table.posta tr{cursor:pointer}table.posta tr:hover td{background:#F3F8FF}table.posta tr.nep td{font-weight:700}table.posta a{color:inherit;text-decoration:none}
.tecka{display:inline-block;width:9px;height:9px;border-radius:50%;background:#0E9DB0;margin-right:7px}
.mail-text{white-space:pre-wrap;font-size:1rem;line-height:1.6;background:#FAFCFF;border:1px solid #E6EEF8;border-radius:12px;padding:14px 16px;overflow-wrap:anywhere}
.chk{flex-direction:row;display:flex!important;gap:8px;align-items:center;font-weight:400!important}
#promptTxt{width:100%;font:13px/1.5 ui-monospace,Menlo,Consolas,monospace;margin:8px 0}
th{color:#4A5A72;font-size:.85rem;text-transform:uppercase;letter-spacing:.03em}
.ai-log .mysli{display:flex;align-items:center;gap:10px;background:linear-gradient(90deg,#F1EBFF,#E9F1FF,#F1EBFF);background-size:200% 100%;animation:proud 2.2s linear infinite;color:#4B3A8F;font-weight:600}
.ai-log .mysli .mt{transition:opacity .2s}
.kolo{width:18px;height:18px;flex:none;border-radius:50%;border:3px solid #D9CCFB;border-top-color:#7B5CE0;animation:toc .8s linear infinite}
.tecky{display:inline-flex;gap:3px;margin-left:auto}.tecky i{width:6px;height:6px;border-radius:50%;background:#7B5CE0;animation:skok 1.2s ease-in-out infinite}.tecky i:nth-child(2){animation-delay:.15s}.tecky i:nth-child(3){animation-delay:.3s}
@keyframes toc{to{transform:rotate(360deg)}}@keyframes skok{0%,60%,100%{transform:translateY(0);opacity:.35}30%{transform:translateY(-5px);opacity:1}}@keyframes proud{to{background-position:-200% 0}}
.ai.pracuje{box-shadow:0 0 0 3px #E3D9FF,0 12px 30px -16px #7B5CE0}
textarea.ceka,input.ceka{background:repeating-linear-gradient(-45deg,#FBF9FF 0 12px,#F4F0FF 12px 24px);background-size:200% 200%;animation:proud 6s linear infinite}
textarea.pise,input.pise{caret-color:#7B5CE0;box-shadow:0 0 0 3px #E3D9FF;background:#FDFCFF}
.ai-log p.ai.pise::after{content:"▍";color:#7B5CE0;animation:blik2 .8s steps(1) infinite}@keyframes blik2{50%{opacity:0}}
button:disabled{opacity:.7;cursor:progress}
@media (prefers-reduced-motion:reduce){.kolo,.tecky i,.ai-log .mysli,textarea.ceka,input.ceka{animation:none}}
.ai-rychle{margin-top:14px;padding-top:12px;border-top:1px dashed #E3D9FF;display:grid;gap:8px}
.ai-rychle>div{display:flex;flex-wrap:wrap;gap:8px}
.ai-rychle .ai-q{background:#F4F0FF;color:#5B3FC4;border:1px solid #D9CCFB;border-radius:999px;padding:6px 13px;font-size:.88rem;font-weight:600;line-height:1.3}
.ai-rychle .ai-q:hover{background:#7B5CE0;border-color:#7B5CE0;color:#fff}
#aiGo{width:100%;padding:11px}
.odes{border:2px solid #FFD3A8;background:linear-gradient(135deg,#FFF8F0,#fff 60%);overflow:hidden}
.odes.hotovo{border-color:#9BD3B8;background:linear-gradient(135deg,#ECFAF2,#fff 60%)}.odes.stop{border-color:#F0C5C1;background:#FFF6F5}
.odes-hl{display:flex;align-items:center;gap:18px}.odes-hl h2{font-size:1.35rem;margin:0}.odes-hl p{margin:2px 0 0}
.obalka{width:64px;height:64px;flex:none;border-radius:50%;background:#FFE6CC;display:grid;place-items:center;font-size:2rem;position:relative;overflow:hidden}
.obalka span{animation:let 1.4s ease-in-out infinite}.odes.hotovo .obalka{background:#D5F2E2}.odes.hotovo .obalka span,.odes.stop .obalka span{animation:none}
.odes.hotovo .obalka span{font-size:0}.odes.hotovo .obalka span::after{content:"✅";font-size:2rem}
@keyframes let{0%{transform:translate(-26px,8px) rotate(-12deg);opacity:0}25%{opacity:1}60%{transform:translate(4px,-2px) rotate(4deg);opacity:1}100%{transform:translate(40px,-14px) rotate(14deg);opacity:0}}
.odes-cis{margin-left:auto;text-align:right;line-height:1}.odes-cis>b{font:800 3rem/1 "Space Grotesk",sans-serif;color:#EE7D1A}.odes.hotovo .odes-cis>b{color:#1F9D63}.odes-cis span{font-size:1.1rem;font-weight:600;color:#4A5A72;margin-left:4px}.odes-cis small{display:block;color:#6b7a90;margin-top:6px;font-weight:700}
.pb2{height:18px;border-radius:999px;background:#F2E6D9;margin:16px 0 8px;overflow:hidden}
.pb2 i{display:block;height:100%;width:0;border-radius:999px;background:repeating-linear-gradient(-45deg,#F59A3C 0 14px,#EE7D1A 14px 28px);background-size:40px 40px;animation:pruh 1s linear infinite;transition:width .6s ease}
.odes.hotovo .pb2 i{background:#1F9D63;animation:none}@keyframes pruh{to{background-position:40px 0}}
.odes-info{display:flex;gap:16px;flex-wrap:wrap;font-weight:600;margin:0 0 10px}#odOk{color:#14784A}#odErr{color:#B3261E}#odCas{color:#6b7a90;margin-left:auto}
.odes-sez{list-style:none;margin:0;padding:0;max-height:260px;overflow:auto;border-top:1px solid #F0E4D6;display:grid}
.odes-sez li{display:grid;grid-template-columns:22px 1fr auto;gap:10px;align-items:center;padding:7px 6px;border-bottom:1px solid #F6EFE7;font-size:.92rem;transition:background .3s}
.odes-sez li small{color:#8592a6;margin-left:6px}.odes-sez li em{font-style:normal;color:#B3261E;font-size:.82rem}
.odes-sez li i{width:18px;height:18px;border-radius:50%;border:2px solid #D8DEE8}
.odes-sez li.ceka{color:#8592a6}
.odes-sez li.bezi{background:#FFF3E3}.odes-sez li.bezi i{border-color:#F7D3AE;border-top-color:#EE7D1A;animation:toc .7s linear infinite}
.odes-sez li.ok i{border:0;background:#1F9D63;display:grid;place-items:center}.odes-sez li.ok i::after{content:"✓";color:#fff;font-size:.75rem;font-weight:800;font-style:normal}
.odes-sez li.err i{border:0;background:#C7382F;display:grid;place-items:center}.odes-sez li.err i::after{content:"✗";color:#fff;font-size:.75rem;font-weight:800;font-style:normal}
.odes-sez li.nove{animation:zab .9s ease-out}@keyframes zab{0%{background:#C9F0DA}100%{background:transparent}}
.konf{position:fixed;top:-12px;width:9px;height:14px;border-radius:2px;z-index:99;pointer-events:none;animation:pad 2s cubic-bezier(.25,.6,.4,1) forwards}
@keyframes pad{to{top:105vh;transform:translateX(60px) rotate(720deg)}}
@media (prefers-reduced-motion:reduce){.obalka span,.pb2 i,.odes-sez li.bezi i{animation:none}}
.mapa-box{padding-bottom:10px}.mapa-hl{display:flex;flex-wrap:wrap;align-items:baseline;gap:6px 16px}.mapa-hl h2{margin:0}.mapa-hl p{margin:0}
.mapa{width:100%;max-width:860px;height:auto;display:block;margin:8px auto 0}
.mapa path{stroke:#fff;stroke-width:1.4;stroke-linejoin:round;transition:filter .15s,opacity .15s;cursor:pointer}.mapa a:hover path{filter:brightness(.92) saturate(1.2);stroke:#16233a;stroke-width:1.6}
.mapa path.nema{fill:#EEF1F6;stroke-dasharray:3 3;stroke:#C3CBD8}
.mapa .ml text{text-anchor:middle;font-family:Inter,system-ui,sans-serif;fill:#16233a}.mapa .mn{font-size:15px;font-weight:800}.mapa .mn.mp{font-size:11px}.mapa .mk{font-size:8.5px;font-weight:600;opacity:.8}.mapa .ml.sv text{fill:#fff}
.mapa-leg{display:flex;gap:16px;justify-content:center;flex-wrap:wrap;font-size:.85rem;color:#4A5A72}.mapa-leg i{display:inline-block;width:14px;height:14px;border-radius:4px;vertical-align:-2px;margin-right:5px;border:1px solid #dde5f0}
.doplnit{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px 20px;background:linear-gradient(120deg,#fff,#EDFAF3)}.doplnit h2{margin:0 0 2px}.doplnit p{margin:0}
.doplnit-akce{display:flex;flex-wrap:wrap;align-items:center;gap:8px}.doplnit-akce button.go{font-size:1rem;padding:10px 16px}
.odes.pauza{border-color:#B9D3F2;background:linear-gradient(135deg,#EEF5FF,#fff 60%)}.odes.pauza .obalka span{animation:none}.odes.pauza .pb2 i{animation-play-state:paused;opacity:.7}
.tempo{display:block;width:100%;margin-bottom:6px}
</style></head><body>
<?php if (empty($_SESSION['ok'])): ?>
<div class="login"><form method="post"><span class="mark"><svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg></span><h1>E-Bezpečí <span>pro seniory</span></h1><p>Administrace webu</p>
<input type="password" name="heslo" placeholder="Heslo" aria-label="Heslo" autofocus required><button>Přihlásit se</button><?= isset($chyba) ? '<p class="chyba">' . $h($chyba) . '</p>' : '' ?></form></div>
<?php exit('</body></html>'); endif; ?>
<div class="top"><span class="mark"><svg viewBox="0 0 24 24"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M8.5 12l2.5 2.5 4.5-5"/></svg></span><b>E-Bezpečí <span>pro seniory</span> · administrace</b><a class="odh" href="?odhlasit=1">Odhlásit</a></div><main>
<?php
$db = ebs_db();
if (!$db) { echo '<main><div class="box">Databáze není dostupná. Zkontrolujte v config.php volby db_host, db_jmeno, db_uzivatel a db_heslo.<br><small>Hláška serveru: ' . $h($GLOBALS['ebs_db_chyba'][1] ?? '') . '</small></div></main></body></html>'; exit; }
$co = in_array($_GET['co'] ?? '', ['odber', 'chat', 'vzkazy', 'kontakty', 'rozesilka', 'seznamy', 'skupiny', 'posta'], true) ? $_GET['co'] : 'stat';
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
$zal = [['stat', 'Statistiky', '📊', 'c1'], ['posta', 'Pošta', '📬', 'c2'], ['vzkazy', 'Vzkazy z webu', '💬', 'c3'], ['chat', 'Rozhovory s chatbotem', '🤖', 'c4'], ['kontakty', 'E-mailové kontakty', '📇', 'c5'], ['seznamy', 'Seznamy', '🗂', 'c6'], ['rozesilka', 'Hromadné e-maily', '✉️', 'c7'], ['skupiny', 'Sociální sítě', '👥', 'c8'], ['odber', 'Odběratelé', '🔔', 'c9']];
echo '<nav class="nav">'; foreach ($zal as $z) echo '<a href="' . ($z[0] === 'stat' ? './' : '?co=' . $z[0]) . '" class="' . $z[3] . ($co === $z[0] ? ' on' : '') . '"><span>' . $z[2] . '</span>' . $z[1] . '</a>'; echo '</nav>';
if ($co === 'stat') { require __DIR__ . '/statistiky.inc.php'; echo '</main></body></html>'; exit; }
if ($co === 'kontakty') { kontakty_stranka($db, $n, $h); echo '</main></body></html>'; exit; }
if ($co === 'rozesilka') { rozesilka_stranka($db, $n, $h); echo '</main></body></html>'; exit; }
if ($co === 'seznamy') { seznamy_stranka($db, $n, $h); echo '</main></body></html>'; exit; }
if ($co === 'skupiny') { skupiny_stranka($db, $n, $h); echo '</main></body></html>'; exit; }
if ($co === 'posta') { posta_stranka($n, $h); echo '</main></body></html>'; exit; }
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
