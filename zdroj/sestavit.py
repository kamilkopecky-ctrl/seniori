#!/usr/bin/env python3
"""Sestaví index.html ze šablony zdroj/sablona.html a textů v texty.json.

Spuštění (ze složky webu):  python3 zdroj/sestavit.py
"""
import html
import json
import re
import sys
from pathlib import Path

KOREN = Path(__file__).resolve().parent.parent
SABLONA = KOREN / 'zdroj' / 'sablona.html'
TEXTY = KOREN / 'texty.json'
VYSTUP = KOREN / 'index.html'

ZNACKA = re.compile(r'\{\{([a-z0-9@-]+(?:\.[a-z0-9-]+)?)\}\}')


def nacti_texty():
    try:
        return json.loads(TEXTY.read_text(encoding='utf-8'))
    except json.JSONDecodeError as e:
        sys.exit(f'Chyba v souboru texty.json na řádku {e.lineno}, sloupci {e.colno}: {e.msg}.\n'
                 'Nejčastěji chybí čárka na konci řádku nebo je v textu rovná uvozovka ". '
                 'Použijte místo ní české uvozovky „ a “.')


def main():
    texty = nacti_texty()
    sablona = SABLONA.read_text(encoding='utf-8')
    pouzite, chybejici = set(), []

    def v_atributu(pozice):
        # je značka uvnitř hodnoty atributu? (poslední < před ní není uzavřeno >)
        pred = sablona[:pozice]
        return pred.rfind('<') > pred.rfind('>')

    def nahrad(m):
        klic = m.group(1)
        if klic == '@texty-skriptu':
            data = {'skript': texty.get('skript', {}), 'kviz': texty.get('kviz-otazky', [])}
            js = json.dumps(data, ensure_ascii=False).replace('</', '<\\/')
            return f'<script>window.TEXTY = {js};</script>'
        sekce, _, polozka = klic.partition('.')
        hodnota = texty.get(sekce, {}).get(polozka)
        if hodnota is None:
            chybejici.append(klic)
            return m.group(0)
        pouzite.add(klic)
        return html.escape(hodnota, quote=True) if v_atributu(m.start()) else hodnota

    vysledek = ZNACKA.sub(nahrad, sablona)

    if chybejici:
        sys.exit('V souboru texty.json chybí tyto texty: ' + ', '.join(chybejici))

    nepouzite = [f'{s}.{k}' for s, obsah in texty.items()
                 if isinstance(obsah, dict) and s not in ('skript',)
                 for k in obsah if f'{s}.{k}' not in pouzite]
    if nepouzite:
        print('Upozornění: tyto texty se na stránce nepoužívají:', ', '.join(nepouzite))

    VYSTUP.write_text(vysledek, encoding='utf-8')
    print(f'Hotovo. Stránka index.html je sestavená ({len(pouzite)} textů).')


if __name__ == '__main__':
    main()
