<?php
// Issue #47: an AP90 line break must not fall between '(' and its content.
// Usage: php tests/ap90_paren_break_smoke.php
$webtc = __DIR__ . '/../v02/makotemplates/web/webtc';
// stubs first: the real dal.php requires a Mako template (see the stubs)
set_include_path(__DIR__ . '/golden_link_targets/stubs' . PATH_SEPARATOR . $webtc . PATH_SEPARATOR . get_include_path());
require $webtc . '/basicadjust.php';

$ba = (new ReflectionClass('BasicAdjust'))->newInstanceWithoutConstructor();
$ba->dict = 'ap90';
$ba->getParms = (object) array('dict' => 'ap90');

// input => expected, in the shape csl-pywork's make_xml emits
$cases = array(
  'x. (<div n="1"/><b>—</b> y) z' => 'x. <div n="1"/><b>—</b> (y) z',
  'x. (<div n="1"/><i>— n.</i>) z' => 'x. <div n="1"/><i>— (n.</i>) z',
  'x ( <div n="1"/><b>—</b> y)' => 'x  <div n="1"/><b>—</b> (y)',
  'x (<div n="1"/><b>2</b>)' => 'x <div n="1"/><b>(2</b>)',
  // unchanged: parenthesis not directly before the break, or numbered div
  'x (w, <div n="1"/><b>—</b> y)' => 'x (w, <div n="1"/><b>—</b> y)',
  'x. <div n="1"/><b>—</b> (y) z' => 'x. <div n="1"/><b>—</b> (y) z',
  'x (<div n="1"/> 1) y' => 'x (<div n="1"/> 1) y',
);
$fail = 0;
foreach ($cases as $in => $want) {
  $got = $ba->line_adjust($in);
  if ($got !== $want) { echo "FAIL '$in'\n  got  '$got'\n  want '$want'\n"; $fail = 1; }
}
echo $fail ? "ap90 paren smoke FAIL\n" : 'ap90 paren smoke OK (' . count($cases) . " cases)\n";
exit($fail);
