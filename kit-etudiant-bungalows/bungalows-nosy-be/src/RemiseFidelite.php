<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

/** Calcule la remise de fidélité d'un client. */
final class RemiseFidelite
{
    /** Retourne le pourcentage, le montant et le nombre de séjours terminés. */
    public static function calculer(PDO $db, string $email, string $jour, array $nuits, int $sousTotal): array
    {
        $requete = $db->prepare(
            "SELECT COUNT(*) FROM reservation
             WHERE statut = 'CONFIRMEE'
               AND depart <= :jour
               AND UPPER(TRIM(email)) = UPPER(TRIM(:email))"
        );
        $requete->execute(['jour' => $jour, 'email' => $email]);
        $sejoursTermines = (int) $requete->fetchColumn();

        $hauteSaison = false;
        foreach ($nuits as $nuit) {
            if (Tarification::saisonPourDate($nuit) === 150) {
                $hauteSaison = true;
                break;
            }
        }

        $pourcentage = 0;
        if (!$hauteSaison) {
            if ($sejoursTermines >= 5) {
                $pourcentage = 8;
            } elseif ($sejoursTermines >= 2) {
                $pourcentage = 5;
            }
        }

        $montant = intdiv($sousTotal * $pourcentage + 50, 100);

        return [
            'pourcentage' => $pourcentage,
            'montant' => $montant,
            'sejours_termines' => $sejoursTermines,
        ];
    }
}
