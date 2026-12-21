<!DOCTYPE html>
<?php
   define('BASE_DIR', dirname(__FILE__));
   require_once(BASE_DIR.'/config.php');
   require_once(BASE_DIR.'/nid_auth.php'); refuserSiPasAvance();   // NIDcornifleur v6 (19 déc. 2026) : mode avancé seulement
   $config = array();
   $debugString = "";
   $macros = array('error_soft','error_hard','start_img','end_img','start_vid','end_vid','end_box','do_cmd','motion_event','startstop');
   $options_mm = array('Moyenne' => 'average', 'Spot' => 'spot', 'Contre-jour' => 'backlit', 'Matrice' => 'matrix');
   $options_em = array('Désactivé' => 'off', 'Auto' => 'auto', 'Nuit' => 'night', 'Aperçu de nuit' => 'nightpreview', 'Contre-jour' => 'backlight', 'Projecteur' => 'spotlight', 'Sports' => 'sports', 'Neige' => 'snow', 'Plage' => 'beach', 'Très longue' => 'verylong', 'Images/s fixes' => 'fixedfps');
   $options_wb = array('Désactivé' => 'off', 'Auto' => 'auto', 'Soleil' => 'sun', 'Nuageux' => 'cloudy', 'Ombre' => 'shade', 'Tungstène' => 'tungsten', 'Fluorescent' => 'fluorescent', 'Incandescent' => 'incandescent', 'Flash' => 'flash', 'Horizon' => 'horizon');
//   $options_ie = array('Aucun' => 'none', 'Négatif' => 'negative', 'Solarise' => 'solarise', 'Sketch' => 'sketch', 'Denoise' => 'denoise', 'Emboss' => 'emboss', 'Oilpaint' => 'oilpaint', 'Hatch' => 'hatch', 'Gpen' => 'gpen', 'Pastel' => 'pastel', 'Watercolour' => 'watercolour', 'Film' => 'film', 'Blur' => 'blur', 'Saturation' => 'saturation', 'Colourswap' => 'colourswap', 'Washedout' => 'washedout', 'Posterise' => 'posterise', 'Colourpoint' => 'colourpoint', 'ColourBalance' => 'colourbalance', 'Cartoon' => 'cartoon');
// Remove Colourpoint and colourbalance as they kill the camera
   $options_ie = array('Aucun' => 'none', 'Négatif' => 'negative', 'Solarise' => 'solarise', 'Sketch' => 'sketch', 'Denoise' => 'denoise', 'Emboss' => 'emboss', 'Oilpaint' => 'oilpaint', 'Hatch' => 'hatch', 'Gpen' => 'gpen', 'Pastel' => 'pastel', 'Watercolour' => 'watercolour', 'Film' => 'film', 'Blur' => 'blur', 'Saturation' => 'saturation', 'Colourswap' => 'colourswap', 'Washedout' => 'washedout', 'Posterise' => 'posterise', 'Cartoon' => 'cartoon');
   $options_ce_en = array('Désactivé' => '0', 'Activé' => '1');
   $options_ro = array('Aucune' => '0', 'Rotate_90' => '90', 'Rotate_180' => '180', 'Rotate_270' => '270');
   $options_fl = array('Aucun' => '0', 'Horizontal' => '1', 'Vertical' => '2', 'Les deux' => '3');
   $options_bo = array('Désactivé' => '0', 'En arrière-plan' => '2');
   $options_av = array('V2' => '2', 'V3' => '3');
   $options_at_en = array('Désactivé' => '0', 'Activé' => '1');
   $options_ac_en = array('Désactivé' => '0', 'Activé' => '1');
   $options_ab = array('Désactivé' => '0', 'Activé' => '1');
   $options_vs = array('Désactivé' => '0', 'Activé' => '1');
   $options_rl = array('Désactivé' => '0', 'Activé' => '1');
   $options_vp = array('Désactivé' => '0', 'Activé' => '1');
   $options_mx = array('Interne' => '0', 'Externe' => '1', 'Surveillance' => '2');
   $options_mf = array('Désactivé' => '0', 'Activé' => '1');
   $options_cn = array('Première' => '1', 'Deuxième' => '2');
   $options_st = array('Désactivé' => '0', 'Activé' => '1');
   
   function initCamPos() {
      $tr = fopen("pipan_bak.txt", "r");
      if($tr){
         while(($line = fgets($tr)) != false) {
           $vals = explode(" ", $line);
           echo '<script type="text/javascript">init_pt(',$vals[0],',',$vals[1],');</script>';
         }
         fclose($tr);
      }
   }

   function user_buttons() {
      $buttonString = "";
	  $buttonCount = 0;
      if (file_exists("userbuttons")) {
		$lines = array();
		$data = file_get_contents("userbuttons");
		$lines = explode("\n", $data);
		foreach($lines as $line) {
			if (strlen($line) && (substr($line, 0, 1) != '#') && buttonCount < 6) {
				$index = strpos($line, ',');
				if ($index !== false) {
					$buttonName = substr($line, 0, $index);
					$macroName = substr($line, $index +1);
					$buttonString .= '<input id="' . $buttonName . '" type="button" value="' . $buttonName . '" onclick="send_cmd(' . "'sy " . $macroName . "'" . ')" class="btn btn-primary" >' . "\r\n";
					$buttonCount += 1;
				}
			}
		}
      }
	  if (strlen($buttonString)) {
		  echo '<div class="container-fluid text-center">' . $buttonString . "</div>\r\n";
	  }
   }

   function pan_controls() {
      $mode = 0;
      if (file_exists("pipan_on")){
         initCamPos();
         $mode = 1;
      } else if (file_exists("servo_on")){
         $mode = 2;
      }
      if ($mode <> 0) {
         echo '<script type="text/javascript">set_panmode(',$mode,');</script>';
         echo "<div class='container-fluid text-center liveimage'>";
         echo "<div alt='Up' id='arrowUp' style='margin-bottom: 2px;width: 0;height: 0;border-left: 20px solid transparent;border-right: 20px solid transparent;border-bottom: 40px solid #428bca;font-size: 0;line-height: 0;vertical-align: middle;margin-left: auto; margin-right: auto;' onclick='servo_up();'></div>";
         echo "<div>";
         echo "<div alt='Left' id='arrowLeft' style='margin-right: 22px;display: inline-block;height: 0;border-top: 20px solid transparent;border-bottom: 20px solid transparent;border-right: 40px solid #428bca;font-size: 0;line-height: 0;vertical-align: middle;' onclick='servo_left();'></div>";
         echo "<div alt='Right' id='arrowRight' style='margin-left: 22px;display: inline-block;height: 0;border-top: 20px solid transparent;border-bottom: 20px solid transparent;border-left: 40px solid #428bca;font-size: 0;line-height: 0;vertical-align: middle;' onclick='servo_right();'></div>";
         echo "</div>";
         echo "<div alt='Down' id='arrowDown' style='margin-top: 2px;width: 0;height: 0;border-left: 20px solid transparent;border-right: 20px solid transparent;border-top: 40px solid #428bca;font-size: 0;line-height: 0;vertical-align: middle;margin-left: auto; margin-right: auto;' onclick='servo_down();'></div>";
         echo "</div>";
      }
   }
  
   function pilight_controls() {
      echo "<tr>";
        echo "<td>Pi-Light:</td>";
        echo "<td>";
          echo "R: <input type='text' size=4 id='pilight_r' value='255'>";
          echo "G: <input type='text' size=4 id='pilight_g' value='255'>";
          echo "B: <input type='text' size=4 id='pilight_b' value='255'><br>";
          echo "<input type='button' value='ON/OFF' onclick='led_switch();'>";
        echo "</td>";
      echo "</tr>";
   }

   function getExtraStyles() {
      $files = scandir('css');
      foreach($files as $file) {
         if(substr($file,0,3) == 'es_') {
            echo "<option value='$file'>" . substr($file,3, -4) . '</option>';
         }
      }
   }
   
  
   function makeOptions($options, $selKey) {
      global $config;
      switch ($selKey) {
         case 'flip': 
            $cvalue = (($config['vflip'] == 'true') || ($config['vflip'] == 1) ? 2:0);
            $cvalue += (($config['hflip'] == 'true') || ($config['hflip'] == 1) ? 1:0);
            break;
         case 'MP4Box': 
            $cvalue = $config[$selKey];
            if ($cvalue == 'background') $cvalue = 2;
            break;
         default: $cvalue = $config[$selKey]; break;
      }
      if ($cvalue == 'false') $cvalue = 0;
      else if ($cvalue == 'true') $cvalue = 1;
      foreach($options as $name => $value) {
         if ($cvalue != $value) {
            $selected = '';
         } else {
            $selected = ' selected';
         }
         echo "<option value='$value'$selected>$name</option>";
      }
   }

   function makeInput($id, $size, $selKey='') {
      global $config, $debugString;
      if ($selKey == '') $selKey = $id;
      switch ($selKey) {
         case 'tl_interval': 
            if (array_key_exists($selKey, $config)) {
               $value = $config[$selKey] / 10;
            } else {
               $value = 3;
            }
            break;
         case 'watchdog_interval':
            if (array_key_exists($selKey, $config)) {
               $value = $config[$selKey] / 10;
            } else {
               $value = 0;
            }
            break;
         default: $value = $config[$selKey]; break;
      }
      echo "<input type='text' size=$size id='$id' value='$value'>";
   }
   
   function macroUpdates() {
      global $config, $debugString, $macros;
	  $m = 0;
	  $mTable = '';
	  foreach($macros as $macro) {
		  $value = $config[$macro];
		  if(substr($value,0,1) == '-') {
			  $checked = '';
			  $value = substr($value,1);
		  } else {
			  $checked = 'checked';
		  }
		  $mTable .= "<TR><TD>Macro:$macro</TD><TD><input type='text' size=16 id='$macro' value='$value'>\r\n";
		  $mTable .= "<input type='checkbox' $checked id='$macro" . "_chk'>\r\n";
		  $mTable .= "<input type='button' value='OK' onclick=" . '"send_macroUpdate' . "($m,'$macro')\r\n" . ';"></TD></TR>';
		  $m++;
	  }
      echo $mTable;
   }

   function getImgWidth() {
      global $config;
      if($config['vector_preview'])
         return 'style="width:' . $config['width'] . 'px;"';
      else
         return '';
   }
   
   function getLoadClass() {
      global $config;
      if(array_key_exists('fullscreen', $config) && $config['fullscreen'] == 1)
         return 'class="fullscreen" ';
      else
         return '';
   }

   function simple_button() {
	   global $toggleButton, $userLevel;
	   if ($toggleButton != "Off" && $userLevel > USERLEVEL_MIN) {
		  echo '<input id="toggle_display" type="button" class="btn btn-primary" value="' . $toggleButton . '" style="position:absolute;top:60px;right:10px;" onclick="set_display(this.value);">';
	   }
   }

   if (isset($_POST['extrastyle'])) {
      if (file_exists('css/' . $_POST['extrastyle'])) {
         $fp = fopen(BASE_DIR . '/css/extrastyle.txt', "w");
         fwrite($fp, $_POST['extrastyle']);
         fclose($fp);
      }
   }

   function getDisplayStyle($context, $userLevel) {
	    global $Simple;
	    if ($Simple == 1) {
			echo 'style="display:none;"';
		} else {
			switch($context) {
				case 'navbar':
					if ($userLevel == USERLEVEL_MIN)
						echo 'style="display:none;"';
					break;
				case 'actions':
					if ($userLevel == USERLEVEL_MIN)
						echo 'style="display:none;"';
					break;
				case 'settings':
					if ((int)$userLevel != USERLEVEL_MAX)
						echo 'style="display:none;"';
					break;
			}
		}
   }

   $toggleButton = "Off";
   $Simple = 0;
   $allowSimple = "SimpleOn";
   if(isset($_COOKIE["display_mode"])) {
      if($_COOKIE["display_mode"] == "Full") {
		 $allowSimple = "SimpleOff";
         $toggleButton = "Simple";
         $Simple = 2;
      } else if($_COOKIE["display_mode"] == "Simple") {
		 $allowSimple = "SimpleOff";
         $toggleButton = "Full";
         $Simple = 1;
      } else {
		 $allowSimple = "SimpleOn";
         $toggleButton = "Off";
         $Simple = 0;
	  }
   }
  
   $streamButton = "MJPEG-Stream";
   $mjpegmode = 0;
   if(isset($_COOKIE["stream_mode"])) {
      if($_COOKIE["stream_mode"] == "MJPEG-Stream") {
         $streamButton = "Default-Stream";
         $mjpegmode = 1;
      }
   }
   $config = readConfig($config, CONFIG_FILE1);
   $config = readConfig($config, CONFIG_FILE2);
   $video_fps = $config['video_fps'];
   $divider = $config['divider'];
   $serverSoftware = $_SERVER['SERVER_SOFTWARE'];
   if(stripos($serverSoftware, 'apache') !== false) {
	   $user = apache_getenv("REMOTE_USER"); 
   } else if(stripos($serverSoftware, 'nginx') !== false) {
	   try {
		   $user = $_SERVER['REMOTE_USER'];
	   } catch  (Exception $e) {
		$user = '';
	   }
   } else {
	   $user = '';
   }
   writeLog("Logged in user:" . $user . ":");
   $userLevel =  getUserLevel($user);
   writeLog("UserLevel " . $userLevel);
  ?>

<html lang="fr">
   <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=550, initial-scale=1">
      <title><?php echo CAM_STRING; ?></title>
      <link rel="stylesheet" href="css/style_minified.css" />
      <link rel="stylesheet" href="<?php echo getStyle(); ?>" />
      <!-- NIDcornifleur v6 (19 déc. 2026) : TÉLÉPHONE = grands boutons empilés, comme la G2 -->
      <style>
         @media (max-width: 800px) {
            #main-buttons > .btn, #shutdown_button, #retour-buttons .btn, #secondary-buttons .btn {
               display: block; width: 94%; margin: 12px auto;
               font-size: 26px; line-height: 1.25; padding: 18px 10px;
               white-space: normal; border-radius: 10px;
            }
            #main-buttons > .btn { font-size: 30px; padding: 26px 10px; font-weight: bold; }
         }
         #IR { background: #fdecea; border: 4px solid #b71c1c; color: #7f0000; font-weight: bold; }
         #Blanches { background: #fff8d6; border: 4px solid #c79100; color: #5d4300; font-weight: bold; }
         #IR.allume { background: #b71c1c; border-color: #7f0000; color: #fff; box-shadow: 0 0 12px 3px rgba(183,28,28,0.7); }
         #Blanches.allume { background: #ffd600; border-color: #c7a500; color: #000; box-shadow: 0 0 12px 3px rgba(255,214,0,0.8); }
      </style>
      <script src="js/style_minified.js"></script>
      <script src="js/script.js"></script>
      <script src="js/pipan.js"></script>
   </head>
   <body onload="setTimeout('init(<?php echo "$mjpegmode, $video_fps, $divider" ?>);', 100);">
      <div class="navbar navbar-inverse navbar-fixed-top" role="navigation" <?php getdisplayStyle('navbar', $userLevel); ?>>
         <div class="container">
            <div class="navbar-header">
               <a class="navbar-brand" href="#"><?php echo CAM_STRING; ?></a>
            </div>
         </div>
      </div>
	  <?php simple_button(); ?>
      <div class="container-fluid text-center liveimage">
<div style="color:red">Ce NIDcornifleur (version 6) fabriqué en janvier 2026  appartient à  ROMÉO ST-CYR. Infos : github.com/NIDcornifleur/NIDcornifleurV6
         <div><img id="mjpeg_dest" <?php echo getLoadClass() . getImgWidth();?>
		 <?php if(file_exists("pipan_on")) echo "ontouchstart=\"pipan_start()\""; ?> onclick="toggle_fullscreen(this);" src="./loading.jpg"></div>
         <!-- NIDcornifleur v6 (19 déc. 2026) : retour à la page de terrain / sortie du mode avancé -->
         <div id="retour-buttons" class="text-center" style="margin:8px 0;">
            <a href="index.php" class="btn btn-success btn-lg">&larr; Retour à la page de terrain</a>&nbsp;
            <a href="avance.php?quitter=1" class="btn btn-warning btn-lg">Quitter le mode avancé</a>
         </div>
         <div id="main-buttons">
           <input id="video_button" type="button" class="btn btn-primary" <?php getdisplayStyle('actions', $userLevel); ?>>
            <input id="image_button" type="button" class="btn btn-primary" <?php getdisplayStyle('actions', $userLevel); ?>>
            <input id="timelapse_button" type="button" class="btn btn-primary" <?php getdisplayStyle('actions', $userLevel); ?>>
            <input id="md_button" type="button" class="btn btn-primary" <?php getdisplayStyle('settings', $userLevel); ?>>
            <input id="halt_button" type="button" class="btn btn-danger" <?php getdisplayStyle('settings', $userLevel); ?>>
         <div style="margin-top:8px;"><input id="shutdown_button" type="button" value="Éteindre l’appareil" onclick="nid_eteindre(this);" class="btn btn-danger btn-lg">      </div>      <div id="secondary-buttons" class="container-fluid text-center">
         <?php pan_controls(); ?>
         <?php user_buttons(); ?>
         <a href="preview.php" class="btn btn-default" <?php getdisplayStyle('actions', $userLevel); ?>>Voir les vidéos et photos</a>
         &nbsp;&nbsp;
         <a href="maj.php" class="btn btn-default">Mise à jour des nichoirs</a>
         &nbsp;&nbsp;
         <a href="tags.php" class="btn btn-default">Programmation des TAGS</a>
         &nbsp;&nbsp;
         <?php  if($config['motion_external'] == '1'): ?><a href="motion.php" class="btn btn-default" <?php getdisplayStyle('settings', $userLevel); ?>>Réglages de détection de mouvement</a>&nbsp;&nbsp;<?php endif; ?>
         <a href="schedule.php" class="btn btn-default" <?php getdisplayStyle('settings', $userLevel); ?>>Réglages de la programmation horaire</a>
      </div>Les NIDcornifleurs (Aussi nommés éCOHRnifleur et  écorNIDfleur) ont  été créés  et fabriqués par Roméo St-Cyr depuis 2018  
    
      <div class="container-fluid text-center">
         <div class="panel-group" id="accordion" <?php getdisplayStyle('settings', $userLevel); ?> >
            <div class="panel panel-default">
               <div class="panel-heading">
                  <h2 class="panel-title">
                     <a data-toggle="collapse" data-parent="#accordion" href="#collapseOne">Réglages de la caméra</a>
                  </h2>
               </div>
               <div id="collapseOne" class="panel-collapse collapse">
                  <div class="panel-body">
                     <table class="settingsTable">
                        <tr>
                           <td>Résolutions :</td>
                           <td>Préréglage : <select onchange="set_preset(this.value)">
								<?php if(!file_exists('uPresets.html')) : ?>
                                 <option value="1920 1080 25 25 2592 1944">Choisir…</option>
                                 <option value="1920 1080 25 25 2592 1944">Full HD 1080p 16:9</option>
                                 <option value="1280 0720 25 25 2592 1944">HD-ready 720p 16:9</option>
                                 <option value="1296 972 25 25 2592 1944">Max View 972p 4:3</option>
                                 <option value="768 576 25 25 2592 1944">SD TV 576p 4:3</option>
                                 <option value="1920 1080 01 30 2592 1944">Full HD accéléré (x30) 1080p 16:9</option>
								 <?php else : include 'uPresets.html'; endif; ?>
                              </select><br>
                              Valeurs personnalisées :<br>
                              Vidéo : <?php makeInput('video_width', 4); ?>x<?php makeInput('video_height', 4); ?>px<br>
                              Images/s vidéo : <?php makeInput('video_fps', 2); ?>enregistrement, <?php makeInput('MP4Box_fps', 2); ?>conversion MP4<br>
                              Photo : <?php makeInput('image_width', 4); ?>x<?php makeInput('image_height', 4); ?>px<br>
                              <input type="button" value="OK" onclick="set_res();">
                           </td>
                        </tr>
                        <?php  if($config['camera_num'] > 0): ?> 
                        <tr>
                           <td>Choix de la caméra (Compute Module seulement)</td>
                           <td>
                              Caméra : <select onchange="send_cmd('cn ' + this.value)"><?php makeOptions($options_cn, 'camera_num'); ?></select>
                           </td>
                        </tr>
                        <?php endif; ?>
                        <tr>
                           <td>Intervalle de l’accéléré (0,1 à 3200) :</td>
                           <td><?php makeInput('tl_interval', 4); ?>s <input type="button" value="OK" onclick="send_cmd('tv ' + 10 * document.getElementById('tl_interval').value)"></td>
                        </tr>
                        <tr>
                           <td>Découpage des vidéos (secondes, défaut 0 = non) :</td>
                           <td><?php makeInput('video_split', 6); ?>s <input type="button" value="OK" onclick="send_cmd('vi ' + document.getElementById('video_split').value)"></td>
                        </tr>
                        <tr>
                           <td>Texte sur l’image (127 caractères max.) :</td>
                           <td>
                              Texte : <?php makeInput('annotation', 20); ?><input type="button" value="OK" onclick="send_cmd('an ' + encodeURI(document.getElementById('annotation').value))"><input type="button" value="Par défaut" onclick="document.getElementById('annotation').value = 'RPi Cam %Y.%M.%D_%h:%m:%s'; send_cmd('an ' + encodeURI(document.getElementById('annotation').value))"><br>
                              Fond : <select onchange="send_cmd('ab ' + this.value)"><?php makeOptions($options_ab, 'anno_background'); ?></select>
                           </td>
                        </tr>
                        <tr>
                           <td>Taille du texte (0 à 99) :</td>
                           <td>
                              <?php makeInput('anno_text_size', 3); ?><input type="button" value="OK" onclick="send_cmd('as ' + document.getElementById('anno_text_size').value)">
                           </td>
                        </tr>
                        <tr>
                           <td>Couleur du texte :</td>
                           <td><select id="at_en"><?php makeOptions($options_at_en, 'anno3_custom_text_colour'); ?></select>
                              y:u:v = <?php makeInput('at_y', 3, 'anno3_custom_text_Y'); ?>:<?php makeInput('at_u', 4, 'anno3_custom_text_U'); ?>:<?php makeInput('at_v', 4, 'anno3_custom_text_V'); ?>
                              <input type="button" value="OK" onclick="set_at();">
                           </td>
                        </tr>
                        <tr>
                           <td>Couleur du fond :</td>
                           <td><select id="ac_en"><?php makeOptions($options_ac_en, 'anno3_custom_background_colour'); ?></select>
                              y:u:v = <?php makeInput('ac_y', 3, 'anno3_custom_background_Y'); ?>:<?php makeInput('ac_u', 4, 'anno3_custom_background_U'); ?>:<?php makeInput('ac_v', 4, 'anno3_custom_background_V'); ?>
                              <input type="button" value="OK" onclick="set_ac();">
                           </td>
                           </tr>
                        <tr>
                        <?php if (file_exists("pilight_on")) pilight_controls(); ?>
                        <tr>
                           <td>Tampon (1000... ms), défaut 0 :</td>
                           <td><?php makeInput('video_buffer', 4); ?><input type="button" value="OK" onclick="send_cmd('bu ' + document.getElementById('video_buffer').value)"></td>
                        </tr>                        <tr>
                           <td>Netteté (-100 à 100), défaut 0 :</td>
                           <td><?php makeInput('sharpness', 4); ?><input type="button" value="OK" onclick="send_cmd('sh ' + document.getElementById('sharpness').value)"></td>
                        </tr>
                        <tr>
                           <td>Contraste (-100 à 100), défaut 0 :</td>
                           <td><?php makeInput('contrast', 4); ?><input type="button" value="OK" onclick="send_cmd('co ' + document.getElementById('contrast').value)">
                           </td>
                        </tr>
                        <tr>
                           <td>Luminosité (0 à 100), défaut 50 :</td>
                           <td><?php makeInput('brightness', 4); ?><input type="button" value="OK" onclick="send_cmd('br ' + document.getElementById('brightness').value)"></td>
                        </tr>
                        <tr>
                           <td>Saturation (-100 à 100), défaut 0 :</td>
                           <td><?php makeInput('saturation', 4); ?><input type="button" value="OK" onclick="send_cmd('sa ' + document.getElementById('saturation').value)"></td>
                        </tr>
                        <tr>
                           <td>ISO (100 à 800), défaut 0 :</td>
                           <td><?php makeInput('iso', 4); ?><input type="button" value="OK" onclick="send_cmd('is ' + document.getElementById('iso').value)"></td>
                        </tr>
                        <tr>
                           <td>Mesure de la lumière, défaut « Moyenne » :</td>
                           <td><select onchange="send_cmd('mm ' + this.value)"><?php makeOptions($options_mm, 'metering_mode'); ?></select></td>
                        </tr>
                        <tr>
                           <td>Stabilisation vidéo, défaut « Désactivé » :</td>
                           <td><select onchange="send_cmd('vs ' + this.value)"><?php makeOptions($options_vs, 'video_stabilisation'); ?></select></td>
                        </tr>
                        <tr>
                           <td>Correction d’exposition (-10 à 10), défaut 0 :</td>
                           <td><?php makeInput('exposure_compensation', 4); ?><input type="button" value="OK" onclick="send_cmd('ec ' + document.getElementById('exposure_compensation').value)"></td>
                        </tr>
                        <tr>
                           <td>Mode d’exposition, défaut « Auto » :</td>
                           <td><select onchange="send_cmd('em ' + this.value)"><?php makeOptions($options_em, 'exposure_mode'); ?></select></td>
                        </tr>
                        <tr>
                           <td>Balance des blancs, défaut « Auto » :</td>
                           <td><select onchange="send_cmd('wb ' + this.value)"><?php makeOptions($options_wb, 'white_balance'); ?></select></td>
                        </tr>
                        <tr>
                           <td>Gains de la balance des blancs (x100) :</td>
                           <td> gain_r <?php makeInput('ag_r', 4, 'autowbgain_r'); ?> gain_b <?php makeInput('ag_b', 4, 'autowbgain_b'); ?>
                              <input type="button" value="OK" onclick="set_ag();">
                           </td>
                        </tr>
                        <tr>
                           <td>Effet d’image, défaut « Aucun » :</td>
                           <td><select onchange="send_cmd('ie ' + this.value)"><?php makeOptions($options_ie, 'image_effect'); ?></select></td>
                        </tr>
                        <tr>
                           <td>Effet de couleur, défaut « Désactivé » :</td>
                           <td><select id="ce_en"><?php makeOptions($options_ce_en, 'colour_effect_en'); ?></select>
                              u:v = <?php makeInput('ce_u', 4, 'colour_effect_u'); ?>:<?php makeInput('ce_v', 4, 'colour_effect_v'); ?>
                              <input type="button" value="OK" onclick="set_ce();">
                           </td>
                        </tr>
                        <tr>
                           <td>Statistiques d’image, défaut « Désactivé » :</td>
                           <td><select onchange="send_cmd('st ' + this.value)"><?php makeOptions($options_st, 'stat_pass'); ?></select></td>
                        </tr>
                        <tr>
                           <td>Rotation, défaut 0 :</td>
                           <td><select onchange="send_cmd('ro ' + this.value)"><?php makeOptions($options_ro, 'rotation'); ?></select></td>
                        </tr>
                        <tr>
                           <td>Miroir, défaut « Aucun » :</td>
                           <td><select onchange="send_cmd('fl ' + this.value)"><?php makeOptions($options_fl, 'flip'); ?></select></td>
                        </tr>
                        <tr>
                           <td>Zone du capteur, défaut 0/0/65536/65536 :</td>
                           <td>
                              x<?php makeInput('roi_x', 5, 'sensor_region_x'); ?> y<?php makeInput('roi_y', 5, 'sensor_region_y'); ?> w<?php makeInput('roi_w', 5, 'sensor_region_w'); ?> h<?php makeInput('roi_h', 4, 'sensor_region_h'); ?> <input type="button" value="OK" onclick="set_roi();">
                           </td>
                        </tr>
                        <tr>
                           <td>Vitesse d’obturation (0 à 330000 µs), défaut 0 :</td>
                           <td><?php makeInput('shutter_speed', 4); ?><input type="button" value="OK" onclick="send_cmd('ss ' + document.getElementById('shutter_speed').value)">
                           </td>
                        </tr>
                        <tr>
                           <td>Qualité des photos (0 à 100), défaut 10 :</td>
                           <td>
                              <?php makeInput('image_quality', 4); ?><input type="button" value="OK" onclick="send_cmd('qu ' + document.getElementById('image_quality').value)">
                           </td>
                        </tr>
                        <tr>
                           <td>Qualité de l’aperçu (1 à 100), défaut 10 :<br>Largeur (128 à 1024), défaut 512 :<br>Diviseur (1 à 16), défaut 1 :</td>
                           <td>
                              Qu: <?php makeInput('quality', 4); ?>
                              Wi: <?php makeInput('width', 4); ?>
                              Di: <?php makeInput('divider', 4); ?>
                              <input type="button" value="OK" onclick="set_preview();">
                           </td>
                        </tr>
                        <tr>
                           <td>Couche brute (raw), défaut « Désactivé » :</td>
                           <td><select onchange="send_cmd('rl ' + this.value)"><?php makeOptions($options_rl, 'raw_layer'); ?></select></td>
                        </tr>
                        <tr>
                           <td>Débit vidéo (0 à 25000000), défaut 17000000 :</td>
                           <td>
                              <?php makeInput('video_bitrate', 10); ?><input type="button" value="OK" onclick="send_cmd('bi ' + document.getElementById('video_bitrate').value)">
                           </td>
                        </tr>
                        <tr>
                           <td>Réduire la fragmentation (0/1), défaut 0 :<br>Quantification initiale, défaut 25 :<br>QP d’encodage, défaut 31 :</td>
                           <td>
                              MF: <?php makeInput('minimise_frag', 4); ?>
                              IQ: <?php makeInput('initial_quant', 4); ?>
                              QP: <?php makeInput('encode_qp', 4); ?>
                              <input type="button" value="OK" onclick="set_encoding();">
                           </td>
                        </tr>
                        <tr>
                           <td>Conversion en MP4 :</td>
                           <td><select onchange="send_cmd('bo ' + this.value)"><?php makeOptions($options_bo, 'MP4Box'); ?></select></td>
                        </tr>
                        <tr>
                           <td>Chien de garde, défaut intervalle 3 s, erreurs 3 :</td>
                           <td>Intervalle <?php makeInput('watchdog_interval', 3); ?>s&nbsp;&nbsp;&nbsp;&nbsp;Erreurs <?php makeInput('watchdog_errors', 3); ?>
                           <input type="button" value="OK" onclick="send_cmd('wd ' + 10 * document.getElementById('watchdog_interval').value + ' ' + document.getElementById('watchdog_errors').value)">
                           </td>
                        </tr>
                        <tr>
                           <td>Mode de détection de mouvement :</td>
                           <td><select onchange="send_cmd('mx ' + this.value);setTimeout(function(){location.reload(true);}, 1000);"><?php makeOptions($options_mx, 'motion_external'); ?></select></td>
                        </tr>
                        <tr>
                           <td>Taille du journal (lignes), défaut 5000 :</td>
                           <td>
                              <?php makeInput('log_size', 6); ?><input type="button" value="OK" onclick="send_cmd('ls ' + document.getElementById('log_size').value)">
                           </td>
                        </tr>
                     </table>
                  </div>
               </div>
            </div>
            <div class="panel panel-default" <?php  if($config['motion_external'] == '1') echo "style ='display:none;'"; ?>>
               <div class="panel-heading">
                  <h2 class="panel-title">
                     <a data-toggle="collapse" data-parent="#accordion" href="#collapseTwo">Détection de mouvement</a>
                  </h2>
               </div>
               <div id="collapseTwo" class="panel-collapse collapse">
                  <div class="panel-body">
                     <table class="settingsTable">
                        <tr>
                          <td>Afficher les vecteurs de mouvement :</td>
                          <td>
                            <select onchange="send_cmd('vp ' + this.value);setTimeout(function(){location.reload(true);}, 1000);" id="preview_select"><?php makeOptions($options_vp, 'vector_preview'); ?></select>
                          </td>
                        </tr>
                        <tr>
                           <td>Niveau de bruit (1 à 255) :</td>
                           <td>
                              <?php makeInput('motion_noise', 5); ?><input type="button" value="OK" onclick="send_cmd('mn ' + document.getElementById('motion_noise').value)">
                           </td>
                        </tr>
                        <tr>
                           <td>Seuil (1 à 32000) :</td>
                           <td>
                              <?php makeInput('motion_threshold', 5); ?><input type="button" value="OK" onclick="send_cmd('mt ' + document.getElementById('motion_threshold').value)">
                           </td>
                        </tr>
                        <tr>
                           <td>Facteur d’écrêtage (2 à 50), défaut 3 :</td>
                           <td>
                              <?php makeInput('motion_clip', 5); ?><input type="button" value="OK" onclick="send_cmd('mc ' + document.getElementById('motion_clip').value)">
                           </td>
                        </tr>
                        <tr>
                           <td>Image de masque :</td>
                           <td>
                              <?php makeInput('motion_image', 30); ?><input type="button" value="OK" onclick="send_cmd('mi ' + document.getElementById('motion_image').value)">
                           </td>
                        </tr>
                        <tr>
                           <td>Images d’attente avant détection :</td>
                           <td>
                              <?php makeInput('motion_initframes', 5); ?><input type="button" value="OK" onclick="send_cmd('ms ' + document.getElementById('motion_initframes').value)">
                           </td>
                        </tr>
                        <tr>
                           <td>Images changées pour démarrer :</td>
                           <td>
                              <?php makeInput('motion_startframes', 5); ?><input type="button" value="OK" onclick="send_cmd('mb ' + document.getElementById('motion_startframes').value)">
                           </td>
                        </tr>
                        <tr>
                           <td>Images fixes pour arrêter :</td>
                           <td>
                              <?php makeInput('motion_stopframes', 5); ?><input type="button" value="OK" onclick="send_cmd('me ' + document.getElementById('motion_stopframes').value)">
                           </td>
                        </tr>
                        <tr>
                           <td>Enregistrer les vecteurs (.dat) :<br>prend plus de place</td>
                           <td><select onchange="send_cmd('mf ' + this.value);"><?php makeOptions($options_mf, 'motion_file'); ?></select></td>
                        </tr>
                     </table>
                  </div>
               </div>
            </div>
            <div class="panel panel-default">
               <div class="panel-heading">
                  <h2 class="panel-title">
                     <a data-toggle="collapse" data-parent="#accordion" href="#collapseThree">Système</a>
                  </h2>
               </div>
               <div id="collapseThree" class="panel-collapse collapse">
                  <div class="panel-body">
                     <input id="toggle_stream" type="button" class="btn btn-primary" value="<?php echo $streamButton; ?>" onclick="set_stream_mode(this.value);">
                     <input id="allow_simple" type="button" class="btn btn-primary" value="<?php echo $allowSimple; ?>" onclick="set_display(this.value);">
                     <input id="shutdown_button2" type="button" value="Éteindre le système" onclick="nid_eteindre(this);" class="btn btn-danger">
                     <input id="reboot_button" type="button" value="Redémarrer le système" onclick="sys_reboot();" class="btn btn-danger">
                     <input id="reset_button" type="button" value="Réglages par défaut" onclick="if(confirm('Êtes-vous certain ?')) {send_cmd('rs 1');setTimeout(function(){location.reload(true);}, 1000);}" class="btn btn-danger">
                     <form action='camera.php' method='POST'>
                        <br>Apparence
                        <select name='extrastyle' id='extrastyle'>
                           <?php getExtraStyles(); ?>
                        </select>
                        &nbsp;<button type="submit" name="OK" value="OK" >OK</button>
                     </form>
					 Régler la date et l’heure <input type='text' size=20 id='timestr' value='13 FEB 2018 12:00:00'><input type="button" value="OK" onclick="sys_settime();"<BR>
					 <table class="settingsTable">
						<?php macroUpdates(); ?>
					 </table>
                  </div>
               </div>
            </div>
         </div>
      </div>
      <?php if ($debugString != "") echo "$debugString<br>"; ?>
      <script>
         // NIDcornifleur v6 (19 déc. 2026) : Éteindre en 2 touchers puis compte à rebours (comme la G2).
         function nid_eteindre(b) {
            if (!b.dataset.confirme) {
               b.dataset.libelle = b.value; b.dataset.confirme = "1";
               b.value = "Êtes-vous certain ? Touchez encore pour éteindre";
               b.style.background = "#f0ad4e"; b.style.borderColor = "#eea236";
               b.dataset.minuterie = setTimeout(function () {
                  delete b.dataset.confirme; b.value = b.dataset.libelle; b.style.background = ""; b.style.borderColor = "";
               }, 6000);
               return;
            }
            clearTimeout(parseInt(b.dataset.minuterie, 10));
            b.disabled = true; b.style.background = ""; b.style.borderColor = "";
            var x = new XMLHttpRequest(); x.open("GET", "cmd_func.php?cmd=shutdown", true); x.send();
            var reste = 30; b.value = "Arrêt en cours… 30 s";
            var t = setInterval(function () {
               reste--; b.value = "Arrêt en cours… " + reste + " s"; b.style.opacity = (reste % 2) ? "1" : "0.6";
               if (reste <= 0) { clearInterval(t); b.style.opacity = "1"; b.value = "Vous pouvez débrancher l’appareil"; }
            }, 1000);
         }
         function nid_montrer_lumiere(id, allume, libelle) {
            var b = document.getElementById(id);
            if (!b) return;
            if (allume) b.classList.add("allume"); else b.classList.remove("allume");
            b.value = libelle + (allume ? " : ALLUMÉES" : " : éteintes");
         }
         function nid_lire_lumieres() {
            var x = new XMLHttpRequest();
            x.onreadystatechange = function () {
               if (x.readyState != 4 || x.status != 200) return;
               try {
                  var r = JSON.parse(x.responseText);
                  if (!r.ok) return;
                  nid_montrer_lumiere("IR", r.ir, "Lumières IR");
                  nid_montrer_lumiere("Blanches", r.blanches, "Lumières blanches");
               } catch (e) {}
            };
            x.open("GET", "lumieres.php?t=" + new Date().getTime(), true);
            x.send();
         }
         setInterval(nid_lire_lumieres, 2000);
         nid_lire_lumieres();
      </script>
   </body>
</html>
