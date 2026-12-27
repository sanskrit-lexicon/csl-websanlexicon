<?php
require_once(__DIR__ . '/../security_headers.php');
error_reporting( error_reporting() & ~E_NOTICE & ~E_WARNING);
?>
<!DOCTYPE html>
<html>
 <head>
 <meta charset="UTF-8" />
 <meta name="viewport" content="width=device-width, initial-scale=1">
 <title>${dicttitle} Basic</title>
   <link rel="stylesheet" href="main.css" type="text/css">
   <link rel="stylesheet" href="font.css" type="text/css">
  <script type="text/javascript" src="../js/jquery.min.js" defer></script>
  <script type="text/javascript" src="../js/js.cookie.min.js" defer></script>
  <script type="text/javascript" src="main_webtc.js" defer> </script>
<style>
#title {
font-family: verdana,arial,helvetica,sansserif;
font-size: 14pt;
}
/* Phones: stack the search controls so none run off the right edge. */
@media (max-width: 600px) {
 #controls, #controls > tbody, #controls > tbody > tr,
 #controls > tbody > tr > td {display: block;}
 #controls input, #controls select {max-width: 100%; box-sizing: border-box;}
}
</style>
 </head>
 <body>
    <table width="100%"> 
     <tr><td width="10%">
      <a href="//www.sanskrit-lexicon.uni-koeln.de/"
		style="background-color:#DBE4ED">
      <img id="unilogo" src="../images/cologne_univ_seal.gif"
           alt="University of Cologne" width="60" height="60" 
           title="Cologne Sanskrit Lexicon"/>
      </a>
      </td>
      <td>
        <span id="title">${dictname}</span>
      </td>
     </tr>
    </table>
<?php init_inputs(); ?>
  <table id="controls" width="100%" cellpadding="5">
   <tr>
   <td>citation:&nbsp;
<?php
global $inithash;
 $init=$inithash['word'];
 echo '<input type="text" name="key" size="20" id="key" enterkeyhint="search" ';
 echo 'value="' . htmlspecialchars($init, ENT_QUOTES) . "\" />\n";
?>
   </td>
   <td>input:&nbsp;
%if dictlo in ['ae','mwe','bor']:
  <em>English, lower-case</em>
  <select name="transLit" id="transLit" style="display:none;">
  output_option("slp1","SLP1",$init);
  </select>
%else:
    <select name="transLit" id="transLit">
<?php
global $inithash;
 $init=$inithash['translit'];
 output_option("hk","Kyoto-Harvard",$init);
 output_option("slp1","SLP1",$init);
 output_option("itrans","ITRANS",$init);
 output_option("roman","Roman Unicode",$init);
 output_option("deva","Devanagari Unicode",$init);
?>
    </select>
%endif
   </td>
  </tr>

  <tr>
   <td>
 <input type="button" onclick="getWord();" value="Search" id="searchbtn" />
   </td>
   <td>output:
    <select name="filter" id="filter">
<?php
global $inithash;
$init = $inithash['filter'];
output_option("deva","Devanagari Unicode",$init);
 output_option("hk","Kyoto-Harvard",$init);
 output_option("slp1","SLP1",$init);
 output_option("itrans","ITRANS",$init);
 output_option("roman","Roman Unicode",$init);
?>
    </select>
%if dictaccent:
&nbsp; &nbsp;
<select name="accent" id="accent">
 <option value="yes">Show Accents</option>
 <option value="no" selected="selected">Ignore Accents</option>
</select>
%endif
   </td>
   <td>
    <table><tr>
   
    <td><a href="/php/correction_form.php?dict=${dictup}" target="Corrections">Corrections</a></td>
  
    <td><a href="help.html" target="_top">Help</a></td>
   

    </tr></table>
  </td>
  </tr>

</table>
 <div id="disp" class="disp">
 </div>
   <input name="input" id="input_input" value="hk" style="visibility:hidden" /> 
   <input name="output" id="input_output" value="deva" style="visibility:hidden" />
 <?php 
 // set invisible 'indexcaller' 
 $x = $_REQUEST['translit'];
 if (!$x) {$x = $_REQUEST['input'];}
 $y = $_REQUEST['filter'];
 if (!$y) {$y = $_REQUEST['output'];}
 if ($x ||$y) {
  $val="YES";
 }else {
  $val="NO";
 }
 $id = "indexcaller";
 echo "<input name=\"$id\"  id=\"$id\" value=\"$val\"  style=\"visibility:hidden\" />";
 ?>
<script type="text/javascript" src="../js/orphus.customized.js" defer></script>
<script type="text/javascript">
  // Not $(window): jQuery is deferred, so $ does not exist yet when this runs.
  window.addEventListener("load",function() {
  var correctionsUrl = 'https://www.sanskrit-lexicon.uni-koeln.de/scans/csl-corrections/app/correction_form_response.php';
  <?php 
   require_once("../webtc/parm.php");
   $getParms = new Parm();
   $dict = $getParms->dict;
   $key = $getParms->key;
  ?>
  var key = <?php echo json_encode($key, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);?>;
  var dict = <?php echo json_encode($dict, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);?>;
  //console.log('listview.php script: key=',key,'dict=',dict);
  orphus.init({
    correctionsUrl: correctionsUrl,
    params: {
      entry_hw: key,
      entry_new: '',
      entry_old: '',
      entry_email: '',
      entry_L: '',
      entry_dict: dict,
      entry_comment: '',
    }
  });
 });
</script>

</body>
</html>
<?php
function init_inputs_key() {
 // word = citation.
 $ans = "";
 if (isset($_REQUEST['word'])) {
  $x = $_REQUEST['word'];
 }else if (isset($_REQUEST['citation'])) {
  $x = $_REQUEST['citation'];
 }else if (isset($_REQUEST['key'])) {
  $x = $_REQUEST['key'];
 }else {
  $x = "";
 }
 $invalid_characters = array("$", "%", "#", "<", ">", "=", "(", ")");
 $ans = str_replace($invalid_characters, "", $x);
 return $ans;
}
function init_inputs() {
// from GET parameters, initialize $inithash
global $inithash;
$inithash=array();
 $inithash['word'] = init_inputs_key();
 
 // translit = input
 $x = $_REQUEST['translit'];
 if (!$x) {$x = $_REQUEST['input'];}
 if (!$x) {$x = "";}
 $translit0 = $x;
 // filter = output
 $x = $_REQUEST['filter'];
 if (!$x) {$x = $_REQUEST['output'];}
 if (!$x) {$x = "";}
 $filter0=$x;

 // normalization of translit and filter.
 // translit0 may have substrings HK,SLP,IT which are converted
 // to translit = hk,slp1,itrans
 // filter0 may have substring HK,SLP2,IT,DEVA,ROMAN, which are converted
 // to filter = hk,slp1,itrans,deva,roman
 $x = strtoupper($translit0);
 if (preg_match('/SL/',$x)) {
  $x="slp1";
 }else if (preg_match('/IT/',$x)) {
  $x="itrans";
 }else {
  $x="hk";
 }
 $translit = $x;
 // normalization of filter, using old parameters
 // slp1 is default
 $x = strtoupper($filter0);
 if (preg_match('/SL/',$x)) {
  $x="slp1";
 }else if (preg_match('/IT/',$x)) {
  $x="itrans";
 }else if (preg_match('/DEVA/',$x)) {
  $x="deva";
 }else if (preg_match('/HK/',$x)) {
  $x="hk";
 }else {
  $x="roman";
 }
 $filter = $x;

 // initializing $inithash
 $inithash['translit'] = $translit;
 $inithash['filter'] = $filter;

}

 function output_option ($value,$display,$initvalue) {
  echo "  <option value='$value'";
  if ($initvalue == $value) {
   echo " selected='selected'";
  }
  echo ">$display</option>\n";
}

?>
