# Lacunes constatées dans l'aide publiée des applications (23/12/2026)

Relevé fait en interrogeant Naïm avec des formulations libres : quand il répond « Je n'ai pas cette information », c'est que **l'aide publiée de l'application ne le dit pas**, pas que Naïm cherche mal. À transmettre aux sessions des applications (elles seules modifient leur aide et leur `naim-kb.json`).

| Application | Question sans réponse | Constat |
|---|---|---|
| Darsy+ | « Comment ajouter un élève ? » | l'aide publiée ne décrit que « Commencer : l'essentiel » ; ajout d'un élève, paiements, rappels sont à détailler |
| Mahd | « Comment pointer la présence d'un enfant avec le QR code ? » | aucun passage de l'aide ne parle du QR code (seule la vitrine en parle) |
| Insaat | — | `naim-kb.json` illisible (JSON invalide) : aucune base |
| Domino | — | `naim-kb.json` pas encore publié |
| Jana | — | pas dans `config/apps.json` (décision du propriétaire) ; base à ouvrir si l'application publie `naim-kb.json` |

Couverture mesurée (`php tools/auditer.php`) : chaque rubrique publiée est retrouvée dans les 3 premiers résultats par son titre, en français, anglais et arabe (95 à 100 % selon l'application ; les rares ratés sont des titres contenant « prix » ou « coût », volontairement refusés). Le catalogue de ce que Naïm sait de chaque application est dans `docs/CATALOGUE-APPLICATIONS.md` (régénéré par la même commande avec `--catalogue=`).
