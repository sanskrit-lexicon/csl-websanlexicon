<?php
// Long entries such as PWG kim and GRA pra showed no text: the step that removes <hom> from the
// head searched the whole record and ran into PHP's backtracking limit.
// Usage: php tests/hom_head_limit_smoke.php
$webtc = __DIR__ . '/../v02/makotemplates/web/webtc';
// stubs first: the real dal.php requires a Mako template (see the stubs)
set_include_path(__DIR__ . '/golden_link_targets/stubs' . PATH_SEPARATOR . $webtc . PATH_SEPARATOR . get_include_path());
require $webtc . '/basicadjust.php';
ini_set('pcre.jit', '0'); // as parm.php does on the site; the limit needs it

$ba = (new ReflectionClass('BasicAdjust'))->newInstanceWithoutConstructor();
$ba->pagecol = '';

$long = str_repeat('Wort <hom>1.</hom> ' . str_repeat('und so weiter ', 700), 12);
// name => (head, body, expected head)
$cases = array(
  'long body, no hom in head' => array('<key1>kim</key1><key2>kim</key2>', $long, '<key2>kim</key2>'),
  'long body, hom in head' => array('<key1>kim</key1><key2>kim</key2><hom>1</hom>', $long, '<key2>kim</key2>'),
  'short body keeps its hom' => array('<key1>a</key1><key2>a</key2><hom>2</hom>', 'x <hom>1.</hom> y', '<key2>a</key2>'),
);
$fail = 0;
foreach (array('pwg', 'gra') as $dict) foreach ($cases as $name => $case) {
  $ba->dict = $dict;
  $ba->getParms = (object) array('dict' => $dict);
  list($head, $body, $want) = $case;
  $got = $ba->line_adjust("<H1><h>$head</h><body>$body</body><tail><L>1</L><pc>1</pc></tail></H1>");
  $at = strpos((string) $got, '<body>');
  $gothead = substr((string) $got, 0, (int) $at);
  if ($at === false || strpos($gothead, $want) === false || strpos($gothead, '<hom>') !== false
      || substr_count($got, '<hom>') !== substr_count($body, '<hom>')) {
    echo "FAIL $dict: $name\n  head '$gothead', length " . strlen((string) $got) . "\n"; $fail = 1;
  }
}
echo $fail ? "hom head limit smoke FAIL\n" : 'hom head limit smoke OK (' . 2 * count($cases) . " cases)\n";
exit($fail);
