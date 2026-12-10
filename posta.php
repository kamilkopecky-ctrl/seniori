<?php
// Odesílání e-mailů. Stejné pořadí jako na webu E-Bezpečí:
// 1) vlastní SMTP z config.php (smtp_host, smtp_user, …) přes přibalený PHPMailer (lib/PHPMailer),
// 2) SMTP systému newsletterů E-Bezpečí na stejném hostingu (jeho config.php + config.local.php, sekce 'mail', třída Mailer),
// 3) PHP mail().
// Vrací null = odesláno, jinak popis chyby (jen do logu, nikdy návštěvníkovi).
require_once __DIR__ . '/nastaveni.php';

function ebs_newsletter_slozka() {
    $n = ebs_nastaveni(); $doc = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    foreach (array_filter([(string) $n['newsletter_slozka'], $doc . '/newsletters', dirname(__DIR__) . '/newsletters', dirname(__DIR__, 2) . '/newsletters']) as $d)
        if (@is_file($d . '/config.php') && @is_file($d . '/lib/Mailer.php')) return $d;
    return null;
}
class EbsPostaLog { public $last = ''; public function __call($m, $a) { $c = $a[1] ?? []; if (is_array($c)) $this->last = (string) ($c['error'] ?? $c['message'] ?? $this->last); } }

// Prostý text -> jednoduché HTML (odstavce, klikací odkazy).
function ebs_text_na_html($text) {
    $h = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    $h = preg_replace('~(https?://[^\s<]+[^\s<.,;:!?)\]])~u', '<a href="$1" style="color:#1E5AA8">$1</a>', $h);
    return '<div style="font:16px/1.6 Arial,Helvetica,sans-serif;color:#16233a;max-width:640px">' . nl2br($h) . '</div>';
}

function ebs_posli_mail($komu, $predmet, $text, $odpovedet = '', $extra = []) {
    $GLOBALS['ebs_posledni_mime'] = '';
    $n = ebs_nastaveni();
    $html = ebs_text_na_html($text);
    // 1) vlastní SMTP
    if ($n['smtp_host'] !== '' && $n['smtp_user'] !== '') {
        foreach (['Exception', 'PHPMailer', 'SMTP'] as $f) require_once __DIR__ . '/lib/PHPMailer/' . $f . '.php';
        $m = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $m->isSMTP(); $m->Host = $n['smtp_host']; $m->Port = (int) $n['smtp_port'] ?: 465; $m->SMTPAuth = true; $m->AuthType = 'LOGIN';
            $m->Username = $n['smtp_user']; $m->Password = $n['smtp_pass'];
            $m->SMTPSecure = $n['smtp_secure'] === 'tls' ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS : ($n['smtp_secure'] === 'none' ? '' : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS);
            if ($n['smtp_secure'] === 'none') $m->SMTPAutoTLS = false;
            $m->Timeout = 20; $m->CharSet = 'UTF-8'; $m->Encoding = 'base64';
            $m->setFrom($n['smtp_from'] ?: $n['smtp_user'], $n['smtp_from_name']); $m->addAddress($komu);
            if ($odpovedet !== '') $m->addReplyTo($odpovedet);
            if (!empty($extra['in_reply_to'])) { $m->addCustomHeader('In-Reply-To', $extra['in_reply_to']); $m->addCustomHeader('References', trim(($extra['references'] ?? '') . ' ' . $extra['in_reply_to'])); }
            $m->XMailer = ' ';   // bez hlavičky „X-Mailer: PHPMailer“ (typický znak hromadné pošty)
            if (!empty($extra['prosty'])) { $m->Subject = $predmet; $m->isHTML(false); $m->Encoding = '8bit'; $m->Body = str_replace("\n", "\r\n", str_replace("\r", '', $text)); }
            else { $m->Subject = $predmet; $m->isHTML(true); $m->Body = $html; $m->AltBody = $text; }
            $m->send();
            $GLOBALS['ebs_posledni_mime'] = $m->getSentMIMEMessage();
            return null;
        } catch (Throwable $e) { return 'SMTP ' . $n['smtp_host'] . ' – ' . ($m->ErrorInfo ?: $e->getMessage()); }
    }
    // 2) SMTP newsletterů E-Bezpečí
    $err = null;
    if ($d = ebs_newsletter_slozka()) {
        try {
            $nacti = function ($f) { return is_file($f) ? include $f : null; };
            $c = $nacti($d . '/config.php'); $l = $nacti($d . '/config.local.php');
            if (is_array($c) && is_array($l)) $c = array_replace_recursive($c, $l);
            if (is_array($c['mail'] ?? null)) {
                if (!class_exists('Mailer', false)) require_once $d . '/lib/Mailer.php';
                $log = new EbsPostaLog();
                if ((new Mailer($c['mail'], $log))->send($komu, $predmet, $html, $text)) return null;
                $err = 'SMTP newsletteru neodeslalo' . ($log->last !== '' ? ' (' . $log->last . ')' : '');
            } else $err = 'V konfiguraci newsletteru chybí sekce mail';
        } catch (Throwable $e) { $err = 'SMTP newsletteru: ' . $e->getMessage(); }
        error_log('E-Bezpečí pro seniory, pošta: ' . $err);
    }
    // 3) PHP mail()
    $od = (string) $n['odber_odesilatel'];
    $h = 'From: =?UTF-8?B?' . base64_encode('E-Bezpečí pro seniory') . "?= <$od>\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\nMIME-Version: 1.0" . ($odpovedet !== '' ? "\r\nReply-To: $odpovedet" : '');
    $ok = function_exists('mail') && @mail($komu, '=?UTF-8?B?' . base64_encode($predmet) . '?=', $text, $h, '-f' . $od);
    return $ok ? null : ($err ?: 'PHP mail() selhalo');
}
