- **fix: the Ctrl+Enter correction box sends corrections again (27-12-2026):**
  on the Basic, List and Advanced Search pages the box opened and closed
  normally, but Send dropped the reader's text without an error. The setup
  script used jQuery's `$` before the deferred jQuery file had loaded, so the
  corrections address was never set. It now uses `window.addEventListener`.
