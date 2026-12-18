# Journal de bord individuel

**Nom et prénom :** ANDRIANJAFINIAINA Mitty Ambinintsoa
**Numéro étudiant :** ETU003943
**Binôme avec :** RANDRIANTSEHENO Tokiniaina (ETU004158)

## Mode d'emploi

1. Copiez ce modèle sous le nom `journal-ETU` suivi de **votre** numéro, par exemple `journal/journal-ETU1234.md`. Chaque personne du binôme tient **son propre** journal : deux fichiers, aucun conflit à la fusion.
2. Remplissez-le **au fil du travail**, une ligne par commit important (au moins un par tâche, et un par relecture croisée).
3. Le hash s'obtient avec `git log --oneline` : recopiez les 7 premiers caractères du commit qui contient le travail décrit. Il n'est connu qu'après le commit : ajoutez-le au journal, puis validez le journal dans le commit suivant.
4. Validez et poussez le fichier avec le reste (`git push`) : il fait partie du dépôt public.

Messages de commit : une phrase courte en français, à l'infinitif ou au nom. Exemple : `Ajout du contrôle de capacité`.

## Journal

| N° | Date et heure | Niveau | Tâche réalisée | Hash du commit | Jeu d'essai vérifié | Remarque |
|---|---|---|---|---|---|---|
| 0 | 18/12 11h38 | 1 | Controle des dates | 41b72f6 | Arrivée : 27/12 et départ : 28/12, refus | Création de la classe Validation |
| 1 | 18/12 11h56 | 1 | Controle de la capacité | 36f6b97 | 2 adultes et 1 enfant, refus pour Vanille | Implémentation de la méthode validerCapacite |
| 2 | 18/12 12h07 | 1 | Ajout du controle du nombre de nuits et 1 adulte minimum | 78af6aa | 18/12/2026 à 18/03/2026 refus |Ajout du contrôle du nombre de nuits et 1 adulte minimum |
| 3 | 18/12 13h00 | 2 | Calcul du prix total avec saisons | e715516 | 18/12/2026 à 18/03/2026, 2 adultes et 1 enfant | Implémentation de la méthode calculerPrixTotal avec la saison |
| 4 | 18/12 13h13 | 2 | Tarifs du weekend| c648038 | 18/12/2026 à 18/03/2026, 2 adultes et 1 enfant | Calcul du prix ajout de la disivion par 10000 |
| 5 | 18/12 14h00 | 2 | Séjour minimal| b63b64c |  24 → 27 décembre 2027 : refus (5 nuits minimum)  | Mise en place de la fonction MinimumNuits |
| 6 | 18/12 14h18 | 1 | Correction logique | 79d906d |  | Correction fonction valdiation Date |
| 7 | 18/12 14h56 | 3 | Ajout de pénalité | e41c816 |  24 → 27 décembre 2027 : refus (5 nuits minimum)  | Mise en place de la fonction MinimumNuits |
| 8 | 18/12 15h54 | 3 | Ajout du doublage des coefficients en hautes saisons | 55d546e |  24 → 27 décembre 2027 : refus (5 nuits minimum)  | Mise en place de la fonction MinimumNuits |
| 7 | 18/12 14h56 | bonus | Ajout du script sql trigger | e41c816 |  24 → 27 décembre 2027 : refus (5 nuits minimum)  | Mise en place de la fonction MinimumNuits |

## Relectures croisées

À la fin de chaque niveau, relisez le code de votre binôme et notez ici une remarque.

| Niveau | Hash relu | Remarque faite à l'autre | Suite donnée (hash) |
|---|---|---|---|
| 1 | aeb75cd | Aucun | |
| 2 | 0c46832 | Aucun | |
| 3 | a35c567 | Aucun | |
| 3 | 4b2e511 | Aucun | |
| 4 | 39e6b50 | Aucun | |
| 5 | 77f65ae | Aucun | |
| 6 | fea5bcb | Aucun | |
| 7 | a75fd8a | Aucun | |
| 8 | 48ad3fd | Aucun | |
| 9 | d9bb6ea | Aucun | |
| 10 | 366e955 | Aucun | |
| 11 | 31a8b57 | Aucun | |

## Étiquettes de fin de niveau posées par moi

| Niveau | Étiquette Git | Hash |
|---|---|---|
| 1 | `niveau-1` | |
| 2 | `niveau-2` | |
| 3 | `niveau-3` | |
