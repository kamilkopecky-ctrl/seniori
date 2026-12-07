<?php
// Anonymní statistika: které kapitoly a funkce lidé používají (jen počty po dnech, nic o lidech).
require __DIR__ . '/nastaveni.php';
header('Cache-Control: no-store');
$k = (string) ($_GET['k'] ?? '');
$povolene = ['uvod','podvody','ukazky','telefon','ai','pripady','dezinformace','kviz','novinky','slovnicek','pomoc',
             'kviz-hotovo','telefonat-prehran','hlas-pusten','napoveda','lupa','chat-otevren','hledani'];
if (in_array($k, $povolene, true) && !empty(ebs_nastaveni()['db_jmeno'])) {
    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    if (!preg_match('/bot|crawl|spider|slurp|preview/', $ua)) ebs_stat('k-' . $k);
}
http_response_code(204);
