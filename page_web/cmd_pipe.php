<?php
   define('BASE_DIR', dirname(__FILE__));
   require_once(BASE_DIR.'/config.php');
   require_once(BASE_DIR.'/nid_auth.php');

   // NIDcornifleur v6 (19 déc. 2026), comme la G2 :
   //  - en mode terrain (sans mot de passe), seules les commandes des boutons de terrain sont acceptées ;
   //    toutes les autres (réglages de la caméra) exigent le mode avancé ;
   //  - « ca 1 » (vidéo) et « im » (photo) ne filment plus directement : la page dépose une demande et
   //    le service nidcornifleur (rfid_run.py) fait la séquence complète : IR, nom du nichoir sur
   //    l'image (ou « SANS TAG »), 1,5 s, vidéo 15 s (ou photo), IR éteint ;
   //  - « ca 0 » dépose une demande d'arrêt (vidéo arrêtée, IR éteint, nom effacé) et arrête la caméra.
   $permises = array('ca 1', 'ca 0', 'im', 'sy led_ir_full.sh', 'sy blanches_max.sh', 'sy led_all_off.sh');
   $cmd = isset($_GET["cmd"]) ? trim($_GET["cmd"]) : '';
   if (!modeAvance() && !in_array($cmd, $permises, true)) {
      http_response_code(403);
      echo "Mode avancé requis.";
      exit;
   }

   if ($cmd === "ca 1") {
      file_put_contents("/dev/shm/mjpeg/demande_video", date("c"));
      exit;
   }
   if ($cmd === "im") {
      file_put_contents("/dev/shm/mjpeg/demande_photo", date("c"));
      exit;
   }
   if ($cmd === "ca 0") {
      file_put_contents("/dev/shm/mjpeg/demande_arret", date("c"));
   }

   $pipe = fopen("FIFO","w");
   fwrite($pipe, $cmd . "\n");
   fclose($pipe);
?>
