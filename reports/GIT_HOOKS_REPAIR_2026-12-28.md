_Created: 28-12-2026 · Last updated: 31-12-2026_

# Git hooks repair (PR #209)

Scope: the repository hooks in [`.pre-commit-config.yaml`](https://github.com/sanskrit-lexicon/csl-websanlexicon/blob/6afa56b25aa580bb5349127dc0e023b8e48a3213/.pre-commit-config.yaml). Global Claude Code hooks were not touched. Change: [PR #209](https://github.com/sanskrit-lexicon/csl-websanlexicon/pull/209).

## Fixed

| Problem | Fix |
|---|---|
| The `ruff` hook never worked: YAML split its `--select` list into four arguments | Quoted it; checks syntax errors and undefined names, skips `v00/` |
| The line-ending hook rewrote 2,835 files in a Windows checkout; the index is already all LF | Removed |
| Whitespace fixers changed golden test files and PHP files shared with `csl-apidev` | Limited to Python, shell, YAML and Markdown, outside `v00/` and test data |
| `tests/local_gate.sh` ran only by hand | New `pre-push` hook runs it |

## Testing

- A real `git push` to a throwaway local repository ran the full gate, which ended `LOCAL GATE OK`.
- That push also showed the whitespace fixers running at push time and rewriting files. They are now limited to commit time. This was checked per hook, without a second full push.
- All PR checks on commit `6afa56b` passed; the Dependabot auto-merge job was skipped.

## Open

- The gate took about 7–8 minutes inside the push and 4.5 minutes when run on its own. The PHP syntax check and `tests/eval_smoke.py` took the most time. **Update 31-12-2026 (`fix/pitfalls-and-gate-speed`):** after batching `php -l` on PHP 8.3+, switching ruff to `--statistics` (full output via `LOCAL_GATE_VERBOSE=1`), caching Mako templates and skipping redundant static-file copies inside `tests/eval_smoke.py` (keeping full CLI copies + `php -l` for `gra`/`ap90`), batching `check_fork_sync()` git calls, reusing cached templates in `tests/generated_tree_smoke.py`, and hoisting `prepare()` in `tests/get3_prefix_smoke.php`, a standalone local run dropped from ~70 s (3,019 lines) to **11.3 s** (78 lines); `eval_smoke.py` dropped from 24.0 s to **3.9 s**.
- The hooks are not installed yet. After the merge: `pre-commit install`. All worktrees of a clone share installed hooks, and a branch with the old configuration could have its files rewritten on commit.
- Undo: `pre-commit uninstall -t pre-commit -t pre-push`.

_Dr. Mārcis Gasūns_
