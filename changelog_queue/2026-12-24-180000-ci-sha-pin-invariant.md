- **test: workflow SHA-pinning now enforced mechanically (24-12-2026,
  `tests/test_ci_invariants.py`):** every third-party `uses:` line in
  `.github/workflows/` must carry a 40-hex SHA pin — CI gained a dedicated
  step and the local gate a lane 12; both fail with the offending
  file:line list. Local `./` and `docker://` refs exempt. Positive and
  negative controls verified (an unpinned `actions/checkout@v4` scratch
  fixture is refused). Salvaged from the stale `chore/agent-text-ablation`
  branch; that branch's remaining payload (deleting `eval_smoke.py` and the
  ap90/wil/get3 smokes) contradicted deliberately-merged #190/#191 and was
  dropped.
