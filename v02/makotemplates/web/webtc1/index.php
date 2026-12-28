<?php require_once(__DIR__ . '/../security_headers.php'); ?>
<!DOCTYPE html>
<%!
 # H8930 (E037 lazy-surfaces): keyboard.js (116 KB, ~8-16.6 ms V8 compile per
 # page view) is no longer loaded unconditionally on first paint. Set this
 # switch to False to restore today's unconditional defer tag verbatim
 # (eager fallback; zero behaviour change on that path).
 WEBTC1_LAZY_KEYBOARD = True
%>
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
%if WEBTC1_LAZY_KEYBOARD:
  <!-- H8930: keyboard.js is lazy. The inline bootstrap below loads it on the
       first focus/keydown of #key1 (or first Preferences click) and finishes
       the VKI on-screen-keyboard init exactly like the eager path did. -->
  <script type="text/javascript">
   window.webtc1LazyKeyboard = true;
   window.webtc1KeyboardReady = false;
   window.webtc1LoadKeyboard = function(wantPrefs) {
    if (window.webtc1LoadStarted) { return; }
    window.webtc1LoadStarted = true;
    var pendingPrefs = !!wantPrefs;
    var s = document.createElement('script');
    s.src = 'keyboard.js';
    s.onload = function() {
     // Finish what the eager path did at document-ready (main.js): install
     // VKI.transcoderInit (lazy path: main.js could not assign it while VKI
     // was absent), then run the init if main.js ready already created the
     // TranscoderField. If this onload ran first, main.js's lazy branch
     // finishes the init once ready creates theTranscoderField.
     if (typeof window.webtc1InstallVKITranscoderInit === 'function') {
      window.webtc1InstallVKITranscoderInit();
     }
     if (typeof VKI !== 'undefined' && typeof VKI.transcoderInit === 'function' &&
         typeof theTranscoderField !== 'undefined') {
      VKI.transcoderInit();
      if (pendingPrefs && typeof showPreferences === 'function') { showPreferences(); }
     }
     window.webtc1KeyboardReady = true;
    };
    document.head.appendChild(s);
   };
   document.addEventListener('DOMContentLoaded', function() {
    var f = document.getElementById('key1');
    if (f) {
     f.addEventListener('focus', window.webtc1LoadKeyboard);
     f.addEventListener('keydown', window.webtc1LoadKeyboard);
    }
   });
  </script>
%else:
  <script type="text/javascript" src="keyboard.js" defer></script>
%endif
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
 // H8930: readCookie is needed by webtc1/main.js (keyboard_parms) on every
 // Enter/search. It used to come only from keyboard.js; with the lazy
 // keyboard load it must exist from first paint. Same implementation as
 // keyboard.js's readCookie, so the eager path is unchanged (the later
 // keyboard.js definition is byte-identical).
 function readCookie(name)
 {
 var nameEQ = name + "=";
 var ca = document.cookie.split(';');
 for(var i=0;i < ca.length;i++)
 {
 var c = ca[i];
 while (c.charAt(0)==' ')
 {
 c = c.substring(1,c.length);
 }
 if (c.indexOf(nameEQ) == 0)
 return c.substring(nameEQ.length,c.length);
 }
 return null;
 }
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

