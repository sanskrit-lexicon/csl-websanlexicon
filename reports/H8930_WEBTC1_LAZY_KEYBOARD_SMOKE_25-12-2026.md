# H8930 — P3b webtc1 lazy keyboard.js — browser-smoke receipts

_Created: 25-12-2026 · Last updated: 25-12-2026_

_k.ф.н. М.Ю. Гасунс_ (executor: GLM-5.3-Flash `glm-5.3-flash`, handoff tier
DeepSeek — H3688 provenance-not-gate)

Epic E037 lazy-surfaces; residual of H8878 P3. One PR: template switch
`WEBTC1_LAZY_KEYBOARD` + lazy bootstrap in `v02/makotemplates/web/webtc1/index.php`,
lazy-safe `main.js`.

## Conversion

- **Trigger:** first `focus` **or** `keydown` on `#key1` (armed at DOMContentLoaded);
  Preferences click also loads when keyboard.js is absent (`main.js preferenceBtnFcn`
  starts the load; bootstrap opens the dialog on load, `pendingPrefs`).
- **Fallback:** `WEBTC1_LAZY_KEYBOARD = False` in the template header restores
  today's unconditional `<script src="keyboard.js" defer>` verbatim (byte-identical
  tag, zero behaviour change — exercised below).
- **Transcoders stay eager (proven unsafe to lazy):** `TranscoderField.transform`
  calls `transcoder.processString` on the FIRST keystroke (transcoderfield_VKI.js
  L46-60); lazy-loading them would break first-keystroke transliteration.
- **readCookie moved to an inline page script** (same implementation as
  keyboard.js's, which still loads later and redefines it byte-identically):
  `main.js keyboard_parms` needs it on every Enter/search; with the lazy load
  it must exist from first paint.
- **`VKI.transcoderInit` assignment made lazy-safe** (`webtc1InstallVKITranscoderInit`):
  the old top-level `VKI.transcoderInit = function...` threw `VKI is not defined`
  when keyboard.js was absent, killing the rest of main.js.

## Browser smoke (real Chrome via Playwright, php -S + fixture pd.sqlite, real disphier.php)

Harness: [h8930_webtc1_smoke.py](h8930_webtc1_smoke.py) (assembles both docroots
from the CURRENT makotemplates tree, renders index.php for dict pd, fixture DB)
+ [h8930_webtc1_browser_smoke.py](h8930_webtc1_browser_smoke.py). Raw receipts:
[H8930_WEBTC1_SMOKE_RECEIPTS.json](H8930_WEBTC1_SMOKE_RECEIPTS.json).

Run 25-12-2026, box mac — **11/11 PASS** (lazy 6/6, eager fallback 5/5):

| Check | eager (fallback) | lazy |
|---|---|---|
| A1 first-paint network set | keyboard.js **present** | keyboard.js **absent** |
| A2 trigger | n/a (eager) | keyboard.js fetched on first `focus`, before any keystroke |
| A3 `keyboard_HandleChar` fires on Enter | PASS (counter=5) | PASS (counter=5) |
| A4 search returns results (real disphier.php, "deva" → record served) | PASS | PASS |
| A5 on-screen keyboard (VKI) initialised (`keyboardInput` class) | PASS | PASS |
| A6 Preferences click opens preferences.htm (live Window, not blocked) | PASS | PASS |

Known-harness note: Chrome opens the preferences popup (openRet=WINDOW) but
Playwright's page-event misses it in the lazy dynamic-load state — A6 asserts
the open spy contract instead; the dialog itself is Chrome-verified.

## Census before/after (same box, probe_js node V8 compile, median of 5)

| surface cologne.webtc1.first_paint_js | bytes | compile ms | tokens (guardrail) |
|---|---|---|---|
| BEFORE (eager) | **165972** | 4.279 | 41493 |
| AFTER (lazy first-paint set) | **49642** | 3.110 | 12410 |

keyboard.js (116330 B / 1.52 ms / ~29k tokens) moves off first paint:
−70 % bytes, −27 % compile, −70 % tokens. Full run:
`python3 tools/products_lazy_census.py run --runs 5` (Uprava), before JSON in
PR description; after set measured with the identical probe over
transcoder3.js + transcoderJson.js + main.js. jquery (77746 B) is a separate
census surface, untouched here.

## Delivery (five fields)

- **Changed:** `v02/makotemplates/web/webtc1/index.php` (switch + bootstrap +
  inline readCookie), `v02/makotemplates/web/webtc1/main.js` (lazy-safe ready
  branch, installer for `VKI.transcoderInit`, lazy-safe preferenceBtnFcn),
  smoke harness + receipts under `reports/`.
- **Unchanged:** transcoders, transcoderfield_VKI.js, keyboard.js, keyboard.css,
  all backend PHP, generated `webbackup/` trees (historical), Q4 invariants.
- **Checks:** `php -l` on both rendered pages PASS; `node --check main.js` PASS;
  browser smoke 11/11 PASS; repo `tests/local_gate.sh` — see PR checks.
- **Risks:** production CSP is Report-Only today; when Wave-3 tightening lands,
  the new inline bootstrap/readCookie blocks need hashes/nonces. A user who
  focuses + Enter within the fetch window of keyboard.js: readCookie is already
  inline, so search still works; only VKI prefs defaults could lag by ms.
- **Inspect:** `reports/h8930_webtc1_browser_smoke.py` A1/A2 first, then
  `H8930_WEBTC1_SMOKE_RECEIPTS.json`, then the template switch block.

## Residual (post-deadline)

- Uprava `tools/products_lazy_census.py`: update the `cologne.webtc1.first_paint_js`
  registry row (first-paint paths minus keyboard.js + trigger/fallback note) and
  refresh the committed baseline — bookkeeping for the next census run.
