#!/bin/bash

WATCH_FILE="/opt/nid_update/incoming/mcpi_data_new.py"
INSTALL_SCRIPT="/opt/nid_update/install_update.sh"
STATUS_FILE="/var/www/html/status/maj_status.txt"

echo "WATCHER STARTED" > "$STATUS_FILE"   # v6 : sans sudo (sinon le fichier appartient à root et install_update.sh, lancé par pi, ne peut plus l’écrire)

while true; do
    if [ -f "$WATCH_FILE" ]; then
        /opt/nid_update/install_update.sh
    fi
    sleep 2
done
