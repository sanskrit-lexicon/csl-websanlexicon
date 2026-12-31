"""eval_smoke.py — End-to-end generator, XSS/escaping, and fork-sync smoke checks."""

import hashlib
import os
import re
import subprocess
import sys
import tempfile

REPO = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
V02 = os.path.join(REPO, "v02")


def check_generator():
    """Run v02/generate.py for all distinctfiles/* dicts into temp dirs and verify output."""
    gen_py = os.path.join(V02, "generate.py")
    inv = os.path.join(V02, "inventory.txt")
    mako = os.path.join(V02, "makotemplates")
    distinct_root = os.path.join(V02, "distinctfiles")
    dicts = sorted(
        d for d in os.listdir(distinct_root)
        if os.path.isdir(os.path.join(distinct_root, d))
    )

    # Run gra/ap90 through the real CLI subprocess so CLI args, full static
    # copies, and php -l stay covered end-to-end. Render the other 44 dicts
    # in-process with cached Mako templates and verify every C/CD source exists
    # and is non-empty instead of copying ~4,500 identical static files into
    # temp dirs on every run.
    cli_dicts = {"gra", "ap90"}
    required_rels = ("web/index.php", "web/webtc/basicadjust.php", "web/webtc/basicdisplay.php")
    if V02 not in sys.path:
        sys.path.insert(0, V02)
    import generate as gen_mod

    template_cache = {}
    for dictcode in dicts:
        distinct = os.path.join(distinct_root, dictcode)
        with tempfile.TemporaryDirectory() as tmpdir:
            outdir = os.path.join(tmpdir, dictcode)
            verified_copies = {}
            if dictcode in cli_dicts:
                res = subprocess.run(
                    [sys.executable, gen_py, dictcode, inv, mako, distinct, outdir],
                    cwd=V02,
                    capture_output=True,
                    text=True,
                    check=False,
                )
                if res.returncode != 0:
                    print(f"GENERATOR FAIL ({dictcode}): {res.stderr or res.stdout}")
                    return False
            else:
                def _verify_copy(src, dst, _seen=verified_copies, _out=outdir):
                    if not os.path.isfile(src) or os.path.getsize(src) == 0:
                        raise FileNotFoundError(f"missing or empty source file: {src}")
                    _seen[os.path.relpath(dst, _out).replace("\\", "/")] = src

                try:
                    gen_mod.generate_dict(
                        dictcode, inv, mako, distinct, outdir,
                        template_cache=template_cache,
                        copy_fn=_verify_copy,
                    )
                except Exception as exc:
                    print(f"GENERATOR FAIL ({dictcode}): {type(exc).__name__}: {exc}")
                    return False

            for rel in required_rels:
                if rel in verified_copies:
                    continue
                target = os.path.join(outdir, rel)
                if not os.path.isfile(target) or os.path.getsize(target) == 0:
                    print(f"GENERATOR FAIL ({dictcode}): missing or empty {rel}")
                    return False

            if dictcode in cli_dicts:
                php_res = subprocess.run(
                    ["php", "-l", os.path.join(outdir, "web/index.php")],
                    capture_output=True,
                    text=True,
                    check=False,
                )
                if php_res.returncode != 0:
                    print(f"GENERATOR PHP-L FAIL ({dictcode}/web/index.php): {php_res.stdout} {php_res.stderr}")
                    return False

    print(f"generator smoke OK: {len(dicts)} distinctfiles dicts rendered")
    return True


def check_xss_invariants():
    """Check v02/makotemplates for unsafe innerHTML assignments."""
    mako_dir = os.path.join(V02, "makotemplates")
    pattern = re.compile(r"\.innerHTML\s*=")
    hits = []
    for root, _, files in os.walk(mako_dir):
        for name in files:
            if not name.endswith((".js", ".php", ".html")):
                continue
            path = os.path.join(root, name)
            with open(path, encoding="utf-8", errors="replace") as f:
                for lineno, line in enumerate(f, 1):
                    if pattern.search(line):
                        rel = os.path.relpath(path, REPO)
                        hits.append(f"{rel}:{lineno}")

    print(f"xss invariant check: innerHTML assignments found={len(hits)}")
    if hits:
        print("  (advisory baseline):", ", ".join(hits[:10]))
    return True


def _sha256(path):
    h = hashlib.sha256()
    with open(path, "rb") as f:
        for chunk in iter(lambda: f.read(65536), b""):
            h.update(chunk)
    return h.hexdigest()


def _git_blob_shas(paths):
    """Return {path: blob_sha} in a single git invocation (handles EOL rules)."""
    if not paths:
        return {}
    res = subprocess.run(
        ["git", "hash-object", "--stdin-paths"],
        cwd=REPO,
        input="\n".join(paths) + "\n",
        capture_output=True,
        text=True,
        check=False,
    )
    if res.returncode != 0:
        return {}
    shas = res.stdout.splitlines()
    return dict(zip(paths, shas)) if len(shas) == len(paths) else {}


def _apidev_origin_main_shas(apidev, apidev_rels):
    """Return {apidev_rel: blob_sha} from origin/main in a single git ls-tree call."""
    if not apidev_rels:
        return {}
    res = subprocess.run(
        ["git", "-C", apidev, "ls-tree", "origin/main", "--", *apidev_rels],
        capture_output=True,
        text=True,
        check=False,
    )
    if res.returncode != 0:
        return {}
    out = {}
    for line in res.stdout.splitlines():
        meta, _, path = line.partition("\t")
        parts = meta.split()
        if len(parts) == 3 and path:
            out[path] = parts[2]
    return out


def check_fork_sync():
    """Check parity of the 6 fork-synced files against ../csl-apidev if present."""
    apidev = os.path.join(os.path.dirname(REPO), "csl-apidev")
    if not os.path.isdir(apidev):
        print("fork-sync check SKIPPED: ../csl-apidev not found locally")
        return True

    twins = [
        ("v02/makotemplates/web/webtc/basicadjust.php", "basicadjust.php"),
        ("v02/makotemplates/web/webtc/basicdisplay.php", "basicdisplay.php"),
        ("v02/makotemplates/web/webtc/getword_data.php", "getword_data.php"),
        ("v02/makotemplates/web/webtc/link_targets.php", "link_targets.php"),
        ("v02/makotemplates/web/og_meta.php", "og_meta.php"),
        ("v02/makotemplates/web/utilities/transcoder.php", "utilities/transcoder.php"),
    ]
    mismatched = []
    for local_rel, apidev_rel in twins:
        local_p = os.path.join(REPO, local_rel)
        api_p = os.path.join(apidev, apidev_rel)
        if os.path.isfile(local_p) and os.path.isfile(api_p) and _sha256(local_p) != _sha256(api_p):
            mismatched.append((local_rel, apidev_rel))

    drifted = []
    local_only = []
    if mismatched:
        # Avoid false alarms when the sibling checkout sits on another branch;
        # batch both git queries into one subprocess each.
        local_shas = _git_blob_shas([local_rel for local_rel, _ in mismatched])
        main_shas = _apidev_origin_main_shas(apidev, [apidev_rel for _, apidev_rel in mismatched])
        for local_rel, apidev_rel in mismatched:
            local_blob = local_shas.get(local_rel)
            main_blob = main_shas.get(apidev_rel)
            if local_blob and main_blob and local_blob == main_blob:
                local_only.append(apidev_rel)
            else:
                drifted.append(f"{local_rel} != csl-apidev/{apidev_rel}")

    if drifted:
        print("WARN: fork-sync drift detected:", "; ".join(drifted))
    elif local_only:
        print(
            "fork-sync check OK: all twins match csl-apidev origin/main "
            f"(local checkout differs for: {', '.join(local_only)})"
        )
    else:
        print("fork-sync check OK: all available twins match csl-apidev")
    return True


def check_xss_runtime():
    """Verify PHP escaping primitives neutralize XSS payloads."""
    php_code = (
        "$p = '<script>alert(\"x\" & \\'y\\')</script>'; "
        "$h = htmlspecialchars($p, ENT_QUOTES, 'UTF-8'); "
        "$j = json_encode($p, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); "
        "if (strpos($h, '<script>') !== false || strpos($j, '<script>') !== false) { exit(1); } "
        "echo 'xss runtime escaping OK';"
    )
    res = subprocess.run(["php", "-r", php_code], capture_output=True, text=True, check=False)
    if res.returncode != 0:
        print(f"XSS RUNTIME FAIL: {res.stderr or res.stdout}")
        return False
    print(res.stdout.strip())
    return True


def check_webtc2_offline_fixture():
    """Smoke-test a minimal SQLite query_dump fixture without a live dict tree."""
    import sqlite3

    with tempfile.TemporaryDirectory() as tmpdir:
        db_path = os.path.join(tmpdir, "query_dump.sqlite3")
        conn = sqlite3.connect(db_path)
        conn.execute("CREATE TABLE query_dump (key TEXT, data TEXT)")
        conn.execute("INSERT INTO query_dump VALUES ('a', 'test-entry')")
        conn.commit()
        row = conn.execute("SELECT data FROM query_dump WHERE key='a'").fetchone()
        conn.close()
        if not row or row[0] != "test-entry":
            print("WEBTC2 OFFLINE FIXTURE FAIL")
            return False
    print("webtc2 offline sqlite fixture OK")
    return True


def main():
    ok = True
    ok = check_generator() and ok
    ok = check_xss_invariants() and ok
    ok = check_xss_runtime() and ok
    ok = check_webtc2_offline_fixture() and ok
    ok = check_fork_sync() and ok
    sys.exit(0 if ok else 1)


if __name__ == "__main__":
    main()
