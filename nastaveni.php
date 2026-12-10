<?php
// Načte config.php a doplní výchozí hodnoty. Sám nic nevypisuje.
// (Tento soubor neupravujte – vše se nastavuje v config.php.)
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) { http_response_code(404); exit; }

if (!ini_get('date.timezone') || date_default_timezone_get() === 'UTC') date_default_timezone_set('Europe/Prague');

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
        // Ukládání rozhovorů s chatbotem do databáze MySQL/MariaDB (výchozí: vypnuto)
        'chat_ukladat' => false,
        'chat_ukladat_dni' => 180,
        'db_host' => 'localhost',
        'db_jmeno' => '',
        'db_uzivatel' => '',
        'db_heslo' => '',
        'db_prefix' => 'seniori_',
        'admin_heslo' => '',
        // Odběr novinek e-mailem (potřebuje databázi výše)
        'odber_zapnuto' => true,
        'odber_potvrzovat' => false,   // true = posílat potvrzovací e-mail (až bude nastavené odesílání pošty)
        'odber_odesilatel' => 'seniori@e-bezpeci.cz',
        'web_adresa' => 'https://www.e-bezpeci.cz/seniori/',
        'vzkazy_zapnuto' => true,
        'vzkazy_prijemce' => '',        // kam posílat vzkazy z formuláře (prázdné = jen uložit do administrace)
        'smtp_host' => '', 'smtp_port' => 465, 'smtp_secure' => 'ssl', 'smtp_user' => '', 'smtp_pass' => '', 'smtp_from' => '', 'smtp_from_name' => 'E-Bezpečí pro seniory',
        'newsletter_slozka' => '',
        'rozesilka_odesilatel' => '',   // odpovědi na hromadné e-maily (prázdné = vzkazy_prijemce, jinak odber_odesilatel)
        'imap_host' => '', 'imap_port' => 993, 'imap_secure' => 'ssl', 'imap_user' => '', 'imap_pass' => '', 'imap_overit' => true, // čtení schránky v administraci (prázdné = stejné jako SMTP)
        'rozesilka_rozestup' => 4,      // sekund mezi jednotlivými e-maily (náhodně ±30 %)
        'rozesilka_pauza_po' => 10,     // po kolika e-mailech udělat delší pauzu
        'rozesilka_pauza' => 60,        // délka delší pauzy v sekundách
        'rozesilka_davka' => 10,        // kolik e-mailů se pošle najednou (pak krátká pauza)      // prázdné = hledá se složka newsletters vedle webu E-Bezpečí
    ];
    $soubor = __DIR__ . '/config.php';
    $vlastni = is_file($soubor) ? (require $soubor) : [];
    $n = array_merge($vychozi, is_array($vlastni) ? $vlastni : []);
    // klíč lze dát i do proměnné prostředí serveru
    if (!$n['openai_klic'] && getenv('OPENAI_API_KEY')) $n['openai_klic'] = getenv('OPENAI_API_KEY');
    return $n;
}

// Připojení k databázi (nebo null, když ukládání není zapnuté či databáze nejde)
function ebs_db() {
    static $db = false;
    if ($db !== false) return $db;
    $n = ebs_nastaveni(); $db = null;
    if (!$n['db_jmeno']) { $GLOBALS['ebs_db_chyba'] = ['nenastaveno', 'V config.php chybí db_jmeno.']; return $db; }
    if (!class_exists('PDO') || !in_array('mysql', PDO::getAvailableDrivers(), true)) { $GLOBALS['ebs_db_chyba'] = ['pdo', 'Na serveru chybí PHP rozšíření pdo_mysql.']; return $db; }
    try {
        $db = new PDO('mysql:host=' . $n['db_host'] . ';dbname=' . $n['db_jmeno'] . ';charset=utf8mb4', $n['db_uzivatel'], $n['db_heslo'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
        $t = ebs_tabulka(); $o = ebs_tabulka('odber');
        $db->exec("CREATE TABLE IF NOT EXISTS `$t` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            relace CHAR(16) NOT NULL,
            cas DATETIME NOT NULL,
            role ENUM('user','assistant') NOT NULL,
            text TEXT NOT NULL,
            model VARCHAR(60) NOT NULL DEFAULT '',
            INDEX (relace), INDEX (cas)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS `$o` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            email VARCHAR(190) NOT NULL UNIQUE,
            token CHAR(32) NOT NULL UNIQUE,
            stav ENUM('ceka','potvrzeno') NOT NULL DEFAULT 'ceka',
            prihlaseno DATETIME NOT NULL,
            potvrzeno DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci");
        $vz = ebs_tabulka('vzkazy');
        $db->exec("CREATE TABLE IF NOT EXISTS `$vz` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            cas DATETIME NOT NULL,
            zprava TEXT NOT NULL,
            email VARCHAR(190) NOT NULL DEFAULT '',
            stranka VARCHAR(80) NOT NULL DEFAULT '',
            vyrizeno TINYINT(1) NOT NULL DEFAULT 0,
            INDEX (cas)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci");
        $ko = ebs_tabulka('kontakty'); $ro = ebs_tabulka('rozesilky'); $rl = ebs_tabulka('rozesilky_log');
        $db->exec("CREATE TABLE IF NOT EXISTS `$ko` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            typ ENUM('organizace','skupina') NOT NULL DEFAULT 'organizace',
            nazev VARCHAR(255) NOT NULL,
            email VARCHAR(190) NOT NULL DEFAULT '',
            kraj VARCHAR(40) NOT NULL DEFAULT '',
            odkaz VARCHAR(500) NOT NULL DEFAULT '',
            sit VARCHAR(40) NOT NULL DEFAULT '',
            clenu VARCHAR(40) NOT NULL DEFAULT '',
            poznamka TEXT NULL,
            zdroj VARCHAR(500) NOT NULL DEFAULT '',
            stav ENUM('aktivni','odhlaseno','neplatny') NOT NULL DEFAULT 'aktivni',
            token CHAR(32) NOT NULL,
            vytvoreno DATETIME NOT NULL,
            naposledy DATETIME NULL,
            INDEX (typ), INDEX (email), UNIQUE (token)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS `$ro` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            vytvoreno DATETIME NOT NULL,
            predmet VARCHAR(255) NOT NULL,
            text MEDIUMTEXT NOT NULL,
            odpovedet VARCHAR(190) NOT NULL DEFAULT '',
            popis VARCHAR(255) NOT NULL DEFAULT ''
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS `$rl` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            rozesilka INT UNSIGNED NOT NULL,
            kontakt INT UNSIGNED NOT NULL,
            email VARCHAR(190) NOT NULL,
            stav ENUM('ceka','odeslano','chyba') NOT NULL DEFAULT 'ceka',
            cas DATETIME NULL,
            chyba VARCHAR(255) NOT NULL DEFAULT '',
            INDEX (rozesilka, stav)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci");
        $se = ebs_tabulka('seznamy'); $sc = ebs_tabulka('seznamy_clenove'); $pr = ebs_tabulka('prispevky');
        $db->exec("CREATE TABLE IF NOT EXISTS `$se` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nazev VARCHAR(190) NOT NULL,
            popis VARCHAR(500) NOT NULL DEFAULT '',
            vytvoreno DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS `$sc` (
            seznam INT UNSIGNED NOT NULL,
            kontakt INT UNSIGNED NOT NULL,
            pridano DATETIME NOT NULL,
            PRIMARY KEY (seznam, kontakt), INDEX (kontakt)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci");
        $db->exec("CREATE TABLE IF NOT EXISTS `$pr` (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            kontakt INT UNSIGNED NOT NULL,
            cas DATETIME NOT NULL,
            tema VARCHAR(255) NOT NULL DEFAULT '',
            text TEXT NULL,
            odkaz VARCHAR(500) NOT NULL DEFAULT '',
            poznamka VARCHAR(500) NOT NULL DEFAULT '',
            INDEX (kontakt, cas)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci");
        // Doplnění sloupců do starších tabulek (funguje v MySQL i MariaDB)
        ebs_doplnit_sloupce($db, $ro, ['nazev' => "VARCHAR(190) NOT NULL DEFAULT ''", 'seznam' => 'INT UNSIGNED NULL', 'stav' => "VARCHAR(20) NOT NULL DEFAULT 'koncept'", 'upraveno' => 'DATETIME NULL']);
        $st = ebs_tabulka('stat');
        $db->exec("CREATE TABLE IF NOT EXISTS `$st` (
            den DATE NOT NULL,
            hodina TINYINT UNSIGNED NOT NULL DEFAULT 0,
            klic VARCHAR(40) NOT NULL,
            pocet INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (den, hodina, klic), INDEX (klic, den)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_czech_ci");
    } catch (Throwable $e) {
        error_log('E-Bezpečí: databáze nejde: ' . $e->getMessage()); $db = null;
        $kod = ($e instanceof PDOException && isset($e->errorInfo[1])) ? $e->errorInfo[1] : (preg_match('/\[(\d{4})\]/', $e->getMessage(), $m) ? $m[1] : $e->getCode());
        $GLOBALS['ebs_db_chyba'] = ['chyba-' . $kod, $e->getMessage()];
    }
    return $db;
}
function ebs_doplnit_sloupce($db, $tab, $sloupce) {
    try {
        $je = []; foreach ($db->query("SHOW COLUMNS FROM `$tab`") as $r) $je[$r['Field']] = 1;
        foreach ($sloupce as $s => $def) if (!isset($je[$s])) $db->exec("ALTER TABLE `$tab` ADD COLUMN `$s` $def");
    } catch (Throwable $e) { error_log('E-Bezpečí: sloupce ' . $tab . ': ' . $e->getMessage()); }
}

function ebs_tabulka($co = 'chat') {
    $p = preg_replace('/[^a-zA-Z0-9_]/', '', (string) ebs_nastaveni()['db_prefix']);
    $m = ['odber' => 'odber', 'stat' => 'statistiky', 'vzkazy' => 'vzkazy', 'kontakty' => 'kontakty', 'rozesilky' => 'rozesilky', 'rozesilky_log' => 'rozesilky_log', 'seznamy' => 'seznamy', 'seznamy_clenove' => 'seznamy_clenove', 'prispevky' => 'prispevky'];
    return $p . ($m[$co] ?? 'chat_zpravy');
}

// Denní statistika (počítadla po dnech). Bez databáze nedělá nic.
function ebs_stat($klic, $o = 1) {
    $db = ebs_db(); if (!$db) return;
    try { $t = ebs_tabulka('stat'); $q = $db->prepare("INSERT INTO `$t` (den, hodina, klic, pocet) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE pocet = pocet + VALUES(pocet)"); $q->execute([date('Y-m-d'), (int) date('G'), substr((string) $klic, 0, 40), (int) $o]); } catch (Throwable $e) {}
}

// Z textu odstraní čísla karet, rodná čísla, kódy, e-maily a telefony, než se uloží
function ebs_anonymizuj($t) {
    $t = preg_replace('/\b(?:\d[ -]?){13,19}\b/u', '[číslo karty]', $t);
    $t = preg_replace('/\b\d{6}\s*\/?\s*\d{3,4}\b/u', '[rodné číslo]', $t);
    $t = preg_replace('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/u', '[e-mail]', $t);
    $t = preg_replace('/(?:\+?420[ ]?)?\b\d{3}[ ]?\d{3}[ ]?\d{3}\b/u', '[telefon]', $t);
    $t = preg_replace('/\b\d{4,8}\b/u', '[číslo]', $t);
    return $t;
}
