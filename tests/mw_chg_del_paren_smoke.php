<?php
// Issue #60: MW deletion markup must keep the parentheses that the MW
// convention places around struck botanical synonyms. The root cause of the
// missing "(", "Achyranthes Aspera" pair is the source data
// (csl-orig v02/mw/mw.txt L>592, fix PR csl-orig#2872), not the renderer;
// this smoke pins the renderer contract so the post-merge regeneration is
// verifiable: parens inside <old> land inside the line-through span, and
// absence of parens in the data is shown as-is (no invented parens).
// Usage: php tests/mw_chg_del_paren_smoke.php
$webtc = __DIR__ . '/../v02/makotemplates/web/webtc';
// stubs first: the real dal.php requires a Mako template (see the stubs)
set_include_path(__DIR__ . '/golden_link_targets/stubs' . PATH_SEPARATOR . $webtc . PATH_SEPARATOR . get_include_path());
require $webtc . '/basicadjust.php';

class NoAbbrev { public $tabname = ''; function getgeneral($key, $table) { return array(); } }
$ref = new ReflectionClass('BasicAdjust');
$ba = $ref->newInstanceWithoutConstructor();
$ba->dict = 'mw';
$ba->getParms = (object) array('dict' => 'mw');
$ba->pagecol = '';
$prop = $ref->getProperty('dal_ab');
$prop->setAccessible(true);
$prop->setValue($ba, new NoAbbrev());

// body => want the "(<bot>...</bot>)" pair inside the struck span
$cases = array(
  'del with parens, csl-orig#2872 data' => array(
    '<s>akzara</s> <chg type="del" n="1" src="mw"><old>(<bot>Achyranthes Aspera</bot>)</old></chg><info n="rev" pc="1308,2"/>',
    true,
  ),
  'del without parens, current csl-orig main data' => array(
    '<s>akzara</s> <chg type="del" n="1" src="mw"><old><bot>Achyranthes Aspera</bot></old></chg><info n="rev" pc="1308,2"/>',
    false,
  ),
);
$fail = 0;
libxml_use_internal_errors(true);
foreach ($cases as $name => $case) {
  list($body, $want) = $case;
  $got = $ba->line_adjust("<H1><key1>akzara</key1><key2>a-kza/ra</key2><body>$body</body><tail><L>592</L><pc>3,3</pc></tail></H1>");
  $xml = simplexml_load_string($got);
  $struck = strpos($got, 'text-decoration:line-through;') !== false;
  $parens = strpos($got, '(<bot>Achyranthes Aspera</bot>)') !== false;
  if ($xml === false || !$struck || $parens !== (bool)$want) {
    echo "FAIL $name (xml " . ($xml !== false ? 'OK' : 'BROKEN') . ", struck " .
         ($struck ? 'YES' : 'NO') . ", parens " . ($parens ? 'YES' : 'NO') .
         ", want " . ($want ? 'YES' : 'NO') . ")\n  $got\n";
    $fail = 1;
  }
  libxml_clear_errors();
}
echo $fail ? "mw chg del paren smoke FAIL\n" : 'mw chg del paren smoke OK (' . count($cases) . " cases)\n";
exit($fail);
