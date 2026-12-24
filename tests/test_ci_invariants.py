"""Mechanically verifiable invariants for .github/workflows/."""

import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
WORKFLOWS_DIR = ROOT / ".github" / "workflows"
SHA_PIN_RE = re.compile(r"^[^@]+@[0-9a-f]{40}(?:\s+#.*)?$")
USES_RE = re.compile(r"^\s*(?:-\s*)?uses:\s*(.+?)\s*$")


def test_workflow_actions_are_sha_pinned():
    """Every third-party `uses:` in .github/workflows/ must be pinned to a 40-hex SHA."""
    workflows = sorted(
        list(WORKFLOWS_DIR.glob("*.yml")) + list(WORKFLOWS_DIR.glob("*.yaml"))
    )
    assert workflows, "No workflow files found in .github/workflows/"

    unpinned = []
    for wf in workflows:
        for lineno, line in enumerate(wf.read_text(encoding="utf-8").splitlines(), 1):
            m = USES_RE.match(line)
            if not m:
                continue
            ref = m.group(1).strip().strip("\"'")
            if ref.startswith(("./", "docker://")):
                continue
            if not SHA_PIN_RE.match(ref):
                unpinned.append(f"{wf.name}:{lineno}: {ref}")

    assert not unpinned, "Unpinned GitHub Actions:\n" + "\n".join(unpinned)


if __name__ == "__main__":
    # Standalone runner (repo convention: smokes run as `python tests/<name>.py`,
    # no pytest dependency — mirrors eval_smoke.py / removedup_smoke.py wiring).
    import sys

    _tests = [
        (n, f)
        for n, f in sorted(globals().items())
        if n.startswith("test_") and callable(f)
    ]
    _failed = 0
    for _name, _fn in _tests:
        try:
            _fn()
            print(f"PASS {_name}")
        except AssertionError as e:
            _failed += 1
            print(f"FAIL {_name}: {e}")
    print(f"ci invariants: ran={len(_tests)} failed={_failed}")
    sys.exit(1 if _failed else 0)
