<?php
// Dal::get3 prefix lookup: same first match as the old full-scan query, and
// the query uses the index on key.  Usage: php tests/get3_prefix_smoke.php
$web = __DIR__ . '/../v02/makotemplates/web';
$tmp = sys_get_temp_dir() . '/get3_smoke_' . getmypid();
mkdir($tmp);
// stubs for Dal's two includes; the real dictinfo.php is a Mako template
file_put_contents("$tmp/dictinfo.php", '<?php class DictInfo { public $sqlitedir;
 public function __construct($d) { $this->sqlitedir = __DIR__; } }');
file_put_contents("$tmp/dbgprint.php", '<?php function dbgprint($f,$s) {}');
copy("$web/webtc/dal.php", "$tmp/dal.php");

$db = new PDO("sqlite:$tmp/t.sqlite");
$db->exec('CREATE TABLE t (key VARCHAR(100) NOT NULL, lnum DECIMAL(10,2) NOT NULL, data TEXT NOT NULL)');
$db->exec('CREATE INDEX datum on t(key)');
mt_srand(1);
$al = 'aAkKrRmM';
$ins = $db->prepare('insert into t values (?,?,?)');
$keys = array();
$db->beginTransaction();
for ($i = 0; $i < 3000; $i++) {
  $key = '';
  for ($j = mt_rand(1,6); $j > 0; $j--) $key .= $al[mt_rand(0, strlen($al)-1)];
  $keys[$key] = true;
  // lnum repeats and is not in insertion order; every 7th row is "skipped"
  $ins->execute(array($key, mt_rand(1,900), ($i % 7 == 0 ? 'skip' : 'ok') . $i));
}
$db->commit();

require "$tmp/dal.php";
$dal = new Dal('t');
$usable = function($rec) { return substr($rec[2],0,4) != 'skip'; };
$patterns = array('z', 'a%', 'k_', '%', 'aaaaaaaaaa');
foreach (array_keys($keys) as $k) {
  for ($n = 1; $n <= strlen($k); $n++) $patterns[] = substr($k,0,$n);
}
$patterns = array_unique(array_map('strval', $patterns));
$fail = 0;
$old = $db->prepare('select * from t where key LIKE ? order by lnum,rowid');
foreach ($patterns as $p) {
  // old behavior: case-insensitive LIKE, then the caller's filters
  $old->execute(array($p . '%'));
  $want = array();
  foreach ($old as $m) {
    $rec = array($m['key'],$m['lnum'],$m['data']);
    if ($usable($rec) && substr($rec[0],0,strlen($p)) == $p) { $want = array($rec); break; }
  }
  $old->closeCursor();
  $got = $dal->get3($p, function($rec) use ($usable,$p) {
    return $usable($rec) && substr($rec[0],0,strlen($p)) == $p;
  });
  if ($got !== $want) { echo "FAIL first match differs for '$p'\n"; $fail = 1; }
}
foreach ($dal->get3('k') as $rec) {
  if ($rec[0][0] !== 'k') { echo "FAIL get3('k') returned {$rec[0]}\n"; $fail = 1; break; }
}
$plan = $dal->file_db->query("explain query plan select * from t where key LIKE 'ka%' order by lnum,rowid")->fetchAll();
if (strpos($plan[0]['detail'], 'INDEX datum (key>') === false) {
  echo "FAIL index on key not used: {$plan[0]['detail']}\n"; $fail = 1;
}
$dal->close(); $dal = null; $db = null; $old = null; $ins = null;
array_map('unlink', glob("$tmp/*"));
rmdir($tmp);
echo $fail ? "get3 smoke FAIL\n" : 'get3 smoke OK (' . count($patterns) . " prefixes)\n";
exit($fail);
