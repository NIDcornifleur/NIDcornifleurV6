# NIDcornifleur v6

Caméra d'inspection de nichoirs : l'appareil est inséré dans l'ouverture du nichoir, lit le tag RFID
fixé sous l'ouverture, allume doucement ses DEL infrarouges et filme l'intérieur pendant 15 secondes.
Le nom du nichoir et la date sont inscrits sur l'image. On le pilote depuis un téléphone, par sa
propre page web en Wi-Fi.

Le v6 (fabriqué en janvier 2026, modernisé en décembre 2026) est l'**appareil de référence** du parc
des NIDcornifleurs. Voir aussi le prototype de la Génération 2 :
[NIDcornifleurG2](https://github.com/NIDcornifleur/NIDcornifleurG2).

## Matériel
- Raspberry Pi Zero W (1re génération), alimenté par un power pack, dans une gaine thermorétractable.
- Caméra Raspberry Pi (pile MMAL), vidéo 1296×972.
- Lecteur RFID PN532 en SPI logiciel : CS GPIO 18, MOSI GPIO 23, MISO GPIO 24, SCLK GPIO 25 (pas de fil RST).
- DEL : puce sur I²C (bus 1, adresse 0x70). Registre 0x00 = voies allumées (0xa5 = infrarouges,
  voies 1, 3, 6, 8 ; 0x5a = blanches, voies 2, 4, 5, 7) ; registres 0x01 à 0x08 = intensité de chaque
  voie (0x01 à 0x32) ; registre 0x09 = 0x0f.
- Horloge DS1307 (I²C 0x68).

## Lumière graduelle
Les DEL infrarouges sont invisibles pour les oiseaux ; pour éviter un éclair (surexposition) au début
des vidéos, la lumière ne s'allume jamais d'un coup (`programmes/nid_lumiere.py`) :
montée de l'intensité en 2,5 s, baisse en 1 s. La vidéo démarre pendant la montée et dure 15 s au total.
Les boutons de lumière de la page utilisent aussi la montée et la baisse.

Signaux en morse sur les DEL blanches (22 déc. 2026, comme la G2) :
- **O** (`— — —`, « Open ») : l'appareil est prêt (service `nid-pret`) ;
- **C** (`— · — ·`, « Close ») : tout à la fin d'un arrêt (`systeme/nid-arret` → `/lib/systemd/system-shutdown/`), on peut débrancher ;
- **MA** (`— —  · —`) : ouverture du mode avancé (par `rfid_run.py`, jamais pendant une vidéo).

Si les lumières blanches sont déjà allumées (par exemple pour identifier un œuf), la photo et la vidéo
se font avec les blanches seules, qui restent allumées ensuite.

## Système
- Raspbian 9 Stretch, Python 2.7 (lecteur RFID) et 3.5, PHP 7.0.
- Point d'accès Wi-Fi (hostapd + dnsmasq) : 192.168.4.1. Page : http://192.168.4.1/html/
- [RPi Cam Web Interface](https://github.com/silvanmelchior/RPi_Cam_Web_Interface) v6.4.23 pour la caméra.
  `page_web/index.php` est une nouvelle page de terrain en français ; la page d'origine, traduite,
  est `camera.php` (mode avancé seulement). `cmd_func.php` (modifié : seul l'arrêt est permis hors mode
  avancé) n'est pas inclus.
- Bibliothèque Adafruit_Python_PN532 (Python 2) pour le lecteur RFID.

## Contenu
| Dossier | Sur l'appareil | Rôle |
|---|---|---|
| `page_web/` | `/var/www/html/` | Page de terrain (vidéo 15 s, photo, lumières, Éteindre), mode avancé, galerie, programmation des tags, mise à jour des nichoirs |
| `page_web/macros/` | `/var/www/html/macros/` | Boutons de lumière (appellent `nid_lumiere.py`) |
| `programmes/` | `/usr/local/bin/` | `rfid_run.py` (service `nidcornifleur`), `nid_lumiere.py`, `nid-motdepasse` |
| `rfid_pn532/` | `~/Adafruit_Python_PN532/examples/` | Format des tags (`tag_mcpi.py`), lecture/gravure, liste des nichoirs `mcpi_data.py` |
| `mise_a_jour/` | `/opt/nid_update/` | Installation d'une nouvelle liste de nichoirs (service `nid-update-watcher`) |
| `systeme/` | `/etc/`, `/boot/`, `/var/www/index.html` | Services systemd, point d'accès, `rc.local`, `config.txt` |

## Tags RFID
Bloc 4 du tag : « MCPI » + numéro du nichoir sur 1 octet (0-255), ou « MCP2 » + 2 octets (256-65535).
Le numéro est traduit en nom par la liste `BLOCKS` de `mcpi_data.py`.

**La liste publiée ici est un exemple** (3 nichoirs fictifs) : la vraie liste des nichoirs n'est pas publique.

## Mots de passe
L'appareil a deux mots de passe, qui ne sont pas dans ce dépôt :
1. **Accès Wi-Fi** au point d'accès : `wpa_passphrase` dans `/etc/hostapd/hostapd.conf` (`****` ici).
2. **Mode avancé** de la page web : à définir sur l'appareil avec `sudo nid-motdepasse`
   (seule son empreinte est gardée sur l'appareil).

## Licence
MIT (voir `LICENSE`). RPi Cam Web Interface et Adafruit_Python_PN532 gardent leurs propres licences.

## Documents

- [`documents/Comparatif avant-après 2026-12-21.odt`](documents/) : ce qui a changé le 21 déc. 2026 sur la G2 et le v6
  (lumière graduelle, signaux au démarrage et à l'arrêt, bouton Éteindre), avec les signaux en morse (22 déc. 2026).
