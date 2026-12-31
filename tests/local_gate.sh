#!/bin/bash
# tests/local_gate.sh — G88 (H5778): the ONE local deterministic gate this repo
# never had (H1668 verdict: "no local deterministic gate — Semgrep is CI-only").
#
# Mirrors the ci.yml php-lint + python-lint lanes in one exit code so the same
# facts CI checks are checkable on a dev box WITHOUT a deployed dictionary
# tree (tests/webtc2_parity/run_all.sh stays the deep parity lane — it needs a
# live dictdir + query_dump.sqlite3 and cannot run bare).
#
# Lanes (identical rules to .github/workflows/ci.yml):
#   1. php -l over v02/makotemplates/**/*.php, skipping Mako directives
#      (<%, ${, % line-directives) — those compile in lane 3;
#   2. ast.parse over every tracked .py file (fatal; H7958);
#   3. Mako Template() compile over the same template set (fatal);
#   4. ruff check (WARN-only, --statistics by default; LOCAL_GATE_VERBOSE=1
#      for full output);
#   5. webbackup py3 smoke - compile + fixture behavior of the frozen
#      webbackup scripts (tests/webbackup_py3_smoke.py; fatal).
#   6. removedup smoke - golden dedup rows + atomic-write failure path +
#      argv CLI of v02/imagework/removedup.py (tests/removedup_smoke.py;
#      fatal; H7960).
#   7-15. eval, PHP smokes (get3, ap90, wil, mw, hom), CI invariants,
#      generated-tree smoke, and advisory semgrep if installed.
# Usage: sh tests/local_gate.sh
set -u
HERE=$(cd "$(dirname "$0")/.." && pwd)
cd "$HERE" || exit 1
fail=0

# python3 is the CI/POSIX interpreter name; fall back to 'python' where the
# python3 alias is a non-functional Store-shortcut stub (Windows dev boxes;
# same shape as the H7569 python3->python fallback in csl-guides).
PYBIN=python3
if ! python3 -c 'import sys' >/dev/null 2>&1; then
  if command -v python >/dev/null 2>&1 && python -c 'import sys' >/dev/null 2>&1; then
    PYBIN=python
  else
    echo "LOCAL GATE FAIL: no usable python3/python interpreter found"
    exit 1
  fi
fi

echo "== lane 1: php -l on verbatim PHP templates (mako-skipped) =="
"$PYBIN" - <<'PY'
import concurrent.futures, glob, re, subprocess, sys

mako_re = re.compile(r'<%|\$\{|^\s*%\s', re.M)
to_lint = []
skipped = 0
for f in sorted(glob.glob('v02/makotemplates/**/*.php', recursive=True)):
    with open(f, encoding='utf-8', errors='replace') as fh:
        if mako_re.search(fh.read()):
            skipped += 1
            continue
    to_lint.append(f)

# PHP 8.3+ supports linting multiple files in one invocation (avoids ~44 slow
# process spawns on Windows). Fall back to parallel per-file calls on < 8.3.
ver = subprocess.run(
    ['php', '-r', 'echo PHP_VERSION_ID;'],
    capture_output=True, text=True, check=False,
)
php_id = int(ver.stdout.strip()) if ver.returncode == 0 and ver.stdout.strip().isdigit() else 0
bad = 0
if to_lint and php_id >= 80300:
    res = subprocess.run(['php', '-l', *to_lint], capture_output=True, text=True, check=False)
    if res.returncode != 0:
        bad = 1
        for line in (res.stdout + '\n' + res.stderr).splitlines():
            if line and not line.startswith('No syntax errors detected in '):
                print(f'PHP SYNTAX FAIL: {line}')
elif to_lint:
    def lint_one(path):
        r = subprocess.run(['php', '-l', path], capture_output=True, text=True, check=False)
        if r.returncode != 0:
            msg = ' '.join((r.stdout + ' ' + r.stderr).splitlines()[:2])
            return path, msg
        return None
    with concurrent.futures.ThreadPoolExecutor(max_workers=8) as pool:
        for err in pool.map(lint_one, to_lint):
            if err:
                print(f'PHP SYNTAX FAIL: {err[0]}: {err[1]}')
                bad = 1

print(f'php -l: linted={len(to_lint)} skipped(mako)={skipped}')
sys.exit(bad)
PY
[ $? -eq 0 ] || fail=1

echo "== lane 2: parse-check every tracked .py (H7958: was v02/*.py only) =="
"$PYBIN" - <<'PY'
import ast, subprocess, sys
try:
    files = subprocess.run(['git', 'ls-files', '*.py'],
                           capture_output=True, text=True, check=True).stdout.split()
except Exception as e:
    print(f'PARSE FAIL: cannot list tracked .py files: {e}'); sys.exit(1)
bad = 0
for f in files:
    try:
        ast.parse(open(f, encoding='utf-8').read())
    except SyntaxError as e:
        print(f'PARSE FAIL {f}: {e}'); bad = 1
print(f'tracked .py files parse OK ({len(files)})' if not bad else 'parse errors')
sys.exit(bad)
PY
[ $? -eq 0 ] || fail=1

echo "== lane 3: mako compile-check templates =="
# BUGHUNT-FINDINGS-03.11.2026 LOW-2: lane 3 used to die on the raw mako
# import traceback with an unnamed verdict when mako was not installed, so a
# dev box could not tell what failed. Fail CLOSED with a named reason
# instead — a skipped lane is not allowed.
if ! "$PYBIN" -c 'import mako' >/dev/null 2>&1; then
  echo "MAKO NOT INSTALLED — lane 3 cannot be skipped; run: pip install mako"
  fail=1
else
"$PYBIN" - <<'PY'
import glob, sys
from mako.template import Template
bad = 0; ok = 0
for f in glob.glob('v02/makotemplates/**/*.php', recursive=True):
    # Mirror the ci.yml mako lane: precompiled transcoder caches (#188) are
    # generated PHP arrays with non-UTF-8 payloads, not Mako templates.
    if '/transcoder/cache/' in f.replace('\\', '/'):
        continue
    try:
        Template(filename=f, input_encoding='utf-8'); ok += 1
    except Exception as e:
        print(f'MAKO FAIL {f}: {type(e).__name__}: {e}'); bad = 1
print(f'mako compile: ok={ok} bad={bad}')
sys.exit(bad)
PY
[ $? -eq 0 ] || fail=1
fi

echo "== lane 4: ruff (warn-only, mirrors CI) =="
if command -v ruff >/dev/null 2>&1; then
  if [ "${LOCAL_GATE_VERBOSE:-0}" = "1" ]; then
    ruff check . || echo "WARN: ruff reported findings (advisory, as in CI)"
  else
    ruff check --statistics . || echo "WARN: ruff reported findings (advisory, as in CI; set LOCAL_GATE_VERBOSE=1 for details)"
  fi
else
  echo "WARN: ruff not installed — lane skipped (advisory lane)"
fi

echo "== lane 5: webbackup py3 smoke (H7958) =="
"$PYBIN" tests/webbackup_py3_smoke.py || fail=1

echo "== lane 6: removedup smoke (H7960) =="
"$PYBIN" tests/removedup_smoke.py || fail=1

echo "== lane 7: eval smoke (generator + xss + fork-sync) =="
"$PYBIN" tests/eval_smoke.py || fail=1

echo "== lane 9: get3 prefix lookup smoke =="
php tests/get3_prefix_smoke.php || fail=1

echo "== lane 10: ap90 parenthesis line-break smoke =="
php tests/ap90_paren_break_smoke.php || fail=1

echo "== lane 11: wil italic lex smoke =="
php tests/wil_italic_lex_smoke.php || fail=1

echo "== lane 15: mw chg del paren smoke =="
php tests/mw_chg_del_paren_smoke.php || fail=1

echo "== lane 14: hom head limit smoke =="
php tests/hom_head_limit_smoke.php || fail=1

echo "== lane 12: CI invariants (workflow SHA-pin enforcement) =="
"$PYBIN" tests/test_ci_invariants.py || fail=1

echo "== lane 13: generated tree smoke (inventory + citation lookup) =="
"$PYBIN" tests/generated_tree_smoke.py || fail=1

echo "== lane 8: semgrep (advisory if not installed) =="
if command -v semgrep >/dev/null 2>&1; then
  semgrep scan --config p/php --config p/security-audit --exclude v00 --metrics off --quiet . || { echo "SEMGREP FAIL"; fail=1; }
else
  echo "WARN: semgrep not installed — lane skipped"
fi

if [ $fail -eq 0 ]; then
  echo "LOCAL GATE OK"
else
  echo "LOCAL GATE FAIL"
fi
exit $fail
