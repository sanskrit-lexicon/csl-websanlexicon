# Page-speed pass: dictionary fonts (16-12-2026)

_Worktree: `csl-websanlexicon-wt-pageperf` off `origin/main` (6d7673b).
Branch: `perf/fonts-page-speed`. Executor: GLM 5.3 Flash. Trigger: MG
«increase page speed»._

## 1. Measured baseline (live prod, MWScan/2020, 16-12-2026)

`/scans/MWScan/2020/web/webtc/indexcaller.php` — the current per-dict
search page. HTML itself is lean (3.3 KB); all scripts already `defer`;
server gzip is ON (root page 51.8 KB -> 7.3 KB). The weight is in fonts:

| Asset (fetched per page via font.css) | Bytes on the wire | Cache-Control | Encoding |
|---|---|---|---|
| siddhanta1.ttf | 1,168,736 | **none** (bug) | **none** |
| CharisSIL-I.woff | 576,146 | 7 d | pre-compressed |
| oldstandard.otf | 333,584 | 7 d | none |
| CharterIndoCapital.otf | 150,740 | 7 d | none |

Root cause of the siddhanta anomaly: `web/.htaccess` cached
`js|css|gif|png|jpe?g|woff2?|otf` — **ttf was missing from both the
FilesMatch and ExpiresByType lists**, so the single heaviest asset on
Devanagari-displaying pages (MW and friends) was re-fetched uncompressed on
EVERY visit for EVERY dictionary.

`main_webtc.js` was audited and is fine (search fires on Enter, no
keystroke AJAX). `indexcaller_fr.php` alone shipped blocking `<script>`
tags (its `indexcaller.php` twin already used `defer`).

## 2. License census (drives what may be converted)

Uprava FINDINGS §85: format-converting an OFL font creates a Modified
Version; RFN must be renamed, copyright/licence records retained, OFL text
bundled.

| Font | Licence (name-table ID 13/14) | Verdict |
|---|---|---|
| siddhanta1.ttf | CC BY-NC-ND 3.0 (Mihail Bayaryn) | **NoDerivs — never converted.** Cache + DEFLATE via .htaccess instead |
| oldstandard.otf | OFL, no RFN (Alexey Kryukov) | converted, family name kept, OFL text bundled |
| CharisSIL-I.woff | OFL 1.1, RFN "Charis"/"SIL" | converted + internal family renamed "CDSL Serif Italic" (IDs 1/3/4/6/16); IDs 0/13/14 retained; OFL text bundled |
| CharterIndoCapital.otf | **empty** (no licence fields) | untouched byte-for-byte; licence ruling routed to GTD/@DECIDE |
| oldstandarditalic.otf | OFL; referenced only by a commented-out font.css line | stops shipping (inventory `C` -> `D`, same precedent as siddhanta.ttf) |

CSS-level family names (`oldstandard`, `oldstandard_i`, …) are unchanged —
rendering cannot shift; only the files behind them changed format/name.

## 3. Conversion receipts (v02/convert_fonts_web.py)

Glyph-parity gate: glyph order (count + names) and total cmap entries must
be identical source vs output, else the script deletes the output and exits
non-zero.

| Conversion | Glyphs | Cmap entries | Size |
|---|---|---|---|
| oldstandard.otf -> oldstandard.woff2 | 2106 = 2106 | 7804 = 7804 | 326 KB -> **112 KB** (−66%) |
| CharisSIL-I.woff -> CDSLSerifItalic.woff2 | 3692 = 3692 | 7323 = 7323 | 563 KB -> **373 KB** (−34%) |

The script is committed (`v02/convert_fonts_web.py`) so the pass is
reproducible; it also extracts the two OFL licence texts out of the fonts'
own ID 13 records into `fonts/OFL-OldStandard.txt` / `fonts/OFL-Charis.txt`
(bundled beside the assets per OFL redistribution practice).

## 4. Effect

Worst-case first-view font transfer for a page that uses all faces:
~2.23 MB -> ~1.3 MB (−42%), plus siddhanta1.ttf now gzips to roughly half
on the wire (Apache `mod_deflate` covers ttf/otf; woff/woff2 correctly
excluded as pre-compressed). Repeat views within 7 days no longer
re-download the 1.1 MB TTF at all — previously the single worst
repeat-view cost. Per-dictionary savings vary with which faces a page
actually triggers (MW: siddhanta + oldstandard + Charis-italic; pwg/pwk:
oldstandard + CharterIndoCapital).

Deploy weight also drops: oldstandarditalic.otf (361 KB) leaves every
generated tree; the raw OTF/WOFF sources stay in `makotemplates/web/fonts/`
as the conversion inputs but no longer ship (inventory `D` rows).

## 5. Verification

- `sh tests/local_gate.sh` -> **LOCAL GATE OK (exit 0)** — including
  lane 3, which this pass also REPAIRED: since #188 committed the
  transcoder cache PHP arrays, lane 3 died on their non-UTF-8 payloads on
  every checkout because the local gate lacked the
  `/transcoder/cache/` skip its ci.yml twin has had all along. The gate is
  now byte-for-byte aligned with CI.
- `python generate.py gra inventory.txt makotemplates distinctfiles/gra
  tempparent/gra` -> exit 0; generated tree verified: `web/fonts/` holds
  exactly the two woff2 + two OFL txts + untouched siddhanta1.ttf +
  CharterIndoCapital.otf; `web/webtc/font.css` points at the woff2 files;
  `web/.htaccess` carries the ttf cache rules + DEFLATE block.
- Fork-sync: no twin files touched (basicadjust/basicdisplay/
  getword_data/og_meta/link_targets/transcoder all untouched) — confirmed
  green by the gate's fork-sync lane.
- Golden link-target gate: not run — `link_targets.php` untouched.
- Post-deploy live receipts (gzip + Cache-Control on `/fonts/*.ttf`,
  visual spot-check of a MW page and a pwg page) are residuals — GTD rows.

## 6. Files changed

- `v02/makotemplates/web/fonts/`: +oldstandard.woff2, +CDSLSerifItalic.woff2, +OFL-OldStandard.txt, +OFL-Charis.txt (new); siddhanta1.ttf / CharterIndoCapital.otf / raw OTF+WOFF sources untouched as conversion inputs
- `v02/makotemplates/web/webtc/font.css`: two @font-face srcs -> woff2 (+ RFN provenance comments)
- `v02/inventory.txt`: +4 `C` rows, 3 raw-font rows `C`->`D`, provenance comments
- `v02/makotemplates/web/.htaccess`: +font/ttf, +font/otf cache rules; +mod_deflate block for ttf/otf
- `v02/makotemplates/web/webtc/indexcaller_fr.php`: `defer` on its 3 scripts (parity with indexcaller.php)
- `v02/convert_fonts_web.py`: new — reproducible, parity-gated converter
- `tests/local_gate.sh`: lane 3 mirrors the ci.yml transcoder/cache skip (repairs red gate since #188)
- `changelog_queue/2026-12-16-192500-fonts-page-speed.md`: changelog entry
