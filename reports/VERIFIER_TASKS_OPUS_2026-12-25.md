# Verification task queue — Opus-tier pass over csl-websanlexicon

_Created: 25-12-2026 · Status: OPEN (pass not yet run) · Consumer: Opus 5.6 judgment-tier verification session_

This is the frozen top-50 verification queue for an **Opus 5.6 adversarial
verification pass** over this repo: the verifier re-derives every claim, runs
the probes itself, and commits a per-task ledger verdict — CONFIRMED /
PLAUSIBLE / REFUTED (adversarial-pass discipline; trust nothing, re-execute).
It does NOT fix — defects found route to their named homes (fix PR, issue
comment, errata queue); each task's "verified" criterion states what evidence
closes it.

Provenance (state this list was derived from, all re-read 25-12-2026 against
[origin/main](https://github.com/sanskrit-lexicon/csl-websanlexicon/tree/main)
@ `c2229c8`):

- Recent merged work: PRs [#188](https://github.com/sanskrit-lexicon/csl-websanlexicon/pull/188)–[#198](https://github.com/sanskrit-lexicon/csl-websanlexicon/pull/198) (transcoder caches, twin syncs, get3 index, fonts page-speed, CI hardening, WIL + AP90 display fixes, SHA-pin invariant).
- [BUGHUNT-FINDINGS-csl-websanlexicon-03.11.2026.md](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/BUGHUNT-FINDINGS-csl-websanlexicon-03.11.2026.md) — 4 MEDIUM + 6 LOW report-only rows, never dispositioned.
- [.ai_state.md](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/.ai_state.md) (16-12-2026) — queue + "live effect needs regeneration" residues.
- Live issue census 25-12-2026: 14 open issues; live CI census: main green on 4 workflows at `c2229c8`.
- [CLAUDE.md](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/CLAUDE.md) (H8661, 30-11-2026) — its standing claims predate PRs #195–#198 and are themselves re-verified below.

## A. December fixes — live-effect verification (regeneration-dependent, highest value)

| # | Task | Verified when |
|---|---|---|
| 1 | #196 AP90 `(` stranded at line break ([PR #196](https://github.com/sanskrit-lexicon/csl-websanlexicon/pull/196)) — verify on a **regenerated XAMPP tree** | Rendered AP90 pages show the paren correctly; [issue #47](https://github.com/sanskrit-lexicon/csl-websanlexicon/issues/47) closeable with evidence |
| 2 | #197 WIL blank entries ([PR #197](https://github.com/sanskrit-lexicon/csl-websanlexicon/pull/197)) — re-derive root cause | WIL renders real entries; fix does not mask a data bug in csl-orig |
| 3 | #192 fonts page-speed ([PR #192](https://github.com/sanskrit-lexicon/csl-websanlexicon/pull/192), [report](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/reports/FONTS_PAGE_SPEED_16-12-2026.md)) — re-run the ~40% worst-case claim | Number reproduced; WOFF2↔TTF glyph parity spot-checked; `.htaccess` cache+DEFLATE headers live; `oldstandarditalic.otf` confirmed unshipped |
| 4 | #195 `Dal::get3()` key-index prefix lookup ([PR #195](https://github.com/sanskrit-lexicon/csl-websanlexicon/pull/195), [doc](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/docs/PERF_GET3_PREFIX_SCAN_23-12-2026.md)) — re-run perf + parity | Numbers reproduced vs doc; results identical to scan path; csl-apidev port (#242) byte-parity |
| 5 | #188 transcoder XML tables → precompiled PHP arrays ([PR #188](https://github.com/sanskrit-lexicon/csl-websanlexicon/pull/188)) — audit the CI cache-skip | Skip logic provably cannot mask drift between generated arrays and live XML tables |
| 6 | #198 OFL-Charis.txt LF renormalization ([PR #198](https://github.com/sanskrit-lexicon/csl-websanlexicon/pull/198)) — license integrity + negative probe | License text semantically intact after EOL change; new SHA-pin invariant test refuses a doctored workflow |
| 7 | #194 changelog duplicate-entry guard ([PR #194](https://github.com/sanskrit-lexicon/csl-websanlexicon/pull/194)) — negative probe | Guard fires on an injected duplicate; current changelog passes |
| 8 | #193 semgrep digest pins ([PR #193](https://github.com/sanskrit-lexicon/csl-websanlexicon/pull/193), GTD ZVP) | No floating tags left in any workflow; digests match upstream images |
| 9 | #190/#191 `eval_smoke.py` CI wiring ([PR #191](https://github.com/sanskrit-lexicon/csl-websanlexicon/pull/191)) | Actually executes in CI; its four coverage claims (generator / XSS / SQLite / fork-sync) each hold |
| 10 | End-to-end regen smoke: `generate_web.sh gra` → copy sqlite + `query_dump.txt` → serve one dict cleanly | A full dictionary regenerates and serves; the several "live effect needs regeneration" residues get their live proof |

## B. 03-11 bughunt residue — re-verify still-live, rule disposition

Source: [BUGHUNT-FINDINGS-csl-websanlexicon-03.11.2026.md](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/BUGHUNT-FINDINGS-csl-websanlexicon-03.11.2026.md) (MEDIUM/LOW rows were report-only; one GTD @DO row linked them — disposition never ruled).

| # | Task | Verified when |
|---|---|---|
| 11 | MED-1: `dal.php` `get()`/`get_xml()` swallow `PDOException` → silent "no matches" — still present? | Present/absent proven with file:line; fix route ruled per the H4227 report-everything policy |
| 12 | MED-2: `disphier.php`/`listhier.php` dead JSONP branches echo HTML as `application/json` | Still-live proven; disposition ruled (remove vs webtc-style callback whitelist) |
| 13 | MED-3: public `?dev=yes` flips lookups to keydoc DB, no server-side gate | Exposure on a deployed tree proven; gate mechanism ruled (build-time constant vs deploy decision) |
| 14 | MED-4: `tests/webtc2_parity/run_all.sh` permanently flips `user_version` on the real dictdir DB, no restore | Still unguarded proven; fixture-quarantine fix filed |
| 15 | LOW-1: `dbgprint.php` writes a CWD-relative log into the docroot | Still latent proven (all call sites still `false`); fix route filed |
| 16 | LOW-2: `local_gate.sh` lane 3 fails undiagnosably without mako | Re-run on a mako-less box; named-failure behavior proven or filed |
| 17 | LOW-3: `generate.py` bare `except OSError` swallows permission errors | Narrowing to `FileExistsError` still absent → file it |
| 18 | LOW-4: `generate.py` module-level `alldictparms` mutation | Once-per-process safety re-argued or import-twice probe written |
| 19 | LOW-5: error-reporting policy drift (`servepdf`, `disphier`, `listhier` suppress; `getword.php` dead line) | H4227 header parity census rerun; drift class filed |
| 20 | LOW-6: ruff debt (~230 UP025/UP031) — recount after PR #191's 278-autofix wave | Fresh count; lint-sweep go/no-go ruled |

## C. Fork-sync / twin parity (the classic silent-loss surface)

| # | Task | Verified when |
|---|---|---|
| 21 | `basicadjust.php` / `basicdisplay.php` / `getword_data.php` vs **csl-apidev origin/main** | Byte-identical proven against fetched refs, not a possibly-stale local clone (the 03-11 report's own trap) |
| 22 | `link_targets.php`, `og_meta.php`, `transcoder.php` twins | Parity proven; transcoder (hand-sync only, no script) explicitly checked |
| 23 | Unguarded `og_meta.php` vendors: csl-westergaard, csl-whitroot, csl-kale, csl-inflect | Per-repo drift census done; diffs dispositioned |
| 24 | `v02/apidev_copy.sh` hardcoded `/c/xampp` paths | Works on this box today, or marked broken with a dated note |
| 25 | csl-apidev `twin-drift.yml` covers all six true twins | Coverage list matches the CLAUDE.md claim |
| 26 | Golden link-targets harness: `tests/golden_link_targets/run_golden.sh` | Green; `intentional_divergences.tsv` (38 rows) still the complete allowed-change surface; negative probes refuse doctored input |

## D. CI / security posture

| # | Task | Verified when |
|---|---|---|
| 27 | Branch protection: all five required checks actually required + dismiss-stale approvals | Live-probed via API; matches the CLAUDE.md claim (never yet live-probed) |
| 28 | CodeQL alerts on this repo | Open set triaged; none stale |
| 29 | Semgrep "new-findings-only" gate | Baseline not silently widened; gate still blocking |
| 30 | Workflow pwn-request / script-injection audit | No `run:` consumes untrusted input; SHA-pin invariant (#198) holds everywhere |
| 31 | Secrets re-sweep (`backup.py`, `v02/*.py`, history) | Zero-hit proven with the actual grep commands |
| 32 | XSS regression: no new `innerHTML`/unescaped `echo` since the last sweep | getword/query JSONP callback whitelists active; escape playbook intact |
| 33 | `servepdf` traversal audit | Page→filename resolution still server-side via `pdffiles.txt`; unresolvable pages degrade to page 1 |
| 34 | [docs/JS_DEPENDENCY_AUDIT_2026.md](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/docs/JS_DEPENDENCY_AUDIT_2026.md) freshness | jquery / js.cookie / transcoderjs CVE re-check done (Wave 4 checkbox) |

## E. Issue-backlog truth-pass (14 open, several ancient)

| # | Task | Verified when |
|---|---|---|
| 35 | [Issue #47](https://github.com/sanskrit-lexicon/csl-websanlexicon/issues/47) | Closed after task 1's live evidence, with links |
| 36 | [Issue #60](https://github.com/sanskrit-lexicon/csl-websanlexicon/issues/60) "Deletion missing opening parenthesis" | Reproduced; routed code-vs-csl-orig correctly (wrong rendering → here; wrong text → correction queue) |
| 37 | [Issue #72](https://github.com/sanskrit-lexicon/csl-websanlexicon/issues/72) old-websanlexicon references | Remaining connections censused; gates the v00/ delete |
| 38 | [Issue #33](https://github.com/sanskrit-lexicon/csl-websanlexicon/issues/33) div-indentation revision | Current state vs claim re-checked; scoped or closed |
| 39 | [Issue #15](https://github.com/sanskrit-lexicon/csl-websanlexicon/issues/15) Fonts 2020 | Superseded by #192 proven; close proposal with links |
| 40 | [Issue #39](https://github.com/sanskrit-lexicon/csl-websanlexicon/issues/39) hiatus IAST transcoding | transcoderjs mapping gap proven real (or not); routed |
| 41 | Ancient issues #1 #6 #11 #18 #20 #24 #29 #34 | Staleness verdict each (close / archive / route) per the tooling-repo taxonomy |

## F. Docs / registries / hygiene

| # | Task | Verified when |
|---|---|---|
| 42 | [docs/WEB_FRONTEND_MANUAL.md](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/docs/WEB_FRONTEND_MANUAL.md) truth-pass | Commands/paths current post-#188–#198 |
| 43 | CLAUDE.md standing claims re-verified | Its own refresh (H8661, 30-11) predated #195–#198; the five-checks list and gate names match live CI |
| 44 | ROADMAP Wave 4 gates | v00/ "confirmed unserved" proven with a live probe, not assumed |
| 45 | Link audit over docs + readmes | No dead blob/tree links; `readme_cologne.org` / `readme_xampp.org` staleness noted per CLAUDE.md's "do not treat as current" |
| 46 | CHANGELOG vs `changelog_queue/` parity | Queue drained or explicitly pending; duplicate guard green |
| 47 | Encoding/BOM census over templates + shipped text | UTF-8-no-BOM holds; OFL-Charis LF state matches #198 |
| 48 | `dbg_apidev.txt` still ignored; no data giants committed | `.gitignore` effective; tree free of accidental data |
| 49 | AGENTS.md / CONTRIBUTING / CITATION.cff freshness | Claims match reality (versions, dates, instructions) |
| 50 | Local-clone sweep: dirty tree, unpushed branches, merged-lane worktrees | No stranded work; merged lanes deleted per the disk rule |

## Lane split (suggested)

Tasks 1–10, 21–26, 35–40 are the **judgment tier** (rendering correctness,
data-vs-code routing, disposition rulings) — the Opus lane. Group B re-probes
(11–20), group D mechanics and group F hygiene are largely **mechanical** and
could ride a cheaper executor lane with Opus spot-checking only the
disposition calls.

---

_Dr. Mārcis Gasūns_
