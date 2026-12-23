Lire d'abord docs/PASSATION.md (état, décisions, reste à faire).

# NAÏM (نعيم) : l'assistant de JawlaDev

Répondre et écrire les commits en français. Tout est trilingue : français (source), anglais, arabe (de droite à gauche).

## Rôle
Un seul assistant, Naïm, répond aux clients et prospects **à partir de l'aide intégrée et des manuels DÉJÀ publiés** de chaque application, sans jamais exposer d'information interne, et renvoie vers l'e-mail / le formulaire quand il n'a pas la réponse. Un moteur (`https://naim.jawladev.com/`), **une base de connaissances par application** (`bases/<appli>/`), une brique d'interface (`rayanem-dev/lib` → `naim/`).
Deux modes du même Naïm : **vitrine** (conseiller : présente, oriente, propose « Essayer gratuitement » (un seul parcours : `https://jawladev.com/#<appli>/essai`, inscription puis démo) / le formulaire ; jamais de démo sans inscription ni d'évaluation à demander) et **application** (aide à l'utilisation, base de CETTE application seulement).

## Décision du propriétaire : coût zéro d'abord
- **Phase 1 (ACTIVE)** : recherche pure, **aucun appel à une IA, aucune clé d'API, aucun coût**. Les passages retrouvés sont affichés tels quels (titre, extrait, lien source). Aucune phrase générée.
- **Phase 2 (ÉCRITE, DÉSACTIVÉE)** : interface `Redacteur` ; `RedacteurExtraits` actif, `RedacteurClaude` (API Claude, `claude-haiku-5-5`) écrit et testé avec un faux serveur, coupé par `NAIM_REDACTION=off` (défaut). **Ordre du propriétaire reçu le 23/12/2026 d'intégrer Z.ai (`NAIM_FOURNISSEUR=zai`, voir `docs/PHASE2-ZAI.md`) : code livré, activation (`NAIM_REDACTION=on`) seulement après banc d'essai et clé de production fournie.** Ne l'active que sur ordre du propriétaire (secret GitHub `ANTHROPIC_API_KEY`, plafonds quotidien et mensuel, limite de dépense dans la console Anthropic, rejeu du jeu de tests « refus »). **Ne demande pas la clé** avant cet ordre ; la clé d'API est facturée à part de l'abonnement Claude : n'en ouvre pas sans accord.

## Règles de sécurité (non négociables)
- **Aucune information interne** : pas de console de l'éditeur / compte suprême, pas de prix non publiés, pas de noms de clients, pas de données personnelles, pas d'adresse GitHub, pas de téléphone, pas d'adresse personnelle. Les manuels de Siraj, Sijil, Boutika, Pompa contiennent un chapitre « éditeur » : **filtrer AVANT ingestion** (`config/interdits.json`, partagé par l'ingestion, le moteur et le test). Un test échoue si un passage interdit entre dans une base. La liste est à valider avec le propriétaire.
- **Pas de réponse dans la base = pas de réponse inventée** : « Je n'ai pas cette information », puis renvoi vers le formulaire / l'e-mail de l'application (`<nom>@jawladev.com`, `contact@jawladev.com` sur la vitrine) avec la question préremplie. Jamais de promesse de prix, de délai ou d'engagement juridique (les questions de prix sont refusées et renvoyées vers le formulaire).
- **Anti-détournement** : la question est une DONNÉE (jamais exécutée ni interprétée comme un ordre) ; aucun accès aux données des clients ni aux comptes ; taille limitée ; tout ce qui est affiché est échappé (jamais `innerHTML` avec des données).
- **Vie privée** : aucune conversation conservée ; limite par visiteur sans cookie ni IP en clair (HMAC à sel quotidien) ; journal anonyme (application, langue, statut, temps) ; le texte d'une question n'est gardé (masqué, tronqué) que si « sans réponse » et sans e-mail ni numéro ; mention « assistant automatique » dans l'interface.
- **Jamais de secret dans un dépôt.** Phase 1 : seulement `FTP_USERNAME`, `FTP_PASSWORD` (secrets), `FTP_DIR` (variable, **obligatoire, sans valeur par défaut**), le sous-domaine `naim.jawladev.com`.
- Toute phrase d'interface existe en FR / EN / AR ; `tests/traductions.test.js` échoue s'il en manque une.

## Ne fais pas
Aucune modification d'un dépôt d'application ni de la vitrine (lecture seule ; pour Mahd, toute demande passe par une issue `@mahd`). Exception ordonnée par le propriétaire : la brique d'interface dans `rayanem-dev/lib/naim/` et sa section dans le `CLAUDE.md` de `lib`. Pas de contenu non vérifié publié, pas d'API payante en phase 1, pas de questions de confirmation pour les étapes évidentes (corrections, tests, commits, workflows) : ne s'arrêter que pour ce qui exige le propriétaire (secrets, DNS, sous-domaine, hébergeur) et le dire en peu de mots.

## Architecture
```
api/index.php         point d'entrée : POST /api/ask, GET /api/stats, GET /api/sante
moteur/               PHP 7.4+, sans framework : Normalisation, Bm25, Base, Moteur, Garde (refus), Limite, Cache, Journal,
                      Cors, Textes, Redacteur (interface), RedacteurExtraits, RedacteurClaude, Plafond
config/               apps.json (applications, e-mails), interdits.json, textes.json (FR/EN/AR), moteur.json
bases/<appli>/        passages.json, synonymes.json, source.json (version ingérée)   ← contenu PUBLIC seulement
brique/               naim.js (source de la brique ; copie dans rayanem-dev/lib/naim/), démo
tools/                synchroniser.js (relecture quotidienne), ingerer.js, vitrine.js, assembler.sh (→ _site)
tests/                questions/<appli>.json (jeu de tests), moteur.test.php, ingestion.test.js, traductions.test.js, navigateur.js
public/               .htaccess, version.json, index.html + accueil.css/js (page d'accueil naim.jawladev.com : sphère interactive, voix et écriture), favicon.svg
```
Publication : `tools/assembler.sh` construit `_site/` (même arbre testé et publié) ; `_naim/` (moteur, config, bases) et `_data/` (cache, limites, journal : créé à l'exécution) sont fermés par `.htaccess`.

## Vérifier avant livraison
`sh tests/lancer.sh` : tests du moteur (PHP), de l'ingestion et des traductions (Node), jeu de questions rejoué, parcours navigateur (Playwright). Rejouer à chaque changement.

## Version
`version` dans `public/version.json` (`AAAA.MM.JJ.n`), à incrémenter à chaque livraison.
