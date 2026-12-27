- **fix: List display is readable on phones (27-12-2026):** `webtc1/index.php`
  now carries a viewport tag and, at 700 px and below, a one-column layout:
  controls, a short word list, then the entry, which fills the rest of the
  screen. `webtc1/main.js` scrolls the short list to the current word. The two
  on-screen keyboards shrink to fit at 500 px and below. Desktop rendering is
  unchanged. Advanced Search is not changed.
