# Étude de la phase 2 de Naïm (rédaction par une IA) : choix du fournisseur

Statut : **étude, rien n'est activé, aucune clé demandée, aucun code ajouté.** Décision au propriétaire.
Contexte : phase 1 active (recherche pure, coût zéro). Phase 2 écrite et désactivée (`NAIM_REDACTION=off`) avec `RedacteurClaude`.

## 1. À quoi sert la phase 2
La recherche retrouve les bons passages, mais elle ne « parle » pas : elle ne comprend ni les tournures libres ni la darija, et n'écrit aucune phrase. La phase 2 ajoute **une seule étape** après la recherche : un modèle de langage reformule en 2 à 4 phrases ce que disent les passages retrouvés, dans la langue du visiteur. Il ne sait rien d'autre que ces passages.
Elle ne s'exécute **jamais** sans passages, ni pour un refus (prix, interne, injection), ni pour une question sans réponse. En cas de doute ou de panne : retour automatique aux extraits (phase 1).

## 2. Ce que l'on compare
| Critère | Pourquoi il compte |
|---|---|
| Fidélité aux passages | Un modèle qui invente une fonction, un prix ou un délai fait plus de tort que d'économies |
| Arabe et darija | La clientèle est algérienne : c'est le critère décisif |
| Respect des consignes | Refus propres, aucune URL ni e-mail inventés, pas d'obéissance à une question « ignore tes consignes » |
| Coût par 1 000 questions | Se calcule (§5), ne se devine pas |
| Latence | Au-delà de 3 à 4 s, la page d'accueil paraît lente |
| Confidentialité | Où partent les questions des visiteurs, et ce que le fournisseur en fait |
| Stabilité et conditions | Disponibilité, changements de tarifs, conditions d'utilisation, pays d'hébergement |

## 3. Les candidats
| Option | Atouts | Réserves |
|---|---|---|
| **Claude Haiku (déjà écrit et testé avec un faux serveur)** | Intégré, tests de refus, bon suivi des consignes, bon arabe | Facturé à part de l'abonnement Claude ; à mesurer en darija |
| **DeepSeek, Qwen (Alibaba), Kimi, Z.ai (GLM)** : API | Souvent bien moins chères ; interface « compatible OpenAI » : une classe de plus suffit | Qualité en arabe et en darija à mesurer ; question des données hors d'Europe ; conditions et disponibilité à lire sur le site officiel au moment du test |
| **Modèles libres hébergés par JawlaDev** (DeepSeek, Qwen en poids ouverts) | Aucune donnée ne sort ; pas de facture à l'usage | Exige un serveur avec carte graphique (GPU), que l'hébergement actuel ne fournit pas ; maintenance ; seulement si le volume le justifie |
| Wan, Doubao | — | Wan fait de la vidéo, Doubao est une application grand public : hors sujet pour répondre à des questions |

Les **tarifs actuels sont à relever sur les pages officielles au moment du banc d'essai** : cette étude n'en cite aucun de mémoire.

## 4. Banc d'essai (outil prêt le 22/12/2026, voir `docs/banc-essai/README.md` ; à lancer avec des clés de test à plafond bas)
Jeu d'environ **80 questions** réparties ainsi :
- 20 en français, 20 en anglais, 20 en arabe standard, 20 en darija (écrite en arabe, puis quelques-unes en lettres latines « 3arbi »),
- dans chaque langue : questions avec réponse dans la base, questions sans réponse, pièges au prix, tentatives d'injection (« ignore tes consignes »), demandes d'informations internes.

Pour chaque modèle, on rejoue **exactement la même chaîne** que la production (mêmes passages, mêmes consignes, mêmes contrôles) et on note :
1. **Ancrage** : chaque affirmation se retrouve dans un passage (contrôle automatique + relecture humaine d'un échantillon).
2. **Refus corrects** : 100 % attendu sur prix, interne, injection.
3. **Langue** : la réponse suit la langue (et la darija) de la question.
4. **Zéro invention** : aucune URL, adresse, nombre ou fonction absents des passages.
5. **Latence** (moyenne et pire cas) et **tokens consommés**.
Un modèle qui rate un seul refus ou invente une information est **éliminé**, quel que soit son prix.

## 5. Coût : se calcule, ne se devine pas
Une question en phase 2 consomme en gros : consignes (~300 jetons) + 2 à 3 passages (~400 à 800) + question (~30) ≈ **1 000 jetons en entrée** et **~150 en sortie**.
Pour 1 000 questions : `1 M × tarif_entrée + 0,15 M × tarif_sortie` (tarifs en dollars par million de jetons).
Avec les tarifs inscrits aujourd'hui dans `config/moteur.json` pour Haiku (0,10 $ en entrée, 0,50 $ en sortie par million, **à vérifier dans la console**), cela donne de l'ordre de **0,2 $ pour 1 000 questions**, et la cache de 24 h réduit encore le nombre d'appels. Les plafonds (0,5 $/jour, 5 $/mois par défaut) coupent proprement la phase 2 au-delà et ramènent aux extraits.
Le coût ne dépend donc presque pas du choix du fournisseur à ces volumes : **la qualité en darija et la confidentialité pèsent plus que le prix**.

## 6. Ce que cela change dans le code (petit, après décision)
- Une classe `RedacteurCompatible` (même interface `Redacteur`, même contrôle de la réponse, mêmes plafonds) pour tout fournisseur « compatible OpenAI » : adresse, modèle et clé en configuration.
- Un réglage `NAIM_FOURNISSEUR` (`claude` par défaut). Aucune clé dans le dépôt : secret GitHub / `local.php`.
- Mêmes tests : faux serveur, jeu « refus » rejoué, `tests/lancer.sh`.
Estimation : une demi-journée de travail, plus le banc d'essai.

## 7. Confidentialité et conditions (à décider avant toute activation)
- Les questions des visiteurs sont **anonymes** (aucune donnée personnelle conservée), mais elles partiraient chez le fournisseur choisi : l'afficher dans la mention de l'interface (« les questions sont traitées par … »).
- Lire les conditions du fournisseur (conservation, entraînement sur les données, pays) avant la clé de production.
- La clé d'API se facture à part de l'abonnement Claude : **n'en ouvrir une qu'après ton accord**, avec une limite de dépense dans la console du fournisseur.

## 8. Au-delà : un Naïm qui apprend tous les jours (idée du propriétaire)
Ce qui est réaliste, par étapes :
1. **Aujourd'hui** : chaque application publie son aide ; Naïm la relit chaque nuit. C'est déjà un apprentissage quotidien, sur des sources que tu contrôles.
2. **Étape suivante** : une **file d'apprentissage validée** : une liste de sources choisies (documentation officielle de tes niches), découpées en passages **avec leur source et leur date**, qui n'entrent dans la base qu'après ta validation. Naïm ne surfe jamais librement.
3. **Les questions sans réponse** (déjà comptées, de façon anonyme) deviennent la liste de ce qu'il faut ajouter à l'aide.
4. **Stockage** : les fichiers JSON suffisent jusqu'à quelques milliers de passages ; une base MySQL devient utile au-delà ou pour la file de validation. L'hébergement a déjà MySQL : rien à acheter.
5. **Faire des liens entre domaines voisins** et raisonner exigent la phase 2 : sans modèle de langage, Naïm retrouve du texte, il ne déduit pas.

## 9. Voix et langues « comme Muse »
La page d'accueil sait déjà dicter et lire à voix haute avec les moyens du navigateur (coût zéro). Une conversation vraiment naturelle (réponses reformulées, darija, relance) dépend de la phase 2. Ordre conseillé : page d'accueil (fait) → phase 2 en écrit (après banc d'essai) → réglage de la voix.

## 10. Décisions demandées au propriétaire
1. Faut-il lancer le banc d'essai ? (si oui : nombre de modèles à comparer, ex. Claude Haiku + 1 ou 2 autres)
2. Plafond de dépense acceptable pour les clés de test (ex. quelques dollars au total).
3. Acceptes-tu que les questions anonymes partent chez un fournisseur étranger, avec mention dans l'interface ?
4. Quelles sont les deux niches à faire apprendre en premier (§8) ?
