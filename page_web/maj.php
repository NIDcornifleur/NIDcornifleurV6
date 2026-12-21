<?php
   // NIDcornifleur v6 (19 déc. 2026) : « Mise à jour des nichoirs » (copie de la page de la G2 du 17 déc. 2026).
   // La personne choisit le fichier mcpi_data.py reçu par courriel ; il est vérifié
   // (liste pure, sans code) puis remis au service nid-update-watcher qui l'installe.
   // Disponible en mode terrain (sans mot de passe).
   define('BASE_DIR', dirname(__FILE__));
   require_once(BASE_DIR.'/config.php');

   define('MCPI_ACTUEL', '/home/pi/Adafruit_Python_PN532/examples/mcpi_data.py');
   define('MCPI_DEPOT', '/opt/nid_update/incoming/mcpi_data_new.py');
   define('VALIDEUR', '/opt/nid_update/valider_mcpi.py');
   define('STATUT', BASE_DIR . '/status/maj_status.txt');

   function valider($fichier, $actuel = '') {
      $cmd = '/usr/bin/python3 ' . escapeshellarg(VALIDEUR) . ' ' . escapeshellarg($fichier);
      if ($actuel != '') $cmd .= ' ' . escapeshellarg($actuel);
      $sortie = shell_exec($cmd . ' 2>/dev/null');
      $rep = json_decode((string)$sortie, true);
      if (!is_array($rep)) $rep = array('ok' => false, 'message' => 'Vérification impossible.');
      return $rep;
   }

   function h($t) { return htmlspecialchars((string)$t); }

   $resultat = null;   // array('type' => 'ok'|'erreur', 'texte' => ..., 'doublons' => [...])

   if ($_SERVER['REQUEST_METHOD'] == 'POST') {
      if (!isset($_FILES['fichier']) || $_FILES['fichier']['error'] != UPLOAD_ERR_OK) {
         $resultat = array('type' => 'erreur', 'texte' => "Aucun fichier reçu. Touchez « Choisir le fichier », puis choisissez mcpi_data.py.");
      } else {
         $tmp = $_FILES['fichier']['tmp_name'];
         $v = valider($tmp, MCPI_ACTUEL);
         if (empty($v['ok'])) {
            writeLog("Mise à jour des nichoirs refusée : " . $v['message']);
            $resultat = array('type' => 'erreur', 'texte' => "Fichier refusé : " . $v['message']);
         } else {
            $debut = time();
            $partiel = MCPI_DEPOT . '.part';
            if (!copy($tmp, $partiel) || !rename($partiel, MCPI_DEPOT)) {
               @unlink($partiel);
               $resultat = array('type' => 'erreur', 'texte' => "Impossible de déposer le fichier (droits du dossier de mise à jour).");
            } else {
               // Attente de l'installation par le service (au plus 20 s)
               $statut = '';
               for ($i = 0; $i < 40; $i++) {
                  usleep(500000);
                  clearstatcache();
                  if (!file_exists(MCPI_DEPOT) && file_exists(STATUT) && filemtime(STATUT) >= $debut) {
                     $statut = trim(file_get_contents(STATUT));
                     if (strpos($statut, 'SUCCESS') === 0 || strpos($statut, 'ERROR') === 0) break;
                  }
               }
               if (strpos($statut, 'SUCCESS') === 0) {
                  writeLog("Mise à jour des nichoirs : " . $v['nichoirs'] . " nichoirs, version " . $v['version']);
                  $resultat = array('type' => 'ok',
                     'texte' => "Liste des nichoirs mise à jour : " . $v['nichoirs'] . " nichoirs, version " . $v['version'] . ".",
                     'doublons' => $v['doublons']);
               } else if ($statut == '') {
                  $resultat = array('type' => 'erreur', 'texte' => "Le fichier est déposé, mais l'installation n'a pas répondu. Rechargez cette page dans une minute pour vérifier la version.");
               } else {
                  $resultat = array('type' => 'erreur', 'texte' => "L'installation a échoué : " . $statut);
               }
            }
         }
      }
   }

   $actuel = valider(MCPI_ACTUEL);
?><!DOCTYPE html>
<html lang="fr">
   <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Mise à jour des nichoirs</title>
      <link rel="stylesheet" href="css/style_minified.css" />
   </head>
   <body style="padding:20px;text-align:center;">
      <h2>Mise à jour des nichoirs</h2>

      <p style="font-size:1.2em;">
      <?php if (!empty($actuel['ok'])) : ?>
         Liste actuelle de cet appareil : <b><?php echo h($actuel['nichoirs']); ?> nichoirs</b>,
         version <b><?php echo h($actuel['version']); ?></b>
      <?php else : ?>
         Liste actuelle : illisible (<?php echo h($actuel['message']); ?>)
      <?php endif; ?>
      </p>

      <?php if ($resultat) : ?>
         <div style="margin:1em auto;max-width:40em;padding:1em;border-radius:6px;font-size:1.2em;
              <?php echo $resultat['type'] == 'ok' ? 'background:#dff0d8;color:#3c763d;' : 'background:#f2dede;color:#a94442;'; ?>">
            <?php echo h($resultat['texte']); ?>
            <?php if (!empty($resultat['doublons'])) : ?>
               <p style="font-size:0.8em;margin-top:0.5em;">Note : numéros en double dans la liste :
                  <?php echo h(implode(' ; ', $resultat['doublons'])); ?></p>
            <?php endif; ?>
         </div>
      <?php endif; ?>

      <form method="post" action="maj.php" enctype="multipart/form-data">
         <p>1. Touchez le bouton ci-dessous et choisissez le fichier <b>mcpi_data.py</b>
            reçu par courriel (souvent dans « Téléchargements »).</p>
         <input type="file" name="fichier" style="margin:0 auto 1em auto;font-size:1.1em;">
         <p>2. Touchez « Installer ». Attendez le message vert (quelques secondes).</p>
         <button type="submit" class="btn btn-primary btn-lg">Installer</button>
      </form>
      <br><br>
      <a href="index.php" class="btn btn-default btn-lg">Retour à la page principale</a>
   </body>
</html>
