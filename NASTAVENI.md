# Nastavení webu na serveru (config.php)

Vše, co běží na serveru, se nastavuje v jediném souboru **`config.php`** v kořeni webu (vedle `index.html`).
Každá volba má v souboru česky popsané, co dělá.

| Volba | Co dělá | Výchozí |
|---|---|---|
| `chat_zapnuto` | zapne nebo úplně skryje chatbota | `true` |
| `openai_klic` | klíč od OpenAI (začíná `sk-`) | prázdné |
| `openai_model` | model OpenAI | `gpt-4o-mini` |
| `max_delka_odpovedi` | nejdelší odpověď v tokenech | `600` |
| `teplota` | 0 = věcné odpovědi, 1 = volnější | `0.3` |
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

## Bezpečnost
- `config.php` je z webu nepřístupný (zakazuje to soubor `.htaccess`) a PHP z něj nic nevypíše.
- Konverzace se nikam neukládají; ve složce `data/chat-limity/` se ukládá jen počet dotazů (adresa návštěvníka je zahašovaná).
- V účtu OpenAI (Settings → Limits) si nastavte i měsíční limit útraty.
- Otázky návštěvníků zpracovává OpenAI – doporučujeme to uvést v zásadách ochrany osobních údajů.

## Při aktualizaci webu
`config.php` je v balíčku jen poprvé (verze 1.9.1). **Další balíčky ho neobsahují**, takže se vaše nastavení a klíč nepřepíšou. Pokud přibude nová volba, web použije výchozí hodnotu a v poznámce k verzi bude uvedeno, co si můžete do `config.php` doplnit.

## Co je potřeba na serveru
PHP 7.4 nebo novější s rozšířením curl, Apache s povoleným `.htaccess`, právo PHP zapisovat do složky `data/`.
