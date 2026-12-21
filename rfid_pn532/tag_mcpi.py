# -*- coding: utf-8 -*-
"""
tag_mcpi.py — format du n° de nichoir gravé dans un tag (bloc 4, 16 octets).
NIDcornifleur, 19 déc. 2026 (« étape 2 »). Compatible Python 2 ET Python 3 :
ce même fichier doit servir sur TOUS les NIDcornifleurs (à côté de mcpi_data.py).

Deux formats :
  - ANCIEN, n° 0 à 255 (tous les tags gravés jusqu'ici) :
        octets 0-3 = « MCPI », octet 4 = n°
        (octets 5-6 = sous-type, jamais utilisé par les NIDcornifleurs)
  - NOUVEAU, n° 256 à 65 535 :
        octets 0-3 = « MCP2 », octets 4-5 = n° (octet fort, puis octet faible)

Les n° 0 à 255 sont TOUJOURS gravés dans l'ancien format : un tag ainsi gravé reste lisible
par un NIDcornifleur pas encore mis à jour. Un tag « MCP2 » n'est pas reconnu par un
appareil pas encore mis à jour : il affiche alors l'UID, jamais un mauvais nichoir.
"""

ENTETE_ANCIEN = bytearray(b"MCPI")
ENTETE_NOUVEAU = bytearray(b"MCP2")
NUMERO_MAX_ANCIEN = 255
NUMERO_MAX = 65535


def decoder(data):
    """Renvoie le n° du nichoir lu dans le bloc 4, ou None si le tag n'en porte pas."""
    if data is None:
        return None
    b = bytearray(data)
    if len(b) < 6:
        return None
    if b[0:4] == ENTETE_ANCIEN:
        return b[4]
    if b[0:4] == ENTETE_NOUVEAU:
        return (b[4] << 8) | b[5]
    return None


def encoder(numero):
    """Renvoie les 16 octets à graver au bloc 4 pour ce n° (ValueError si hors limites)."""
    n = int(numero)
    if n < 0 or n > NUMERO_MAX:
        raise ValueError("n° {0} impossible : de 0 à {1} seulement".format(n, NUMERO_MAX))
    data = bytearray(16)
    if n <= NUMERO_MAX_ANCIEN:
        data[0:4] = ENTETE_ANCIEN
        data[4] = n
    else:
        data[0:4] = ENTETE_NOUVEAU
        data[4] = (n >> 8) & 0xFF
        data[5] = n & 0xFF
    return data


def verifier(ecrit, relu):
    """Vrai si le bloc relu après gravure porte bien le même n° que ce qui a été écrit."""
    return relu is not None and decoder(relu) is not None and decoder(relu) == decoder(ecrit)


if __name__ == "__main__":
    # Essai rapide : python3 tag_mcpi.py
    for n in (0, 1, 221, 253, 255, 256, 300, 1000, 65535):
        d = encoder(n)
        assert decoder(d) == n, n
        assert bytes(d[0:4]) == (b"MCPI" if n <= 255 else b"MCP2"), n
    for mauvais in (-1, 65536):
        try:
            encoder(mauvais)
            raise AssertionError(mauvais)
        except ValueError:
            pass
    assert decoder(bytearray(b"XXXX" + bytes(12))) is None
    assert decoder(None) is None
    print("tag_mcpi : essais OK")
