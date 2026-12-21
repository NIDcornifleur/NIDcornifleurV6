<?php
	// NIDcornifleur v6 (19 déc. 2026) : mode terrain / mode avancé (même principe que la G2).
	// Sans mot de passe : mode terrain (page index.php, boutons de terrain seulement).
	// Après « Mode avancé » + mot de passe (avance.php) : page complète de la caméra (camera.php).
	// Le mot de passe se définit sur le Pi par : sudo nid-motdepasse
	// (gardé sous forme chiffrée dans /etc/nidcornifleur/avance.hash).
	define('NID_HASH_FILE', '/etc/nidcornifleur/avance.hash');
	define('NID_SESSION', 'NIDV6');

	function modeAvance() {
		if (session_status() == PHP_SESSION_ACTIVE) {
			return !empty($_SESSION['nid_avance']);
		}
		if (!isset($_COOKIE[NID_SESSION])) return false;
		session_name(NID_SESSION);
		@session_start();
		$ok = !empty($_SESSION['nid_avance']);
		session_write_close();   // libère la session tout de suite (aperçu vidéo fluide)
		return $ok;
	}

	function refuserSiPasAvance() {
		// Le programme de fond (php schedule.php lancé au démarrage) n'est pas un visiteur : jamais bloqué.
		if (php_sapi_name() == 'cli') return;
		if (!modeAvance()) {
			http_response_code(403);
			header('Content-Type: text/html; charset=utf-8');
			echo '<p style="font-size:1.3em;text-align:center;margin-top:2em;">Mode avancé requis.<br><br>'
			   . '<a href="avance.php">Entrer le mot de passe</a> &nbsp;|&nbsp; <a href="index.php">Retour à la page principale</a></p>';
			exit;
		}
	}
?>
