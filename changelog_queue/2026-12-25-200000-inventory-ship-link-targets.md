- **fix: regenerated dictionaries get `link_targets.php` again (25-12-2026):**
  it was missing from `v02/inventory.txt` since H7948, so the next regeneration
  would have broken every PWG, PW, PWKVN and BEN entry with a literature
  citation. The precompiled transcoder tables (#188) now ship too.
