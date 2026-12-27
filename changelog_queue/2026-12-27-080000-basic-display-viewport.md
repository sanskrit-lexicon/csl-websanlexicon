- **fix: Basic display and front page are readable on phones (27-12-2026):**
  `index.php`, `webtc/indexcaller.php` and the French STC pages now carry a
  viewport tag, so phones no longer lay them out at 980 px and shrink them.
  At 600 px and below, the Basic display stacks its search controls, which
  keeps Corrections and Help on screen. Desktop rendering is unchanged. The
  List display and Advanced Search are not changed.
