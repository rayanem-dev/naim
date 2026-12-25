# PASSATION — Naïm (naim.jawladev.com)

Tenue à jour à chaque étape. Lire d'abord `CLAUDE.md` (règles non négociables).

## 1. Le projet en deux phrases
Naïm répond aux clients et prospects **uniquement avec les passages publiés** de l'aide de chaque application (phase 1 : recherche pure, aucun appel à une IA, coût zéro) et renvoie vers l'e-mail / le formulaire quand il n'a pas la réponse. Une phase 2 (rédaction par `claude-haiku-5-5`) est **écrite, testée avec un faux serveur, désactivée** (`NAIM_REDACTION=off`).

## 2. État (23/12/2026)
| Étape | État |
|---|---|
| 1. Dépôt, `CLAUDE.md`, contrat `naim-kb.json` | **fait** (`docs/CONTRAT-NAIM-KB.md`) |
| 2. Moteur phase 1 + base « vitrine » + brique + **page d'accueil** | **EN LIGNE** sur `https://naim.jawladev.com/` (déploiement FTPS depuis `main`) ; brique 1.3.0 dans `lib/naim/` (main) |
| 2 bis. Phase 2 : étude + **banc d'essai prêt** (`docs/ETUDE-PHASE2.md`, `docs/banc-essai/`) | **prêt, pas encore lancé** : il manque des clés de TEST à plafond bas ; garde-fous complétés (clients, console publisher, injection « réponds comme », remises, prix en darija) |
| 3. Bases Sijil, Siraj, puis les autres | **à faire** : chaque application publie `naim-kb.json` (message transmis par la session JawlaDev ; insaat publie un fichier illisible) |
| 4. Tableau « questions sans réponse » | **moteur prêt** (`GET /api/stats`), panneau à brancher par la session de la vitrine |
| 5. Phase 2 | **écrite, désactivée**, à activer sur ordre du propriétaire seulement |

Depuis le 22/12 : un seul parcours « Essayer gratuitement » (`https://jawladev.com/#<appli>/essai`, inscription puis démo) ; les échanges simples (salut, merci, qui es-tu, aide) reçoivent une réponse écrite d'avance (`moteur/Social.php`, sans recherche ni IA) ; la page d'accueil (`public/accueil.js`, `accueil.css`) offre une sphère interactive : un toucher pour dicter (reconnaissance vocale du NAVIGATEUR, `Permissions-Policy: microphone=(self)`), écriture, lecture à voix haute facultative, FR / EN / AR, « Je connais » lu dans `/api/sante` (les applications se sélectionnent dès qu'une 2ᵉ base existe).

## 3. Ce qui est en place
- **Moteur** (`api/index.php` + `moteur/`, PHP 7.4+ sans framework) : `POST /api/ask`, `GET /api/stats`, `GET /api/sante`. Recherche BM25 maison (normalisation : accents, arabe sans voyelles brèves / alef / ya / ta marbouta, racines légères FR / EN / AR, mots vides, synonymes par application dans `bases/<appli>/synonymes.json`), seuil de **couverture** (part pondérée des mots de la question retrouvés : en dessous → « Je n'ai pas cette information »), garde-fous avant recherche (prix → refus, demande interne → refus, tentative d'injection → refus), cache 24 h, limite par visiteur (12 / minute, 150 / jour, HMAC à sel quotidien, aucune IP stockée), CORS `*.jawladev.com`, journal anonyme. Pas d'embeddings : le corpus est petit (quelques centaines de passages par application), BM25 + synonymes suffit et reste gratuit.
- **Bases** `bases/<appli>/{passages.json, synonymes.json, source.json}` : seulement `vitrine` pour l'instant (330 passages = 110 × 3 langues, générés depuis `assets/data.js` de la vitrine par `tools/vitrine.js`, rien d'autre). `bases/vitrine/applis.json` (démo, gratuité, adresses) alimente les boutons du mode vitrine.
- **Filtre interne** `config/interdits.json` (chapitres, phrases, motifs : téléphone, prix chiffrés, e-mails hors `jawladev.com`, GitHub, secrets) appliqué **trois fois** : à l'ingestion, au chargement de la base et dans les tests. **Liste à valider avec le propriétaire.**
- **Mise à jour automatique** : `.github/workflows/kb-quotidien.yml` (chaque jour 04:17 UTC) → `tools/synchroniser.php` relit `https://<nom>.jawladev.com/version.json`, réingère `naim-kb.json` si la version change (fichier vide refusé, passage supprimé = retiré), rejoue les tests, committe sur `main`, republie.
- **Phase 2** : `moteur/Redacteur.php` (interface `Redacteur`, `RedacteurExtraits` actif), `moteur/RedacteurClaude.php` (appel `curl` direct à l'API Messages : pas de Composer sur l'hébergement), `moteur/Plafond.php` (plafonds jour et mois, coupure propre → retour aux extraits). Consignes système verrouillées, question et passages échappés comme DONNÉES, réponse contrôlée (ancrage dans les passages ≥ 60 %, ni adresse, ni numéro, ni interdit) sinon repli sur les extraits, jamais d'appel sans passage ni pour un refus. **Jamais exécutée contre la vraie API** : à la première activation, faire un essai réel (modèle `claude-haiku-5-5`, `thinking: disabled` + `effort: low` à confirmer par l'API).
- **Brique** `brique/naim.js` (copie prévue dans `rayanem-dev/lib/naim/`).

## 4. Ce qu'il faut du propriétaire (fait : DNS, FTP, branche `main`)
1. **DNS + certificat** : sous-domaine `naim.jawladev.com` (dossier web dédié).
2. **Secrets GitHub** du dépôt `naim` : `FTP_USERNAME`, `FTP_PASSWORD` ; **variable** `FTP_DIR` (dossier du sous-domaine, **sans valeur par défaut**).
3. **Fusionner la branche** `claude/jolly-curie-q4q7hc` dans `main` : la relecture quotidienne (tâche planifiée) ne tourne que sur la branche par défaut. Le déploiement part déjà de cette branche.
4. Facultatif plus tard : secret `ADMIN_PASSWORD` (le même que la vitrine) pour ouvrir le détail des statistiques à son panneau.
Rien d'autre : **pas de clé d'API en phase 1**.

## 5. À transmettre aux autres sessions
- **Sessions des applications** : publier `https://<nom>.jawladev.com/naim-kb.json` selon `docs/CONTRAT-NAIM-KB.md` (généré depuis la source de l'aide, même version que `version.json`, sans chapitre éditeur), puis intégrer la brique (`Naim.monter({ app: '<nom>' })`).
- **Session de la vitrine** : intégrer la brique en mode vitrine ; autoriser `connect-src https://naim.jawladev.com` si une CSP existe ; préremplir le formulaire avec `?naim=<question>` (300 caractères, texte brut) ; brancher le tableau « sans réponse » sur `https://naim.jawladev.com/api/stats?t=<jeton>` (jeton = `hash_hmac('sha256','naim-stats', hash('sha256','jd-doc-link|'.ADMIN_PASSWORD))`) ; relire les textes publiés qui alimentent la base (voir §6).

## 6. Observations sur le contenu de la vitrine (à traiter par sa session)
- La conclusion de la fiche Pompa parle encore de « Google (Apps Script) ou PHP/MySQL » et d'un « essai gratuit de 24 h » : déjà signalé comme périmé dans la passation de la vitrine ; Naïm répète ce que la vitrine publie.
- Les phrases de présentation d'Insaat n'ont pas de `outro` ; sans incidence.

## 7. Tests (`sh tests/lancer.sh`)
`tests/moteur.test.php` (89 : normalisation, garde-fous, CORS, ingestion avec 16 passages interdits, bases du dépôt, limites, vie privée, phase 2 avec faux serveur `tests/faux-claude.php`), `tests/rejouer.php` + `tests/questions/<appli>.json` (44 questions vitrine : passage attendu et source, refus prix / interne / injection, sans réponse), `tests/api.test.php` (15), `tests/traductions.test.js` (277), `tests/navigateur.js` (294 : FR / EN / AR × clair / sombre × ordinateur / téléphone × mode vitrine / application, zéro erreur JavaScript, zéro défilement horizontal, clavier, injection HTML neutralisée). Captures : `docs/captures/`.

## 8. Mesures
`GET /api/stats?jours=30` : par application, total, répondu, sans réponse, refus, taux de réponse, temps moyen, langues. Avec jeton : questions sans réponse regroupées (masquées, tronquées, jamais d'e-mail ni de numéro) et dépenses (phase 2).

## 9. Pièges
- `_data/` (cache, limites, journal, sel) est créé à l'exécution dans le dossier du site et fermé par `.htaccess` ; le déploiement l'exclut. Un déploiement ne l'efface pas.
- Les réécritures d'`.htaccess` (`/api/ask` → `api/index.php`) ne sont testées qu'avec le routeur d'essai de PHP, pas sur un vrai Apache / LiteSpeed : vérifier `https://naim.jawladev.com/api/sante` après la première publication.
- Aucune vraie requête vers jawladev.com n'est possible depuis la session de développement (proxy) : la relecture quotidienne n'a été essayée qu'avec des fichiers locaux (`--depuis`).

## Décisions et registre (24/12/2026, via la session JawlaDev)
- **Naïm = front-office uniquement** (aide aux clients et visiteurs, lecture seule, `naim-kb.json`, file des questions sans réponse). Pas de mode administrateur : le back-office reste la session JawlaDev et la console.
- **Applications à venir** (pas encore dans `config/apps.json`, faute d'adresse publiée) : Tamwin (ex-Horeca ; la clé `horeca` reste jusqu'à `tamwin.jawladev.com`, puis changer le nom affiché), Nadi, Lamsa, Sila, Madar, Masar, Jard. Pour chacune : adresse, e-mail d'aide, `version.json` + `naim-kb.json` (contrat `docs/CONTRAT-NAIM-KB.md`).
- **Domino** : Aide / Règles seulement, jamais en partie : pas de base, renvoi vers le lien.
- **Jard** (inventaire et stock, pas encore publiée) : ajoutée à `config/apps.json` le 25/12 ; sa base arrivera à la relecture quand `jard.jawladev.com/naim-kb.json` sera publié.
- **Insaat** : `naim-kb.json` illisible ; **Jana** : à ajouter quand son `naim-kb.json` est publié.
- Lacunes d'aide transmises : `docs/LACUNES-DOCUMENTATION.md`.
