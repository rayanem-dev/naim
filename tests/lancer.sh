#!/bin/sh
# Tous les tests de Naïm. Prérequis : php 7.4+, node, playwright (Chromium). Usage : sh tests/lancer.sh [--sans-navigateur]
set -e
cd "$(dirname "$0")/.."
sh tools/assembler.sh >/dev/null
node --check brique/naim.js
node --check public/accueil.js
for f in moteur/*.php api/index.php tools/*.php tools/banc/*.php tests/*.php; do php -l "$f" >/dev/null; done
php tests/moteur.test.php
php tests/rejouer.php
php tools/auditer.php --seuil=90 >/dev/null
php tests/api.test.php
sh tests/banc.sh
node tests/traductions.test.js
[ "$1" = "--sans-navigateur" ] || node tests/navigateur.js
echo "TOUS LES TESTS : OK"
