# Jak upravit texty webu

Všechny texty webu E-Bezpečí pro seniory jsou v jednom souboru **`texty.json`**.

## Postup

1. Otevřete `texty.json` v jakémkoli textovém editoru (například Poznámkový blok, VS Code).
2. Najděte text, který chcete změnit. Nejrychleji pomocí hledání (Ctrl+F).
3. Přepište jen text v uvozovkách vpravo od dvojtečky. Název vlevo (například `"004-p"`) neměňte.
4. Uložte soubor.
5. Ve složce webu spusťte: `python3 zdroj/sestavit.py`
6. Na server nahrajte nový `index.html` (a `texty.json`, aby zůstal aktuální).

## Jak je soubor uspořádaný

Texty jsou rozdělené podle částí webu, ve stejném pořadí, v jakém je čtete na stránce:

| Část v souboru | Co obsahuje |
|---|---|
| `hlavicka-stranky` | název v záložce prohlížeče a popis pro vyhledávače |
| `horni-lista` | logo, podtitul, přepínač režimu, velikost písma |
| `uvod` | přivítání, tři kroky, dlaždice, omyly, rady pro blízké, časté otázky, čísla pomoci |
| `podvody` | 15 triků podvodníků |
| `ukazky` | podvodné zprávy a varovné znaky |
| `telefon` | podvodný telefonát a tajné slovo |
| `ai` | umělá inteligence a falešná videa |
| `pripady` | skutečné případy |
| `dezinformace` | pět otázek k ověření zprávy |
| `kviz` | úvod ke kvízu |
| `pomoc` | postup, když se to stalo, kontakty a zdroje |
| `paticka` | autor webu, verze, poznámka |
| `kviz-otazky` | otázky kvízu: situace, zpráva, zda jde o podvod (`true` / `false`) a vysvětlení |
| `skript` | krátké hlášky, které se mění při klikání (tlačítka kvízu, nápověda, počítadlo) |

## Na co si dát pozor

- **Uvozovky uvnitř textu** pište jako české „takto“. Rovná uvozovka `"` soubor rozbije.
- **Čárky na konci řádků** nechte tak, jak jsou.
- **Značky v textu** jako `<b>…</b>` (tučně) nebo `<a href="…">…</a>` (odkaz) můžete ponechat, upravit nebo přidat.
- V textech skriptu jsou zástupné značky ve složených závorkách, například `{cislo}` a `{celkem}`. Ty nechte, doplní se do nich čísla.

Když v souboru uděláte chybu, sestavovací skript vám napíše, na kterém řádku je.
