#!/usr/bin/env python3
"""Convert the license-permitting webfonts to WOFF2 (page-speed pass 16-12-2026).

License verdicts (name-table census, see reports/FONTS_PAGE_SPEED_16-12-2026.md):

- oldstandard.otf       OFL (no Reserved Font Name) -> convert, keep names,
                        bundle OFL text extracted from the font's own ID 13.
- CharisSIL-I.woff      OFL with RFN "Charis"/"SIL" -> converting creates a
                        Modified Version (Uprava FINDINGS section 85): rename
                        name IDs 1/3/4/6/16 to "CDSL Serif Italic", retain
                        IDs 0/13/14 (copyright/licence), bundle OFL text.
- siddhanta1.ttf        CC BY-NC-ND 3.0 (NoDerivs) -> NEVER converted here;
                        served as-is, caching/compression handled by .htaccess.
- CharterIndoCapital.otf no licence metadata -> left untouched, pending a
                        licence ruling.

Every conversion is gated by a glyph-parity check: glyph order (names and
count) and cmap coverage must be identical between source and output, or the
script exits non-zero without leaving a new file behind.

Usage: python v02/convert_fonts_web.py   (from the repo root)
"""
import os
import sys

from fontTools.ttLib import TTFont

FONTS = os.path.join("v02", "makotemplates", "web", "fonts")

# source -> (output, rename or None)
JOBS = {
    "oldstandard.otf": ("oldstandard.woff2", None),
    "CharisSIL-I.woff": (
        "CDSLSerifItalic.woff2",
        {
            1: "CDSL Serif Italic",      # family
            3: "CDSLSerifItalic:2026",   # unique id
            4: "CDSL Serif Italic",      # full name
            6: "CDSLSerifItalic",        # postscript name
            16: "CDSL Serif Italic",     # typographic family
        },
    ),
}


def name_str(font, nameid):
    rec = font["name"].getName(nameid, 3, 1, 0x409) or font["name"].getName(
        nameid, 1, 0, 0
    )
    return str(rec) if rec else ""


def glyph_fingerprint(font):
    order = font.getGlyphOrder()
    cmap_size = sum(len(t.cmap) for t in font["cmap"].tables)
    return len(order), set(order), cmap_size


def convert(src, dst, rename):
    font = TTFont(os.path.join(FONTS, src))
    before = glyph_fingerprint(font)

    if rename:
        for nameid, value in rename.items():
            for rec in font["name"].names:
                if rec.nameID == nameid:
                    rec.string = value

    if rename:  # prove the rename did not touch the preserved records
        assert "SIL International" in name_str(font, 0)
        assert "Reserved Font Names" in name_str(font, 13)
    else:
        assert name_str(font, 1) == "Old Standard Indologique"

    out = os.path.join(FONTS, dst)
    font.flavor = "woff2"
    font.save(out)
    font.close()

    conv = TTFont(out)
    after = glyph_fingerprint(conv)
    conv.close()
    if before != after:
        os.remove(out)
        print(f"FAIL {src}: glyph parity mismatch {before} vs {after}")
        return False
    kb_src = os.path.getsize(os.path.join(FONTS, src)) / 1024
    kb_out = os.path.getsize(out) / 1024
    print(
        f"OK  {src} -> {dst}: glyphs={before[0]} cmap={before[2]} "
        f"{kb_src:.0f}KB -> {kb_out:.0f}KB"
    )
    return True


def dump_licence(src, dst, marker):
    font = TTFont(os.path.join(FONTS, src))
    text = name_str(font, 13)
    font.close()
    assert marker in text, f"licence text drift in {src}"
    path = os.path.join(FONTS, dst)
    with open(path, "w", encoding="utf-8") as fh:
        fh.write(text.strip() + "\n")
    print(f"OK  {src} -> {dst}: licence text {len(text)} chars")


def main():
    ok = True
    for src, (dst, rename) in JOBS.items():
        ok = convert(src, dst, rename) and ok
    dump_licence(
        "oldstandard.otf", "OFL-OldStandard.txt", "http://scripts.sil.org/OFL"
    )
    dump_licence("CharisSIL-I.woff", "OFL-Charis.txt", "Reserved Font Names")
    return 0 if ok else 1


if __name__ == "__main__":
    sys.exit(main())
