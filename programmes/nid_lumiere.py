#!/usr/bin/env python3
# -*- coding: utf-8 -*-
# nid_lumiere.py — NIDcornifleur v6 : lumière GRADUELLE (21 déc. 2026, demande de Roméo :
# éviter un éclair sur la vidéo ; les DEL IR sont invisibles pour les oiseaux). Installé dans /usr/local/bin. Python 2.7 et 3.5.
#
# Puce des DEL sur I2C (bus 1, adresse 0x70) :
#   registre 0x00 = voies allumées (0xa5 = IR : voies 1, 3, 6, 8 ; 0x5a = blanches : 2, 4, 5, 7) ;
#   registre 0x09 = 0x0f (comme les anciens scripts) ;
#   registres 0x01 à 0x08 = intensité de chaque voie (0x01 = minimum au démarrage, 0x32 = « max » des anciens scripts).
# La montée fait passer l'intensité de 0x01 à 0x32 en MONTEE s ; la baisse, de l'intensité actuelle à 0x01 en
# DESCENTE s, puis éteint les voies.
#
# En ligne de commande (boutons de la page) :
#   nid_lumiere.py ir | blanches | tout | eteindre
# Si la puce ne répond pas par smbus : anciennes commandes i2cset (allumage d'un coup).
from __future__ import division, print_function
import subprocess
import sys
import time

BUS = 1
ADRESSE = 0x70
REG_VOIES = 0x00
REG_COURANT = 0x09
COURANT = 0x0f
VOIES_IR = [0x01, 0x03, 0x06, 0x08]
MASQUE_IR = 0xa5
VOIES_BLANCHES = [0x02, 0x04, 0x05, 0x07]
MASQUE_BLANCHES = 0x5a
NIVEAU_MIN = 0x01
NIVEAU_MAX = 0x32
MONTEE = 2.5        # s
DESCENTE = 1.0      # s
GAMMA = 2.2         # montée régulière pour l'œil
PAS = 0.04          # s entre deux réglages
# Signaux en MORSE sur les DEL blanches (22 déc. 2026, idée de Roméo VA2RJ, comme la G2) :
#   O (- - -) = appareil prêt, « Open » ; C (- . - .) = on peut débrancher, « Close » ;
#   MA (- -  . -) = ouverture du mode avancé (émis par rfid_run.py, jamais pendant une vidéo).
MORSE_POINT = 0.2       # s ; trait = 3 points, pause = 1 point, entre deux lettres = 3 points
MORSE = {"O": "---", "C": "-.-.", "M": "--", "A": ".-"}

CHOIX = {
    "ir": (MASQUE_IR, VOIES_IR),
    "blanches": (MASQUE_BLANCHES, VOIES_BLANCHES),
    "tout": (MASQUE_IR | MASQUE_BLANCHES, VOIES_IR + VOIES_BLANCHES),
}


def valeur(n):
    """Niveau 0..1 -> valeur du registre d'intensité (NIVEAU_MIN..NIVEAU_MAX)."""
    n = min(1.0, max(0.0, n))
    return NIVEAU_MIN + int(round((NIVEAU_MAX - NIVEAU_MIN) * n ** GAMMA))


class Lumiere(object):
    def __init__(self):
        import smbus
        self.bus = smbus.SMBus(BUS)

    def ecrire(self, reg, val):
        self.bus.write_byte_data(ADRESSE, reg, val)

    def lire(self, reg):
        return self.bus.read_byte_data(ADRESSE, reg)

    def preparer(self, masque, voies):
        """Intensité au minimum, puis voies allumées (presque rien de visible)."""
        self.ecrire(REG_COURANT, COURANT)
        for r in voies:
            self.ecrire(r, NIVEAU_MIN)
        self.ecrire(REG_VOIES, masque)

    def regler(self, voies, n):
        v = valeur(n)
        for r in voies:
            self.ecrire(r, v)

    def eteindre(self):
        self.ecrire(REG_VOIES, 0x00)

    def voies_allumees(self):
        m = self.lire(REG_VOIES)
        return [r for r in range(1, 9) if m & (1 << (r - 1))]

    def monter(self, masque, voies, duree=MONTEE):
        self.preparer(masque, voies)
        debut = time.time()
        while True:
            t = (time.time() - debut) / duree
            if t >= 1:
                break
            self.regler(voies, t)
            time.sleep(PAS)
        self.regler(voies, 1.0)

    def morse(self, texte):
        """Épelle un texte en morse (DEL blanches), puis remet les lumières comme avant."""
        voies_avant = self.lire(REG_VOIES)
        niveaux_avant = dict((r, self.lire(r)) for r in VOIES_BLANCHES)
        try:
            self.ecrire(REG_COURANT, COURANT)
            if voies_avant:
                self.eteindre()
                time.sleep(2 * MORSE_POINT)
            for r in VOIES_BLANCHES:
                self.ecrire(r, NIVEAU_MAX)
            for i, lettre in enumerate(texte):
                if i:
                    time.sleep(2 * MORSE_POINT)
                for signe in MORSE[lettre]:
                    self.ecrire(REG_VOIES, MASQUE_BLANCHES)
                    time.sleep(MORSE_POINT * (3 if signe == "-" else 1))
                    self.eteindre()
                    time.sleep(MORSE_POINT)
        finally:
            self.eteindre()
            if voies_avant:
                for r in VOIES_BLANCHES:
                    self.ecrire(r, niveaux_avant[r])
                self.ecrire(REG_VOIES, voies_avant)

    def descendre(self, duree=DESCENTE):
        voies = self.voies_allumees()
        if voies:
            depart = dict((r, self.lire(r)) for r in voies)
            debut = time.time()
            while True:
                t = (time.time() - debut) / duree
                if t >= 1:
                    break
                v = valeur(1.0 - t)
                for r in voies:
                    self.ecrire(r, min(depart[r], v))
                time.sleep(PAS)
        self.eteindre()


# --- Repli : anciennes commandes (allumage / extinction d'un coup) ---
def _i2cset(reg, val):
    subprocess.call(["/usr/sbin/i2cset", "-y", str(BUS), "0x%02x" % ADRESSE, "0x%02x" % reg, "0x%02x" % val])


def repli_allumer(masque, voies):
    _i2cset(REG_VOIES, masque)
    _i2cset(REG_COURANT, COURANT)
    for r in voies:
        _i2cset(r, NIVEAU_MAX)


def repli_eteindre():
    _i2cset(REG_VOIES, 0x00)


def main(argv):
    choix = argv[1] if len(argv) > 1 else ""
    if choix == "morse":
        # O = appareil prêt (service nid-pret) ;
        # C = arrêt presque terminé (/lib/systemd/system-shutdown/nid-arret).
        texte = argv[2] if len(argv) > 2 else ""
        if not texte or any(c not in MORSE for c in texte):
            print("Utilisation : nid_lumiere.py morse O|C|MA")
            return 2
        try:
            Lumiere().morse(texte)
        except Exception as e:
            print("nid_lumiere : signal impossible (%s)" % e)
        return 0
    if choix not in CHOIX and choix != "eteindre":
        print("Utilisation : nid_lumiere.py ir | blanches | tout | eteindre | morse O|C|MA")
        return 2
    try:
        lum = Lumiere()
        if choix == "eteindre":
            lum.descendre()
        else:
            masque, voies = CHOIX[choix]
            lum.monter(masque, voies)
    except Exception as e:
        print("nid_lumiere : repli sans gradation (%s)" % e)
        if choix == "eteindre":
            repli_eteindre()
        else:
            repli_allumer(*CHOIX[choix])
    return 0


if __name__ == "__main__":
    sys.exit(main(sys.argv))
