_Created: 25-12-2026 · Last updated: 25-12-2026_

# Live Cologne sites lag `main`: findings and regeneration steps

## Finding 1: the live build is old

Probed 25-12-2026 over HTTPS.

| Dictionaries | Observed |
|---|---|
| MW, PWG, SKD, BUR, INM, MWE | `web/js/jquery.min.js` dated 13-10-2026; `web/og_meta.php` (added 09-11-2026) returns 404 |
| STC, VCP | `web/og_meta.php` returns 404; file date not obtained |
| The other 37 in `redo_cologne_all.sh` | Not confirmed: the server answered 429, then 403, to about five parallel requests |

The [manual](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/docs/WEB_FRONTEND_MANUAL.md) (§4.4) says a server-side cron job regenerates the sites. The dates contradict that. The cause is unknown; the server was not inspected.

## Finding 2: regenerating would have broken four dictionaries (fixed)

`basicadjust.php` has required `webtc/link_targets.php` since H7948, but `v02/inventory.txt` did not list it, so `generate.py` never copied it. In a freshly generated PWG, PW, PWKVN or BEN tree, an entry with a citation that reached the link table ended in a fatal error.

Fixed by [PR #201](https://github.com/sanskrit-lexicon/csl-websanlexicon/pull/201), merged as `18f3e5c`. It also ships 15 precompiled transcoder tables from #188. `tests/generated_tree_smoke.py` failed before the fix and passes after it. The test uses a one-record fixture, not real dictionary data.

## What regeneration would release

| Change | Effect | Basis |
|---|---|---|
| #192 fonts | `siddhanta1.ttf` (1,168,736 bytes) gets a one-week cache and compression | Live today: no `Cache-Control`, no compression, 5.6 s from the probing machine. The roughly 50% compression is an estimate from `.htaccess` |
| #197 WIL | 109 of 44,577 entries, including `nitya`, display again | Commit message of #197 |
| #195 list view | Search with no exact match: 706 ms to 11 ms for `ka` | Synthetic data, `docs/PERF_GET3_PREFIX_SCAN_23-12-2026.md` |
| #196 AP90, #171 link previews | Display fixes | Merged PRs |

## Steps

Needs access to the Cologne server. Paths follow `v02/redo_cologne_all.sh`.

1. In the server's `csl-websanlexicon/v02` folder, note the current commit with `git rev-parse HEAD`, then run `git pull`. The result must include `18f3e5c`.
2. Run `sh generate_web.sh pwg ../../PWGScan/2020/`.
3. Open a PWG entry that has citations and check that it displays.
4. Run `sh redo_cologne_all.sh`.
5. Check the scheduled job's log to find out why it stopped.

Dictionary data is untouched. To roll back, check out the commit noted in step 1 and run `sh redo_cologne_all.sh` again.

When checking live file dates, send one request at a time with pauses.

_Dr. Mārcis Gasūns_
