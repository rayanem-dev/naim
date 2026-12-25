# naim — brique d'interface de l'assistant Naïm (نعيم)

Bouton flottant + panneau de questions pour l'assistant automatique de JawlaDev. **Un seul fichier `naim.js`** (style inclus), sans dépendance, à copier tel quel dans chaque projet (même esprit que `basdepage`). Le moteur est `https://naim.jawladev.com/` (dépôt `rayanem-dev/naim`).

## Intégration (2 étapes)
1. Copier `naim.js` à côté de la page, et charger après `basdepage.js` : `<script src="naim.js"></script>`
2. Monter :
```js
// Vitrine (jawladev.com) : conseiller commercial
Naim.monter({ app: 'vitrine' });
// Application : aide à l'utilisation, base de CETTE application seulement
Naim.monter({ app: 'sijil' });      // siraj, sijil, darsy, horeca, boutika, pompa, insaat, mahd, domino, jard
```
La **langue** (`<html lang>`), la **direction** (arabe de droite à gauche) et le **thème** (`<html data-theme>`) sont repris de `basdepage` et suivis en direct (rien à brancher dans `surLangue`). Les couleurs reprennent `--bdp-accent`, `--bdp-card`, `--bdp-ink`… si elles existent (sinon bleu et orange du logo Naïm).

## Options
| Option | Rôle | Défaut |
|---|---|---|
| `app` | `'vitrine'` ou le nom de l'application | `vitrine` |
| `nomApp` | nom affiché dans l'accueil du mode application | nom de l'application |
| `api` | adresse du moteur | `https://naim.jawladev.com/api/ask` |
| `langue` | forcer la langue (`fr`, `en`, `ar`) | vide : suit `<html lang>` |
| `position` | `'gauche'` ou `'droite'` (le bas de droite est occupé par les sélecteurs de `basdepage`) | `gauche` |
| `suggestions` | questions d'exemple ; `[]` = aucune | exemples en mode vitrine, aucune en mode application |
| `cible` | élément ou sélecteur où ajouter la brique | `<body>` |
| `ouvert` | ouvrir le panneau au chargement | non |
| `surAction(type, url)` | appelée au clic sur « Essayer gratuitement » (`essai`, vers `https://jawladev.com/#<appli>/essai`), `ouvrir`, `formulaire` ; retourner `false` pour garder la main | — |

Méthodes : `Naim.ouvrir()`, `Naim.fermer()`, `Naim.demander('question')`, `Naim.maj({...})`, `Naim.detruire()`.

## Ce qu'il affiche
**Phase 1 (coût zéro)** : des cartes « titre + extrait + Lire la suite » : le texte publié de l'aide, jamais une phrase générée. Sans réponse, un refus (prix, demande interne, détournement) ou une erreur : le message du moteur puis « Écrire à `<nom>@jawladev.com` » et « Ouvrir le formulaire » (question préremplie). Mode vitrine : boutons « Essayer la démo », « Demander une évaluation gratuite », « Ouvrir l'application », « Contacter l'équipe » sous la carte de l'application concernée. **Phase 2** (désactivée) : une réponse courte rédigée au-dessus des cartes, avec ses sources.

## Règles
- Aucun `innerHTML` avec des données : tout est du texte ; seules les adresses `https` vers `*.jawladev.com` (et `mailto:` de l'équipe) deviennent des liens.
- Mention « Assistant automatique » dans l'en-tête et sous le champ ; question limitée à 300 caractères ; aucune conversation conservée (mémoire de la page), aucun cookie, aucun stockage.
- Clavier : Tab jusqu'au bouton, Entrée ouvre et place le curseur dans le champ, Entrée envoie, Échap ferme et rend le focus au bouton.
- Toute phrase existe en FR / EN / AR (test `tests/traductions.test.js` du dépôt `naim`).
- Le design est validé par le propriétaire : ne pas le modifier sans demande.

## À prévoir côté hôte
- Si la page a une politique de contenu (CSP) : autoriser `connect-src https://naim.jawladev.com`.
- Mettre à jour la copie quand `version.json` de la brique augmente (la source est `brique/naim.js` du dépôt `naim`, copiée ici).
- Vérifier : `node --check naim.js`, ouvrir `demo.html` (clair / sombre / arabe).
