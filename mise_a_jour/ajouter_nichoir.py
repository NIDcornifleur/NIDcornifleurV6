#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
ajouter_nichoir.py — NIDcornifleur G2, 19 déc. 2026 ; version compatible Python 3.5 pour le v6 (même jour).
Ajoute un nichoir à mcpi_data.py SANS l'ouvrir dans un éditeur (page « Programmation des TAGS »).
Le reste du fichier (commentaires, mise en forme, SUBTYPES) est gardé tel quel : seule la ligne du
nichoir est ajoutée ou complétée, et DB_VERSION prend la date du jour.

Utilisation :
  ajouter_nichoir.py libres  <mcpi_data.py>                     -> numéros proposés (JSON)
  ajouter_nichoir.py ajouter <mcpi_data.py> <nom> <n°> <sortie> -> écrit la nouvelle liste dans <sortie> (JSON)

Numéros proposés (décision de Roméo, 19 déc. 2026, memoire/nidcornifleur-numeros-libres.md) :
  - n° 0 à 255 absents de la liste ;
  - n° présents avec un nom VIDE (ex. 42, 61) : le nom est inscrit sur la ligne existante ;
  - n° 0, 123, 250 tant qu'ils portent encore leur nom d'essai : le nom est REMPLACÉ ;
  - puis le premier n° du nouveau format (étape 2, à partir de 256).
"""
import ast
import datetime
import json
import re
import sys

# Noms d'essai que Roméo a déclarés remplaçables (19 déc. 2026).
REMPLACABLES = {0: "NIDcornifleur", 123: "autre test", 250: "test234-250"}
NOM_OK = re.compile(r"^[A-Za-z0-9_.\-]{1,31}$")
NUMERO_MAX = 65535
DERNIER_ANCIEN = 255


def lire_blocks(texte):
    """Renvoie (liste [(nom, n°)], n° de la ligne du « ] » qui ferme BLOCKS)."""
    arbre = ast.parse(texte)
    for noeud in arbre.body:
        if (isinstance(noeud, ast.Assign) and len(noeud.targets) == 1
                and isinstance(noeud.targets[0], ast.Name) and noeud.targets[0].id == "BLOCKS"):
            blocks = ast.literal_eval(noeud.value)
            return [(str(n), int(i)) for (n, i) in blocks], ligne_fermante(texte, arbre, noeud)
    raise ValueError("Liste BLOCKS introuvable dans le fichier.")


def ligne_fermante(texte, arbre, noeud):
    """N° (à partir de 1) de la ligne du « ] » qui ferme BLOCKS.
    Python 3.8+ le donne (end_lineno) ; pour le Python 3.5 du v6 : dernière ligne commençant
    par « ] » avant l'instruction suivante du fichier."""
    fin = getattr(noeud.value, "end_lineno", None)
    if fin:
        return fin
    lignes = texte.split("\n")
    suivants = [n.lineno for n in arbre.body if n.lineno > noeud.lineno]
    limite = min(suivants) - 1 if suivants else len(lignes)
    for k in range(limite, noeud.lineno - 1, -1):
        if lignes[k - 1].strip().startswith("]"):
            return k
    raise ValueError("Fin de la liste BLOCKS introuvable : modification manuelle requise.")


def propositions(blocks):
    noms_par_numero = {}
    for nom, i in blocks:
        noms_par_numero.setdefault(i, []).append(nom)
    props = []
    for i in list(range(1, DERNIER_ANCIEN + 1)) + [0]:
        noms = noms_par_numero.get(i)
        if noms is None:
            props.append({"id": i, "type": "libre", "texte": "{0} (libre)".format(i)})
        elif all(n == "" for n in noms):
            props.append({"id": i, "type": "vide", "texte": "{0} (sans nom dans la liste)".format(i)})
        elif i in REMPLACABLES and noms == [REMPLACABLES[i]]:
            props.append({"id": i, "type": "remplace",
                          "texte": "{0} (remplace « {1} »)".format(i, REMPLACABLES[i])})
    plus_grand = max([i for (_, i) in blocks] + [DERNIER_ANCIEN])
    suivant = max(plus_grand + 1, DERNIER_ANCIEN + 1)
    if suivant <= NUMERO_MAX:
        props.append({"id": suivant, "type": "etape2",
                      "texte": "{0} (nouveau format : seulement NIDcornifleurs mis à jour)".format(suivant)})
    return props


def ajouter(texte, nom, numero):
    blocks, ligne_fin = lire_blocks(texte)
    if not NOM_OK.match(nom):
        raise ValueError("Nom refusé : lettres sans accent, chiffres, « - », « _ » ou « . » seulement, "
                         "31 caractères au plus (il doit tenir sur l'image).")
    if any(n.lower() == nom.lower() for (n, _) in blocks):
        raise ValueError("Le nom « {0} » existe déjà dans la liste.".format(nom))
    prop = [p for p in propositions(blocks) if p["id"] == numero]
    if not prop:
        raise ValueError("Le n° {0} n'est pas libre.".format(numero))
    genre = prop[0]["type"]

    lignes = texte.split("\n")
    fin_ligne = "\r" if "\r\n" in texte else ""      # garder les fins de ligne du fichier (Windows ou Linux)
    nouvelle = "('{0}'   , {1}),".format(nom, numero) + fin_ligne
    if genre in ("vide", "remplace"):
        ancien = "" if genre == "vide" else REMPLACABLES[numero]
        motif = re.compile(r"\(\s*(['\"])" + re.escape(ancien) + r"\1\s*,\s*" + str(numero) + r"\s*\)")
        trouve = [k for k, l in enumerate(lignes) if motif.search(l)]
        if len(trouve) != 1:
            raise ValueError("Ligne du n° {0} introuvable ou en double : modification manuelle requise."
                             .format(numero))
        k = trouve[0]
        lignes[k] = motif.sub("('{0}'   , {1})".format(nom, numero), lignes[k], count=1)
    else:
        k = ligne_fin - 1                       # ligne du « ] » (numérotée à partir de 1)
        if not lignes[k].strip().startswith("]"):
            raise ValueError("Fin de la liste BLOCKS inattendue : modification manuelle requise.")
        lignes.insert(k, nouvelle)

    aujourdhui = datetime.date.today().isoformat()
    texte2 = "\n".join(lignes)
    texte2, nb = re.subn(r'^DB_VERSION\s*=\s*["\'][^"\']*["\']', 'DB_VERSION = "{0}"'.format(aujourdhui),
                         texte2, count=1, flags=re.M)
    if nb == 0:
        texte2 = 'DB_VERSION = "{0}"\n'.format(aujourdhui) + texte2

    # Vérification finale : la nouvelle liste contient bien le nichoir, et rien d'autre n'a changé.
    blocks2, _ = lire_blocks(texte2)
    if (nom, numero) not in blocks2:
        raise ValueError("Vérification ratée après l'ajout.")
    attendu = len(blocks) + (0 if genre in ("vide", "remplace") else 1)
    if len(blocks2) != attendu:
        raise ValueError("Vérification ratée : nombre d'entrées inattendu.")
    return texte2, genre


def main():
    try:
        if len(sys.argv) >= 3 and sys.argv[1] == "libres":
            texte = open(sys.argv[2], encoding="utf-8", newline="").read()
            blocks, _ = lire_blocks(texte)
            print(json.dumps({"ok": True, "propositions": propositions(blocks)}))   # ASCII : Python 3.5 sans LANG
            return 0
        if len(sys.argv) == 6 and sys.argv[1] == "ajouter":
            texte = open(sys.argv[2], encoding="utf-8", newline="").read()
            nom = sys.argv[3].strip()
            numero = int(sys.argv[4])
            texte2, genre = ajouter(texte, nom, numero)
            with open(sys.argv[5], "w", encoding="utf-8", newline="") as f:
                f.write(texte2)
            print(json.dumps({"ok": True, "nom": nom, "id": numero, "type": genre}))
            return 0
        print(json.dumps({"ok": False, "message": "Utilisation incorrecte."}))
    except (OSError, ValueError, SyntaxError) as e:
        print(json.dumps({"ok": False, "message": str(e)}))
    return 0


if __name__ == "__main__":
    sys.exit(main())
