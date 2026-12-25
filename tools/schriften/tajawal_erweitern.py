#!/usr/bin/env python3
"""Tajawal für die PDFs um lateinische Buchstaben erweitern (AP-30, 30c).

Tajawal kennt nur Westeuropa: „Doğan“ oder „Kovačević“ standen in den PDF-Listen
als Kästchen. Die Akzente sind in der Schrift aber einzeln vorhanden (ˇ ˘ ˙ ˚ ˛ ˝ ´ ¸ ˆ ˜ ¯).
Dieses Skript setzt daraus die fehlenden Buchstaben zusammen, wie sie Š und é in der
Schrift selbst zeigen: über Kleinbuchstaben auf derselben Höhe, über Großbuchstaben höher.
Vorhandene Zeichen und Breiten bleiben unverändert.

Lizenz: SIL Open Font License 1.1 ohne reservierten Namen, Ändern ist erlaubt.

Aufruf (nur bei neuen Zeichen nötig; braucht Python mit fonttools):
    python3 tools/schriften/tajawal_erweitern.py <ordner mit Tajawal-*.ttf> server/pdf
"""
import sys
from pathlib import Path

from fontTools.pens.recordingPen import DecomposingRecordingPen
from fontTools.pens.transformPen import TransformPen
from fontTools.pens.ttGlyphPen import TTGlyphPen
from fontTools.ttLib import TTFont

# Akzent (einzelnes Zeichen der Schrift) → Paare „fertiger Buchstabe, Grundbuchstabe“
OBEN = {
    '\u00af': 'ĀA āa ĒE ēe ĪI īı ŌO ōo ŪU ūu',
    '\u02d8': 'ĂA ăa ĔE ĕe ĞG ğg ĬI ĭı ŎO ŏo ŬU ŭu',
    '\u00b4': 'ĆC ćc ĹL ĺl ŃN ńn ŔR ŕr ŚS śs ŹZ źz',
    '\u02c6': 'ĈC ĉc ĜG ĝg ĤH ĥh ĴJ ĵj ŜS ŝs ŴW ŵw ŶY ŷy',
    '\u02d9': 'ĊC ċc ĖE ėe ĠG ġg İI ŻZ żz',
    '\u02c7': 'ČC čc ĎD ĚE ěe ŇN ňn ŘR řr ŤT',
    '\u02da': 'ŮU ůu',
    '\u02dd': 'ŐO őo ŰU űu',
    '\u02dc': 'ĨI ĩı ŨU ũu',
}
# unten mittig (Cedille; auch für Ș und Ț, die eigentlich ein Komma tragen) und unten rechts (Ogonek)
CEDILLE = 'ŞS şs ŢT ţt ȘS șs ȚT țt ĶK ķk ĻL ļl ŅN ņn ŖR ŗr ĢG'
OGONEK = 'ĄA ąa ĘE ęe ĮI įi ŲU ųu'
# Häkchen als Apostroph rechts oben
APOSTROPH = 'ďd ťt ľl ĽL'
# Querstrich durch den oberen Schaft: rechts (đ) oder links (ħ)
STRICH = {'đd': 'rechts', 'ħh': 'links'}
GLEICH = {'Đ': 'Ð'}
# So viel höher stehen Akzente über Großbuchstaben (Š und É der Schrift: 178 und 164)
GROSS_HOEHER = 172


def rand(glyf, name):
    g = glyf[name]
    return g.xMin, g.yMin, g.xMax, g.yMax


def bauen(font, zeichen, teile, breite):
    """Neues Zeichen aus [(Glyphe, dx, dy)] als eigene Kontur (ohne Verweise) anlegen."""
    satz = font.getGlyphSet()
    stift = TTGlyphPen(None)
    for name, dx, dy in teile:
        auf = DecomposingRecordingPen(satz)
        satz[name].draw(auf)
        auf.replay(TransformPen(stift, (1, 0, 0, 1, dx, dy)))
    name = 'uni%04X' % ord(zeichen)
    font.setGlyphOrder(font.getGlyphOrder() + [name]) if name not in font.getGlyphOrder() else None
    glyphe = stift.glyph()
    font['glyf'][name] = glyphe
    glyphe.recalcBounds(font['glyf'])
    font['hmtx'][name] = (breite, glyphe.xMin)
    zuordnen(font, zeichen, name)


def zuordnen(font, zeichen, name):
    for t in font['cmap'].tables:
        if t.isUnicode():
            t.cmap[ord(zeichen)] = name


def erweitern(quelle, ziel):
    font = TTFont(quelle)
    glyf, hmtx, cmap = font['glyf'], font['hmtx'], dict(font.getBestCmap())
    vorher = {n: hmtx[n] for n in font.getGlyphOrder()}

    def paare(text):
        return [(p[0], cmap[ord(p[1])]) for p in text.split()]

    for akzent, text in OBEN.items():
        a = cmap[ord(akzent)]
        ax0, _, ax1, _ = rand(glyf, a)
        for neu, grund in paare(text):
            x0, _, x1, y1 = rand(glyf, grund)
            # h und l reichen so hoch wie Großbuchstaben
            hoch = GROSS_HOEHER if y1 > 560 else 0
            if neu == 'ĵ':  # j ohne Punkt gibt es nicht: Akzent über den Punkt
                hoch = GROSS_HOEHER
            bauen(font, neu, [(grund, 0, 0), (a, round((x0 + x1 - ax0 - ax1) / 2), hoch)], hmtx[grund][0])
    a = cmap[0xB8]
    ax0, _, ax1, _ = rand(glyf, a)
    for neu, grund in paare(CEDILLE):
        x0, _, x1, _ = rand(glyf, grund)
        bauen(font, neu, [(grund, 0, 0), (a, round((x0 + x1 - ax0 - ax1) / 2), 0)], hmtx[grund][0])
    # ģ: Cedille passt unter dem g nicht, dafür wie üblich ein Zeichen darüber
    g = cmap[ord('g')]
    a = cmap[ord('´')]
    x0, _, x1, _ = rand(glyf, g)
    ax0, _, ax1, _ = rand(glyf, a)
    bauen(font, 'ģ', [(g, 0, 0), (a, round((x0 + x1 - ax0 - ax1) / 2), 0)], hmtx[g][0])
    a = cmap[0x2DB]
    _, _, ax1, _ = rand(glyf, a)
    for neu, grund in paare(OGONEK):
        _, _, x1, _ = rand(glyf, grund)
        bauen(font, neu, [(grund, 0, 0), (a, x1 - ax1, 0)], hmtx[grund][0])
    a = cmap[0x2019]
    ax0, _, ax1, ay1 = rand(glyf, a)
    for neu, grund in paare(APOSTROPH):
        _, _, x1, y1 = rand(glyf, grund)
        if neu == 'Ľ':
            x1 = round(x1 * 0.62)
        breit = ax1 - ax0
        bauen(font, neu, [(grund, 0, 0), (a, x1 - ax0 + 18, max(645, y1) - ay1)], max(hmtx[grund][0], x1 + breit + 40))
    a = cmap[0xAF]
    ax0, ay0, ax1, ay1 = rand(glyf, a)
    for paar, seite in STRICH.items():
        grund = cmap[ord(paar[1])]
        x0, _, x1, _ = rand(glyf, grund)
        dx = x1 + 45 - ax1 if seite == 'rechts' else x0 - 45 - ax0
        bauen(font, paar[0], [(grund, 0, 0), (a, dx, -(ay1 - 575))], hmtx[grund][0])
    for neu, alt in GLEICH.items():
        zuordnen(font, neu, cmap[ord(alt)])

    for n, m in vorher.items():
        assert hmtx[n] == m, 'vorhandene Breite geändert: ' + n
    for satz in font['name'].names:
        if satz.nameID == 5:
            satz.string = str(satz) + '; lateinische Zeichen ergänzt (Wintersymposium, tools/schriften)'
    font.save(ziel)
    print(ziel, len(font.getBestCmap()), 'Zeichen, neu', len(font.getBestCmap()) - len(cmap))


if __name__ == '__main__':
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    for schnitt in ('Regular', 'Bold'):
        erweitern(Path(sys.argv[1]) / f'Tajawal-{schnitt}.ttf', Path(sys.argv[2]) / f'TajawalErweitert-{schnitt}.ttf')
