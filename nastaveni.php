<?php
// Načte config.php a doplní výchozí hodnoty. Sám nic nevypisuje.
// (Tento soubor neupravujte – vše se nastavuje v config.php.)
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) { http_response_code(404); exit; }

function ebs_nastaveni() {
    static $n = null;
    if ($n !== null) return $n;
    $vychozi = [
        'chat_zapnuto' => true,
        'openai_klic' => '',
        'openai_model' => 'gpt-6.1-terra',
        'premysleni' => 'low',
        'max_delka_odpovedi' => 2000,
        'teplota' => 0.3,
        'max_delka_otazky' => 1500,
        'pamet_zprav' => 12,
        'dotazu_za_hodinu' => 30,
        'dotazu_za_den_celkem' => 2000,
        'pokyny_soubor' => 'data/chat-pokyny.txt',
        'pocitadlo_zapnuto' => true,
        'pocitadlo_minut' => 30,
    ];
    $soubor = __DIR__ . '/config.php';
    $vlastni = is_file($soubor) ? (require $soubor) : [];
    $n = array_merge($vychozi, is_array($vlastni) ? $vlastni : []);
    // klíč lze dát i do proměnné prostředí serveru
    if (!$n['openai_klic'] && getenv('OPENAI_API_KEY')) $n['openai_klic'] = getenv('OPENAI_API_KEY');
    return $n;
}
