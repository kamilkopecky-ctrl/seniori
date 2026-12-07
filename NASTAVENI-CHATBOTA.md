# Poradce E-Bezpečí (chatbot) – nastavení na serveru

Chatbot běží přes soubor `chat.php`. Prohlížeč návštěvníka posílá otázky na `chat.php` a ten je předá OpenAI.
**Klíč od OpenAI je jen na serveru, na stránku se nikdy nedostane.** Konverzace se nikam neukládají.

## Co je potřeba na serveru
- PHP 7.4 nebo novější s rozšířením **curl** (běžně je zapnuté).
- Apache, který respektuje soubor `data/.htaccess` (složka `data/` je z webu nepřístupná).
- Do složky `data/` musí PHP smět zapisovat (už teď tam zapisuje počítadlo návštěv; chatbot si tam vede počty dotazů kvůli limitům).

## Jak vložit klíč (jednou)
1. Na serveru ve složce `seniori/data/` zkopírujte soubor `chat-nastaveni.vzor.php` jako `chat-nastaveni.php`.
2. V souboru `chat-nastaveni.php` vložte klíč mezi uvozovky: `'klic' => 'sk-…',`
3. Hotovo. Při dalších aktualizacích webu se soubor `chat-nastaveni.php` nepřepisuje (v balíčku není).

Klíč nikomu neposílejte, nevkládejte ho do chatu ani do jiných souborů webu.
Místo souboru lze klíč nastavit i jako proměnnou prostředí serveru `OPENAI_API_KEY`.

## Ochrana před zneužitím a vysokým účtem
- Jeden návštěvník smí položit nejvýš 30 otázek za hodinu (`dotazu_za_hodinu`).
- Celý web smí za den položit nejvýš 2000 otázek (`dotazu_za_den_celkem`).
- Doporučení: v účtu OpenAI (Settings → Limits) nastavte i měsíční limit útraty.
- Model je `gpt-4o-mini` (levný a rychlý). Lze změnit v `chat-nastaveni.php`.

## Co chatbot smí a nesmí
Pokyny pro chatbota jsou v souboru `data/chat-pokyny.txt` (obyčejný text, lze upravovat).
Odpovídá jen na témata bezpečnosti, nežádá osobní údaje, při probíhajícím podvodu radí zavěsit, volat banku a policii 158 a odkazuje na www.napisnam.cz.

## Ochrana osobních údajů
Otázky návštěvníků zpracovává společnost OpenAI. Doporučujeme to uvést v zásadách ochrany osobních údajů webu E-Bezpečí. Pod oknem chatu je upozornění, ať návštěvníci nepíší čísla karet, PIN, hesla ani rodné číslo.
