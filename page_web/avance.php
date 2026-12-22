<?php
   // NIDcornifleur v6 (19 déc. 2026) : entrée et sortie du « Mode avancé » (copie adaptée de la G2).
   // Le mot de passe est défini sur le Pi par : sudo nid-motdepasse
   define('BASE_DIR', dirname(__FILE__));
   require_once(BASE_DIR.'/config.php');
   require_once(BASE_DIR.'/nid_auth.php');

   session_name(NID_SESSION);
   session_start();
   $message = '';

   if (isset($_GET['quitter'])) {
      $_SESSION = array();
      session_destroy();
      header('Location: index.php');
      exit;
   }

   // 22 déc. 2026 (idée de Roméo, VA2RJ) : à l'ouverture de cette page, les DEL blanches épellent
   // « MA » en morse (fait par rfid_run.py, jamais pendant une vidéo).
   if ($_SERVER['REQUEST_METHOD'] === 'GET') {
      @file_put_contents("/dev/shm/mjpeg/demande_morse", date("c"));
   }

   if (!empty($_SESSION['nid_avance'])) {
      header('Location: camera.php');
      exit;
   }

   if (!is_readable(NID_HASH_FILE)) {
      $message = "Aucun mot de passe n’est défini. Sur le Pi, tapez : sudo nid-motdepasse";
   } else if (isset($_POST['motdepasse'])) {
      $hash = trim(file_get_contents(NID_HASH_FILE));
      if ($hash !== '' && password_verify($_POST['motdepasse'], $hash)) {
         session_regenerate_id(true);
         $_SESSION['nid_avance'] = 1;
         writeLog("Mode avancé : entrée");
         header('Location: camera.php');
         exit;
      }
      writeLog("Mode avancé : mot de passe incorrect");
      sleep(2);   // ralentit les essais au hasard
      $message = "Mot de passe incorrect.";
   }
?><!DOCTYPE html>
<html lang="fr">
   <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Mode avancé</title>
      <link rel="stylesheet" href="css/style_minified.css" />
   </head>
   <body style="padding:20px;text-align:center;">
      <h2>Mode avancé</h2>
      <p>Réservé aux responsables du NIDcornifleur : réglages de la caméra et du système.</p>
      <form method="post" action="avance.php">
         <input type="password" name="motdepasse" autofocus autocomplete="current-password" style="font-size:1.3em;width:14em;"><br><br>
         <button type="submit" class="btn btn-primary btn-lg">Entrer</button>
      </form>
      <br>
      <a href="index.php" class="btn btn-default btn-lg">Retour à la page principale</a>
      <?php if ($message != '') echo '<p style="color:red;margin-top:1em;">' . htmlspecialchars($message) . '</p>'; ?>
   </body>
</html>
