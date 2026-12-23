_Created: 23-12-2026 · Last updated: 23-12-2026_

# Prefix search `get3()` scans the whole dictionary table

## Finding

Checked on `origin/main` at `63ff567`.

`get3()` in `v02/makotemplates/web/webtc/dal.php` runs `key LIKE :pat` without `PRAGMA case_sensitive_like=true`, which its sibling queries set. The index on `key` (`CREATE INDEX datum`, from csl-pywork `sqlite.py`) is case-sensitive, so SQLite cannot use it for this query.

The only caller found is `list1b()` in `webtc1/listhiermodel.php`. It runs when there is no exact headword match, retrying with shorter prefixes.

## Measurements

Synthetic table of 287,000 random keys, 400 bytes of data per row, in memory, SQLite 3.49.1 through Python. Query: `select * from mw where key LIKE ? order by lnum`.

| Prefix | Without pragma | With pragma |
|---|---|---|
| `ka%` | 186 ms | 1 ms |
| `karm%` (no matches) | 280 ms | 0.03 ms |
| `a%` | 193 ms | 125 ms |

Not measured: real dictionary data, the production server, PHP overhead.

## Change

1. `get3()` sets the pragma and orders by `lnum,rowid`.
2. `list1b()` passes its filter to `get3()`, which stops at the first usable row.

PHP 8.3, on-disk synthetic table of the same size, one call including opening the database:

| Prefix | Before | After |
|---|---|---|
| `a` | 907 ms | 254 ms |
| `ka` | 706 ms | 11 ms |
| `karm` (no matches) | 934 ms | 1.5 ms |
| `qqqqqqqq` (no matches) | 565 ms | 3.7 ms |

Calling `get3()` without a filter on a very broad prefix (`a`) got slower (2.5 s): it now sorts the matches instead of walking the `lnum` index. No caller in this repo does that.

`tests/get3_prefix_smoke.php` checks that the first match is unchanged and that the index is used; it fails when the pragma is removed.

Not checked: whether csl-apidev's copy has the same query.

_Dr. Mārcis Gasūns_
