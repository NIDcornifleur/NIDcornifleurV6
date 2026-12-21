<?php
   // NIDcornifleur G2 (19 déc. 2026) : « Programmation des TAGS » (mode avancé seulement).
   // La page ne touche pas au lecteur PN532 elle-même : elle dépose une demande que le
   // programme des tags (/usr/local/bin/rfid_run.py, service nidcornifleur) exécute.
   // Tant que la page est ouverte, elle rafraîchit MODE_GRAVURE : les tags ne déclenchent
   // alors aucune vidéo (sinon chaque tag présenté pour la gravure lancerait une vidéo).
   define('BASE_DIR', dirname(__FILE__));
   require_once(BASE_DIR.'/config.php');
   require_once(BASE_DIR.'/nid_auth.php');   // NIDcornifleur v6 (19 déc. 2026) : copie de la page de la G2
   refuserSiPasAvance();

   define('MODE_GRAVURE', '/dev/shm/mjpeg/mode_gravure');
   define('DEMANDE_TAG', '/dev/shm/mjpeg/demande_tag');
   define('RESULTAT_TAG', '/dev/shm/mjpeg/resultat_tag.json');
   define('NICHOIRS_JSON', '/dev/shm/mjpeg/nichoirs.json');
   // « Nouveau nichoir » (19 déc. 2026) : même chemin que « Mise à jour des nichoirs » (maj.php).
   define('MCPI_ACTUEL', '/home/pi/Adafruit_Python_PN532/examples/mcpi_data.py');
   define('MCPI_DEPOT', '/opt/nid_update/incoming/mcpi_data_new.py');
   define('VALIDEUR', '/opt/nid_update/valider_mcpi.py');
   define('AJOUTEUR', '/opt/nid_update/ajouter_nichoir.py');
   define('HISTORIQUE', '/opt/nid_update/historique');
   define('STATUT', BASE_DIR . '/status/maj_status.txt');

   function python($script, $args) {
      $cmd = '/usr/bin/python3 ' . escapeshellarg($script);
      foreach ($args as $a) $cmd .= ' ' . escapeshellarg((string)$a);
      $r = json_decode((string)shell_exec($cmd . ' 2>/dev/null'), true);
      return is_array($r) ? $r : array('ok' => false, 'message' => 'Le programme n’a pas répondu.');
   }

   function repondre($donnees) {
      header('Content-Type: application/json; charset=utf-8');
      header('Cache-Control: no-store');
      echo json_encode($donnees, JSON_UNESCAPED_UNICODE);
      exit;
   }

   function nichoirs() {
      $l = @json_decode((string)@file_get_contents(NICHOIRS_JSON), true);
      return is_array($l) ? $l : array();
   }

   $ajax = isset($_GET['ajax']) ? $_GET['ajax'] : '';

   // Toutes les secondes : « la page est ouverte » + résultat de la dernière demande.
   if ($ajax == 'etat') {
      @touch(MODE_GRAVURE);
      $r = @json_decode((string)@file_get_contents(RESULTAT_TAG), true);
      repondre(is_array($r) ? $r : new stdClass());
   }

   // Page quittée ou mise en arrière-plan (19 déc. 2026) : fin IMMÉDIATE du mode programmation,
   // sinon un tag présenté juste après serait pris pour un tag de gravure (pas de vidéo).
   if ($ajax == 'quitter') {
      @unlink(MODE_GRAVURE);
      repondre(array('ok' => true));
   }

   // Télécharger la liste à jour (à envoyer par courriel ; devient la liste maîtresse).
   if (isset($_GET['telecharger'])) {
      header('Content-Type: text/x-python; charset=utf-8');
      header('Content-Disposition: attachment; filename="mcpi_data.py"');
      header('Cache-Control: no-store');
      readfile(MCPI_ACTUEL);
      exit;
   }

   // Numéros proposés pour un nouveau nichoir + version de la liste.
   if ($ajax == 'libres') {
      $r = python(AJOUTEUR, array('libres', MCPI_ACTUEL));
      $v = python(VALIDEUR, array(MCPI_ACTUEL));
      $r['version'] = isset($v['version']) ? $v['version'] : '?';
      $r['nichoirs'] = isset($v['nichoirs']) ? $v['nichoirs'] : '?';
      repondre($r);
   }

   // Liste des nichoirs telle que le programme des tags l'a chargée.
   if ($ajax == 'liste') {
      $l = nichoirs();
      usort($l, function ($a, $b) { return strcasecmp($a['nom'], $b['nom']); });
      repondre(array_values($l));
   }

   // Ajouter un nichoir à mcpi_data.py (sans éditeur).
   if ($ajax == 'ajouter' && $_SERVER['REQUEST_METHOD'] == 'POST') {
      $nom = isset($_POST['nom']) ? trim($_POST['nom']) : '';
      $id = isset($_POST['id']) ? (int)$_POST['id'] : -1;
      if (file_exists(MCPI_DEPOT)) repondre(array('ok' => false, 'message' => 'Une installation de liste est déjà en cours : réessayez dans un moment.'));
      $tmp = dirname(MCPI_DEPOT) . '/ajout-' . uniqid() . '.py';
      $r = python(AJOUTEUR, array('ajouter', MCPI_ACTUEL, $nom, $id, $tmp));
      if (empty($r['ok'])) { @unlink($tmp); repondre($r); }
      $v = python(VALIDEUR, array($tmp, MCPI_ACTUEL));
      if (empty($v['ok'])) { @unlink($tmp); repondre(array('ok' => false, 'message' => 'Nouvelle liste refusée : ' . $v['message'])); }
      @mkdir(HISTORIQUE, 02775);
      @copy(MCPI_ACTUEL, HISTORIQUE . '/mcpi_data-avant-' . date('Ymd-His') . '.py');
      $debut = time();
      if (!@rename($tmp, MCPI_DEPOT)) { @unlink($tmp); repondre(array('ok' => false, 'message' => 'Dépôt impossible (droits du dossier de mise à jour).')); }
      $statut = '';
      for ($i = 0; $i < 40; $i++) {
         usleep(500000);
         clearstatcache();
         if (!file_exists(MCPI_DEPOT) && file_exists(STATUT) && filemtime(STATUT) >= $debut) {
            $statut = trim(file_get_contents(STATUT));
            if (strpos($statut, 'SUCCESS') === 0 || strpos($statut, 'ERROR') === 0) break;
         }
      }
      if (strpos($statut, 'SUCCESS') !== 0) repondre(array('ok' => false, 'message' => 'L’installation de la liste n’a pas confirmé (' . ($statut ?: 'pas de réponse') . ').'));
      writeLog('Nouveau nichoir : ' . $r['nom'] . ' n° ' . $r['id'] . ' (' . $r['type'] . ')');
      repondre($r);
   }

   // Nouvelle demande : graver / lire / annuler.
   if ($ajax == 'demande' && $_SERVER['REQUEST_METHOD'] == 'POST') {
      @touch(MODE_GRAVURE);
      $action = isset($_POST['action']) ? $_POST['action'] : '';
      if (!in_array($action, array('graver', 'lire', 'annuler'), true)) repondre(array('erreur' => 'Action inconnue.'));
      $d = array('action' => $action, 'jeton' => uniqid('', true), 'forcer' => !empty($_POST['forcer']));
      if ($action == 'graver') {
         $id = isset($_POST['id']) ? (int)$_POST['id'] : -1;
         $connu = false;
         foreach (nichoirs() as $n) { if ((int)$n['id'] === $id) { $connu = true; break; } }
         if ($id < 0 || $id > 65535) repondre(array('erreur' => 'Un tag ne peut porter que les n° 0 à 65 535.'));
         if (!$connu) repondre(array('erreur' => 'Ce numéro n’est pas dans la liste des nichoirs.'));
         $d['id'] = $id;
      }
      $tmp = DEMANDE_TAG . '.tmp';
      if (@file_put_contents($tmp, json_encode($d)) === false || !@rename($tmp, DEMANDE_TAG)) {
         repondre(array('erreur' => 'Demande impossible (dossier /dev/shm/mjpeg absent ?).'));
      }
      writeLog('Programmation des TAGS : ' . $action . (isset($d['id']) ? ' n° ' . $d['id'] : ''));
      repondre(array('jeton' => $d['jeton']));
   }

   @touch(MODE_GRAVURE);
   $liste = nichoirs();
   usort($liste, function ($a, $b) { return strcasecmp($a['nom'], $b['nom']); });
?><!DOCTYPE html>
<html lang="fr">
   <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title>Programmation des TAGS</title>
      <link rel="stylesheet" href="css/style_minified.css" />
      <style>
         body { padding: 12px; max-width: 640px; margin: 0 auto; font-size: 18px; }
         h2 { text-align: center; margin-top: 6px; }
         .note { color: #555; font-size: 0.9em; text-align: center; }
         #recherche, #choix { width: 100%; font-size: 22px; padding: 10px; margin: 6px 0; }
         #choix { height: 12em; }
         .gros { display: block; width: 100%; margin: 12px 0; font-size: 26px; padding: 18px 10px;
                 border-radius: 10px; white-space: normal; }
         #choisi { font-size: 22px; font-weight: bold; text-align: center; margin: 10px 0; min-height: 1.4em; }
         #resultat { font-size: 24px; text-align: center; padding: 16px; border-radius: 10px;
                     margin: 12px 0; min-height: 2.5em; background: #f4f4f4; }
         .attente { background: #fff3cd !important; }
         .ok { background: #d4edda !important; color: #155724; }
         .erreur { background: #f8d7da !important; color: #721c24; }
         .petit { font-size: 0.7em; color: #555; }
         #remplacer { display: none; }
         .alerte { color: #a94442; font-size: 0.85em; }
      </style>
   </head>
   <body>
      <h2>Programmation des TAGS</h2>
      <p class="note">Pendant que cette page est ouverte, les tags ne déclenchent pas de vidéo.</p>

      <div style="border:2px solid #f0ad4e;border-radius:10px;padding:10px;margin:12px 0;">
         <h3 style="margin-top:0;text-align:center;">Nouveau nichoir</h3>
         <input id="nouveauNom" type="text" placeholder="Nom (ex. fedaHIBI-5)" autocomplete="off" autocapitalize="off"
                style="width:100%;font-size:22px;padding:10px;margin:6px 0;">
         <select id="nouveauNumero" style="width:100%;font-size:20px;padding:10px;margin:6px 0;"></select>
         <button id="ajouter" class="btn btn-warning gros">Ajouter à la liste</button>
         <div id="nouveauResultat" style="text-align:center;font-size:20px;"></div>
         <p class="note" id="versionListe"></p>
      </div>

      <h3 style="text-align:center;">Graver un tag</h3>

      <!-- Tri de la liste par nom ou par numéro (v6, 19 déc. 2026 ; le choix est retenu par le navigateur) -->
      <div style="display:flex;gap:8px;margin:6px 0;">
         <button id="triNom" type="button" class="btn btn-default" style="flex:1;font-size:20px;padding:10px;">Trier par nom</button>
         <button id="triNumero" type="button" class="btn btn-default" style="flex:1;font-size:20px;padding:10px;">Trier par n°</button>
      </div>
      <input id="recherche" type="search" placeholder="Chercher un nichoir (nom ou n°)" autocomplete="off">
      <select id="choix" size="8">
<?php foreach ($liste as $n) {
         echo '         <option value="' . (int)$n['id'] . '">' . htmlspecialchars($n['nom']) . ' (n° ' . (int)$n['id'] . ")</option>\n";
      } ?>
      </select>
      <div id="choisi"></div>

      <button id="graver" class="btn btn-success gros" disabled>Graver le tag</button>
      <button id="remplacer" class="btn btn-danger gros">Oui, remplacer</button>
      <button id="lire" class="btn btn-primary gros">Lire un tag</button>
      <button id="annuler" class="btn btn-default gros" style="display:none;">Annuler</button>

      <div id="resultat">Choisissez un nichoir, puis touchez « Graver le tag ».</div>

      <a href="tags.php?telecharger=1" class="btn btn-default gros">Télécharger la liste à jour (mcpi_data.py)</a>
      <p class="note">À envoyer par courriel aux possesseurs de NIDcornifleurs. C'est aussi la liste maîtresse à garder sur le PC.</p>
      <a href="index.php" class="btn btn-default gros">Retour au NIDcornifleur</a>
      <p class="note"><?php echo count($liste); ?> nichoirs dans la liste. N° 0 à 255 : lisibles par tous les NIDcornifleurs.
         N° 256 et plus : seulement par les NIDcornifleurs mis à jour (« étape 2 »).</p>

      <script>
         var liste = <?php echo json_encode(array_values($liste), JSON_UNESCAPED_UNICODE); ?>;
         var choix = document.getElementById('choix');
         var recherche = document.getElementById('recherche');
         var choisi = document.getElementById('choisi');
         var resultat = document.getElementById('resultat');
         var bGraver = document.getElementById('graver');
         var bRemplacer = document.getElementById('remplacer');
         var bLire = document.getElementById('lire');
         var bAnnuler = document.getElementById('annuler');
         var jetonAttendu = null;
         var dernierGraver = null;

         function nomsDuNumero(id) {
            return liste.filter(function (n) { return n.id == id; }).map(function (n) { return n.nom; });
         }

         // Tri : « nom » (alphabétique) ou « numero » (croissant) ; retenu d'une visite à l'autre.
         var tri = 'nom';
         try { tri = localStorage.getItem('nidTri') || 'nom'; } catch (e) {}
         var bTriNom = document.getElementById('triNom');
         var bTriNumero = document.getElementById('triNumero');
         function montrerTri() {
            bTriNom.className = 'btn ' + (tri === 'nom' ? 'btn-primary' : 'btn-default');
            bTriNumero.className = 'btn ' + (tri === 'numero' ? 'btn-primary' : 'btn-default');
         }
         function changerTri(t) {
            tri = t;
            try { localStorage.setItem('nidTri', t); } catch (e) {}
            montrerTri();
            remplir(recherche.value);
         }
         bTriNom.addEventListener('click', function () { changerTri('nom'); });
         bTriNumero.addEventListener('click', function () { changerTri('numero'); });

         // Sur téléphone, cacher des <option> ne marche pas partout : on reconstruit la liste.
         function remplir(filtre) {
            var t = (filtre || '').trim().toLowerCase();
            var gardees = liste.filter(function (n) {
               return t === '' || n.nom.toLowerCase().indexOf(t) >= 0 || String(n.id) === t;
            });
            gardees.sort(function (a, b) {
               if (tri === 'numero') return (a.id - b.id) || a.nom.localeCompare(b.nom, 'fr', { sensitivity: 'base' });
               return a.nom.localeCompare(b.nom, 'fr', { sensitivity: 'base', numeric: true }) || (a.id - b.id);
            });
            choix.innerHTML = '';
            gardees.forEach(function (n) {
               var o = document.createElement('option');
               o.value = n.id;
               o.text = (tri === 'numero') ? ('n° ' + n.id + ' — ' + n.nom) : (n.nom + ' (n° ' + n.id + ')');
               choix.appendChild(o);
            });
            choix.selectedIndex = -1;
            choisi.innerHTML = gardees.length ? '' : 'Aucun nichoir ne correspond.';
            bGraver.disabled = true;
            if (gardees.length === 1) { choix.selectedIndex = 0; choix.dispatchEvent(new Event('change')); }
         }
         recherche.addEventListener('input', function () { remplir(recherche.value); });
         montrerTri();
         remplir('');

         choix.addEventListener('change', function () {
            var o = choix.options[choix.selectedIndex];
            if (!o) return;
            var id = o.value;
            var noms = nomsDuNumero(id);
            var txt = o.text;
            if (noms.length > 1) {
               txt += '<br><span class="alerte">Attention : n° ' + id + ' partagé par ' + noms.join(' et ') +
                      ' (le tag montrera le dernier nom de la liste).</span>';
            }
            if (parseInt(id, 10) > 255) {
               txt += '<br><span class="alerte">N° au-delà de 255 (nouveau format) : ce tag ne sera lu que par les ' +
                      'NIDcornifleurs mis à jour. Ne le poser que lorsque TOUS le sont.</span>';
            }
            choisi.innerHTML = txt;
            bGraver.disabled = false;
            bRemplacer.style.display = 'none';
         });

         function afficher(classe, html) {
            resultat.className = classe;
            resultat.innerHTML = html;
         }

         function occupe(oui) {
            bGraver.disabled = oui || choix.selectedIndex < 0;
            bLire.disabled = oui;
            bAnnuler.style.display = oui ? 'block' : 'none';
         }

         function envoyer(donnees) {
            var corps = new URLSearchParams(donnees);
            return fetch('tags.php?ajax=demande', { method: 'POST', body: corps, credentials: 'same-origin' })
               .then(function (r) { return r.json(); })
               .then(function (r) {
                  if (r.erreur) { afficher('erreur', r.erreur); occupe(false); return; }
                  jetonAttendu = r.jeton;
               })
               .catch(function () { afficher('erreur', 'Pas de réponse du NIDcornifleur.'); occupe(false); });
         }

         function graver(forcer) {
            var o = choix.options[choix.selectedIndex];
            if (!o) return;
            dernierGraver = o.value;
            bRemplacer.style.display = 'none';
            occupe(true);
            afficher('attente', 'Préparation…');
            envoyer({ action: 'graver', id: o.value, forcer: forcer ? '1' : '' });
         }

         bGraver.addEventListener('click', function () { graver(false); });
         bRemplacer.addEventListener('click', function () { graver(true); });
         bLire.addEventListener('click', function () {
            bRemplacer.style.display = 'none';
            occupe(true);
            afficher('attente', 'Préparation…');
            envoyer({ action: 'lire' });
         });
         bAnnuler.addEventListener('click', function () { envoyer({ action: 'annuler' }); });

         function suivre() {
            fetch('tags.php?ajax=etat', { credentials: 'same-origin', cache: 'no-store' })
               .then(function (r) {
                  if (r.status == 403) { afficher('erreur', 'Mode avancé terminé : revenez à la page principale.'); return null; }
                  return r.json();
               })
               .then(function (r) {
                  if (!r || !jetonAttendu || r.jeton !== jetonAttendu) return;
                  var uid = r.uid ? '<br><span class="petit">UID du tag : ' + r.uid + '</span>' : '';
                  if (r.etat === 'attente') {
                     afficher('attente', r.message);
                     return;
                  }
                  jetonAttendu = null;
                  occupe(false);
                  if (r.etat === 'ok' && r.action === 'graver') {
                     afficher('ok', '✔ ' + r.message + '<br><b>' + r.nom + ' (n° ' + r.id + ')</b>' +
                        (r.ancien !== null && r.ancien !== undefined && r.ancien != r.id ? '<br><span class="petit">Avant : n° ' + r.ancien + '</span>' : '') +
                        uid + '<br><span class="petit">Vous pouvez retirer le tag.</span>');
                  } else if (r.etat === 'ok') {
                     afficher('ok', r.id === null ? r.message + uid : 'Ce tag porte :<br><b>' + r.nom + ' (n° ' + r.id + ')</b>' + uid);
                  } else if (r.etat === 'deja') {
                     afficher('erreur', 'Ce tag porte déjà <b>' + r.nom + ' (n° ' + r.id + ')</b>.<br>Le remplacer par <b>' +
                        r.nom_cible + ' (n° ' + r.cible + ')</b> ?' + uid);
                     bRemplacer.style.display = 'block';
                  } else if (r.etat === 'annule') {
                     afficher('', 'Annulé.');
                  } else {
                     afficher('erreur', r.message + uid);
                  }
               })
               .catch(function () {});
         }
         // ---- Nouveau nichoir ----
         var nNom = document.getElementById('nouveauNom');
         var nNumero = document.getElementById('nouveauNumero');
         var nRes = document.getElementById('nouveauResultat');
         var bAjouter = document.getElementById('ajouter');

         function chargerLibres() {
            return fetch('tags.php?ajax=libres', { credentials: 'same-origin', cache: 'no-store' })
               .then(function (r) { return r.json(); })
               .then(function (r) {
                  nNumero.innerHTML = '';
                  (r.propositions || []).forEach(function (p) {
                     var o = document.createElement('option');
                     o.value = p.id; o.text = 'N° ' + p.texte;
                     nNumero.appendChild(o);
                  });
                  document.getElementById('versionListe').textContent =
                     'Liste version ' + r.version + ', ' + r.nichoirs + ' nichoirs.';
               });
         }

         function rechargerListe(idVoulu, essais) {
            return fetch('tags.php?ajax=liste', { credentials: 'same-origin', cache: 'no-store' })
               .then(function (r) { return r.json(); })
               .then(function (l) {
                  var present = l.some(function (n) { return n.id == idVoulu; });
                  if (!present && essais > 0) {
                     return new Promise(function (ok) { setTimeout(ok, 1000); })
                        .then(function () { return rechargerListe(idVoulu, essais - 1); });
                  }
                  liste = l;
                  recherche.value = '';
                  remplir('');
                  for (var i = 0; i < choix.options.length; i++) {
                     if (choix.options[i].value == idVoulu) { choix.selectedIndex = i; choix.dispatchEvent(new Event('change')); break; }
                  }
               });
         }

         bAjouter.addEventListener('click', function () {
            var nom = nNom.value.trim();
            if (!nom) { nRes.innerHTML = '<span class="alerte">Tapez d’abord le nom du nichoir.</span>'; return; }
            var o = nNumero.options[nNumero.selectedIndex];
            if (!o) return;
            bAjouter.disabled = true;
            nRes.textContent = 'Ajout en cours…';
            fetch('tags.php?ajax=ajouter', { method: 'POST', credentials: 'same-origin',
                  body: new URLSearchParams({ nom: nom, id: o.value }) })
               .then(function (r) { return r.json(); })
               .then(function (r) {
                  bAjouter.disabled = false;
                  if (!r.ok) { nRes.innerHTML = '<span class="alerte">' + r.message + '</span>'; return; }
                  nRes.innerHTML = '✔ <b>' + r.nom + ' (n° ' + r.id + ')</b> ajouté à la liste.<br>' +
                     'Il est choisi ci-dessous : présentez un tag neuf et touchez « Graver le tag ».';
                  nNom.value = '';
                  chargerLibres();
                  rechargerListe(r.id, 10);
               })
               .catch(function () { bAjouter.disabled = false; nRes.textContent = 'Pas de réponse du NIDcornifleur.'; });
         });
         chargerLibres();

         // Ne signaler « page ouverte » que si elle est VRAIMENT à l'écran (19 déc. 2026) :
         // un onglet en arrière-plan ou quitté met fin tout de suite au mode programmation.
         var minuterie = null;
         function demarrerSuivi() {
            if (minuterie === null) { suivre(); minuterie = setInterval(suivre, 1000); }
         }
         function arreterSuivi() {
            if (minuterie !== null) { clearInterval(minuterie); minuterie = null; }
            if (navigator.sendBeacon) {
               navigator.sendBeacon('tags.php?ajax=quitter');
            } else {
               fetch('tags.php?ajax=quitter', { credentials: 'same-origin', keepalive: true });
            }
         }
         document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'hidden') arreterSuivi(); else demarrerSuivi();
         });
         window.addEventListener('pagehide', arreterSuivi);
         demarrerSuivi();
      </script>
   </body>
</html>
