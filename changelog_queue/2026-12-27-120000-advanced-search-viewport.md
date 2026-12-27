- **fix: Advanced Search is readable on phones (27-12-2026):**
  `webtc2/index.php` now carries a viewport tag and, at 700 px and below, a
  one-column layout: search form, a short result list, the highlight buttons,
  then the entries. `webtc2/main.js` closes the on-screen keyboard after a
  search and scrolls the results into view. Desktop rendering is unchanged.
