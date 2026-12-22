#!/usr/bin/env python2
# -*- coding: utf-8 -*-
# NIDcornifleur v6 (NIDcornifleurV6maitreG2, Stretch) — lecture RFID (PN532) -> DEL IR -> nom sur l'image -> vidéo 15 s
# Remplace listen10sec.py (lancé par rc.local). Même comportement que la G2 (rfid_run.py), adapté :
#  - Python 2.7 (la bibliothèque Adafruit_PN532 de cet appareil n'existe qu'en Python 2) ;
#  - PN532 sur les ANCIENNES broches : CS 18, MOSI 23, MISO 24, SCLK 25 (pas de fil RST) ;
#  - DEL IR par la puce I2C 0x70 : mêmes commandes que led_ir_full.sh (allumer) et
#    stop_led.sh (éteindre ; comme avant, cela éteint aussi les blanches si elles étaient allumées) ;
#  - attente avant la vidéo : 1,5 s (inchangée, choix de Roméo du 19 déc. 2026), vidéo 15 s, IR seulement.
# Comportement (19 déc. 2026) :
#  - un tag n'est lu qu'UNE fois tant qu'il reste à portée ; de nouveau accepté après
#    ABSENCE_POUR_RELIRE s d'absence ; un AUTRE tag déclenche tout de suite ;
#  - n° absent de la liste : vidéo quand même, nommée « TAG INCONNU n » (l'ancien programme
#    plantait et ne lisait plus rien jusqu'au redémarrage) ; tag illisible : « UID xxxxxxxx » ;
#  - tags « étape 2 » (n° 256 à 65 535, format MCP2) reconnus grâce à tag_mcpi.py ;
#  - la liste mcpi_data.py est relue toute seule dès que le fichier change ;
#  - demandes de la page web (pour plus tard) : DEMANDE_VIDEO / DEMANDE_PHOTO / DEMANDE_ARRET,
#    nom = tag à portée sinon « SANS TAG » (jamais le dernier tag lu) ;
#  - arrêt du service pendant une vidéo : vidéo arrêtée, DEL éteintes, nom effacé.
#  - PROGRAMMATION DES TAGS (page tags.php, mode avancé ; ajout du 19 déc. 2026, comme la G2) :
#    tant que la page est ouverte, elle rafraîchit MODE_GRAVURE et les tags ne déclenchent AUCUNE
#    vidéo ; la page dépose DEMANDE_TAG (graver / lire / annuler), ce programme attend le tag (20 s),
#    grave le n° (tag_mcpi : MCPI 0-255 ou MCP2 256-65535), relit pour vérifier et écrit RESULTAT_TAG.
#    Un tag qui porte déjà un AUTRE nichoir n'est remplacé qu'après confirmation (« forcer »).
import os
import sys
import json
import time
import signal
import runpy
import binascii
import subprocess

DOSSIER = "/home/pi/Adafruit_Python_PN532/examples"
sys.path.insert(0, DOSSIER)

import Adafruit_PN532 as PN532
import tag_mcpi

MCPI_DATA = DOSSIER + "/mcpi_data.py"
VERIF_SECONDES = 2

# PN532 (SPI logiciel), câblage d'origine de cet appareil
CS = 18
MOSI = 23
MISO = 24
SCLK = 25
CARD_KEY = [0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF]
ATTENTE_NOUVEL_ESSAI = 10
ERREURS_AVANT_REINIT = 3

# DEL (puce I2C à l'adresse 0x70, bus 1)
I2C_IR_ON = [(0x00, 0xa5), (0x09, 0x0f), (0x01, 0x32), (0x03, 0x32), (0x06, 0x32), (0x08, 0x32)]
I2C_TOUT_OFF = [(0x00, 0x00)]

USER_ANNOTATE = "/dev/shm/mjpeg/user_annotate.txt"
FIFO = "/var/www/html/FIFO"

DELAY_BEFORE_RECORD = 1.5   # (ancien délai fixe ; ne sert plus depuis la lumière graduelle)
RECORD_SECONDS = 15         # durée TOTALE de la vidéo (montée de la lumière comprise)

# 21 déc. 2026 (Roméo : éviter un éclair sur la vidéo ; les DEL IR sont invisibles pour les oiseaux) : lumière GRADUELLE, comme la G2.
#  Nom écrit -> la lumière IR monte doucement (nid_lumiere.MONTEE = 2,5 s) -> la vidéo démarre
#  ATTENTE_ANNOTATION s après le début de la montée (la caméra relit le nom ~1 fois/s) ->
#  15 s au total -> la lumière baisse doucement (nid_lumiere.DESCENTE = 1 s).
#  Module commun /usr/local/bin/nid_lumiere.py (aussi utilisé par les boutons de lumière).
#  Si la puce ne répond pas par smbus : allumage d'un coup, comme avant.
ATTENTE_ANNOTATION = 1.0
ABSENCE_POUR_RELIRE = 5

DEMANDE_VIDEO = "/dev/shm/mjpeg/demande_video"
DEMANDE_ARRET = "/dev/shm/mjpeg/demande_arret"
DEMANDE_PHOTO = "/dev/shm/mjpeg/demande_photo"
APRES_PHOTO = 1.5
SANS_TAG = "SANS TAG"

# 22 déc. 2026 (idée de Roméo, VA2RJ) : à l'ouverture de la page « Mode avancé », les DEL
# blanches épellent « MA » en morse. Demande ignorée si elle a attendu (vidéo en cours).
DEMANDE_MORSE = "/dev/shm/mjpeg/demande_morse"
MORSE_AGE_MAX = 3           # s

# Programmation des TAGS (page tags.php)
MODE_GRAVURE = "/dev/shm/mjpeg/mode_gravure"
DEMANDE_TAG = "/dev/shm/mjpeg/demande_tag"
RESULTAT_TAG = "/dev/shm/mjpeg/resultat_tag.json"
NICHOIRS_JSON = "/dev/shm/mjpeg/nichoirs.json"
GRAVURE_DUREE = 10
ATTENTE_TAG_MAX = 20

ID_TO_NAME = {}
LISTE_NICHOIRS = []      # [(nom, n°), ...] dans l'ordre du fichier, doublons compris
_mcpi_signature = None
_derniere_verif = 0.0


def log(message):
    sys.stdout.write(message + "\n")
    sys.stdout.flush()


# ---------------------------------------------------------------------------
#  Liste des nichoirs
# ---------------------------------------------------------------------------
def charger_nichoirs():
    donnees = runpy.run_path(MCPI_DATA)
    table = {}
    liste = []
    for name, bid in donnees["BLOCKS"]:
        if name:
            table[int(bid)] = str(name)      # n° en double : le dernier nom l'emporte (comme avant)
            liste.append((str(name), int(bid)))
    return table, liste


def ecrire_json(chemin, donnees):
    """Écrit un fichier JSON d'un coup (temporaire puis renommage), lisible par la page web."""
    try:
        tmp = chemin + ".tmp"
        with open(tmp, "w") as f:
            json.dump(donnees, f)
        os.chmod(tmp, 0o644)
        os.rename(tmp, chemin)
    except (IOError, OSError) as e:
        log("Écriture de %s impossible (%s)." % (chemin, e))


def publier_nichoirs():
    ecrire_json(NICHOIRS_JSON, [{"nom": n, "id": i} for (n, i) in LISTE_NICHOIRS])


def verifier_nichoirs(force=False):
    """Relit la liste si le fichier a changé ; s'il est illisible, garde l'ancienne liste."""
    global ID_TO_NAME, LISTE_NICHOIRS, _mcpi_signature, _derniere_verif
    maintenant = time.time()
    if not force and maintenant - _derniere_verif < VERIF_SECONDES:
        return
    _derniere_verif = maintenant
    try:
        st = os.stat(MCPI_DATA)
        sig = (st.st_mtime, st.st_size)
    except OSError as e:
        if force:
            raise
        log("mcpi_data.py introuvable (%s) : ancienne liste conservée." % e)
        return
    if not force and sig == _mcpi_signature:
        return
    try:
        table, liste = charger_nichoirs()
    except Exception as e:
        if force:
            raise
        log("mcpi_data.py modifié mais illisible (%s) : ancienne liste conservée." % e)
        _mcpi_signature = sig
        return
    ID_TO_NAME = table
    LISTE_NICHOIRS = liste
    _mcpi_signature = sig
    publier_nichoirs()
    log("Liste des nichoirs chargée : %d numéros." % len(ID_TO_NAME))


# ---------------------------------------------------------------------------
#  Lecteur PN532
# ---------------------------------------------------------------------------
def demarrer_pn532():
    pn532 = PN532.PN532(cs=CS, sclk=SCLK, mosi=MOSI, miso=MISO)
    pn532.begin()
    pn532.SAM_configuration()
    return pn532


def attendre_pn532():
    deja_signale = False
    while True:
        try:
            pn532 = demarrer_pn532()
            if deja_signale:
                log("PN532 de nouveau détecté.")
            return pn532
        except Exception as e:
            if not deja_signale:
                log("PN532 introuvable (%s) : nouvel essai aux %d s (vérifier le câblage)."
                    % (e.__class__.__name__, ATTENTE_NOUVEL_ESSAI))
                deja_signale = True
            time.sleep(ATTENTE_NOUVEL_ESSAI)
            verifier_nichoirs()


def uid_texte(uid):
    return binascii.hexlify(bytearray(uid)).upper()


def read_tag_name(pn532, uid):
    if not pn532.mifare_classic_authenticate_block(uid, 4, PN532.MIFARE_CMD_AUTH_B, CARD_KEY):
        if not pn532.mifare_classic_authenticate_block(uid, 4, PN532.MIFARE_CMD_AUTH_A, CARD_KEY):
            return "UID " + uid_texte(uid)
    data = pn532.mifare_classic_read_block(4)
    n = tag_mcpi.decoder(data)
    if n is None:
        return "UID " + uid_texte(uid)
    return ID_TO_NAME.get(n, "TAG INCONNU %d" % n)


# ---------------------------------------------------------------------------
#  DEL, image, vidéo
# ---------------------------------------------------------------------------
def i2c(commandes):
    for reg, val in commandes:
        subprocess.call(["i2cset", "-y", "1", "0x70", "0x%02x" % reg, "0x%02x" % val])


sys.path.insert(0, "/usr/local/bin")
try:
    import nid_lumiere
except Exception:
    nid_lumiere = None
_lum = None


def lum():
    """Accès à la puce des DEL par smbus (None si impossible : repli d'un coup)."""
    global _lum
    if _lum is None and nid_lumiere is not None:
        try:
            _lum = nid_lumiere.Lumiere()
        except Exception as e:
            log("Lumière graduelle impossible (%s) : allumage d'un coup." % e)
    return _lum


def ir_on():
    i2c(I2C_IR_ON)


def ir_off():
    i2c(I2C_TOUT_OFF)


def niveau_montee(depuis):
    duree = nid_lumiere.MONTEE if nid_lumiere is not None else 2.5
    return min(1.0, max(0.0, (time.time() - depuis) / duree))


def ir_commencer():
    """Allume les IR au minimum (début de la montée). Renvoie l'heure de départ."""
    global _lum
    l = lum()
    if l is None:
        ir_on()
    else:
        try:
            l.preparer(nid_lumiere.MASQUE_IR, nid_lumiere.VOIES_IR)
        except Exception:
            _lum = None
            ir_on()
    return time.time()


def ir_niveau(depuis):
    """Règle les IR selon le temps écoulé depuis le début de la montée."""
    global _lum
    l = lum()
    if l is not None:
        try:
            l.regler(nid_lumiere.VOIES_IR, niveau_montee(depuis))
        except Exception:
            _lum = None
            ir_on()


def ir_monter_jusqu_a(depuis, jusqu_a):
    while time.time() < jusqu_a:
        ir_niveau(depuis)
        time.sleep(0.04)
    ir_niveau(depuis)


def ir_descendre():
    global _lum
    l = lum()
    if l is not None:
        try:
            l.descendre()
            return
        except Exception:
            _lum = None
    ir_off()


def ecrire_annotation(text):
    try:
        with open(USER_ANNOTATE, "w") as f:
            f.write(text)
        os.chmod(USER_ANNOTATE, 0o666)
    except (IOError, OSError) as e:
        log("Nom sur l'image impossible (%s)." % e)


def set_overlay(text):
    ecrire_annotation(" " + text.strip().replace("\n", " ")[:31])


def clear_overlay():
    ecrire_annotation("")


def fifo(cmd):
    with open(FIFO, "w") as f:
        f.write(cmd.strip() + "\n")


def prendre_demande(chemin):
    try:
        os.remove(chemin)
        return True
    except OSError:
        return False


def demande_morse_recente():
    try:
        age = time.time() - os.stat(DEMANDE_MORSE).st_mtime
    except OSError:
        return False
    return prendre_demande(DEMANDE_MORSE) and age < MORSE_AGE_MAX


def signal_mode_avance():
    l = lum()
    if l is None:
        return
    try:
        l.morse("MA")
        log("Mode avancé : signal MA en morse.")
    except Exception as e:
        log("Signal MA impossible (%s)." % e)


def record_15s(debut_lumiere):
    """Vidéo de RECORD_SECONDS ; la lumière continue sa montée pendant la vidéo.
    Renvoie False si l'arrêt a été demandé depuis la page."""
    fifo("ca 1")
    try:
        fin = time.time() + RECORD_SECONDS
        while time.time() < fin:
            if prendre_demande(DEMANDE_ARRET):
                log("Arrêt demandé depuis la page web.")
                return False
            if debut_lumiere is None:          # lumières blanches : on n'y touche pas
                time.sleep(0.2)
            elif niveau_montee(debut_lumiere) < 1:
                ir_niveau(debut_lumiere)
                time.sleep(0.04)
            else:
                ir_niveau(debut_lumiere)
                time.sleep(0.2)
        return True
    finally:
        fifo("ca 0")


def sequence(name):
    """Tag ou bouton : nom sur l'image, la lumière IR commence à monter, la vidéo démarre
    pendant la montée (15 s au total), puis la lumière baisse doucement.
    21 déc. 2026 (Roméo) : si les lumières BLANCHES sont déjà allumées, on n'y touche pas :
    nom, ATTENTE_ANNOTATION s, vidéo 15 s avec les blanches seules ; elles restent allumées."""
    prendre_demande(DEMANDE_VIDEO)
    prendre_demande(DEMANDE_ARRET)
    if blanches_allumees():
        try:
            set_overlay(name)
            time.sleep(ATTENTE_ANNOTATION)
            if prendre_demande(DEMANDE_ARRET):
                log("Arrêt demandé avant le début de la vidéo.")
                return
            log("Vidéo avec les lumières blanches (laissées allumées).")
            record_15s(None)
        finally:
            clear_overlay()
            prendre_demande(DEMANDE_VIDEO)
        return
    try:
        set_overlay(name)
        debut = ir_commencer()
        ir_monter_jusqu_a(debut, debut + ATTENTE_ANNOTATION)
        if prendre_demande(DEMANDE_ARRET):
            log("Arrêt demandé avant le début de la vidéo.")
            return
        if record_15s(debut):
            ir_descendre()
    finally:
        ir_off()
        clear_overlay()
        prendre_demande(DEMANDE_VIDEO)


def blanches_allumees():
    """Vrai si les lumières blanches sont allumées (registre 0x00 de la puce, voies 0x5a)."""
    global _lum
    l = lum()
    if l is not None:
        try:
            return (l.lire(0x00) & 0x5a) != 0
        except Exception:
            _lum = None
    try:
        sortie = subprocess.check_output(["i2cget", "-y", "1", "0x70", "0x00"]).strip()
        return (int(sortie, 16) & 0x5a) != 0
    except Exception:
        return False


def sequence_photo(name):
    """Photo : nom, montée complète de la lumière IR, photo, baisse.
    21 déc. 2026 (Roméo) : si les lumières BLANCHES sont déjà allumées (ex. pour identifier un œuf),
    on n'y touche pas : nom, ATTENTE_ANNOTATION s, photo ; les blanches restent allumées."""
    prendre_demande(DEMANDE_PHOTO)
    if blanches_allumees():
        try:
            set_overlay(name)
            time.sleep(ATTENTE_ANNOTATION)
            fifo("im")
            time.sleep(APRES_PHOTO)
            log("Photo avec les lumières blanches (laissées allumées).")
        finally:
            clear_overlay()
            prendre_demande(DEMANDE_PHOTO)
        return
    try:
        set_overlay(name)
        debut = ir_commencer()
        ir_monter_jusqu_a(debut, debut + nid_lumiere.MONTEE if nid_lumiere else debut + DELAY_BEFORE_RECORD)
        fifo("im")
        time.sleep(APRES_PHOTO)
        ir_descendre()
    finally:
        ir_off()
        clear_overlay()
        prendre_demande(DEMANDE_PHOTO)


# ---------------------------------------------------------------------------
#  Programmation des TAGS (page tags.php)
# ---------------------------------------------------------------------------
def mode_gravure_actif():
    try:
        return time.time() - os.stat(MODE_GRAVURE).st_mtime < GRAVURE_DUREE
    except OSError:
        return False


def authentifier_bloc4(pn532, uid):
    if pn532.mifare_classic_authenticate_block(uid, 4, PN532.MIFARE_CMD_AUTH_B, CARD_KEY):
        return True
    return bool(pn532.mifare_classic_authenticate_block(uid, 4, PN532.MIFARE_CMD_AUTH_A, CARD_KEY))


def nom_du_numero(n):
    if n is None:
        return ""
    noms = [nom for (nom, i) in LISTE_NICHOIRS if i == n]
    return " / ".join(noms) if noms else "(n° absent de la liste des nichoirs)"


def traiter_demande_tag(pn532):
    """Traite une demande de la page tags.php. Renvoie l'UID du tag utilisé (ou None)."""
    try:
        with open(DEMANDE_TAG) as f:
            d = json.load(f)
    except (IOError, OSError, ValueError):
        prendre_demande(DEMANDE_TAG)
        return None
    prendre_demande(DEMANDE_TAG)
    if not isinstance(d, dict):
        return None
    action = d.get("action")
    # Python 2 : json donne du texte « unicode » ; le mélanger aux messages accentués (octets UTF-8)
    # plante (UnicodeDecodeError, constaté le 19 déc. 2026 à la 1re gravure) -> on le ramène en octets.
    if isinstance(action, unicode):
        action = action.encode("utf-8")
    base = {"jeton": d.get("jeton", ""), "action": action}

    def publier(etat, message, **autres):
        r = dict(base)
        r.update(autres)
        r["etat"] = etat
        r["message"] = message
        ecrire_json(RESULTAT_TAG, r)

    if action == "annuler":
        publier("annule", "Annulé.")
        return None
    if action not in ("graver", "lire"):
        return None
    cible = None
    if action == "graver":
        try:
            cible = int(d.get("id"))
        except (TypeError, ValueError):
            cible = -1
        if not 0 <= cible <= tag_mcpi.NUMERO_MAX:
            publier("erreur", "Numéro impossible : un tag ne peut porter que les n° 0 à %d." % tag_mcpi.NUMERO_MAX)
            return None

    publier("attente", "Présentez le tag sur le lecteur…")
    log("Programmation des TAGS : %s%s, en attente du tag." % (action, (" n° %d" % cible) if cible is not None else ""))
    fin = time.time() + ATTENTE_TAG_MAX
    uid = None
    while time.time() < fin:
        uid = pn532.read_passive_target(timeout_sec=0.5)
        if uid is not None:
            break
        if os.path.exists(DEMANDE_TAG):     # nouvelle demande (ex. Annuler) : elle remplace celle-ci
            return None
    if uid is None:
        publier("erreur", "Aucun tag présenté en %d s. Recommencez." % ATTENTE_TAG_MAX)
        return None

    uid_txt = uid_texte(uid)
    try:
        if not authentifier_bloc4(pn532, uid):
            publier("erreur", "Tag illisible (clé refusée). Est-ce bien un tag MIFARE Classic ?", uid=uid_txt)
            return uid
        data = pn532.mifare_classic_read_block(4)
        actuel = tag_mcpi.decoder(data)

        if action == "lire":
            if actuel is None:
                publier("ok", "Tag vierge : aucun nichoir n'y est gravé.", uid=uid_txt, id=None, nom="")
            else:
                publier("ok", "Tag lu.", uid=uid_txt, id=actuel, nom=nom_du_numero(actuel))
            log("Programmation des TAGS : lu n° %s (UID %s)." % (actuel, uid_txt))
            return uid

        if actuel is not None and actuel != cible and not d.get("forcer"):
            publier("deja", "Ce tag porte déjà un autre nichoir.", uid=uid_txt,
                    id=actuel, nom=nom_du_numero(actuel), cible=cible, nom_cible=nom_du_numero(cible))
            return uid

        nouveau = tag_mcpi.encoder(cible)
        ok = pn532.mifare_classic_write_block(4, nouveau)
        verif = pn532.mifare_classic_read_block(4)
        if ok and tag_mcpi.verifier(nouveau, verif):
            publier("ok", "Tag gravé et vérifié.", uid=uid_txt, id=cible, nom=nom_du_numero(cible), ancien=actuel)
            log("Programmation des TAGS : gravé n° %d %s (UID %s, avant : %s)." % (cible, nom_du_numero(cible), uid_txt, actuel))
        else:
            publier("erreur", "Gravure ratée : gardez le tag immobile sur le lecteur et recommencez.", uid=uid_txt)
            log("Programmation des TAGS : gravure ratée (UID %s)." % uid_txt)
        return uid
    except Exception as e:
        publier("erreur", "Erreur du lecteur (%s) : retirez le tag et recommencez." % e.__class__.__name__, uid=uid_txt)
        raise


# ---------------------------------------------------------------------------
#  Boucle principale
# ---------------------------------------------------------------------------
def arret_demande(*_):
    sys.exit(0)


def main():
    signal.signal(signal.SIGTERM, arret_demande)
    verifier_nichoirs(force=True)
    for d in (DEMANDE_VIDEO, DEMANDE_ARRET, DEMANDE_PHOTO, DEMANDE_TAG, DEMANDE_MORSE):
        prendre_demande(d)
    clear_overlay()

    pn532 = attendre_pn532()
    log("RFID NIDcornifleur v6 : prêt. En attente du tag...")

    erreurs = 0
    dernier_uid = None
    dernier_nom = ""
    vu_a = 0.0
    en_gravure = False

    while True:
        verifier_nichoirs()

        # Page « Programmation des TAGS » ouverte : aucune vidéo, on grave / lit à la demande.
        if mode_gravure_actif():
            if not en_gravure:
                log("Programmation des TAGS : page ouverte, les tags ne déclenchent plus de vidéo.")
                en_gravure = True
            try:
                if os.path.exists(DEMANDE_TAG):
                    uid = traiter_demande_tag(pn532)
                else:
                    uid = pn532.read_passive_target(timeout_sec=0.5)
                erreurs = 0
                if uid is not None:
                    # À la fermeture de la page, ce tag ne devra pas lancer de vidéo.
                    dernier_uid, dernier_nom, vu_a = uid, "", time.time()
            except Exception as e:
                erreurs += 1
                if erreurs >= ERREURS_AVANT_REINIT:
                    log("PN532 ne répond plus (%s) : nouvelle initialisation." % e.__class__.__name__)
                    pn532 = attendre_pn532()
                    erreurs = 0
            time.sleep(0.2)
            continue
        if en_gravure:
            log("Programmation des TAGS : page fermée, retour au fonctionnement normal.")
            en_gravure = False
            vu_a = time.time()
        if demande_morse_recente():
            signal_mode_avance()
        bouton = prendre_demande(DEMANDE_VIDEO)
        photo = False
        if not bouton:
            photo = prendre_demande(DEMANDE_PHOTO)
            bouton = photo

        try:
            uid = pn532.read_passive_target()
            maintenant = time.time()
            if uid is None:
                name = ""
            elif uid == dernier_uid and maintenant - vu_a < ABSENCE_POUR_RELIRE and not bouton:
                vu_a = maintenant          # même tag toujours à portée : déjà filmé
                name = ""
            elif uid == dernier_uid and dernier_nom:
                name = dernier_nom
            else:
                name = read_tag_name(pn532, uid)
            erreurs = 0
        except Exception as e:
            uid, name = None, ""
            erreurs += 1
            if erreurs >= ERREURS_AVANT_REINIT:
                log("PN532 ne répond plus (%s) : nouvelle initialisation." % e.__class__.__name__)
                pn532 = attendre_pn532()
                log("RFID NIDcornifleur v6 : prêt. En attente du tag...")
                erreurs = 0
            elif not bouton:
                time.sleep(0.2)
            if not bouton:
                continue

        if bouton:
            if not name:
                name = SANS_TAG
            log("Bouton %s : %s." % ("photo" if photo else "vidéo", name))
        elif not name:
            time.sleep(0.05)
            continue
        else:
            log("Tag lu (UID %s) : %s -> vidéo %d s." % (uid_texte(uid), name, RECORD_SECONDS))

        if photo:
            sequence_photo(name)
            if uid is not None and uid == dernier_uid:
                vu_a = time.time()
            continue

        if uid is not None:
            dernier_uid = uid
            dernier_nom = name

        sequence(name)
        vu_a = time.time()
        time.sleep(0.25)


if __name__ == "__main__":
    main()
