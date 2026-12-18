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

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | | | | |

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
