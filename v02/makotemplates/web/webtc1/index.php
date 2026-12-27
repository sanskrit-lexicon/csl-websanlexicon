<?php require_once(__DIR__ . '/../security_headers.php'); ?>
<!DOCTYPE html>
<html>
 <head>
 <meta charset="UTF-8" />
 <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>${dicttitle} List</title>
  <?php require_once(__DIR__ . '/../og_meta.php'); echo og_meta_page('${dictlo}'); ?>
  <link rel="stylesheet" type="text/css" href="../webtc/main.css" />
  <link rel="stylesheet" type="text/css" href="main.css" />
   <link rel="stylesheet" href="../webtc/font.css" type="text/css">
  <link rel="stylesheet" type="text/css" href="keyboard.css"/>
  <style type="text/css">
  /* Phones: one column. Controls, a short word list, then the entry, which
     fills the rest of the screen. The desktop layout places all four by fixed
     offsets, so wrapped controls would slide under the panels.
     Keep 700px in step with showListWord() in main.js. */
  @media (max-width: 700px) {
   body {display: flex; flex-direction: column; box-sizing: border-box;
    margin: 0; padding: 5px; height: 100vh; height: 100dvh;}
   #dictid, #preferences, #displist, #disp {position: static; width: auto;}
   #dictid, #preferences, #displist {flex: none;}
   #preferences {margin: 8px 0; line-height: 2;}
   #key1 {font-size: 16px; max-width: 100%; box-sizing: border-box;}
   #displist {position: relative; top: 0; left: 0; order: 1; height: 25vh;
    margin-bottom: 6px; line-height: 180%;}
   #disp {order: 2; flex: 1 0 240px; height: auto;}
   #disp table.display {width: auto;}
   #alphabet {z-index: 10;}
  }
  /* The two on-screen keyboards are up to 475px wide: shrink them to fit. */
  @media (max-width: 500px) {
   #keyboardInputMaster, #alphabet {left: 5px !important;
    transform-origin: 0 0; transform: scale(.64);}
  }
  @media (min-width: 360px) and (max-width: 500px) {
   #keyboardInputMaster, #alphabet {transform: scale(.73);}
  }
  @media (min-width: 412px) and (max-width: 500px) {
   #keyboardInputMaster, #alphabet {transform: scale(.84);}
  }
  </style>

  <script type="text/javascript" src="../js/jquery.min.js" defer></script>
  <script type="text/javascript" src="transcoderjs/transcoder3.js" defer> </script>
  <script type="text/javascript" src="transcoderjs/transcoderJson.js" defer> </script>

  <script type="text/javascript" src="transcoderfield_VKI.js" defer> </script>
  <script type="text/javascript" src="keyboard.js" defer></script>
  <script type="text/javascript" src="main.js" defer> </script>

 </head>
 <body>
 <!-- H1523 / csl-websanlexicon#73: English-headword dicts must not load phonetic input -->
 <script type="text/javascript">
  var dictIsEnglish = ${'true' if dictlo in ['ae','mwe','bor'] else 'false'};
 </script>
 <div id="dictid"> 
     <a href="//www.sanskrit-lexicon.uni-koeln.de/"
	style="background-color:#DBE4ED">
     <img id="unilogo" src="../images/cologne_univ_seal.gif"
            width="60" height="60" alt="University of Cologne"
	  title="Cologne Sanskrit Lexicon"></a>
     <span id="title">${dictname}</span>
 </div>

<div id="preferences">
<input type='button' id='preferenceBtn'  value='Preferences' style='position:relative; bottom: 5px;' />
&nbsp;&nbsp;
<textarea id='key1' name='TEXTAREA'  rows='1' cols='20' onkeydown='keyboard_HandleChar(event);'></textarea>
&nbsp;
<script type="text/javascript">
 function keyboard_HandleChar(event) {
 //console.log('keyboard_handleChar:',event.keyCode);
 if (event.keyCode != 13) return;
 // getWord_keyboard(false,false); removed 01-08-2025, see issues/issue53
 if (event.stopPropagation) 
  event.stopPropagation();
 else event.cancelBubble = true;
 if (event.preventDefault) event.preventDefault();
 else event.returnValue = false;
 }
</script>

&nbsp;
&nbsp;
<a href="/php/correction_form.php?dict=${dictup}" target="Corrections">Corrections</a>

%if dictaccent:
&nbsp; &nbsp;
<select name="accent" id="accent">
 <option value="yes">Show Accents</option>
 <option value="no" selected="selected">Ignore Accents</option>
</select>
%endif

&nbsp;&nbsp;<a href="help/help.html" target="_top">Help</a>

</div>

<div id="disp">
</div>
<div id="displist" class="displist">
</div>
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

