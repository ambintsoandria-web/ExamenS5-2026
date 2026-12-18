# Journal de bord individuel

**Nom et prénom :** RANDRIANTSEHENO Tokiniaina
**Numéro étudiant :** ETU004158
**Binôme avec :** ANDRIANJAFINIAINA Mitty Ambinintsoa (ETU003943)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | *(exemple)* 18/12 10h50 | 1 | Contrôle de capacité (R3) | `a1b2c3d` | Vanille 2/5 : refus | Oubli de l'arrondi supérieur, corrigé |
| 1 | 18/12 12h20 | 1 | Vérification de la disponibilité (R2) | `4b2e511` | Vanille : 2 → 4 mars 2027 : refus | |
| 2 | 18/12 13h29 | 2 | Remises (R8, R9, R10) | 48ad3fd | | |
| 3 | 18/12 13h41 | 2 | Taxe et acompte (R11, R12) | 366e955 | | |
| 4 | 18/12 13h41 | 3 | POST /reserver (R15) | 516f751 | | |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | 78af6aa | aucun | |
| 2 | a4d919e | aucun | |
| 3 | | | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | 39e6b50 |
| 2 | `niveau-2` | a4d919e |
| 3 | `niveau-3` | |
