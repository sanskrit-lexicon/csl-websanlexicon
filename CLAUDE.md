# CLAUDE.md

_Created: 06-05-2026 · Last updated: 07-12-2026_

**What this repo is:** csl-websanlexicon — the shared CDSL **web frontend**.
A Python + Mako generator under [`v02/`](https://github.com/sanskrit-lexicon/csl-websanlexicon/tree/main/v02)
renders each dictionary into a PHP + SQLite app. Content lives in
[csl-orig](https://github.com/sanskrit-lexicon/csl-orig); databases are built
by [csl-pywork](https://github.com/sanskrit-lexicon/csl-pywork).

Operator manual: [docs/WEB_FRONTEND_MANUAL.md](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/docs/WEB_FRONTEND_MANUAL.md).

## Gates & how to run

Run `sh tests/local_gate.sh` before pushing. If you touch
`v02/makotemplates/web/webtc/link_targets.php` (data-driven abbreviation→href
table; adding an abbreviation = one table row, no code), also run
`sh tests/golden_link_targets/run_golden.sh`.

```sh
cd v02
sh generate_web.sh gra tempparent/gra
```

Windows trap: `generate_web.sh` calls `python3`. Run directly if needed:
`python generate.py gra inventory.txt makotemplates distinctfiles/gra tempparent/gra`.

The generator ships **no data**. Copy `<dict>.sqlite` and
`webtc2/query_dump.txt` from the csl-pywork build into the output `web/`
tree before serving under XAMPP / Apache.

## Fork-sync (`csl-apidev` and siblings)

[`v02/makotemplates/web/webtc/basicadjust.php`](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/v02/makotemplates/web/webtc/basicadjust.php),
[`basicdisplay.php`](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/v02/makotemplates/web/webtc/basicdisplay.php),
`getword_data.php`, `link_targets.php`, `og_meta.php`, and
`web/utilities/transcoder.php` are **hand-synced twins** with
[csl-apidev](https://github.com/sanskrit-lexicon/csl-apidev) (guarded by
`csl-apidev`'s `twin-drift.yml`). Propagate edits the same cycle via
`v02/apidev_copy.sh` (hardcoded `/c/xampp/htdocs/cologne/` paths; skips
`transcoder.php` — copy that by hand). Before assuming either side is current,
run [`/cologne-fork-sync-check`](https://github.com/gasyoun/claude-config/blob/main/commands/cologne-fork-sync-check.md)
(`python Uprava/tools/cologne_fork_sync_check.py`).

**`og_meta.php`:** [`v02/makotemplates/web/og_meta.php`](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/main/v02/makotemplates/web/og_meta.php)
is canonical. Never patch `csl-apidev/og_meta.php` alone. `csl-westergaard`,
`csl-whitroot`, `csl-kale`, and `csl-inflect` vendor unguarded byte-identical
copies — re-copy there too.

## XSS & bug routing

Use context-correct `htmlspecialchars(ENT_QUOTES)` / `json_encode(JSON_HEX_*)`
([`/cologne-php-xss-sweep`](https://github.com/gasyoun/claude-config/blob/main/commands/cologne-php-xss-sweep.md)).
Do **not** add new `innerHTML` assignments. Display bug (wrong rendering of
correct text) → this repo. Wrong text → `csl-orig` via the correction queue.

## Do not

- Commit or push [csl-orig](https://github.com/sanskrit-lexicon/csl-orig).
- Edit `basicadjust.php` / `basicdisplay.php` here and leave `csl-apidev` stale (or the reverse).
- Treat `v00/` or the 2018 `.org` readmes as the current pipeline.

## Pointers

- [SANSKRIT_CONTEXT_PRIMER.md](https://github.com/gasyoun/github-spine/blob/main/SANSKRIT_CONTEXT_PRIMER.md)
- Issues use the **Cologne tooling-repo taxonomy**:
  [`/cologne-tooling-runbook`](https://github.com/gasyoun/claude-config/blob/main/commands/cologne-tooling-runbook.md)
  and [observatory tooling runbook](https://github.com/sanskrit-lexicon/csl-observatory/blob/main/runbook/cologne-tooling-runbook.md).

_Dr. Mārcis Gasūns_
