<?php
// Issue #160: WIL entries with <lex> inside italics showed blank, because the
// per-<lex> <div> wrapper produced mis-nested XML.
// Usage: php tests/wil_italic_lex_smoke.php
$webtc = __DIR__ . '/../v02/makotemplates/web/webtc';
// stubs first: the real dal.php requires a Mako template (see the stubs)
set_include_path(__DIR__ . '/golden_link_targets/stubs' . PATH_SEPARATOR . $webtc . PATH_SEPARATOR . get_include_path());
require $webtc . '/basicadjust.php';

class NoAbbrev { public $tabname = ''; function getgeneral($key, $table) { return array(); } }
$ref = new ReflectionClass('BasicAdjust');
$ba = $ref->newInstanceWithoutConstructor();
$ba->dict = 'wil';
$ba->getParms = (object) array('dict' => 'wil');
$ba->pagecol = '';
$prop = $ref->getProperty('dal_ab');
$prop->setAccessible(true);
$prop->setValue($ba, new NoAbbrev());

// body => expected number of <div> wrappers, shapes taken from wil.txt
$cases = array(
  'nitya'  => array('<lex>mfn.</lex> <i><lex>adj.</lex></i> (x) <lex>n.</lex> y', 2),
  'nitAnta' => array('<i><lex>adj.</lex></i> <lex>mfn.</lex> (x) <lex>adv.</lex> <lex>n.</lex> y', 3),
  'italic without lex' => array('<lex>m.</lex> x <i><lex>sub.</lex></i> y <i>z</i>', 1),
  'lex inside longer italic' => array('<i>If an <lex>adj.</lex> follows</i> x', 0),
  'two plain lex' => array('<lex>m.</lex> x <lex>f.</lex> y', 2),
  'etymology, no lex' => array('x <ab>E.</ab> y', 1),
);
$fail = 0;
libxml_use_internal_errors(true);
foreach ($cases as $name => $case) {
  list($body, $want) = $case;
  $got = $ba->line_adjust("<H1><body>$body</body><tail><pc>1</pc></tail></H1>");
  $divs = substr_count($got, '<div n="1">');
  if (simplexml_load_string($got) === false || $divs !== $want) {
    echo "FAIL $name (divs $divs, want $want)\n  $got\n"; $fail = 1;
  }
  libxml_clear_errors();
}
echo $fail ? "wil italic lex smoke FAIL\n" : 'wil italic lex smoke OK (' . count($cases) . " cases)\n";
exit($fail);
