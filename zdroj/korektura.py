#!/usr/bin/env python3
"""Čistý text webu pro korekturu a převzetí oprav zpět.

  python3 zdroj/korektura.py vytvor            vytvoří korektura.txt z texty.txt
  python3 zdroj/korektura.py prevezmi SOUBOR   převezme opravy z opraveného souboru do texty.txt
"""
import difflib
import json
import re
import sys
from pathlib import Path

KOREN = Path(__file__).resolve().parent.parent
TEXTY = KOREN / 'texty.txt'
KOREKTURA = KOREN / 'korektura.txt'
MAPA = KOREN / 'zdroj' / 'korektura-mapa.json'

HLAVICKA = re.compile(r'^\[([a-z0-9-]+\.[a-z0-9-]+)\]\s*(.*)$')

NADPIS_1 = {'NADPIS KAPITOLY', 'HLAVNÍ NADPIS'}
NADPIS_2 = {'NADPIS', 'PODNADPIS', 'NADPIS KARTY', 'NÁZEV KARTY', 'NÁZEV DLAŽDICE', 'OTÁZKA', 'NADPIS OTÁZKY'}
PRILOHA = ('POPIS OBRÁZKU', 'POPIS PRO NEVIDOMÉ', 'POPIS PRO VYHLEDÁVAČE', 'NÁZEV V ZÁLOŽCE')
VYNECHAT = {'SPRÁVNÁ ODPOVĚĎ'}
KAPITOLA = re.compile(r'^(ÚVODNÍ STRÁNKA|KAPITOLA \d+: .+|HLÁŠKY, KTERÉ SE MĚNÍ PŘI KLIKÁNÍ|PATIČKA|HORNÍ LIŠTA|NÁZEV A POPIS STRÁNKY)$')


def nacti_texty():
    """Vrátí seznam položek (klic, role, text, kapitola) v pořadí souboru."""
    polozky, klic, role, radky, kapitola = [], None, None, [], ''

    def uloz():
        if klic is not None and radky:
            polozky.append((klic, role, ' '.join(r.strip() for r in radky), kapitola))

    for radek in TEXTY.read_text(encoding='utf-8').splitlines():
        s = radek.strip()
        m = HLAVICKA.match(s)
        if m:
            uloz(); klic, role, radky = m.group(1), m.group(2).strip(), []
            continue
        if not s or s.startswith(('===', '---', '#')):
            uloz(); klic, radky = None, []
            continue
        if klic is None and KAPITOLA.match(s):
            kapitola = s
            continue
        if klic is not None:
            radky.append(radek)
    uloz()
    return polozky


def vytvor():
    polozky = nacti_texty()
    NAKONEC = ('HORNÍ LIŠTA', 'PATIČKA', 'HLÁŠKY, KTERÉ SE MĚNÍ PŘI KLIKÁNÍ')
    polozky = [x for x in polozky if x[3] not in NAKONEC] + \
              [x for k in NAKONEC for x in polozky if x[3] == k]
    odstavce = []          # [{'druh': 'n1'|'n2'|'text'|'priklad'|'pevny', 'text': ..., 'klice': [...]}]
    videne = {}            # text -> index odstavce (stejné texty jen jednou)
    priloha = []

    def pridej(druh, text, klic=None):
        if klic and druh != 'pevny':
            if (druh, text) in videne:
                odstavce[videne[(druh, text)]]['klice'].append(klic)
                return
            videne[(druh, text)] = len(odstavce)
        odstavce.append({'druh': druh, 'text': text, 'klice': [klic] if klic else []})

    posledni_kapitola = None
    for klic, role, text, kapitola in polozky:
        if role in VYNECHAT:
            continue
        if role.startswith(PRILOHA):
            priloha.append((klic, text))
            continue
        if kapitola != posledni_kapitola and kapitola in ('HLÁŠKY, KTERÉ SE MĚNÍ PŘI KLIKÁNÍ', 'HORNÍ LIŠTA', 'PATIČKA'):
            nazev = {'HLÁŠKY, KTERÉ SE MĚNÍ PŘI KLIKÁNÍ': 'Texty tlačítek a hlášek v kvízu',
                     'HORNÍ LIŠTA': 'Horní lišta webu', 'PATIČKA': 'Patička webu'}[kapitola]
            pridej('pevny', nazev)
        posledni_kapitola = kapitola
        if role in NADPIS_1:
            pridej('n1', text, klic)
        elif role in NADPIS_2:
            pridej('n2', text, klic)
        elif role.startswith('PŘÍKLAD'):
            pridej('priklad', text, klic)
        else:
            pridej('text', text, klic)

    pridej('pevny', 'Popisy obrázků a texty pro nevidomé (na stránce nejsou vidět)')
    for klic, text in priloha:
        pridej('text', text, klic)

    radky = ['# Texty webu E-Bezpečí pro seniory k jazykové korektuře.',
             '# Řádky začínající znakem > jsou ukázky podvodných zpráv. Chyby a nátlak v nich jsou záměrné.',
             '# Prosíme, nepřidávejte ani nemažte odstavce, jen opravujte text v nich.', '']
    for o in odstavce:
        t = o['text']
        if o['druh'] in ('n1', 'pevny'):
            radky += ['', t.upper() if o['druh'] == 'pevny' else t, '=' * max(3, len(t)), '']
        elif o['druh'] == 'n2':
            radky += [t, '-' * max(3, len(t)), '']
        elif o['druh'] == 'priklad':
            radky += ['> ' + t, '']
        else:
            radky += [t, '']
    KOREKTURA.write_text('\n'.join(radky).rstrip() + '\n', encoding='utf-8')
    MAPA.write_text(json.dumps(odstavce, ensure_ascii=False, indent=1), encoding='utf-8')
    print(f'Hotovo. Soubor korektura.txt obsahuje {len(odstavce)} odstavců.')


def precti_korekturu(soubor):
    """Rozdělí opravený soubor na odstavce ve stejném pořadí, v jakém vznikly."""
    radky = Path(soubor).read_text(encoding='utf-8-sig').splitlines()
    odstavce, blok = [], []

    def uzavri():
        if blok:
            odstavce.append(' '.join(x.strip() for x in blok))
        blok.clear()

    i = 0
    while i < len(radky):
        r = radky[i].rstrip()
        dalsi = radky[i + 1].strip() if i + 1 < len(radky) else ''
        if r.startswith('#') and not blok:
            i += 1; continue
        if r.strip() and re.fullmatch(r'=+|-+', dalsi) and not re.fullmatch(r'=+|-+', r.strip()):
            uzavri(); odstavce.append(r.strip()); i += 2; continue
        if not r.strip():
            uzavri(); i += 1; continue
        blok.append(r[2:] if r.startswith('> ') else r)
        i += 1
    uzavri()
    return odstavce


def prevezmi(soubor):
    mapa = json.loads(MAPA.read_text(encoding='utf-8'))
    puvodni = [o['text'].upper() if o['druh'] == 'pevny' else o['text'] for o in mapa]
    nove = precti_korekturu(soubor)
    zmeny, problemy = {}, []
    sm = difflib.SequenceMatcher(a=puvodni, b=nove, autojunk=False)
    for op, a1, a2, b1, b2 in sm.get_opcodes():
        if op == 'equal':
            continue
        if op == 'replace' and a2 - a1 == b2 - b1:
            for a, b in zip(range(a1, a2), range(b1, b2)):
                if mapa[a]['druh'] == 'pevny':
                    continue
                for k in mapa[a]['klice']:
                    zmeny[k] = nove[b]
        else:
            problemy.append((op, puvodni[a1:a2], nove[b1:b2]))

    if problemy:
        print('Tyto části se nepodařilo převzít automaticky (přidané nebo smazané odstavce):')
        for op, a, b in problemy:
            print(f'  původně: {a}\n  nově:    {b}\n')

    text = TEXTY.read_text(encoding='utf-8').splitlines()
    vysledek, i = [], 0
    while i < len(text):
        m = HLAVICKA.match(text[i].strip())
        vysledek.append(text[i]); i += 1
        if m and m.group(1) in zmeny:
            while i < len(text) and text[i].strip() and not HLAVICKA.match(text[i].strip()):
                i += 1
            vysledek.append(zmeny[m.group(1)])
    TEXTY.write_text('\n'.join(vysledek) + '\n', encoding='utf-8')
    print(f'Převzato {len(zmeny)} oprav do texty.txt. Teď spusťte: python3 zdroj/sestavit.py')


if __name__ == '__main__':
    if len(sys.argv) >= 2 and sys.argv[1] == 'vytvor':
        vytvor()
    elif len(sys.argv) >= 3 and sys.argv[1] == 'prevezmi':
        prevezmi(sys.argv[2])
    else:
        sys.exit(__doc__)
