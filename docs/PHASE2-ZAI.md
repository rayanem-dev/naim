# Phase 2 avec Z.ai : branchement, activation, base « maison »

Décision du propriétaire (23/12/2026) : passer à la phase 2 avec l'API de Z.ai et s'en servir pour construire la base de connaissances propre de Naïm.

## Ce qui est en place (code livré, **encore désactivé** : `NAIM_REDACTION=off`)
- `moteur/RedacteurCompatible.php` : même chaîne que Claude (consignes verrouillées, question et passages en données échappées, contrôle de la réponse : ancrage ≥ 60 %, pas d'URL / e-mail / nombre long / terme interdit, plafonds jour et mois, repli automatique sur les extraits). Réponse jamais produite sans passages ni pour un refus.
- Choix du fournisseur : `NAIM_FOURNISSEUR` = `claude` (défaut) ou `zai`. Réglages dans `config/moteur.json` (`fournisseurs.zai`) ; **modèle et tarifs valent `A_VERIFIER` dans le dépôt** et le moteur n'appelle rien tant qu'ils ne sont pas renseignés (variables `NAIM_MODELE`, `NAIM_TARIF_ENTREE_USD`, `NAIM_TARIF_SORTIE_USD`, relevées sur la page officielle de Z.ai).
- Clé : secret GitHub `ZAI_API_KEY` (jamais dans le dépôt), écrit au déploiement dans `_naim/local.php` fermé au web. Variables du dépôt : `NAIM_REDACTION`, `NAIM_FOURNISSEUR`, `NAIM_MODELE`, `NAIM_TARIF_ENTREE_USD`, `NAIM_TARIF_SORTIE_USD`.
- Mode renvoyé : `mode_reponse: "zai"` (l'interface affiche déjà `reponse` + sources + extraits de repli).

## Pour activer (dans l'ordre)
1. Clé de TEST à plafond bas dans la console Z.ai ; banc d'essai : `ZAI_API_KEY=... php tools/banc/banc.php --fournisseur=zai --budget-usd=1` (voir `docs/banc-essai/README.md`). Un refus raté ou une invention = pas d'activation.
2. Variables du dépôt : `NAIM_FOURNISSEUR=zai`, `NAIM_MODELE`, tarifs. Secret : `ZAI_API_KEY` (clé de production, **limite de dépense dans la console Z.ai**).
3. Rejouer `sh tests/lancer.sh`, puis passer `NAIM_REDACTION=on` ; vérifier en ligne ; revenir à `off` en cas de doute (retour immédiat aux extraits).
4. Mentionner dans l'interface que les questions sont traitées par un fournisseur extérieur (à valider).

## Construire la base de connaissances propre de Naïm
Principe retenu, conforme aux règles de sécurité : **les réponses d'une IA ne deviennent jamais des connaissances toutes seules.**
- Une réponse rédigée vient déjà des passages publiés : la mémoriser n'apporterait rien et ferait entrer du texte non vérifié. Elle n'est donc pas conservée ; le texte des questions ayant reçu une réponse n'est pas gardé non plus (vie privée).
- **Ce qui fait grandir la base** : (1) les questions « sans réponse » (déjà journalisées, masquées, sans e-mail ni numéro) = la liste de ce qu'il manque ; (2) les passages que le propriétaire écrit ou **valide** pour y répondre.
- **Base « maison »** : `bases/<appli>/maison.json` (même format que `passages.json`), chargée avec le reste, jamais écrasée par la relecture quotidienne, filtrée par `config/interdits.json` comme tout passage. Z.ai peut **proposer des brouillons** à partir de textes que tu fournis (documentation, notes) ; rien n'entre dans `maison.json` sans validation du propriétaire et sans source.
- Plus tard : file d'apprentissage de sources choisies (voir `docs/ETUDE-PHASE2.md` §8).
