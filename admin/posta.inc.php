<?php
// Administrace: čtení schránky (IMAP) – seznam zpráv, detail, přílohy, odpověď.
// Bez PHP rozšíření imap: vlastní malý klient nad TLS spojením. Přihlašovací údaje z config.php (imap_*, jinak smtp_*).

class EbsImap {
    private $s; private $n = 0; public $chyba = '';
    public function __construct($host, $port, $secure, $overit = true) {
        $ctx = stream_context_create(['ssl' => ['verify_peer' => $overit, 'verify_peer_name' => $overit, 'allow_self_signed' => !$overit, 'SNI_enabled' => true, 'peer_name' => $host]]);
        $adr = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $this->s = @stream_socket_client($adr, $en, $es, 15, STREAM_CLIENT_CONNECT, $ctx);
        if (!$this->s) throw new RuntimeException("Nepodařilo se připojit k $host:$port ($es)");
        stream_set_timeout($this->s, 25);
        $this->radek();
        if ($secure === 'tls') {
            [$ok] = $this->cmd('STARTTLS'); if ($ok !== 'OK') throw new RuntimeException('Server nepodporuje STARTTLS');
            if (!@stream_socket_enable_crypto($this->s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('Šifrované spojení se nepodařilo navázat');
        }
    }
    private function radek() { $l = fgets($this->s); if ($l === false) throw new RuntimeException('Server přerušil spojení'); return $l; }
    // Načte jednu odpověď včetně literálů {n}; vrací [text, [literály]]
    private function polozka() {
        $l = $this->radek(); $txt = $l; $lit = [];
        while (preg_match('/\{(\d+)\}\r\n$/', $l, $m)) {
            $n = (int) $m[1]; $d = '';
            while (strlen($d) < $n) { $c = fread($this->s, min(65536, $n - strlen($d))); if ($c === false || $c === '') throw new RuntimeException('Server přerušil spojení'); $d .= $c; }
            $lit[] = $d; $l = $this->radek(); $txt .= "\x00" . $l;
        }
        return [$txt, $lit];
    }
    public function cmd($c, $literal = null) {
        $t = 'E' . (++$this->n);
        if ($literal !== null) {
            fwrite($this->s, "$t $c {" . strlen($literal) . "}\r\n");
            $l = $this->radek(); if ($l[0] !== '+') return ['NO', [], $l];
            fwrite($this->s, $literal . "\r\n");
        } else fwrite($this->s, "$t $c\r\n");
        $pol = [];
        while (true) {
            [$txt, $lit] = $this->polozka();
            if (strpos($txt, "$t ") === 0) { $st = strtoupper(substr($txt, strlen($t) + 1, 2)) === 'OK' ? 'OK' : 'NO'; return [$st, $pol, trim($txt)]; }
            $pol[] = [$txt, $lit];
        }
    }
    public static function q($s) { return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $s) . '"'; }
    public function login($u, $p) { [$ok, , $t] = $this->cmd('LOGIN ' . self::q($u) . ' ' . self::q($p)); if ($ok !== 'OK') throw new RuntimeException('Server odmítl přihlášení (zkontrolujte jméno a heslo): ' . preg_replace('/^E\d+ /', '', $t)); }
    public function slozky() {
        [, $pol] = $this->cmd('LIST "" "*"'); $o = [];
        foreach ($pol as [$t]) if (preg_match('/^\* LIST \(([^)]*)\) (?:"[^"]*"|NIL) (.+)$/i', trim($t), $m)) {
            $jm = trim($m[2]); if ($jm[0] === '"') $jm = stripcslashes(substr($jm, 1, -1));
            if (stripos($m[1], '\\Noselect') !== false) continue;
            $o[] = ['jm' => $jm, 'flag' => $m[1]];
        }
        return $o;
    }
    public function vyber($slozka, $jenCist = true) { [$ok, $pol, $t] = $this->cmd(($jenCist ? 'EXAMINE ' : 'SELECT ') . self::q($slozka)); if ($ok !== 'OK') throw new RuntimeException('Složku nejde otevřít: ' . $t); $p = 0; foreach ($pol as [$x]) if (preg_match('/^\* (\d+) EXISTS/', $x, $m)) $p = (int) $m[1]; return $p; }
    public function hledej($krit = 'ALL') { [, $pol] = $this->cmd('UID SEARCH ' . $krit); foreach ($pol as [$x]) if (preg_match('/^\* SEARCH ?(.*)$/', trim($x), $m)) return array_map('intval', array_filter(explode(' ', $m[1]), 'strlen')); return []; }
    public function hlavicky($uids) {
        if (!$uids) return [];
        [, $pol] = $this->cmd('UID FETCH ' . implode(',', $uids) . ' (UID FLAGS RFC822.SIZE BODY.PEEK[HEADER.FIELDS (FROM TO SUBJECT DATE)])'); $o = [];
        foreach ($pol as [$t, $lit]) { if (!preg_match('/UID (\d+)/', $t, $m)) continue; preg_match('/FLAGS \(([^)]*)\)/', $t, $f); $o[(int) $m[1]] = ['flags' => $f[1] ?? '', 'hl' => ebs_mime_hlavicky($lit[0] ?? '')]; }
        return $o;
    }
    public function zprava($uid, $oznacit = true) {
        [, $pol] = $this->cmd('UID FETCH ' . (int) $uid . ' (UID FLAGS ' . ($oznacit ? 'BODY[]' : 'BODY.PEEK[]') . ')');
        foreach ($pol as [$t, $lit]) if (preg_match('/UID ' . (int) $uid . '\b/', $t) && $lit) return $lit[0];
        return null;
    }
    public function priznak($uid, $flag, $pridat = true) { $this->cmd('UID STORE ' . (int) $uid . ' ' . ($pridat ? '+' : '-') . 'FLAGS (' . $flag . ')'); }
    public function pridej($slozka, $mime) { [$ok] = $this->cmd('APPEND ' . self::q($slozka) . ' (\\Seen)', $mime); return $ok === 'OK'; }
    public function __destruct() { if ($this->s) { @fwrite($this->s, "Z LOGOUT\r\n"); @fclose($this->s); } }
}

// ---------- MIME ----------
function ebs_mime_dekod_hl($v) {
    $v = trim(preg_replace('/\?=\s+=\?/', '?==?', (string) $v));
    $r = @iconv_mime_decode($v, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
    if ($r === false || $r === '') $r = mb_decode_mimeheader($v);
    return ebs_mime_utf8($r, '');
}
function ebs_mime_utf8($s, $cs) {
    $cs = strtolower(trim((string) $cs, " \"'"));
    if ($cs === '' || $cs === 'us-ascii') return mb_check_encoding($s, 'UTF-8') ? $s : mb_convert_encoding($s, 'UTF-8', 'Windows-1250');
    if ($cs === 'utf-8' || $cs === 'utf8') return mb_check_encoding($s, 'UTF-8') ? $s : mb_scrub($s, 'UTF-8');
    $r = @iconv($cs, 'UTF-8//IGNORE', $s); if ($r !== false) return $r;
    try { return mb_convert_encoding($s, 'UTF-8', $cs); } catch (Throwable $e) { return mb_scrub($s, 'UTF-8'); }
}
function ebs_mime_hlavicky($raw) {
    $raw = preg_replace("/\r?\n[ \t]+/", ' ', str_replace("\r\n", "\n", (string) $raw)); $o = [];
    foreach (explode("\n", $raw) as $l) if (preg_match('/^([A-Za-z0-9-]+):\s*(.*)$/', $l, $m)) { $k = strtolower($m[1]); if (!isset($o[$k])) $o[$k] = $m[2]; }
    return $o;
}
function ebs_mime_param($hv, $jm) {
    if (preg_match('/' . $jm . '\*=([^\'"]*)\'[^\']*\'([^;\s]+)/i', $hv, $m)) return ebs_mime_utf8(rawurldecode($m[2]), $m[1] ?: 'utf-8');
    if (preg_match_all('/' . $jm . '\*(\d+)\*?=("?)([^";]*)\2/i', $hv, $mm, PREG_SET_ORDER)) { usort($mm, function ($a, $b) { return $a[1] - $b[1]; }); $s = implode('', array_column($mm, 3)); return ebs_mime_dekod_hl(strpos($s, "''") !== false ? rawurldecode(substr($s, strpos($s, "''") + 2)) : $s); }
    if (preg_match('/' . $jm . '\s*=\s*"((?:[^"\\\\]|\\\\.)*)"/i', $hv, $m)) return ebs_mime_dekod_hl(stripslashes($m[1]));
    if (preg_match('/' . $jm . '\s*=\s*([^;\s]+)/i', $hv, $m)) return ebs_mime_dekod_hl($m[1]);
    return '';
}
// Rozloží zprávu na texty a přílohy
function ebs_mime_rozloz($raw, &$out, $hloubka = 0) {
    $raw = (string) $raw; $p = strpos($raw, "\r\n\r\n"); $sep = 4; if ($p === false) { $p = strpos($raw, "\n\n"); $sep = 2; }
    $hl = ebs_mime_hlavicky($p === false ? $raw : substr($raw, 0, $p)); $telo = $p === false ? '' : substr($raw, $p + $sep);
    if ($hloubka === 0) $out['hl'] = $hl;
    $ct = $hl['content-type'] ?? 'text/plain'; $typ = strtolower(trim(explode(';', $ct)[0]));
    if (strpos($typ, 'multipart/') === 0 && $hloubka < 12) {
        $b = ebs_mime_param($ct, 'boundary'); if ($b === '') return;
        $casti = preg_split('/\r?\n--' . preg_quote($b, '/') . '(?:--)?[ \t]*(?=\r?\n|$)/', "\n" . $telo);
        array_shift($casti);
        foreach ($casti as $c) { $c = preg_replace('/^\r?\n/', '', $c); if (trim($c) !== '') ebs_mime_rozloz($c, $out, $hloubka + 1); }
        return;
    }
    $cte = strtolower(trim($hl['content-transfer-encoding'] ?? ''));
    if ($cte === 'base64') $telo = base64_decode(preg_replace('/\s+/', '', $telo)); elseif ($cte === 'quoted-printable') $telo = quoted_printable_decode($telo);
    $disp = $hl['content-disposition'] ?? ''; $jm = ebs_mime_param($disp, 'filename') ?: ebs_mime_param($ct, 'name');
    if ($typ === 'message/rfc822') $jm = $jm ?: 'prilozena-zprava.eml';
    if ($jm !== '' || stripos($disp, 'attachment') === 0 || (strpos($typ, 'text/') !== 0 && $typ !== '')) {
        $out['prilohy'][] = ['jm' => $jm ?: 'priloha', 'typ' => $typ, 'data' => $telo, 'cid' => trim($hl['content-id'] ?? '', '<> ')];
        return;
    }
    $txt = ebs_mime_utf8($telo, ebs_mime_param($ct, 'charset'));
    if ($typ === 'text/html') $out['html'][] = $txt; else $out['text'][] = $txt;
}
function ebs_html_na_text($h) {
    $h = preg_replace('~<(style|script|head)\b.*?</\1>~is', '', $h);
    $h = preg_replace('~<a\b[^>]*href=["\']([^"\']+)["\'][^>]*>(.*?)</a>~is', '$2 ($1)', $h);
    $h = preg_replace('~<br\s*/?>~i', "\n", $h); $h = preg_replace('~</(p|div|tr|li|h[1-6]|blockquote|table)>~i', "\n", $h); $h = preg_replace('~<li\b[^>]*>~i', '• ', $h);
    $t = html_entity_decode(strip_tags($h), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $t = preg_replace("/[ \t\x{00A0}]+/u", ' ', $t); $t = preg_replace("/ *\n */", "\n", $t);
    return trim(preg_replace("/\n{3,}/", "\n\n", $t));
}
function ebs_adresa($v) { $v = ebs_mime_dekod_hl($v); if (preg_match('/<([^>]+)>/', $v, $m)) return [trim(trim(str_replace('<' . $m[1] . '>', '', $v)), '" '), $m[1]]; return ['', trim($v)]; }

function ps_pripoj($n) {
    $host = (string) ($n['imap_host'] ?: $n['smtp_host']); $u = (string) ($n['imap_user'] ?: $n['smtp_user']); $p = (string) ($n['imap_pass'] ?: $n['smtp_pass']);
    if ($host === '' || $u === '') throw new RuntimeException('V config.php chybí údaje ke schránce (imap_host/imap_user/imap_pass, nebo smtp_*).');
    $i = new EbsImap($host, (int) $n['imap_port'] ?: 993, (string) $n['imap_secure'], !empty($n['imap_overit']));
    $i->login($u, $p); return $i;
}

// Stažení přílohy – před HTML
function posta_pred_html($n) {
    if (empty($_SESSION['ok']) || ($_GET['co'] ?? '') !== 'posta' || !isset($_GET['priloha'])) return;
    try {
        $i = ps_pripoj($n); $i->vyber((string) ($_GET['slozka'] ?? 'INBOX'));
        $raw = $i->zprava((int) ($_GET['uid'] ?? 0), false); if ($raw === null) throw new RuntimeException('Zpráva nenalezena');
        $o = ['text' => [], 'html' => [], 'prilohy' => []]; ebs_mime_rozloz($raw, $o);
        $p = $o['prilohy'][(int) $_GET['priloha']] ?? null; if (!$p) throw new RuntimeException('Příloha nenalezena');
        $jm = preg_replace('/[\x00-\x1F"\\\\\/]/', '_', $p['jm']);
        header('Content-Type: application/octet-stream'); header('X-Content-Type-Options: nosniff');
        header("Content-Disposition: attachment; filename=\"" . preg_replace('/[^\x20-\x7E]/', '_', $jm) . "\"; filename*=UTF-8''" . rawurlencode($jm));
        header('Content-Length: ' . strlen($p['data'])); echo $p['data']; exit;
    } catch (Throwable $e) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); exit('Přílohu se nepodařilo stáhnout: ' . $e->getMessage()); }
}

function posta_stranka($n, $h) {
    $slozka = (string) ($_GET['slozka'] ?? 'INBOX'); $uid = (int) ($_GET['uid'] ?? 0); $str = max(1, (int) ($_GET['str'] ?? 1)); $na = 40;
    $cs = '<input type="hidden" name="csrf" value="' . $h(ko_csrf()) . '">';
    $u = (string) ($n['imap_user'] ?: $n['smtp_user']);
    try { $i = ps_pripoj($n); }
    catch (Throwable $e) {
        echo '<div class="box c-cer"><h2>Schránku se nepodařilo otevřít</h2><p>' . $h($e->getMessage()) . '</p><p class="meta">Administrace čte poštu přes IMAP se stejným jménem a heslem jako odesílání (smtp_*). Když je server pro příjem jiný, doplňte do config.php např. <code>\'imap_host\' => \'imap.e-bezpeci.cz\', \'imap_port\' => 993, \'imap_secure\' => \'ssl\',</code></p></div>'; return;
    }
    try {
        $sl = $i->slozky();
        $druh = function ($s) { $f = strtolower($s['flag']); if (strtoupper($s['jm']) === 'INBOX') return 0; foreach (['\\sent' => 1, '\\drafts' => 2, '\\junk' => 3, '\\trash' => 4] as $k => $v) if (strpos($f, $k) !== false) return $v; return 5; };
        usort($sl, function ($a, $b) use ($druh) { return $druh($a) <=> $druh($b) ?: strcmp($a['jm'], $b['jm']); });
        $flagy = []; foreach ($sl as $s) $flagy[$s['jm']] = $druh($s);
        $pojm = function ($j) use ($flagy) { $nm = [0 => 'Doručená pošta', 1 => 'Odeslaná', 2 => 'Koncepty', 3 => 'Spam', 4 => 'Koš']; if (isset($flagy[$j], $nm[$flagy[$j]])) return $nm[$flagy[$j]]; $r = @mb_convert_encoding($j, 'UTF-8', 'UTF7-IMAP'); return $r ?: $j; };
        $ikona = function ($s) { $f = strtolower($s['flag']); return strpos($f, '\\sent') !== false ? '📤 ' : (strpos($f, '\\junk') !== false ? '⚠️ ' : (strpos($f, '\\trash') !== false ? '🗑 ' : (strpos($f, '\\drafts') !== false ? '📝 ' : (strtoupper($s['jm']) === 'INBOX' ? '📥 ' : '📁 ')))); };
        echo '<div class="box posta-hl c-mod"><b>' . $h($u) . '</b><span class="slozky">';
        foreach ($sl as $s) echo '<a href="?co=posta&amp;slozka=' . rawurlencode($s['jm']) . '"' . ($s['jm'] === $slozka ? ' class="on"' : '') . '>' . $ikona($s) . $h($pojm($s['jm'])) . '</a>';
        echo '</span></div>';
        if ($uid) { ps_detail($i, $n, $h, $slozka, $uid, $sl, $cs); return; }
        $celkem = $i->vyber($slozka, true);
        $vse = $i->hledej('ALL'); rsort($vse); $neprec = count($i->hledej('UNSEEN'));
        $vyb = array_slice($vse, ($str - 1) * $na, $na); $hl = $i->hlavicky($vyb);
        usort($vyb, function ($a, $b) use ($hl) { return (strtotime($hl[$b]['hl']['date'] ?? '') ?: $b) <=> (strtotime($hl[$a]['hl']['date'] ?? '') ?: $a); });
        echo '<div class="box"><h2>' . $h($pojm($slozka)) . ' <span class="meta">' . $celkem . ' zpráv' . ($neprec ? ', <b>' . $neprec . ' nepřečtených</b>' : '') . '</span> <a class="btn-s" href="?co=posta&amp;slozka=' . rawurlencode($slozka) . '">↻ Obnovit</a></h2><table class="posta"><tr><th>Od</th><th>Předmět</th><th>Datum</th></tr>';
        foreach ($vyb as $x) {
            $m = $hl[$x] ?? null; if (!$m) continue;
            $nep = stripos($m['flags'], '\\Seen') === false; $odp = stripos($m['flags'], '\\Answered') !== false;
            [$jm, $ad] = ebs_adresa($m['hl'][($flagy[$slozka] ?? 0) === 1 ? 'to' : 'from'] ?? '');
            $d = strtotime($m['hl']['date'] ?? ''); $dat = $d ? (date('Y-m-d', $d) === date('Y-m-d') ? date('H:i', $d) : date('j. n. Y', $d)) : '';
            $url = '?co=posta&amp;slozka=' . rawurlencode($slozka) . '&amp;uid=' . $x;
            echo '<tr class="' . ($nep ? 'nep' : '') . '" onclick="location.href=\'' . $url . '\'"><td>' . ($nep ? '<i class="tecka"></i>' : '') . $h($jm ?: $ad) . ($jm ? ' <span class="meta">' . $h($ad) . '</span>' : '') . '</td><td><a href="' . $url . '">' . $h(ebs_mime_dekod_hl($m['hl']['subject'] ?? '') ?: '(bez předmětu)') . '</a>' . ($odp ? ' <span class="st ok">odpovězeno</span>' : '') . '</td><td class="meta" style="white-space:nowrap">' . $h($dat) . '</td></tr>';
        }
        if (!$vyb) echo '<tr><td colspan="3">Složka je prázdná.</td></tr>';
        echo '</table>';
        $stran = (int) ceil(count($vse) / $na);
        if ($stran > 1) { echo '<p class="per">'; for ($s = 1; $s <= $stran; $s++) echo '<a href="?co=posta&amp;slozka=' . rawurlencode($slozka) . '&amp;str=' . $s . '"' . ($s === $str ? ' class="on"' : '') . '>' . $s . '</a>'; echo '</p>'; }
        echo '</div>';
    } catch (Throwable $e) { echo '<div class="box c-cer">Chyba při čtení pošty: ' . $h($e->getMessage()) . '</div>'; }
}

function ps_detail($i, $n, $h, $slozka, $uid, $sl, $cs) {
    $i->vyber($slozka, false); $zprava = '';
    $raw = $i->zprava($uid, true);
    if ($raw === null) { echo '<div class="box">Zpráva nenalezena. <a href="?co=posta&amp;slozka=' . rawurlencode($slozka) . '">Zpět</a></div>'; return; }
    $o = ['text' => [], 'html' => [], 'prilohy' => [], 'hl' => []]; ebs_mime_rozloz($raw, $o); $hl = $o['hl'];
    [$jm, $ad] = ebs_adresa($hl['from'] ?? ''); $rt = isset($hl['reply-to']) ? ebs_adresa($hl['reply-to'])[1] : $ad;
    $predmet = ebs_mime_dekod_hl($hl['subject'] ?? '');
    $text = $o['text'] ? implode("\n\n", $o['text']) : ($o['html'] ? ebs_html_na_text(implode("\n", $o['html'])) : '');
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['odpovedet'])) {
        require_once __DIR__ . '/../posta.php';
        $komu = trim((string) ($_POST['komu'] ?? '')); $pr = trim((string) ($_POST['predmet'] ?? '')); $tx = trim(str_replace("\r", '', (string) ($_POST['text'] ?? '')));
        if (!ko_csrf_ok()) $zprava = 'Platnost formuláře vypršela, zkuste to znovu.';
        elseif (!filter_var($komu, FILTER_VALIDATE_EMAIL) || $tx === '') $zprava = 'Vyplňte adresu a text odpovědi.';
        else {
            if (!empty($_POST['citovat'])) { $d = strtotime($hl['date'] ?? ''); $tx .= "\n\n" . ($d ? date('j. n. Y H:i', $d) . ', ' : '') . ($jm ?: $ad) . " napsal(a):\n" . preg_replace('/^/m', '> ', $text); }
            $mid = trim($hl['message-id'] ?? '');
            $err = ebs_posli_mail($komu, $pr, $tx, '', ['in_reply_to' => $mid, 'references' => trim($hl['references'] ?? ''), 'prosty' => true]);
            if ($err) $zprava = 'Odpověď se nepodařilo odeslat: ' . $err;
            else {
                $i->priznak($uid, '\\Answered');
                $ods = null; foreach ($sl as $s) if (stripos($s['flag'], '\\Sent') !== false) $ods = $s['jm'];
                if (!$ods) foreach ($sl as $s) if (preg_match('/sent|odeslan/i', $s['jm'])) $ods = $s['jm'];
                $ulozeno = $ods && !empty($GLOBALS['ebs_posledni_mime']) && $i->pridej($ods, $GLOBALS['ebs_posledni_mime']);
                $zprava = 'Odpověď odešla na ' . $komu . '.' . ($ulozeno ? ' Kopie je ve složce odeslané pošty.' : '');
            }
        }
    }
    if ($zprava) echo '<div class="ok-msg">' . $h($zprava) . '</div>';
    $d = strtotime($hl['date'] ?? '');
    $autolink = function ($t) use ($h) { return preg_replace('~(https?://[^\s<>"]+[^\s<>".,;:!?)\]])~u', '<a href="$1" target="_blank" rel="noopener noreferrer">$1</a>', $h($t)); };
    echo '<p><a href="?co=posta&amp;slozka=' . rawurlencode($slozka) . '">← Zpět na seznam</a></p><div class="box mail"><h2>' . $h($predmet ?: '(bez předmětu)') . '</h2>'
        . '<p class="meta"><b>Od:</b> ' . $h($jm ? "$jm <$ad>" : $ad) . '<br><b>Komu:</b> ' . $h(ebs_mime_dekod_hl($hl['to'] ?? '')) . (isset($hl['cc']) ? '<br><b>Kopie:</b> ' . $h(ebs_mime_dekod_hl($hl['cc'])) : '') . '<br><b>Datum:</b> ' . $h($d ? date('j. n. Y H:i', $d) : '') . '</p>'
        . '<div class="mail-text">' . ($text !== '' ? $autolink($text) : '<span class="meta">(zpráva nemá text)</span>') . '</div>';
    if ($o['prilohy']) { echo '<p><b>Přílohy:</b> '; foreach ($o['prilohy'] as $k => $p) echo '<a class="btn-s" href="?co=posta&amp;slozka=' . rawurlencode($slozka) . '&amp;uid=' . $uid . '&amp;priloha=' . $k . '">📎 ' . $h($p['jm']) . ' <span class="meta">(' . max(1, round(strlen($p['data']) / 1024)) . ' kB)</span></a> '; echo '</p>'; }
    echo '</div>';
    $re = preg_match('/^(re|odp|aw)\s*:/i', $predmet) ? $predmet : 'Re: ' . $predmet;
    echo '<form method="post" class="box kf c-zel">' . $cs . '<h2 class="w">↩ Odpovědět</h2><label>Komu<input name="komu" type="email" value="' . $h($rt) . '"></label><label>Předmět<input name="predmet" value="' . $h($re) . '"></label>'
        . '<label class="w">Text<textarea name="text" rows="9">Dobrý den,' . "\n\n\n\n" . 'S pozdravem' . "\n" . 'tým E-Bezpečí</textarea></label><label class="w chk"><input type="checkbox" name="citovat" value="1" checked> Připojit původní zprávu</label>'
        . '<div class="w"><button name="odpovedet" value="1" onclick="return confirm(\'Odeslat odpověď?\')">Odeslat odpověď</button></div></form>';
}
