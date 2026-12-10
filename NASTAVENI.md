# Nastavení webu na serveru (config.php)

Vše, co běží na serveru, se nastavuje v jediném souboru **`config.php`** v kořeni webu (vedle `index.html`).
Každá volba má v souboru česky popsané, co dělá.

| Volba | Co dělá | Výchozí |
|---|---|---|
| `chat_zapnuto` | zapne nebo úplně skryje chatbota | `true` |
| `openai_klic` | klíč od OpenAI (začíná `sk-`) | prázdné |
| `openai_model` | model OpenAI (`gpt-6.1-terra`, `gpt-6.1-sol`, `gpt-6-luna`, případně starší `gpt-4o-mini`) | `gpt-6.1-terra` |
| `premysleni` | jak dlouho model přemýšlí: `none`, `low`, `medium`, `high` | `low` |
| `max_delka_odpovedi` | nejvyšší počet tokenů na odpověď včetně přemýšlení | `2000` |
| `teplota` | jen pro starší modely gpt-4o: 0 = věcně, 1 = volněji | `0.3` |
| `max_delka_otazky` | nejdelší otázka ve znacích | `1500` |
| `pamet_zprav` | kolik předchozích zpráv si chatbot pamatuje | `12` |
| `dotazu_za_hodinu` | limit otázek na jednoho návštěvníka za hodinu | `30` |
| `dotazu_za_den_celkem` | limit otázek celého webu za den | `2000` |
| `pokyny_soubor` | textový soubor s pokyny pro chatbota | `data/chat-pokyny.txt` |
| `pocitadlo_zapnuto` | zapne nebo vypne počítadlo návštěv v patičce | `true` |
| `pocitadlo_minut` | po kolika minutách se tentýž prohlížeč započítá znovu | `30` |

## Jak vložit klíč
1. Otevřete na serveru soubor `seniori/config.php`.
2. Vložte klíč mezi uvozovky: `'openai_klic' => 'sk-…',`
3. Uložte. Změna platí hned (nejpozději do pár sekund).

Klíč nikomu neposílejte a nevkládejte ho do chatu ani do jiných souborů. Místo souboru lze klíč nastavit i jako proměnnou prostředí serveru `OPENAI_API_KEY`.

## Kolik to stojí
Model `gpt-6.1-terra` stojí 1 $ za milion vstupních a 5 $ za milion výstupních tokenů (stav 12/2026). Jedna otázka s odpovědí vychází zhruba na 0,004 $, tedy asi 0,1 Kč. Při denním limitu 2000 otázek je nejvyšší možná útrata asi 8 $ (cca 190 Kč) za den; běžně bude mnohem nižší.

## Bezpečnost
- `config.php` je z webu nepřístupný (zakazuje to soubor `.htaccess`) a PHP z něj nic nevypíše.
- Konverzace se nikam neukládají; ve složce `data/chat-limity/` se ukládá jen počet dotazů (adresa návštěvníka je zahašovaná).
- V účtu OpenAI (Settings → Limits) si nastavte i měsíční limit útraty.
- Otázky návštěvníků zpracovává OpenAI – doporučujeme to uvést v zásadách ochrany osobních údajů.

## Při aktualizaci webu
**Balíčky webu `config.php` neobsahují**, takže se vaše nastavení a klíč nepřepíšou. Pokud přibude nová volba, web použije výchozí hodnotu a v poznámce k verzi bude uvedeno, co si můžete do `config.php` doplnit.

## Co je potřeba na serveru
PHP 7.4 nebo novější s rozšířením curl, Apache s povoleným `.htaccess`, právo PHP zapisovat do složky `data/`.

## Databáze, ukládání rozhovorů, odběr novinek a administrace (od verze 1.29)

Do `config.php` doplňte (hodnoty podle vašeho hostingu; prefix tabulek si zvolte, aby se nepletly s ostatními tabulkami v databázi):

```php
    // Databáze MySQL/MariaDB
    'db_host' => 'localhost',
    'db_jmeno' => 'nazev_databaze',
    'db_uzivatel' => 'uzivatel',
    'db_heslo' => 'heslo',
    'db_prefix' => 'seniori_',        // tabulky: seniori_chat_zpravy, seniori_odber

    // Ukládat rozhovory s chatbotem? (anonymizovaně, bez IP; čísla karet, RČ, telefony, e-maily a kódy se mažou)
    'chat_ukladat' => true,
    'chat_ukladat_dni' => 180,         // starší rozhovory se samy mažou

    // Odběr novinek e-mailem (formulář v kapitole Novinky)
    'odber_zapnuto' => true,
    'odber_potvrzovat' => false,   // true až bude funkční odesílání pošty (SMTP)
    'odber_odesilatel' => 'seniori@e-bezpeci.cz',   // adresa na vaší doméně, ze které se posílá potvrzení
    'web_adresa' => 'https://www.e-bezpeci.cz/seniori/',

    // Administrace: www.e-bezpeci.cz/seniori/admin/ (bez hesla je vypnutá)
    'admin_heslo' => 'dlouhe-silne-heslo',
```

Tabulky se vytvoří samy při prvním použití. Administrace ukazuje rozhovory (s hledáním) a odběratele; potvrzené odběratele lze stáhnout jako CSV i s odkazem na odhlášení pro každý e-mail (do hromadného e-mailu vložte ke každému příjemci jeho odkaz).

Potvrzovací e-mail se posílá PHP funkcí `mail()`. Pokud nechodí, ověřte u hostingu odesílání pošty a SPF/DKIM pro adresu odesílatele.
Když je ukládání rozhovorů zapnuté, chat to návštěvníkům sám oznámí v upozornění nad konverzací.

## Vzkazy z webu (formulář na stránce Zdroje)

Formulář posílá vzkazy do `vzkaz.php`. Vzkazy se ukládají do databáze (administrace → **Vzkazy z webu**). Aby chodily i e-mailem, vyplňte v `config.php`:

```php
'vzkazy_prijemce' => 'redakce@e-bezpeci.cz',
```

E-mail se odesílá stejně jako na webu E-Bezpečí:
1. vlastní SMTP z `config.php` (`smtp_host`, `smtp_port`, `smtp_secure`, `smtp_user`, `smtp_pass`, `smtp_from`), přes přibalený PHPMailer ve složce `lib/`,
2. když SMTP vyplněné není, použije se SMTP systému newsletterů E-Bezpečí na stejném hostingu (složka `newsletters` vedle webu; jinou cestu lze zadat v `newsletter_slozka`),
3. nakonec PHP `mail()`.

## Kontakty a hromadný e-mail (administrace)

- **Kontakty:** seniorské organizace (s e-mailem) a skupiny na sociálních sítích. Tlačítko „Doplnit výchozí kontakty“ načte seznam z `data/kontakty-vychozi.json` (přidá jen ty, které v databázi ještě nejsou). Kontakty jde přidávat, upravovat, mazat, filtrovat podle kraje, nahrát z CSV a stáhnout jako CSV.
- **Hromadný e-mail:** jde jen organizacím s aktivním e-mailem (volitelně podle krajů). Každý příjemce dostane vlastní e-mail s patičkou a odkazem na odhlášení (`kontakty.php`). Nejdřív si pošlete zkušební e-mail. Odesílá se po dávkách (`rozesilka_davka`, výchozí 10) přes stejné SMTP jako vzkazy; když se odesílání přeruší, dokončí se tlačítkem „Pokračovat“ v historii.
- Odpovědi chodí na `rozesilka_odesilatel` (když je prázdné, na `vzkazy_prijemce`, jinak na `odber_odesilatel`).


## Pošta v administraci (čtení schránky)

Záložka **Pošta** čte schránku přes IMAP – bez přihlašování do webmailu. Ukáže složky (doručená, odeslaná, spam…), zprávy, přílohy ke stažení a umí na zprávu odpovědět (odpověď odejde přes SMTP a uloží se do odeslané pošty).

Používá stejné jméno a heslo jako odesílání (`smtp_user`, `smtp_pass`) a stejný server (`smtp_host`) na portu 993. Když je server pro příjem pošty jiný, doplňte do `config.php`:

```php
'imap_host' => 'imap.e-bezpeci.cz',
'imap_port' => 993,
'imap_secure' => 'ssl',      // 'ssl' (port 993) nebo 'tls' (port 143)
// 'imap_user' => '…', 'imap_pass' => '…',   // jen když se liší od SMTP
```

Otevřená zpráva se ve schránce označí jako přečtená, nic se nemaže.

## Seznamy a rozesílky

- **E-mailové kontakty** – organizace s e-mailem. **Sociální sítě** – skupiny na Facebooku (správa skupin je dole na stránce).
- **Seznamy** – skupiny příjemců (např. „Krajské rady seniorů“). Kontakty se přidávají podle kraje/hledání nebo ručním výběrem.
- **Hromadné e-maily** – rozesílka = seznam + předmět + text. Uloží se jako koncept, pošlete si zkoušku a rozešlete. Když seznam později doplníte, rozesílka ukáže „Doposlat N novým adresám“ – nikdo nedostane e-mail dvakrát.
- **Pomocník pro psaní** u rozesílky napíše nebo upraví e-mail podle zadání (používá `openai_klic` a `openai_model` jako chatbot).
- Kontakt, který se odhlásí odkazem v patičce, má značku **odhlášený** a žádná rozesílka mu už nic nepošle (i když je v seznamu).

## Sociální sítě – evidence příspěvků

U každé skupiny je vidět, kdy jsme do ní naposledy psali a o čem. Záznam se přidá formulářem „Zapsat příspěvek“ (přímý odkaz `admin/?co=skupiny&zapsat=ID`). Dole na stránce je hotový prompt pro Claude v Chromu, který připraví příspěvek, po schválení ho vkládá do skupin a každé vložení zapíše.

### Tempo rozesílání (proti spamu)

```php
'rozesilka_rozestup' => 1,    // sekund mezi e-maily
'rozesilka_pauza_po' => 10,   // po kolika e-mailech delší pauza
'rozesilka_pauza' => 60,      // délka pauzy v sekundách
```
76 e-mailů tak trvá asi 9 minut (7 pauz po minutě). Stránku s průběhem je potřeba nechat otevřenou; když se zavře, odesílání se dokončí tlačítkem „Pokračovat“.
