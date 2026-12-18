# Notes du binôme

**Binôme :** Aina Mahay RAHARINJANAHARY (A) et Mikoja Valiavo RAMANAMIHANTA(B)
**Groupe B/ classe :P18**

## Répartition du travail

| Niveau | Personne A | Personne B |
|---|---|---|
| 1 |R1,R3,R4|R2|
| 2 |R5,R6,R7|R8,R9,R10,R11,R12|
| 3 |R13,R14|R15|

## Architecture choisie

Classes créées dans `src/` et rôle de chacune (une ligne par classe).

- `Disponibilite` : vérifie l'existence du bungalow et recherche en SQL les
  réservations confirmées ou les fermetures qui chevauchent la période. Elle
  peut ignorer l'identifiant d'une réservation.
- `RemiseDuree` : calcule la remise R8 en fonction du nombre de nuits et du sous-total
- `RemiseFidelite` : compte les séjours terminés du client et calcule la remise R9
- `TaxeSejour` : calcule la taxe par adulte, limitée aux sept premières nuits
- `Acompte` : calcule le montant à verser en ligne à partir du net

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
| 10 | R9 | Courriel avec majuscules et espaces | Comparer les courriels sans tenir compte de la casse ni des espaces autour. | ` FALY@EXEMPLE.MG ` retrouve les séjours de Faly. |
| 11 | R9 | Au moins 5 séjours terminés | Accorder 8 % si le séjour n'a aucune nuit de haute saison. | Exemple D : Faly reçoit 8 %. |
| 12 | R9 | Une nuit en haute saison | Ne pas appliquer la remise de fidélité, même avec 5 séjours terminés. | Exemple E : aucune remise de fidélité. |
| 13 | R10 | Remises non cumulables | Retenir le taux le plus élevé; en cas d'égalité, garder la remise de durée. | Exemple C : remise de durée de 10 % retenue sur les 8 % de fidélité. |
| 14 | R11 | Séjour de plus de 7 nuits | La taxe est calculée sur 7 nuits maximum | Exemple F : 2 adultes, taxe de 28 000 Ar pour 14 nuits |
| 15 | R11 | Enfants présents | Les enfants ne paient pas la taxe | Exemple D : 3 adultes, taxe de 30 000 Ar pour 5 nuits |
| 16 | R12 | Acompte arrondi au millier supérieur | Arrondir 30 % du net au millier supérieur sans dépasser le net | Exemple A : 612 000 Ar donnent 184 000 Ar |
| 17 | R12 | Arrivée dans moins de 7 jours | Demander le net entier, sans la taxe | Exemple G : acompte égal au net de 2 340 000 Ar |
| 18 | R12 | Arrivée exactement dans 7 jours | Appliquer l'acompte de 30 %, car le net entier n'est exigé qu'à moins de 7 jours | Vérification de la limite à 7 jours |
| 19 | R15 | Deux demandes simultanées pour les mêmes dates | Verrouiller avec `BEGIN IMMEDIATE` avant de vérifier la disponibilité et d'enregistrer | `php concurrence.php` : sans verrou, deux réservations; avec verrou, une seule |

## Table de décision de l'annulation

| Jours avant l'arrivée | Hors haute saison | Haute saison |
|---|---|---|
| 14 ou plus (28 ou plus) | 0 % | 0 % |
| 7 à 13 (14 à 27) | 30 % | 30 % |
| 2 à 6 (4 à 13) | 70 % | 70 % |
| 0 ou 1 (0 à 3), ou dépassé | 100 % | 100 % |

## Réponses aux questions

1. 1. La condition unique de chevauchement de deux séjours :
   `arrivee1 < depart2 AND depart1 > arrivee2`

2. Une arrivée le jour du départ est permise car le jour du départ n'est pas
   une nuit réservée. Par exemple, un client quitte le bungalow le matin et un
   autre peut y entrer après le nettoyage le même jour.

## Bogue le plus instructif

Cinq lignes : le symptôme, la cause, la correction.
