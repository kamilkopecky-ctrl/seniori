# E-Bezpečí pro seniory

Web **www.e-bezpeci.cz/seniori** – pomáháme seniorům pohybovat se na internetu a telefonu bezpečněji.
Připravuje Institut výzkumu a vzdělávání v oblasti digitálních technologií a kyberbezpečnosti, PdF UP Olomouc (projekt E-Bezpečí).

## Nahrávání na web
Po každém pushi do větve `main` GitHub Actions automaticky nahraje web přes FTP do kořene FTP účtu (účet ukazuje přímo do složky webu `/seniori`) (workflow `.github/workflows/deploy.yml`).
Na server se **nenahrává** `config.php` (nastavení a klíč OpenAI jsou jen na serveru), `data/pocitadlo.txt` (počet návštěv) ani pracovní soubory (`zdroj/`, `texty.txt`, `korektura.txt`, `*.md`).

## Soubory
- `index.html` – stránka (sestavuje se, neupravovat ručně)
- `texty.txt` – všechny texty webu; po úpravě spustit `python3 zdroj/sestavit.py`
- `zdroj/sablona.html`, `zdroj/sestavit.py`, `zdroj/korektura.py` – šablona a skripty
- `css/styl.css`, `js/skript.js`, `obrazky/`, `zvuk/`
- `novinky.json` – novinky od policie a body mapy podvodů (aktualizuje se týdně)
- `chat.php`, `nastaveni.php`, `config.php` – chatbot Poradce E-Bezpečí (nastavení viz `NASTAVENI.md`)
- `pocitadlo.php`, `data/` – počítadlo návštěv
- `CHANGELOG.md` – historie verzí
