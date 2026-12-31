"""generated_tree_smoke.py - the GENERATED app works, not just the templates.

1. Every tracked template is listed in v02/inventory.txt or in NOT_SHIPPED.
   generate.py copies only what the inventory names, so an unlisted file never
   reaches a deployed dictionary.
2. A generated tree with a one-record fixture database answers getword.php for
   an entry with a literature citation, in each dictionary that uses the
   PWG link-target table.

Usage: python tests/generated_tree_smoke.py
"""

import os
import sqlite3
import subprocess
import sys
import tempfile
from concurrent.futures import ThreadPoolExecutor

REPO = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
V02 = os.path.join(REPO, "v02")

# Tracked templates that are deliberately not deployed.
NOT_SHIPPED = {
    "web/fonts-unused/Old Standard Indologique-Italic.otf",
    "web/fonts-unused/Old Standard Indologique-Italic.ttf",
    "web/fonts-unused/Old Standard Indologique-Regular.otf",
    "web/fonts-unused/sanskrit2003.ttf",
    "web/mobile1/main_mobile.js",
    "web/utilities/transcoder/deva1_slp1.xml",
    "web/utilities/transcoder/cache/deva1_slp1.php",
    "web/webtc/readme_getwork.txt",
    "web/webtc2/copilot_dialog_highlight.txt",
    "web/webtc2/unused_init_query.php",
}

# Dictionaries whose citations go through webtc/link_targets.php.
LOOKUP_DICTS = ("pwg", "pw", "pwkvn", "ben")


def check_inventory():
    out = subprocess.run(
        ["git", "ls-files", "-z", "--", "v02/makotemplates"],
        cwd=REPO, capture_output=True, check=True,
    ).stdout.decode("utf-8")
    prefix = "v02/makotemplates/"
    tracked = {p[len(prefix):] for p in out.split("\0") if p}
    listed = set()
    with open(os.path.join(V02, "inventory.txt"), encoding="utf-8") as f:
        for line in f:
            if line.strip() and not line.startswith(";"):
                listed.add(line.rstrip("\r\n").split(":")[1])
    missing = sorted(tracked - listed - NOT_SHIPPED)
    for path in missing:
        print(f"INVENTORY FAIL: {path} is tracked but never deployed")
    return not missing


def lookup(dictcode, out):
    sqlitedir = os.path.join(out, "web", "sqlite")
    os.makedirs(sqlitedir, exist_ok=True)
    ben = dictcode == "ben"  # own abbreviations and bibliography schema
    cite = "MBh. 1, 100" if ben else "MBH. 1,100"
    record = (
        "<H1><h><key1>rAma</key1><key2>rAma</key2></h>"
        f"<body>x <ls>{cite}</ls></body>"
        "<tail><L>1</L><pc>1-001</pc></tail></H1>"
    )
    db = sqlite3.connect(os.path.join(sqlitedir, f"{dictcode}.sqlite"))
    db.execute(f"create table {dictcode} (key varchar(100), lnum decimal(10,3), data text)")
    db.execute(f"insert into {dictcode} values ('rAma', 1, ?)", (record,))
    db.commit()
    db.close()
    table = dictcode + ("authtooltips" if ben else "bib")
    columns, row = (
        ("key text, data text", ("MBh.", "Mahabharata")) if ben else
        ("id text, code text, codecap text, data text", ("1", "MBH.", "MBH.", "Mahabharata"))
    )
    db = sqlite3.connect(os.path.join(sqlitedir, f"{table}.sqlite"))
    db.execute(f"create table {table} ({columns})")
    db.execute(f"insert into {table} values ({','.join('?' * len(row))})", row)
    db.commit()
    db.close()
    php = (
        "$_GET=$_REQUEST=['key'=>'rAma','filter'=>'slp1','transLit'=>'slp1'];"
        "require 'getword.php';"
    )
    res = subprocess.run(
        ["php", "-d", "log_errors=1", "-d", "error_log=", "-r", php],
        cwd=os.path.join(out, "web", "webtc"),
        capture_output=True, check=False,
    )
    html = res.stdout.decode("utf-8", "replace")
    err = res.stderr.decode("utf-8", "replace")
    if res.returncode != 0 or "sanskrit-lexicon-scans.github.io" not in html:
        return f"LOOKUP FAIL {dictcode}: exit={res.returncode}\n{(err or html)[-900:]}"
    return None


def main():
    ok = check_inventory()
    if V02 not in sys.path:
        sys.path.insert(0, V02)
    import generate as gen_mod

    inv = os.path.join(V02, "inventory.txt")
    mako = os.path.join(V02, "makotemplates")
    template_cache = {}
    with tempfile.TemporaryDirectory() as tmp:
        outs = {}
        for dictcode in LOOKUP_DICTS:
            out = os.path.join(tmp, dictcode)
            gen_mod.generate_dict(
                dictcode, inv, mako, os.path.join(V02, "distinctfiles", dictcode), out,
                template_cache=template_cache,
            )
            outs[dictcode] = out
        with ThreadPoolExecutor(4) as pool:
            for error in pool.map(lambda d: lookup(d, outs[d]), LOOKUP_DICTS):
                if error:
                    print(error)
                    ok = False
    print("generated tree smoke OK" if ok else "generated tree smoke FAIL")
    return 0 if ok else 1


if __name__ == "__main__":
    sys.exit(main())
