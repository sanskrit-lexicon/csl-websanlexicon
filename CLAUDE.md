# CLAUDE.md

_Created: 06-05-2026 · Last updated: 31-12-2026_

Recent state (re-verified 30-11-2026, H8661): `tests/local_gate.sh` (#161,
H5778) is the one-command local gate mirroring the `ci.yml` php-lint +
python-lint lanes — run it before pushing. Lanes: `php -l` with mako-skip
(batched single invocation on PHP 8.3+, parallel fallback on older PHP),
`ast.parse` over **every tracked `.py`** (H7958 widened it from `v02/*.py`),
Mako compile, ruff (warn-only; `--statistics` by default, set
`LOCAL_GATE_VERBOSE=1` for full output), the `webbackup` py3 smoke (H7958)
and the `removedup` smoke (H7960). The generator paths and the
`basicadjust.php`/`basicdisplay.php` fork-sync targets below were
re-verified against the live tree on this date.

Link-target table (10-11-2026, H7948): `basicadjust.php`'s
abbreviation→href chain is one data-driven table
(`v02/makotemplates/web/webtc/link_targets.php`, fork-synced beside
`basicadjust.php` into csl-apidev) iterated by a single loop — **adding an
abbreviation = one table row, no code**. After touching it run
`sh tests/golden_link_targets/run_golden.sh` (old-vs-new parity modulo the
declared roman-rule divergences — H7962 fixed `href_rvprat_roman`'s
delimiter bug, so the roman rows link again; the complete allowed-change
surface is `tests/golden_link_targets/intentional_divergences.tsv`) in
addition to `tests/local_gate.sh`.

**What this repo is:** csl-websanlexicon — the shared CDSL **web frontend**.
A Python + Mako generator under [`v02/`](https://github.com/sanskrit-lexicon/csl-websanlexicon/tree/main/v02)
renders each dictionary into a PHP + SQLite app. It is not a dictionary and
not the XML builder — content lives in
[csl-orig](https://github.com/sanskrit-lexicon/csl-orig); databases are built
by [csl-pywork](https://github.com/sanskrit-lexicon/csl-pywork).

Operator manual (read this, do not re-derive):
[docs/WEB_FRONTEND_MANUAL.md](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/docs/WEB_FRONTEND_MANUAL.md).

## How to run

```sh
cd v02
sh generate_web.sh gra tempparent/gra
```

`generate_web.sh` falls back from `python3` to `python` on Windows boxes where
`python3` is a non-functional Store stub. If needed, you can still run directly:
`python generate.py gra inventory.txt makotemplates distinctfiles/gra tempparent/gra`.

The generator ships **no data**. Copy `<dict>.sqlite` and
`webtc2/query_dump.txt` from the csl-pywork build into the output `web/`
tree, then serve under XAMPP / Apache.

### Fork-sync (`basicadjust.php` / `basicdisplay.php`)

[`v02/makotemplates/web/webtc/basicadjust.php`](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/v02/makotemplates/web/webtc/basicadjust.php)
and [`basicdisplay.php`](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/v02/makotemplates/web/webtc/basicdisplay.php)
(plus `getword_data.php`) are **hand-synced forks** of the same files in
[csl-apidev](https://github.com/sanskrit-lexicon/csl-apidev). Any edit here
must be propagated the same cycle (`v02/apidev_copy.sh` — auto-detects
`/c/xampp/htdocs/cologne/csl-apidev` or sibling `../csl-apidev`, override via
`APIDEV_DIR`, copies all six twins). Before assuming
either side is current, run
[`/cologne-fork-sync-check`](https://github.com/gasyoun/claude-config/blob/main/commands/cologne-fork-sync-check.md)
(`python Uprava/tools/cologne_fork_sync_check.py`).

csl-apidev's `twin-drift.yml` guards six true twins — those three plus
`webtc/link_targets.php`, `og_meta.php` and `web/utilities/transcoder.php`.

**Sync rule (H7901):** [`v02/makotemplates/web/og_meta.php`](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/v02/makotemplates/web/og_meta.php)
is the canonical Open Graph include whose `csl-apidev/og_meta.php` copy must stay
**byte-identical** — edit THIS file, re-copy (or run `v02/apidev_copy.sh`), and let
csl-apidev's `twin-drift.yml` prove parity on both PRs. Never patch the apidev copy
alone. The scan-view repos (csl-westergaard, csl-whitroot, csl-kale) and csl-inflect
vendor unguarded byte-identical copies beside the consuming page — same rule, no CI
guard there, so the re-copy is on you.

### CI guards

`main` requires five green checks: `Semgrep CI gate (new findings)`,
`PHP syntax lint (templates)`, `Python lint + Mako compile`, `YAML lint`,
`Analyze (python)` (CodeQL). Every `uses:` in `.github/workflows/` is
SHA-pinned (#181) — pin new actions the same way. Quote workflow
step names that contain `: ` — unquoted, `ci.yml` was invalid YAML and every
run died in 0 s with no jobs (#179). `webbackup/` build scripts are Python 3
since H7958 (#174); `v02/imagework/removedup.py` writes atomically
(`os.replace`) with an argv CLI since H7960 (#177).

### XSS

Use the existing escape playbook
([`/cologne-php-xss-sweep`](https://github.com/gasyoun/claude-config/blob/main/commands/cologne-php-xss-sweep.md)):
context-correct `htmlspecialchars(ENT_QUOTES)` / `json_encode(JSON_HEX_*)`.
Do **not** add new `innerHTML` assignments. Display bug (wrong rendering of
correct text) → this repo. Wrong text → csl-orig via the correction queue.

## Do not

- Commit or push [csl-orig](https://github.com/sanskrit-lexicon/csl-orig).
- Edit `basicadjust.php` / `basicdisplay.php` here and leave csl-apidev
  stale (or the reverse).
- Treat `v00/` or the 2018 `.org` readmes as the current pipeline.

## Primer

[SANSKRIT_CONTEXT_PRIMER.md](https://github.com/gasyoun/github-spine/blob/main/SANSKRIT_CONTEXT_PRIMER.md).

Issues use the **Cologne tooling-repo taxonomy** (not the dictionary
runbook) — see
[`/cologne-tooling-runbook`](https://github.com/gasyoun/claude-config/blob/main/commands/cologne-tooling-runbook.md)
and the [observatory tooling runbook](https://github.com/sanskrit-lexicon/csl-observatory/blob/main/runbook/cologne-tooling-runbook.md).

_Dr. Mārcis Gasūns_
