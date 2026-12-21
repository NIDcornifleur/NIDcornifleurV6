#!/bin/bash

set -e

STATUS_FILE="/var/www/html/status/maj_status.txt"
VERSION_FILE="/var/www/html/status/maj_version.txt"
LOG_FILE="/var/www/html/status/maj_log.txt"
LOCK_FILE="/tmp/nid_update.lock"

INCOMING_FILE="/opt/nid_update/incoming/mcpi_data_new.py"
WORK_FILE="/opt/nid_update/incoming/mcpi_data_work.py"

TARGET_FILE="/home/pi/Adafruit_Python_PN532/examples/mcpi_data.py"
BACKUP_FILE="/home/pi/Adafruit_Python_PN532/examples/mcpi_data.py.bak"

log() {
    echo "$(date '+%Y-%m-%d %H:%M:%S') - $1" >> "$LOG_FILE"
}

exec 9>"$LOCK_FILE"
if ! flock -n 9; then
    log "Installation déjà en cours, sortie."
    exit 0
fi

echo "UPDATING" > "$STATUS_FILE"
log "Début installation"

if [ ! -f "$INCOMING_FILE" ]; then
    echo "ERROR: new file missing" > "$STATUS_FILE"
    log "Erreur: fichier absent"
    exit 1
fi

mv -f "$INCOMING_FILE" "$WORK_FILE"
log "Fichier déplacé vers zone de travail"

if [ ! -s "$WORK_FILE" ]; then
    echo "ERROR: new file empty" > "$STATUS_FILE"
    log "Erreur: fichier vide"
    rm -f "$WORK_FILE"
    exit 1
fi

if ! python3 -m py_compile "$WORK_FILE" 2>>"$LOG_FILE"; then
    echo "ERROR: syntax invalid" > "$STATUS_FILE"
    log "Erreur: syntaxe Python invalide"
    rm -f "$WORK_FILE"
    exit 1
fi

# NIDcornifleur v6 (19 déc. 2026) : le lecteur de tags de cet appareil est en Python 2 ;
# la liste doit donc aussi être lisible par Python 2 (sinon l'ancienne liste resterait en service).
if ! python2 -c 'import sys; compile(open(sys.argv[1]).read(), sys.argv[1], "exec")' "$WORK_FILE" 2>>"$LOG_FILE"; then
    echo "ERROR: liste illisible par Python 2" > "$STATUS_FILE"
    log "Erreur: liste illisible par Python 2"
    rm -f "$WORK_FILE"
    exit 1
fi

if [ -f "$TARGET_FILE" ]; then
    cp -f "$TARGET_FILE" "$BACKUP_FILE"
    log "Sauvegarde créée: $BACKUP_FILE"
fi

cp -f "$WORK_FILE" "$TARGET_FILE"
chmod 644 "$TARGET_FILE"
log "Fichier installé: $TARGET_FILE"

NEW_VERSION=$(grep -E '^DB_VERSION *= *' "$TARGET_FILE" | head -n1 | sed -E 's/.*"([^"]+)".*/\1/')

if [ -z "$NEW_VERSION" ]; then
    NEW_VERSION="unknown"
fi

echo "$NEW_VERSION" > "$VERSION_FILE"
echo "SUCCESS: $NEW_VERSION" > "$STATUS_FILE"
log "Succès: version $NEW_VERSION"

rm -f "$WORK_FILE"
log "Fichier de travail supprimé"

exit 0
