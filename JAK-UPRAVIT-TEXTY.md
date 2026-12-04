# Jak upravit texty webu

Všechny texty webu E-Bezpečí pro seniory jsou v souboru **`texty.txt`**. Otevřete ho v jakémkoli textovém editoru, třeba v Poznámkovém bloku nebo ve Wordu (uložte ho pak znovu jako prostý text v kódování UTF-8).

## Jak soubor vypadá

```
=== KAPITOLA 1: DRUHY PODVODŮ ===

--- Trik 1 ---

[podvody.007-text] NÁZEV KARTY
Falešný bankéř chce vaše úspory

[podvody.008-p] TEXT
Volá „bezpečnostní oddělení banky“. …
```

- **Řádek v hranatých závorkách** říká, kde text na webu je a co je zač (nadpis, text, tlačítko, příklad…). Ten neměňte.
- **Pod ním je samotný text.** Ten opravujte. Může pokračovat na více řádcích, texty od sebe odděluje prázdný řádek.
- Řádky s `===`, `---` a `#` slouží jen k orientaci.

## Značky v textu

| Značka | Význam |
|---|---|
| `**slovo**` | tučné písmo |
| `_slovo_` | barevně odlišené slovo (v názvu webu) |
| `[text](https://…)` | odkaz: text v závorce je vidět, adresa ne |
| `[[1: text]]` | varovný znak číslo 1 v ukázce podvodu |
| `{Od:}` | popisek v hlavičce e-mailu |
| `{cislo}`, `{celkem}` | sem web sám doplní čísla (jen v hláškách) |

## Na co si dát pozor

- **PŘÍKLAD** je ukázka podvodné zprávy nebo rozhovoru. Nátlak, vykřičníky a podivné adresy jsou v ní záměrně.
- **POPIS OBRÁZKU** a **POPIS PRO NEVIDOMÉ** na stránce nejsou vidět, předčítá je čtečka pro nevidomé.
- U otázek kvízu pište do **SPRÁVNÉ ODPOVĚDI** jen „podvod“, nebo „v pořádku“.

## Po korektuře

Ve složce webu spusťte `python3 zdroj/sestavit.py`. Skript ze souboru `texty.txt` a šablony `zdroj/sablona.html` vytvoří nový `index.html`. Když v souboru něco chybí, napíše, na kterém řádku. Pak nahrajte `index.html` na server.
