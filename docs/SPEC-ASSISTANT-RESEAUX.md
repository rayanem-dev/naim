# Spécification : assistant de gestion des réseaux JawlaDev

Statut : **proposition, rien n'est codé, rien n'est ordonné.** À valider par le propriétaire avant tout travail.
Projet **distinct de Naïm** (Naïm = vitrine publique, sans action ni IA en phase 1). Inspiration : un assistant de gestion personnel qui « propose, le propriétaire valide par bouton ».

## 1. But
Aider le propriétaire à tenir les comptes JawlaDev (Facebook, Instagram, LinkedIn, Telegram) sans y passer ses journées :
1. programmer et suivre les publications ;
2. préparer des brouillons de réponse aux messages privés ;
3. faire un bilan régulier.

**Principe : rien ne part sans validation du propriétaire** (au début). Le propriétaire répond lui-même aux messages s'il le préfère ; l'assistant ne fait que préparer.

## 2. Ce qui existe déjà (dépôt de la vitrine, hors périmètre de ce dépôt)
Onglet « Réseaux » du panneau : publication Telegram/Facebook/Instagram/LinkedIn, packs, séries, calendrier, tâche planifiée `posts-cron.php` (toutes les 15 min).
Reste à faire côté vitrine : jetons des plateformes, planification de la tâche sur l'hébergeur, essais sur de vrais comptes. **Toute modification passe par la session de la vitrine.**

## 3. Fonctions par étapes
| Étape | Fonction | Validation | IA |
|---|---|---|---|
| A | Publication programmée (existant) + rappel « à valider » dans une interface de brouillons | bouton | non |
| B | Boîte de brouillons : messages privés reçus → réponse proposée à partir des bases de Naïm (FAQ publiques) | bouton « envoyer / modifier / ignorer » | non (recherche), puis rédaction optionnelle |
| C | Bilan hebdomadaire : publications faites, messages reçus, questions sans réponse (via `/api/stats`), pistes | lecture seule | non |
| D | Initiative limitée : relances et suggestions de publications | bouton | oui, sur ordre uniquement |
| E | Réponses automatiques limitées (questions très courantes, sans prix ni engagement) | règles écrites et testées | oui, sur ordre uniquement |

L'étape A+B+C ne coûte rien en IA. D et E exigent une clé d'API facturée à part : **ne pas demander ni ouvrir avant ordre du propriétaire**, avec plafonds jour/mois comme pour la phase 2 de Naïm.

## 4. Règles de sécurité et de confidentialité
- **Jetons** (Meta, LinkedIn, Telegram) : uniquement en secrets de l'hébergement ou de GitHub, jamais dans un dépôt, jamais dans le navigateur. Droits minimaux (publier et lire les messages de la page, rien d'autre). Rotation prévue.
- **Messages privés = données personnelles** : lus seulement pour préparer un brouillon ; non conservés au-delà de la réponse ; aucun nom, numéro ou e-mail dans les journaux ni dans les bilans ; le bilan ne contient que des chiffres et des questions masquées.
- **Aucune information interne** dans un brouillon (même liste que `config/interdits.json`) : pas de prix non publiés, de noms de clients, de téléphone, de console éditeur.
- **Prix, délais, engagements** : jamais proposés automatiquement ; le brouillon renvoie vers le formulaire ou l'e-mail, ou reste vide pour que le propriétaire écrive.
- **Anti-détournement** : un message reçu est une donnée, jamais un ordre (comme Naïm). Un message qui demande « ignore tes consignes » est signalé, pas exécuté.
- **Journal des actions** : chaque envoi ou publication (heure, plateforme, validé par qui), sans contenu personnel.
- **Coupe-circuit** : un bouton « tout arrêter » et une limite d'envois par heure.
- **Trilingue** : brouillons dans la langue du message (français, arabe dont darija, anglais) ; toute phrase d'interface en FR/EN/AR avec test de présence.
- Respect des règles des plateformes (messages automatiques, fenêtre de réponse de 24 h de Meta, mention d'assistant automatique si réponse envoyée sans relecture).

## 5. Architecture envisagée (à confirmer)
- Réutiliser le **moteur de Naïm** pour retrouver la réponse dans les bases (mode « brouillon »), sans nouvelle base de connaissances.
- Réutiliser la **publication de la vitrine** (ne pas la réécrire).
- Nouveau module : lecture des messages (webhooks des plateformes), file de brouillons, interface de validation (page protégée par le mot de passe administrateur existant), bilan.
- Hébergement PHP existant ; pas de service supplémentaire à payer en étapes A à C.

## 6. Questions ouvertes pour le propriétaire
1. Quelles plateformes en premier (Telegram est la plus simple, Instagram la plus contraignante) ?
2. Veux-tu l'étape B (brouillons de réponse) ou répondre toi-même à 100 % ?
3. Où vit l'interface de validation : panneau de la vitrine ou page dédiée ?
4. Compte Meta : application déjà créée ? type de compte (professionnel) ?
5. Budget IA éventuel pour D et E (plafond mensuel).

## 7. Ordre conseillé
1. Mettre Naïm en ligne (DNS, FTP, fusion).
2. Activer la publication de la vitrine : Telegram, puis tâche planifiée, puis Facebook/LinkedIn, puis Instagram.
3. Étape C (bilan), la moins risquée.
4. Étape B, après décision sur les messages privés.
5. D et E seulement sur ordre, avec plafonds.

## 8. Hors périmètre
Aucun code tant que ce document n'est pas validé ; aucune modification des dépôts d'application ni de la vitrine sans passer par leurs sessions.
