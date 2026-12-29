# Threat model: csl-websanlexicon
<!-- threat-model-format: 1 -->

## System
`csl-websanlexicon` is the **Python + Mako web-frontend generator** and PHP/SQLite template library for the Cologne Digital Sanskrit Dictionaries (`sanskrit-lexicon.uni-koeln.de`). Running `v02/generate_web.sh <dict> <parent-dir>` renders a self-contained PHP + SQLite web app per dictionary (`mw`, `ap90`, `pwg`, …) from `v02/makotemplates/web/` and `v02/distinctfiles/<dict>/`. Three core PHP files (`basicadjust.php`, `basicdisplay.php`, `getword_data.php`) are canonical here and hand-synced into `csl-apidev`. Non-shipping areas: `v00/` (legacy 2020 reference), `docs/`, `tests/`, `.github/`.

## Principals
- P1 Anonymous HTTP client: any unauthenticated user or bot querying a deployed per-dictionary web app. Controls: query/POST parameters (`key`, `lnum`, `input`, `output`, `accent`, `filter`, `transLit`, `page`, `direction`, `callback`, `dict`) and cookies/UI state. Trusted for: nothing (read-only public dictionary browsing).
- P2 Repository contributor / PR author: submits template, generator, or workflow changes via GitHub PR. Controls: PR diffs, commit messages, template strings. Trusted for: untrusted until reviewed.
- P3 Server operator (Cologne host / XAMPP user): runs `v02/redo_cologne_all.sh` / `v02/redo_xampp_all.sh`, supplies dictionary SQLite files, and configures Apache/PHP. Trusted for: build environment, SQLite data integrity, and web-server routing.

## Assets
- A1 Integrity & origin security of every generated dictionary web app on `sanskrit-lexicon.uni-koeln.de` (and local XAMPP installs): no reflected/stored XSS across ~40 generated dictionary sites multiplying a single template bug.
- A2 Host filesystem & availability: no SQL injection, arbitrary file open/path traversal, or resource exhaustion via malformed query parameters or regex/XML processing.
- A3 Build-time integrity: Python + Mako generation must not permit unintended code execution from dictionary metadata or `distinctfiles/<dict>/` inputs.
- A4 Supply-chain / CI integrity: least-privilege GitHub Actions workflows and parity with `csl-apidev`.

## Wanted
- W1 Reflected XSS or attribute/JS-context injection in any template under `v02/makotemplates/web/` (a single defect replicates across every deployed dictionary). Where: S1, S2. Why: impacts all ~40 dictionary frontends simultaneously.
- W2 SQL injection or unvalidated parameter interpolation in `dal.php` / `getword.php` / `indexcaller.php` / `servepdf.php`. Where: S1, S2. Why: bypasses read-only lookup intent or causes DoS.
- W3 Path traversal or unvalidated file/page inclusion in `servepdf.php`, `dispitem.php`, or `distinctfiles/` overrides. Where: S1, S2. Why: exposes host files or enables arbitrary file/wrapper reads.
- W4 Template divergence or security-control drift between `csl-websanlexicon` canonical files and `csl-apidev` forks (including `og_meta.php`, `security_headers.php`). Where: S1, S2. Why: fixes applied in one repo silently miss the other.
- W5 Unsafe Mako rendering, shell-command interpolation in `*.sh`, or unguarded file writes in `v02/generate.py`. Where: S3. Why: build-time code execution or path traversal during regeneration.
- W6 CI workflow privilege escalation or mutable third-party action references. Where: S4. Why: compromises canonical template repo.

## Not wanted
- N1 Lack of authentication on public dictionary web frontends. Reason: open-access academic dictionaries by design. Source: `README.md`.
- N2 Raw `php -l` failures on files marked `T` (Mako templates) in `v02/inventory.txt`. Reason: expected syntax (`${...}` / `<% %>`) before Mako compilation. Source: `README.md`.
- N3 Legacy `v00/` directory unless explicitly deployed. Reason: kept for reference only (assumed not served in production). Source: `README.md`.

## Validation
- V1 Every finding identifies the canonical template or generator path, the parameter/input controlled by P1 or P2, the sink, and whether it affects all generated dictionaries or a single `distinctfiles/<dict>/` override.
- V2 Do not duplicate identical findings per generated copy; report once at the canonical template in `v02/makotemplates/`.
- V3 Deployment facts absent from the repo (which `v00/` or `distinctfiles/` paths are web-exposed, Apache/PHP config, rate limiting) are `needs_validation` without severity.
- V4 Local checks (no target execution outside a sandbox): `sh tests/local_gate.sh`, `sh tests/golden_link_targets/run_golden.sh`.

## Surfaces
### S1 Generated PHP frontend templates (`webtc/` & root `web/`)
- paths: `v02/makotemplates/web/*.php`, `v02/makotemplates/web/webtc/*.php`, `v02/makotemplates/web/webtc1/*.php`, `v02/makotemplates/web/webtc2/*.php`, `v02/makotemplates/web/mobile1/*.php`, `v02/makotemplates/web/sqlite/*.php`
- reached by: P1
- input: `$_REQUEST`, `$_GET`, `$_POST` parameters (`key`, `lnum`, `input`, `output`, `accent`, `filter`, `transLit`, `page`, `direction`, `callback`)
- invariants:
  - I1 Baseline HTTP security headers helper exists for parity with `csl-apidev`. Enforced: `v02/makotemplates/web/security_headers.php` (verify every entry point includes it before output).
  - I2 Open Graph metadata composed from structured data rows rather than raw user input. Enforced: `v02/makotemplates/web/og_meta.php` (verify escaping on dynamic fields).
- sinks: HTML/JS string output, SQLite queries via `dal.php`, `servepdf.php` image/PDF paths, `BasicDisplay` XML→HTML.

### S2 Client-side JS & per-dictionary overrides
- paths: `v02/makotemplates/web/**/*.js`, `v02/makotemplates/web/**/*.html`, `v02/distinctfiles/**`
- reached by: P1 (JS/HTML inputs); P2/P3 (per-dict overrides)
- input: URL hash/query params, AJAX HTML responses from `webtc/`, per-dictionary templates
- invariants:
  - I3 Link-target generation validated against golden regression baseline. Enforced: `tests/golden_link_targets/run_golden.sh`.
- sinks: `innerHTML` / DOM insertion, dynamic `<script>` / `onclick` construction, per-dict overrides shadowing security fixes.

### S3 Python + Mako generator & shell build scripts
- paths: `v02/generate.py`, `v02/generate_web.sh`, `v02/apidev_copy.sh`, `v02/redo_cologne_all.sh`, `v02/redo_xampp_all.sh`, `v02/inventory.txt`
- reached by: P3 (local/server operator), P2 (PRs modifying templates/scripts)
- input: dictionary code arg, parent directory arg, `inventory.txt`, `distinctfiles/<dict>/`
- invariants:
  - I4 Mako compile check and `ruff` run on every PR in CI. Enforced: `.github/workflows/ci.yml`.
- sinks: shell variable expansion, filesystem copy/delete (`inventory.txt` actions `C`/`CD`/`T`/`D`), Mako template execution.

### S4 CI / GitHub Actions workflows
- paths: `.github/workflows/*.yml`
- reached by: P2
- input: PR events, pushes, workflow inputs
- invariants:
  - I5 Semgrep PHP scanning runs on PRs and pushes (CodeQL has no PHP analyzer). Enforced: `.github/workflows/semgrep.yml`.
  - I6 Explicit least-privilege `permissions:` blocks and SHA-pinned third-party actions (in progress).
- sinks: `GITHUB_TOKEN`, PR auto-merge, SAST gates.

## Global invariants
- G1 Changes to `basicadjust.php`, `basicdisplay.php`, `getword_data.php`, and `og_meta.php` land here first and propagate to `csl-apidev` (parity check via `csl-apidev/tools/fork_sync_check.php` and `twin-drift.yml`).
- G2 No authentication or private user data is stored in generated dictionary apps (public read-only dictionaries, assumed).

---
_Draft generated 2026-12-29 from source and `README.md`. Marked `(assumed)` items and `Not wanted` require owner confirmation before treating as authoritative._
