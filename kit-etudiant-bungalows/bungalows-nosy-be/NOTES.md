# Notes du binôme

**Binôme :** Prénom NOM (A) et Prénom NOM (B)
**Groupe / classe :**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 | | |
| 2 | | |
| 3 | | |

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

- `Disponibilite` : vérifie l'existence du bungalow et recherche en SQL les
  réservations confirmées ou les fermetures qui chevauchent la période. Elle
  peut ignorer l'identifiant d'une réservation.
- `RemiseDuree` : calcule la remise R8 en fonction du nombre de nuits et du sous-total.

## Cas limites repérés (au moins 5)

| N° | Exigence | Cas limite | Décision prise | Comment vérifié |
|---|---|---|---|---|
| 1 | R2 | Arrivée le jour du départ précédent | Périodes compatibles : le jour du départ n'est pas une nuit du séjour précédent. | Essai Ylang 14 → 16 janvier après un départ le 14 : disponible. |
| 2 | R2 | Une seule nuit commune | Refuser si `arriveeExistante < departDemande` et `departExistante > arriveeDemande`. | Essai Ylang 13 → 15 janvier face au séjour 10 → 14 : refusé. |
| 3 | R2 | Réservation annulée | Elle ne bloque pas le bungalow : seules les lignes `CONFIRMEE` sont comptées. | Essai sur une ligne `ANNULEE` : disponible. |
| 4 | R2 | Période de fermeture | La fermeture utilise les mêmes bornes de chevauchement que les réservations. | Vanille 2 → 4 mars refusé; 27 février → 1er mars accepté. |
| 5 | R2 | Modification d'un séjour | L'identifiant fourni est exclu du comptage des réservations en conflit. | Vérification avec l'identifiant de la réservation ignorée : disponible. |
| 6 | R2 | Identifiant de bungalow inconnu | Retourner un refus explicite sans rechercher les périodes. | Essai avec l'identifiant 99 : refusé. |
| 7 | R8 | Séjour sous le seuil | Aucune remise avant 7 nuits. | 6 nuits : 0 %. |
| 8 | R8 | Seuils de durée | 7 nuits donnent 10 %; 14 nuits donnent 15 %. | Essais aux seuils de 7 et 14 nuits. |
| 9 | R8 | Remise avec demi-ariary | Arrondir au plus proche, 0,5 vers le haut, avec des entiers. | Sous-total 1 005 Ar à 10 % : remise 101 Ar. |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| | | |

## Réponses aux questions

1. 
2. Une arrivée le jour du départ est permise car le jour du départ n'est pas
   une nuit réservée. Par exemple, un client quitte le bungalow le matin et un
   autre peut y entrer après le nettoyage le même jour.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
