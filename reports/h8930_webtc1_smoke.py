#!/usr/bin/env python3
"""H8930 browser-smoke harness: Cologne webtc1 lazy keyboard.js (E037).

Assembles a local PHP docroot from the CURRENT makotemplates tree, renders
webtc1/index.php for dict 'pd' in BOTH modes (eager fallback + lazy), builds
a tiny fixture pd.sqlite so the real disphier.php/listhier.php endpoints
serve real results, and starts php -S.

Usage:
  python3 reports/h8930_webtc1_smoke.py setup   # build docroot + fixture
  python3 reports/h8930_webtc1_smoke.py serve   # php -S on 127.0.0.1:8899
Requires: php cli (sqlite3/pdo_sqlite), mako, sqlite3 binary.
"""
import os
import shutil
import sqlite3
import subprocess
import sys
from pathlib import Path

REPO = Path(__file__).resolve().parent.parent
SMOKE = Path(os.environ.get("TMPDIR", "/tmp")) / "h8930_webtc1_smoke"
DOCROOT = SMOKE / "docroot"
PORT = 8899
WEB = REPO / "v02" / "makotemplates" / "web"

# The three Template(...) calls below carry `# nosemgrep` for Semgrep's
# mako-templates-detected rule: this is a local smoke harness that renders the
# repository's own committed v02 templates into a temp docroot — no user
# input, nothing served. Not site code.

ROWS = [
    # (key, lnum, minimal H1 record in the make_input.php TSV shape)
    ("agna", "1", "<H1><key1>agna</key1><L>1</L><h1>agní</h1><pc>1</pc><body>AGNI: the fire god, acc. agnim</body></H1>"),
    ("agna", "2", "<H1><key1>agna</key1><L>2</L><h1>agní</h1><pc>2</pc><body>AGNI 2: name of a s\u0101man</body></H1>"),
    ("deva", "3", "<H1><key1>deva</key1><L>3</L><h1>devá</h1><pc>3</pc><body>DEVA: a god, heavenly, divine</body></H1>"),
    ("devam", "4", "<H1><key1>devam</key1><L>4</L><h1>devám</h1><pc>4</pc><body>DEVAM: acutely, immediately</body></H1>"),
]


def build_docroot(lazy: bool) -> Path:
    mode = "lazy" if lazy else "eager"
    root = SMOKE / mode / "docroot"
    if (SMOKE / mode).exists():
        shutil.rmtree(SMOKE / mode)
    root.parent.mkdir(parents=True, exist_ok=True)
    shutil.copytree(WEB, root)
    # render webtc1/index.php for dict pd
    sys.path.insert(0, str(REPO / "v02"))
    from mako.template import Template
    from dictparms import alldictparms  # noqa: E402

    parms = dict(alldictparms["pd"])

    def render_into(relpath: str, src_file: Path) -> None:
        tpl = Template(filename=str(src_file), input_encoding="utf-8")  # nosemgrep: python.lang.security.audit.mako-templates-detected.mako-templates-detected
        (root / relpath).write_text(tpl.render_unicode(**parms), encoding="utf-8")

    # every mako-templated backend page under webtc/ + webtc1/ gets rendered,
    # exactly like generate.py does (plain PHP files stay as copied)
    import re

    for sub in ("webtc", "webtc1"):
        for f in sorted((WEB / sub).glob("*.php")):
            text = f.read_text(encoding="utf-8", errors="replace")
            if re.search(r"\$\{|%if|%for|%while", text):
                render_into(f"{sub}/{f.name}", f)
    if not lazy:
        # eager fallback render: flip the template switch in a temp copy
        src = (WEB / "webtc1" / "index.php").read_text(encoding="utf-8")
        assert "WEBTC1_LAZY_KEYBOARD = True" in src
        tmp = SMOKE / f"index_eager.mako.php"
        SMOKE.mkdir(parents=True, exist_ok=True)
        tmp.write_text(src.replace("WEBTC1_LAZY_KEYBOARD = True", "WEBTC1_LAZY_KEYBOARD = False"), encoding="utf-8")
        tpl = Template(filename=str(tmp), input_encoding="utf-8")  # nosemgrep: python.lang.security.audit.mako-templates-detected.mako-templates-detected
    else:
        tpl = Template(filename=str(WEB / "webtc1" / "index.php"), input_encoding="utf-8")  # nosemgrep: python.lang.security.audit.mako-templates-detected.mako-templates-detected
    out = tpl.render_unicode(**parms)
    (root / "webtc1" / "index.php").write_text(out, encoding="utf-8")
    # fixture DB
    dbdir = root / "sqlite"
    dbdir.mkdir(exist_ok=True)
    db = dbdir / "pd.sqlite"
    db.unlink(missing_ok=True)
    con = sqlite3.connect(db)
    con.execute("CREATE TABLE pd (key VARCHAR(100) NOT NULL, lnum DECIMAL(10,2) UNIQUE, data TEXT NOT NULL)")
    con.executemany("INSERT INTO pd VALUES (?,?,?)", ROWS)
    con.execute("CREATE INDEX datum ON pd(key)")
    con.commit()
    con.close()
    # dictinfo.php resolves sqlite as <webparent>/web/sqlite (sibling 'web'
    # dir dev convention) — give each docroot such a sibling via symlink.
    link = root.parent / "web"
    if not link.exists():
        link.symlink_to("docroot")
    return root


def main() -> None:
    cmd = sys.argv[1] if len(sys.argv) > 1 else "setup"
    if cmd == "setup":
        for lazy in (True, False):
            root = build_docroot(lazy)
            print(f"docroot_{ 'lazy' if lazy else 'eager' }: {root}")
        return
    if cmd == "serve":
        root = build_docroot(True)
        subprocess.run(["php", "-S", f"127.0.0.1:{PORT}", "-t", str(root)], check=True)
        return
    raise SystemExit(f"unknown cmd {cmd}")


if __name__ == "__main__":
    main()
