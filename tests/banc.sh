#!/bin/sh
# Teste le BANC D'ESSAI lui-même avec de faux serveurs (aucune clé, aucun réseau) : refus des valeurs A_VERIFIER, chaîne complète pour les deux types de fournisseur.
cd "$(dirname "$0")/.."
T=$(mktemp -d); echo ok > "$T/mode"
cat > "$T/f.json" <<EOF
{"fc":{"type":"claude","url":"http://127.0.0.1:8791/","modele":"faux","cle_env":"CLE_T","tarif_entree_usd_par_mtok":0.1,"tarif_sortie_usd_par_mtok":0.5,"delai_s":10},
 "fo":{"type":"compatible","url":"http://127.0.0.1:8792/","modele":"faux","cle_env":"CLE_T2","tarif_entree_usd_par_mtok":0.1,"tarif_sortie_usd_par_mtok":0.5,"delai_s":10},
 "av":{"type":"compatible","url":"A_VERIFIER","modele":"x","cle_env":"CLE_T","tarif_entree_usd_par_mtok":1,"tarif_sortie_usd_par_mtok":1}}
EOF
FAUX_MODE="$T/mode" FAUX_JOURNAL="$T/j" php -S 127.0.0.1:8791 tests/faux-claude.php >/dev/null 2>&1 & P1=$!
php -S 127.0.0.1:8792 tests/faux-compatible.php >/dev/null 2>&1 & P2=$!
sleep 1; R=0
CLE_T=x php tools/banc/banc.php --fournisseurs="$T/f.json" --fournisseur=av >/dev/null 2>&1; [ $? -eq 2 ] || { echo "ÉCHEC banc : A_VERIFIER non refusé"; R=1; }
CLE_T=k php tools/banc/banc.php --fournisseurs="$T/f.json" --fournisseur=fc --sortie="$T/a.json" >/dev/null 2>&1
CLE_T2=cle-de-test php tools/banc/banc.php --fournisseurs="$T/f.json" --fournisseur=fo --sortie="$T/b.json" >/dev/null 2>&1
for x in a b; do php -r '$d=json_decode(file_get_contents($argv[1]),true); $g=$d["synthese"]["global"]; exit(($d["synthese"]["questions"]===80 && $g["appels"]>5 && $g["panne"]===0 && $g["cout_usd"]>0)?0:1);' "$T/$x.json" || { echo "ÉCHEC banc : résultat $x incohérent"; R=1; }; done
kill $P1 $P2 2>/dev/null; rm -rf "$T"
[ $R -eq 0 ] && echo "Banc d'essai : OK (faux serveurs)"
exit $R
