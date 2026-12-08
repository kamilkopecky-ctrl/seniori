#!/usr/bin/env python3
"""Sestaví index.html ze šablony zdroj/sablona.html a textů v texty.txt.

Spuštění (ze složky webu):  python3 zdroj/sestavit.py
"""
import html
import json
import re
import sys
from pathlib import Path

KOREN = Path(__file__).resolve().parent.parent
SABLONA = KOREN / 'zdroj' / 'sablona.html'
TEXTY = KOREN / 'texty.txt'
VYSTUP = KOREN / 'index.html'

ZNACKA = re.compile(r'\{\{([a-z0-9@-]+(?:\.[a-z0-9-]+)?)\}\}')
HLAVICKA = re.compile(r'^\[([a-z0-9-]+\.[a-z0-9-]+)\](.*)$')


def nacti_texty():
    """Přečte texty.txt: řádek [klic] ROLE, pod ním text až do prázdného řádku."""
    texty, klic, radky, cisla_radku = {}, None, [], {}

    def uloz():
        if klic is not None:
            if not radky:
                sys.exit(f'V souboru texty.txt chybí text pod řádkem [{klic}] (řádek {cisla_radku[klic]}).')
            texty[klic] = ' '.join(r.strip() for r in radky)

    for cislo, radek in enumerate(TEXTY.read_text(encoding='utf-8').splitlines(), 1):
        m = HLAVICKA.match(radek.strip())
        if m:
            uloz()
            klic, radky = m.group(1), []
            if klic in texty:
                sys.exit(f'Text [{klic}] je v souboru texty.txt dvakrát (řádek {cislo}).')
            cisla_radku[klic] = cislo
            continue
        prazdny = not radek.strip() or radek.lstrip().startswith(('===', '---', '#'))
        if prazdny:
            uloz()
            klic, radky = None, []
            continue
        if klic is not None:
            radky.append(radek)
    uloz()
    return texty, cisla_radku


def na_html(text):
    """Převede značky z textového souboru na HTML."""
    h = html.escape(text, quote=False)
    h = re.sub(r'\*\*(.+?)\*\*', r'<b>\1</b>', h)
    h = re.sub(r'\[\[(\d+): (.+?)\]\]', r'<mark class="flag" data-n="\1">\2</mark>', h)
    h = re.sub(r'\[([^\[\]]+)\]\((https?://[^)\s]+)\)', r'<a href="\2" rel="noopener" target="_blank">\1</a>', h)
    h = re.sub(r'\{([^{}]+)\}', r'<span class="lbl">\1</span>', h)
    h = re.sub(r'(?<![\w])_(.+?)_(?![\w])', r'<span>\1</span>', h)
    return h


def main():
    texty, cisla_radku = nacti_texty()
    sablona = SABLONA.read_text(encoding='utf-8')
    pouzite, chybejici = set(), []

    kviz = []
    i = 1
    while f'kviz-otazky.{i}-situace' in texty:
        odpoved = texty.get(f'kviz-otazky.{i}-odpoved', '').strip().lower()
        if odpoved not in ('podvod', 'v pořádku'):
            sys.exit(f'U otázky kvízu {i} musí být SPRÁVNÁ ODPOVĚĎ „podvod“, nebo „v pořádku“ '
                     f'(řádek {cisla_radku.get(f"kviz-otazky.{i}-odpoved", "?")}).')
        kviz.append({'situace': texty[f'kviz-otazky.{i}-situace'], 'zprava': texty[f'kviz-otazky.{i}-zprava'],
                     'je-podvod': odpoved == 'podvod', 'vysvetleni': texty[f'kviz-otazky.{i}-vysvetleni']})
        for c in ('situace', 'zprava', 'odpoved', 'vysvetleni'):
            pouzite.add(f'kviz-otazky.{i}-{c}')
        i += 1
    kviz_hoaxy = []
    i = 1
    while f'kviz-hoaxy.{i}-situace' in texty:
        odpoved = texty.get(f'kviz-hoaxy.{i}-odpoved', '').strip().lower()
        if odpoved not in ('hoax', 'pravda'):
            sys.exit(f'U otázky kvízu hoaxů {i} musí být SPRÁVNÁ ODPOVĚĎ „hoax“, nebo „pravda“ '
                     f'(řádek {cisla_radku.get(f"kviz-hoaxy.{i}-odpoved", "?")}).')
        kviz_hoaxy.append({'situace': texty[f'kviz-hoaxy.{i}-situace'], 'zprava': texty[f'kviz-hoaxy.{i}-zprava'],
                           'obrazek': texty.get(f'kviz-hoaxy.{i}-obrazek', '').strip(),
                           'je-podvod': odpoved == 'hoax', 'vysvetleni': texty[f'kviz-hoaxy.{i}-vysvetleni']})
        for c in ('situace', 'zprava', 'obrazek', 'odpoved', 'vysvetleni'):
            pouzite.add(f'kviz-hoaxy.{i}-{c}')
        i += 1
    skript = {k.split('.', 1)[1]: v for k, v in texty.items() if k.startswith('skript.')}
    pouzite.update(f'skript.{k}' for k in skript)

    def v_atributu(pozice):
        pred = sablona[:pozice]
        return pred.rfind('<') > pred.rfind('>')

    def nahrad(m):
        klic = m.group(1)
        if klic == '@texty-skriptu':
            js = json.dumps({'skript': skript, 'kviz': kviz, 'kvizHoaxy': kviz_hoaxy}, ensure_ascii=False).replace('</', '<\\/')
            return f'<script>window.TEXTY = {js};</script>'
        if klic not in texty:
            chybejici.append(klic)
            return m.group(0)
        pouzite.add(klic)
        return html.escape(texty[klic], quote=True) if v_atributu(m.start()) else na_html(texty[klic])

    vysledek = ZNACKA.sub(nahrad, sablona)
    if chybejici:
        sys.exit('V souboru texty.txt chybí tyto texty: ' + ', '.join(chybejici))
    navic = [k for k in texty if k not in pouzite]
    if navic:
        print('Upozornění: tyto texty se na stránce nepoužívají:', ', '.join(navic))

    VYSTUP.write_text(vysledek, encoding='utf-8')
    print(f'Hotovo. Stránka index.html je sestavená ({len(pouzite)} textů).')


if __name__ == '__main__':
    main()
