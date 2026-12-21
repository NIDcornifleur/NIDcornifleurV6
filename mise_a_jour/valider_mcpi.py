#!/usr/bin/env python3
# valider_mcpi.py — NIDcornifleur G2 (17 déc. 2026) ; compatible Python 3.5 (v6, 19 déc. 2026)
# Vérifie qu'un fichier mcpi_data.py reçu est une LISTE DE NICHOIRS PURE, sans code :
# seulement des affectations de valeurs simples (BLOCKS, SUBTYPES, DB_VERSION),
# des commentaires et des lignes vides. Le fichier n'est JAMAIS exécuté ici.
#
# Utilisation : valider_mcpi.py <fichier> [<fichier_actuel>]
# Répond une ligne JSON : {"ok": true/false, "message": ..., "nichoirs": N,
#                          "version": ..., "doublons": [...], "actuel": N}
import ast
import json
import sys

NOMS_PERMIS = {"BLOCKS", "SUBTYPES", "DB_VERSION"}
TAILLE_MAX = 1024 * 1024          # 1 Mo, largement assez
PROPORTION_MIN = 0.8              # refuse une liste beaucoup plus courte que l'actuelle


def est_texte(valeur):
    """Chaîne de caractères seule ? (Python 3.8+ : ast.Constant ; Python 3.5 du v6 : ast.Str)"""
    if hasattr(ast, "Constant") and isinstance(valeur, ast.Constant):
        return isinstance(valeur.value, str)
    return hasattr(ast, "Str") and isinstance(valeur, ast.Str)


def lire(chemin):
    """Lit et analyse le fichier. Renvoie un dict ; lève ValueError avec un message clair."""
    with open(chemin, "rb") as f:
        brut = f.read(TAILLE_MAX + 1)
    if len(brut) > TAILLE_MAX:
        raise ValueError("Fichier trop gros pour être une liste de nichoirs.")
    if not brut.strip():
        raise ValueError("Le fichier est vide.")
    try:
        texte = brut.decode("utf-8-sig")
    except UnicodeDecodeError:
        try:
            texte = brut.decode("latin-1")
        except UnicodeDecodeError:
            raise ValueError("Fichier illisible (ce n'est pas du texte).")
    try:
        arbre = ast.parse(texte)
    except SyntaxError as e:
        raise ValueError("Ce n'est pas un fichier mcpi_data.py valide "
                         "(erreur à la ligne {0}).".format(e.lineno))

    valeurs = {}
    for noeud in arbre.body:
        # chaîne seule (commentaire de documentation) : permise
        if isinstance(noeud, ast.Expr) and est_texte(noeud.value):
            continue
        if not (isinstance(noeud, ast.Assign) and len(noeud.targets) == 1
                and isinstance(noeud.targets[0], ast.Name)
                and noeud.targets[0].id in NOMS_PERMIS):
            raise ValueError("Le fichier contient autre chose qu'une liste de nichoirs "
                             "(ligne {0}) : refusé par sécurité.".format(noeud.lineno))
        try:
            valeurs[noeud.targets[0].id] = ast.literal_eval(noeud.value)
        except Exception:
            raise ValueError("Valeur non permise à la ligne {0} : refusé par sécurité."
                             .format(noeud.lineno))

    blocks = valeurs.get("BLOCKS")
    if not isinstance(blocks, list) or not blocks:
        raise ValueError("La liste des nichoirs (BLOCKS) est absente ou vide.")
    numeros = {}
    for i, entree in enumerate(blocks, start=1):
        if not (isinstance(entree, tuple) and len(entree) == 2
                and isinstance(entree[0], str) and isinstance(entree[1], int)
                and not isinstance(entree[1], bool) and 0 <= entree[1] <= 65535):   # 19 déc. 2026 : étape 2 (MCP2)
            raise ValueError("Entrée n° {0} de la liste mal formée : {1!r}".format(i, entree))
        if entree[0]:
            numeros.setdefault(entree[1], []).append(entree[0])

    if "SUBTYPES" in valeurs and not isinstance(valeurs["SUBTYPES"], dict):
        raise ValueError("SUBTYPES mal formé.")
    version = valeurs.get("DB_VERSION", "")
    if not isinstance(version, str):
        raise ValueError("DB_VERSION doit être un texte entre guillemets.")

    doublons = ["{0} ({1})".format(n, " / ".join(noms))
                for n, noms in sorted(numeros.items()) if len(noms) > 1]
    nb = sum(len(noms) for noms in numeros.values())
    return {"nichoirs": nb, "version": version or "non indiquée", "doublons": doublons}


def main():
    if len(sys.argv) < 2:
        print(json.dumps({"ok": False, "message": "Aucun fichier."}))
        return 1
    rep = {"ok": False}
    actuel = None
    if len(sys.argv) > 2:
        try:
            actuel = lire(sys.argv[2])
            rep["actuel"] = actuel["nichoirs"]
            rep["actuel_version"] = actuel["version"]
        except Exception:
            actuel = None
    try:
        info = lire(sys.argv[1])
        rep.update(info)
        if actuel and info["nichoirs"] < PROPORTION_MIN * actuel["nichoirs"]:
            rep["message"] = ("La nouvelle liste n'a que {0} nichoirs, contre {1} dans "
                              "l'appareil : refusée par prudence (mauvais fichier ?)."
                              .format(info["nichoirs"], actuel["nichoirs"]))
        else:
            rep["ok"] = True
            rep["message"] = "Fichier valide."
    except (OSError, ValueError) as e:
        rep["message"] = str(e)
    # v6 : réponse en ASCII (\u00e9...) : le Python 3.5 lancé par le serveur web (sans LANG) refuse les accents bruts.
    print(json.dumps(rep))
    return 0


if __name__ == "__main__":
    sys.exit(main())
