<?php require_once(__DIR__ . '/../security_headers.php'); ?>
<!DOCTYPE html>
<html>
 <head>
 <meta charset="UTF-8" />
 <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>${dicttitle} Advanced</title>
   <link rel="stylesheet" type="text/css" href="../webtc/main.css" media="screen" />
   <link rel="stylesheet" type="text/css" href="main.css" media="screen" />
   <link rel="stylesheet" href="../webtc/font.css" type="text/css">
  <script type="text/javascript" src="../js/jquery.min.js" defer></script>
  <script type="text/javascript" src="../js/js.cookie.min.js" defer></script>
<style>
#dictid {
 /*position:absolute;*/
 padding-top:15px;
 margin-left:10px;
 font-size:14pt;
 width:100%;
 text-align:left;
}
#querytable {
 /*position:absolute;*/
 top: 80px;
 left:5px;
}
#title {
font-family: verdana,arial,helvetica,sansserif;
font-size: 14pt;
}
/* Phones: one column. Search form, a short result list, the highlight buttons,
   then the entries, which fill the rest of the screen. #data must stay
   positioned: getWord4() in main.js scrolls it by offsetTop.
   Keep 700px in step with showResults() in main.js. */
@media (max-width: 700px) {
 body {display: flex; flex-direction: column; box-sizing: border-box;
  margin: 0; padding: 5px; height: 100vh; height: 100dvh;}
 #querydiv, #disp, #button-container {flex: none;}
 #dictid {width: auto; margin: 0; padding: 5px;}
 #unilogo {width: 40px; height: 40px; vertical-align: middle;}
 #querytable, #querytable tbody, #querytable tr {display: block; width: auto;
  margin: 0; text-align: left;}
 #querytable td {display: block; padding: 3px 5px;}
 #querytable tr:nth-last-child(2) td {display: inline; padding: 0 0 0 5px;}
 #querytable tr:last-child td {display: inline-block;}
 #querytable input, #querytable select {font-size: 16px; max-width: 100%;
  box-sizing: border-box; margin: 2px 0;}
 #querytable #sword {width: 100%;}
 #querytable #word {width: calc(100% - 120px);}
 #scase, #input_input, #input_output {display: none;}
 #disp, #data {position: relative; left: 0; width: auto;}
 #disp {height: auto; min-height: 2em; max-height: 20vh; margin-top: 6px;
  line-height: 180%;}
 #button-container {position: static; width: auto; margin: 4px 0;
  text-align: right; background: none;}
 #button-container button {min-width: 44px; height: 32px;}
 #data {flex: 1 0 55vh; height: auto;}
 #data table.display {width: auto;}
}
</style>
</head>

 <body>
<div id="querydiv">
 <div id="dictid"> 
     <a href="//www.sanskrit-lexicon.uni-koeln.de/"
	style="background-color:#DBE4ED">
     <img id="unilogo" src="../images/cologne_univ_seal.gif"
            width="60" height="60" alt="University of Cologne"
	  title="Cologne Sanskrit Lexicon"></a>
     <span id="title">${dictname}</span>
 </div>

<table id="querytable" border="0" cellpadding="3" cellspacing="1">
<tr>
<td >
%if dictlo in ['ae','mwe','bor']:
Sanskrit text word:
%elif dictlo in ['gra']:
Sanskrit Headword:
%else:
Sanskrit word:
%endif
%if webtc2devatextoption:
&nbsp;&nbsp;
    <select name="swordhw" id="swordhw">
     <option value="both">Headword or Text</option>
     <option value="hwonly" selected="selected">Headword Only</option>
     <option value="textonly">Text Only</option>
    </select>
%endif
</td>
<td>
<input type="text" name="sword" id="sword" size="30" enterkeyhint="search" />
<select name="sregexp" id="sregexp">
     <option value="exact" selected="selected">exact</option>
     <option value="prefix">prefix</option>
     <option value="suffix">suffix</option>
     <option value="instring">infix</option>
     <option value="substring">substring</option>
    </select>
    <select name="transLit" id="transLit">
     <option value="hk" selected="selected">Kyoto-Harvard</option>
     <option value="slp1">SLP1</option>
     <option value="itrans">ITRANS</option>
     <option value="roman">Roman</option>
     <option value="deva">Devanagari</option>
    </select>

</td>
</tr>
%if dictlo not in ['skd','vcp','krm']:
<tr>
%else:
<tr style="display:none"/>  <!-- "visibility:hidden;" -->
%endif
<td>
%if dictlo in ['ae','mwe','bor']:
English text word/Headword:
%else:
Text Word:
%endif
</td>
<td>
<input name="word" id="word" size="30" />

<select name="regexp" id="regexp">
     <option value="exact" selected="selected">exact</option>
     <option value="prefix">prefix</option>
     <option value="suffix">suffix</option>
     <option value="instring">infix</option>
     <option value="substring">substring</option>
    </select>
   <!--any case: -->
    <input type="checkbox" id="scase" name="scase" checked="checked" style="visibility:hidden;"/>

</td>
</tr>

<tr>
<td>Maximum:</td>
<td>
<select name="max" id="max">
<option  value="5">5</option>
<option value="20" selected="selected">20</option>
<option  value="50">50</option>
<option value="100">100</option>
<option value="200">200</option>
<option value="500">500</option>
<option value="1000">1000</option>
<!-- <option value="1000000">all</option> -->
</select> 
    &nbsp;output:
    <select name="filter" id="filter">
     <option value="deva" selected="selected">Devanagari</option>
     <option value="roman">Roman</option>
     <option value="hk">HK</option>
     <option value="slp1">SLP1</option>
     <option value="itrans">ITRANS</option>
    </select>
%if dictaccent:
    &nbsp; &nbsp;
    <select name="accent" id="accent">
    <option value="yes">Show Accents</option>
    <option value="no" selected="selected">Ignore Accents</option>
    </select>
%endif
    <!-- 02-21-2024. Highlighting optional. maintained by cookie -->
    &nbsp; &nbsp; 
    <select name="as_highlight" id="as_highlight" onchange="as_highlight_changeF();">
    <option value="yes" selected="selected">Highlight On</option>
    <option value="no">Highlight Off</option>
   </select>

</td>
</tr>

<tr >
<!-- keep this element present, though undisplayed,
  as Javascript looks for 'outopt' element
-->
 <select name="outopt" id="outopt" style='display:none'>
  <option value="outopt4" selected="selected" >standard</option>
 </select>

<td>
    &nbsp;<a href="help.html">Help</a>
    &nbsp;&nbsp;
    <a href="/php/correction_form.php?dict=${dictup}" target="Corrections">Corrections</a>

</td>
<td>
<input type="button" onclick="getWord();" value="Search" id="searchbtn" />
<input type="button" onclick="getNext();" value="Next" id="nextbtn" />
<input type="button" value="working..." id="workbtn" />

</td>
</table>

  </div> <!-- end of querydiv -->
<!-- hidden, used with cookies -->
<input name="input" id="input_input" value="hk" style="visibility:hidden" /> 
<input name="output" id="input_output" value="deva" style="visibility:hidden" />
 <div id="disp">
 </div>
 
<div id="button-container">
<button id="prevButton">&lt;</button>
<button id="nearestButton">=</button>
<button id="nextButton">&gt;</button>
</div>

  <div id="data">
  </div>
  <script type="text/javascript" src="main.js" defer> </script>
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
  // H1523: json_encode for JS string safety (parity with webtc/indexcaller.php)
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
