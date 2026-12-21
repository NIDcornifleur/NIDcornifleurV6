<?php
   // NIDcornifleur v6 (19 déc. 2026) : PAGE DE TERRAIN, en français, gros boutons pour le téléphone.
   // Remplace la page d'origine de RPi Cam Web Interface (gardée telle quelle sous camera.php,
   // accessible par « Mode avancé » + mot de passe).
   //  - « Démarrer la vidéo 15 sec » et « Prendre une photo » passent par le service nidcornifleur :
   //    IR, nom du nichoir (ou « SANS TAG »), 1,5 s, vidéo 15 s / photo, IR éteint.
   //  - L'état de la caméra est suivi en continu ; après une coupure (redémarrage, Wi-Fi), la page
   //    se reconnecte toute seule.
   define('BASE_DIR', dirname(__FILE__));
   require_once(BASE_DIR.'/config.php');
   require_once(BASE_DIR.'/nid_auth.php');
   $avance = modeAvance();
   $hote = htmlspecialchars(gethostname());
?><!DOCTYPE html>
<html lang="fr">
<head>
   <meta charset="utf-8">
   <meta name="viewport" content="width=device-width, initial-scale=1">
   <title>NIDcornifleur</title>
   <link rel="stylesheet" href="css/style_minified.css" />
   <style>
      body { padding: 10px; text-align: center; background: #f4f4f4; }
      h1 { font-size: 1.6em; margin: 0.2em 0 0.4em 0; }
      #apercu { width: 100%; max-width: 820px; border: 2px solid #333; background: #000; }
      #etat { font-size: 1.3em; font-weight: bold; margin: 0.4em 0; }
      #etat.video { color: #c0392b; }
      .boutons { max-width: 820px; margin: 0 auto; }
      .boutons .btn { margin: 4px; font-size: 1.2em; }
      .lumieres .btn { min-width: 11em; }
      /* Lumières allumées (état réel lu sur la puce, 19 déc. 2026) : boutons bien visibles */
      /* Éteintes aussi en couleur (lisible au soleil, 19 déc. 2026) : contour épais et texte foncé */
      #bouton_ir { background: #fdecea; border: 4px solid #b71c1c; color: #7f0000; font-weight: bold; }
      #bouton_blanches { background: #fff8d6; border: 4px solid #c79100; color: #5d4300; font-weight: bold; }
      #bouton_ir.allume { background: #b71c1c; border-color: #7f0000; color: #fff; font-weight: bold;
                          box-shadow: 0 0 12px 3px rgba(183,28,28,0.7); }
      #bouton_blanches.allume { background: #ffd600; border-color: #c7a500; color: #000; font-weight: bold;
                                box-shadow: 0 0 12px 3px rgba(255,214,0,0.8); }
      #video_button, #photo_button { font-size: 1.5em; font-weight: bold; min-width: 12em; }
      .petit { font-size: 0.9em; color: #555; margin-top: 1.5em; }
      @media (max-width: 800px) {
         .boutons .btn { display: block; width: 100%; margin: 8px 0; padding: 16px 8px; font-size: 1.35em; }
         #video_button, #photo_button { font-size: 1.6em; padding: 22px 8px; }
         .lumieres .btn { min-width: 0; }
      }
   </style>
</head>
<body>
   <!-- Mention d'origine de cet appareil (reprise telle quelle de l'ancienne page, 19 déc. 2026) -->
   <div style="color:red;margin-bottom:6px;">Ce NIDcornifleur (version 6) fabriqué en janvier 2026  appartient à  ROMÉO ST-CYR. Infos : github.com/NIDcornifleur/NIDcornifleurV6</div>
   <img id="apercu" src="loading.jpg" alt="Image de la caméra">

   <div class="boutons">
      <input id="video_button" type="button" class="btn btn-success btn-lg" value="Démarrer la vidéo 15 sec" onclick="bouton_video();">
      <input id="photo_button" type="button" class="btn btn-primary btn-lg" value="Prendre une photo" onclick="envoyer('im', 'Photo demandée…');">
      <div class="lumieres">
         <input id="bouton_ir" type="button" class="btn btn-default btn-lg" value="Lumières IR" onclick="lumiere('sy led_ir_full.sh');">
         <input id="bouton_blanches" type="button" class="btn btn-default btn-lg" value="Lumières blanches" onclick="lumiere('sy blanches_max.sh');">
         <input type="button" class="btn btn-default btn-lg" value="Éteindre les lumières" onclick="lumiere('sy led_all_off.sh');">
      </div>
      <br>
      <a href="preview.php" class="btn btn-default btn-lg">Voir les vidéos et photos</a>
      <a href="maj.php" class="btn btn-default btn-lg">Mise à jour des nichoirs</a>
      <?php if ($avance) : ?>
         <a href="camera.php" class="btn btn-default btn-lg">Réglages de la caméra</a>
         <a href="tags.php" class="btn btn-default btn-lg">Programmation des TAGS</a>
         <a href="avance.php?quitter=1" class="btn btn-warning btn-lg">Quitter le mode avancé</a>
      <?php else : ?>
         <a href="avance.php" class="btn btn-default btn-lg">Mode avancé</a>
      <?php endif; ?>
      <br><br>
      <input id="eteindre_button" type="button" class="btn btn-danger btn-lg" value="Éteindre l’appareil" onclick="nid_eteindre(this);">
   </div>
   <p class="petit">Les NIDcornifleurs (Aussi nommés éCOHRnifleur et  écorNIDfleur) ont  été créés  et fabriqués par Roméo St-Cyr depuis 2018</p>

<script>
   // ---------- Commandes ----------
   var etat_camera = "";
   function envoyer(cmd) {
      var x = new XMLHttpRequest();
      x.open("GET", "cmd_pipe.php?cmd=" + encodeURIComponent(cmd), true);
      x.send();
   }
   function bouton_video() {
      if (etat_camera == "video") envoyer("ca 0", "Arrêt de la vidéo…");
      else envoyer("ca 1", "Vidéo demandée : lumière, puis 15 s d’enregistrement…");
   }

   // ---------- Aperçu de la caméra (image rafraîchie en continu) ----------
   var apercu = document.getElementById("apercu");
   function recharger_apercu() { apercu.src = "cam_pic.php?time=" + new Date().getTime() + "&pDelay=80000"; }
   apercu.onload = function () { setTimeout(recharger_apercu, 0); };
   apercu.onerror = function () { setTimeout(recharger_apercu, 1000); };

   // ---------- État de la caméra (se reconnecte tout seul) ----------
   var NOMS = { "ready": "Prêt", "video": "Vidéo en cours…", "image": "Photo…", "halted": "Caméra arrêtée",
                "timelapse": "Accéléré en cours", "md_ready": "Détection de mouvement", "md_video": "Vidéo (mouvement)",
                "boxing": "Préparation de la vidéo…", "md_boxing": "Préparation de la vidéo…" };
   var dernier = "", requete = null, garde = null;
   function afficher(st) {
      etat_camera = st;
      var b = document.getElementById("video_button");
      if (st.indexOf("video") >= 0) { b.value = "Arrêter la vidéo"; b.className = "btn btn-warning btn-lg"; }
      else { b.value = "Démarrer la vidéo 15 sec"; b.className = "btn btn-success btn-lg"; }
   }
   function suivre_etat() {
      if (requete) { try { requete.abort(); } catch (e) {} }
      clearTimeout(garde);
      var x = new XMLHttpRequest();
      requete = x;
      x.onreadystatechange = function () {
         if (x.readyState != 4 || x !== requete) return;
         clearTimeout(garde);
         requete = null;
         if (x.status == 200 && x.responseText !== "") {
            dernier = x.responseText;
            afficher(dernier);
            setTimeout(suivre_etat, 100);
         } else {
            setTimeout(suivre_etat, 2000);
         }
      };
      x.open("GET", "status_mjpeg.php?last=" + encodeURIComponent(dernier) + "&t=" + new Date().getTime(), true);
      x.send();
      // Sans réponse en 10 s (Wi-Fi coupé, appareil redémarré) : on recommence.
      garde = setTimeout(function () {
         if (requete === x) { requete = null; try { x.abort(); } catch (e) {} ; setTimeout(suivre_etat, 1000); }
      }, 10000);
   }
   // Retour sur la page (téléphone sorti de veille, onglet réaffiché) : on relance tout de suite.
   document.addEventListener("visibilitychange", function () {
      if (!document.hidden) { suivre_etat(); recharger_apercu(); }
   });

   // ---------- Éteindre l’appareil : 2 touchers, puis consigne (2 clignotements) ----------
   var confirme = false, minuterie = null;
   function nid_eteindre(b) {
      if (!confirme) {
         confirme = true;
         b.value = "Êtes-vous certain ? Touchez encore pour éteindre";
         b.style.background = "#f0ad4e"; b.style.borderColor = "#eea236";
         minuterie = setTimeout(function () {
            confirme = false; b.value = "Éteindre l’appareil"; b.style.background = ""; b.style.borderColor = "";
         }, 6000);
         return;
      }
      clearTimeout(minuterie);
      b.disabled = true; b.style.background = ""; b.style.borderColor = "";
      var x = new XMLHttpRequest();
      x.open("GET", "cmd_func.php?cmd=shutdown", true);
      x.send();
      // 21 déc. 2026 (Roméo) : plus de compte à rebours. Le vrai signal vient de l'appareil :
      // les lumières blanches clignotent 2 fois tout à la fin de l'arrêt (nid-arret) ; on peut alors
      // débrancher proprement. Le Wi-Fi s'arrête avant : la page ne peut pas voir ce moment elle-même.
      b.style.whiteSpace = "normal";
      b.value = "Débranchez après les 2 clignotements. Sinon, redémarrage dans 1 minute.";
      var n = 0;
      setInterval(function () { n++; b.style.opacity = (n % 2) ? "0.6" : "1"; }, 1000);
   }

   // ---------- État réel des lumières (puce I2C), toutes les 2 s ----------
   function montrer_lumiere(id, allume, libelle) {
      var b = document.getElementById(id);
      b.className = "btn btn-default btn-lg" + (allume ? " allume" : "");
      b.value = libelle + (allume ? " : ALLUMÉES" : " : éteintes");
   }
   function lire_lumieres() {
      var x = new XMLHttpRequest();
      x.onreadystatechange = function () {
         if (x.readyState != 4 || x.status != 200) return;
         try {
            var r = JSON.parse(x.responseText);
            if (!r.ok) return;
            montrer_lumiere("bouton_ir", r.ir, "Lumières IR");
            montrer_lumiere("bouton_blanches", r.blanches, "Lumières blanches");
         } catch (e) {}
      };
      x.open("GET", "lumieres.php?t=" + new Date().getTime(), true);
      x.send();
   }
   function lumiere(cmd) {
      envoyer(cmd);
      setTimeout(lire_lumieres, 700);
   }
   setInterval(lire_lumieres, 2000);
   lire_lumieres();

   recharger_apercu();
   suivre_etat();
</script>
</body>
</html>
