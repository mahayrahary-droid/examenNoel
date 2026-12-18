# Journal d'usage de l'IA individuel

**Nom et prénom :** RAMANAMIHANTA Mikoja Valiavo  
**Numéro étudiant :** ETU003923  
**Binôme avec :** RAHARINJANAHARY Aina Mahay (ETU004128)

## Journal

| N° | Heure | Outil et modèle | Demande (résumé en une phrase) | Réponse : gardée, modifiée ou rejetée | Vos modifications | Vérification faite (jeu d'essai, relecture) | Hash du commit |
|---|---|---|---|---|---|---|---|
| 1 | 18/12/2026 11h30 | Codex, GPT-6 | Comprendre et mettre en place le contrôle de disponibilité R2. | Aide utilisée comme point de départ, puis relue. | J'ai relu la condition de chevauchement et le contrôle SQL pour pouvoir expliquer leur rôle. | Contrôle PHP et essais SQLite en mémoire sur les cas de chevauchement, fermeture et réservation ignorée. | `f17aff0` |
| 2 | 18/12/2026 13h22 | Codex, GPT-6 | Explication de la remise des longs séjours | Modifiée | J'ai adapté la condition dans le code | Essais PHP sur 6, 7 et 14 nuits et sur l'arrondi | `92ca53b` |
| 3 | 18/12/2026 13h39 | Codex, GPT-6 | Comprendre la remise de fidélité | Modifiée | La remise de fidélité est affichée dans le devis | Exemples D, D2, C et E vérifiés dans l'application | `710cfea` |
| 4 | 18/12/2026 14h10 | Codex, GPT-6 | Comparer les remises de durée et de fidélité | Modifiée | Une seule remise est affichée selon le taux le plus élevé | Exemples C et D vérifiés dans l'application | `68cde3c` |
| 5 | 18/12/2026 14h27 | Codex, GPT-6 | Calcul de la taxe de séjour | Modifiée | La taxe est ajoutée après le net des nuits | Exemples F et D vérifiés en PHP | `a35f844` |
| 6 | 18/12/2026 14h50 | Codex, GPT-6 | Calcul de l'acompte en ligne | Modifiée | L'acompte est ajouté au devis à partir du net | Exemples A et G et limite des 7 jours vérifiés | `95c89b7` |
| 7 | 18/12/2026 16h07 | Codex, GPT-6 | Sécuriser l'enregistrement contre deux réservations simultanées (R15) | Modifiée | Début de transaction `BEGIN IMMEDIATE` avant le contrôle; vérification et insertion sous le même verrou | `php concurrence.php` : deux confirmations sans verrou, une seule avec verrou; syntaxe PHP vérifiée | `6c252f1` |

## Bilan personnel

1. L'IA m'a aidé à comprendre certains calculs et contrôles du projet, j'ai relu et adapté les propositions avant de les utiliser
2. J'ai mieux compris le calcul des remises, de la taxe de séjour et de l'acompte en ligne, ainsi que leur ordre d'application dans le devis
3. J'ai compris l'importance des transactions SQLite pour éviter les réservations simultanées d'un même logement


## Déclaration

- [x] Cet échange ayant influencé le code et les notes est déclaré.
- [] Je peux expliquer l'ensemble du code livré.
