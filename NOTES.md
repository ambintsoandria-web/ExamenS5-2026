# Notes du binôme

**Binôme :** ANDRIANJAFINIAINA Mitty Ambinintsoa (A) et RANDRIANTSEHENO Tokiniaina (B)
**Groupe / classe :** P18A

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | R1, R3, R4 | R2 |
| 2 | | |
| 3 | | |

## Architecture choisie

- `Base.php` : ouvre la connexion SQLite, initialise les tables et les données de démonstration, et installe le déclencheur contre les chevauchements.
- `Dates.php` : vérifie les dates, calcule les écarts en jours et fournit la liste des nuits d'un séjour.
- `Validation.php` : contrôle les dates, la durée du séjour, la présence d'un adulte et la capacité du bungalow.
- `Tarification.php` : détermine la saison, applique la majoration du vendredi et du samedi, calcule le sous-total des nuits et le séjour minimal.
- `Reservation.php` : recherche les conflits et les fermetures, calcule les remises, la taxe et l'acompte, valide la demande et enregistre une réservation.
- `Annulation.php` : calcule la pénalité, le remboursement et le reste dû, contrôle les refus d'annulation et enregistre le statut `ANNULEE`.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R1 | Arrivée le 30 février 2027. | Refuser une date qui n'existe pas. | Appel PHP à `Validation::validerDate('2027-02-30', '2027-03-04', '2026-12-18')` : erreur de date obtenue. |
| 2 | R1 | Arrivée le jour même : 18 décembre 2026, départ le 20. | Accepter les dates : l'arrivée aujourd'hui est autorisée. | Appel à `Validation::validerDate` avec le jour simulé `2026-12-18` : aucune erreur. |
| 3 | R1 | Arrivée et départ le 10 février 2027. | Refuser : le départ doit être strictement après l'arrivée. | Appel à `Validation::validerDate` : une erreur obtenue. |
| 4 | R3 | Vanille, capacité 4 : 2 adultes et 5 enfants. | Refuser : les enfants occupent 3 places, soit 5 places au total. Avec 4 enfants, accepter la capacité. | Appels à `Validation::validerCapacite(2, 5, 4)` et `(2, 4, 4)` : refus puis aucune erreur. |
| 5 | R4 | Séjour du 10 février au 12 mars 2027, puis au 13 mars. | Accepter 30 nuits, refuser 31 nuits. | Appels à `Validation::validerDate`, jour simulé `2026-12-18` : aucune erreur pour 30 nuits, erreur pour 31. |
| 6 | R6 | Une nuit le vendredi 5 février 2027, puis le dimanche 7 février ; base 180 000 Ar. | Majorer le vendredi, pas le dimanche. | Appels à `Tarification::total` pour chaque nuit : 216 000 Ar le vendredi et 180 000 Ar le dimanche. |
| 7 | R7 | Séjour du 23 au 25 décembre 2027, puis du 20 au 24 décembre. | Exiger 5 nuits dans le premier cas ; 3 dans le second, car la nuit du départ est exclue. | Appels à `Tarification::minimumNuits` : résultats 5 et 3. |
| 8 | R13, R14 | Annulation 13 jours avant l'arrivée, pour un net de 100 000 Ar. | Pénalité de 30 000 Ar hors haute saison et de 70 000 Ar en haute saison. | Appels à `Annulation::penalite(100000, 13, false)` puis avec `true` : montants attendus obtenus. |
| 9 | R13 | Annuler une réservation déjà annulée. | Refuser la deuxième annulation. | Base SQLite en mémoire avec les données de démonstration : annulation de la réservation 3 au 3 janvier 2027, puis deuxième tentative au 4 janvier ; refus obtenu. |

Ces vérifications portent sur les méthodes PHP appelées directement ; elles ne constituent pas une validation complète des routes et de l'affichage du site.

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 jours ou plus (28 ou plus en haute saison) | 0 % | 0 % |
| 7 à 13 jours (14 à 27 en haute saison) | 30 % | 30 % |
| 2 à 6 jours (4 à 13 en haute saison) | 70 % | 70 % |
| Moins de 2 jours (moins de 4 en haute saison), arrivée dépassée comprise | 100 % | 100 % |

R13 utilise les seuils hors haute saison. Le doublement des seuils relève de R14.

## Réponses aux questions

1. Deux périodes se chevauchent si: `date_debut_1 < date_fin_2 && date_debut_2 < date_fin_1`
2. La disponibilité doit accepter une arrivée le jour d’un départ, car le client part souvent le matin, et le nouveau arrive souvent l’après midi.
3. « non cumulable »: on ne peut pas avoir 2 remises. « non applicable »: il ne reçoit pas la remise car les conditions ne sont pas satisfaites.
4. 14 nuits * 2 000 Ar/nuit = 28 000 Ar
5. Les pénalités sont différentes selon la saison.
6. Elle perd le client et les sommes d’argent qu’elle avait déjà gagné.
7. `BEGIN IMMEDIATE` empêche 2 écritures en même temps.
Client A                    Base de données                    Client B
   |                              |                                |
   |--- BEGIN IMMEDIATE --------->|                                |
   |<------ Verrou obtenu --------|                                |
   |                              |<--- BEGIN IMMEDIATE -----------|
   |                              |------ Attente ---------------->|
   |                              |                                |
   |--- Vérifier disponibilité -->|                                |
   |<------ Libre ----------|                                      |
   |                              |                                |
   |--- Insérer réservation ----->|                                |
   |--- COMMIT ------------------>|                                |
   |                              |                                |
   |                              |<--- Transaction autorisée -----|
   |                              |--- Vérifier disponibilité ---->|
   |                              |--- déjà occupée -------------->|

### Question bonus : le déclencheur remplace-t-il BEGIN IMMEDIATE ?

Non. Le déclencheur refuse une insertion en conflit, même si elle contourne le code PHP.
`BEGIN IMMEDIATE` verrouille les écritures dès le début de la transaction : la vérification
de disponibilité et l'insertion restent ensemble, sans qu'un autre client réserve entre les deux.
Le déclencheur protège l'insertion ; la transaction protège l'ensemble des opérations et reste exigée par R15.
La démonstration avec deux INSERT directs se lance avec `php bonus-test.php`.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
