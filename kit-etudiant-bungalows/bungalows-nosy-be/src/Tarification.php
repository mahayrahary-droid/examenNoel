<?php
declare(strict_types=1);

namespace Bungalows;

final class Tarification
{
    /** Retourne le pourcentage de saison pour une date donnée (format AAAA-MM-JJ). */
    public static function saisonPourDate(string $date): int
    {
        // Extraction du mois et du jour sans l'année pour gérer les périodes cycliques
        $mmjj = substr($date, 5); // MM-JJ

        // Haute saison : 15 juillet au 15 septembre (07-15 à 09-15), et 15 décembre au 5 janvier (12-15 à 01-05)
        if (($mmjj >= '07-15' && $mmjj <= '09-15') || ($mmjj >= '12-15' || $mmjj <= '01-05')) {
            return 150;
        }

        // Moyenne saison : 1er mai au 14 juillet (05-01 à 07-14), et 16 septembre au 30 novembre (09-16 à 11-30)
        if (($mmjj >= '05-01' && $mmjj <= '07-14') || ($mmjj >= '09-16' && $mmjj <= '11-30')) {
            return 120;
        }

        // Basse saison : le reste (6 janvier au 30 avril, 1er au 14 décembre)
        return 100;
    }
}
