#!/bin/sh
# Construit le site à publier (_site/) : le MÊME arbre sert aux tests et à la publication FTPS.
set -e
RACINE=$(cd "$(dirname "$0")/.." && pwd)
SITE="${1:-$RACINE/_site}"
rm -rf "$SITE"
mkdir -p "$SITE/api" "$SITE/_naim"
cp -R "$RACINE/public/." "$SITE/"
cp "$RACINE/api/index.php" "$SITE/api/index.php"
cp -R "$RACINE/moteur" "$RACINE/config" "$RACINE/bases" "$SITE/_naim/"
sed -n 's/.*"version" *: *"\([^"]*\)".*/\1/p' "$RACINE/public/version.json" > "$SITE/_naim/version.txt"
printf '<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Deny from all\n</IfModule>\n' > "$SITE/_naim/.htaccess"
# sortie du site : jamais de fichier de travail
find "$SITE" -name '.git*' -prune -exec rm -rf {} + 2>/dev/null || true
echo "site assemblé : $SITE"
