<?php
declare(strict_types=1);

namespace Bungalows;

use DateTimeImmutable;

final class Tarification
{
    /** Retourne le pourcentage de saison pour une date donnée (format AAAA-MM-JJ). */
    public static function saisonPourDate(string $date): int
    {
        $mmjj = substr($date, 5); // MM-JJ

        // Haute saison : 15 juillet au 15 septembre (07-15 à 09-15), et 15 décembre au 5 janvier (12-15 à 01-05)
        if (($mmjj >= '07-15' && $mmjj <= '09-15') || ($mmjj >= '12-15' || $mmjj <= '01-05')) {
            return 150;
        }

        // Moyenne saison : 1er mai au 14 juillet (05-01 à 07-14), et 16 septembre au 30 novembre (09-16 à 11-30)
        if (($mmjj >= '05-01' && $mmjj <= '07-14') || ($mmjj >= '09-16' && $mmjj <= '11-30')) {
            return 120;
        }

        // Basse saison : le reste
        return 100;
    }

    /** Vérifie si une date est un week-end (vendredi ou samedi soir). */
    public static function estWeekend(string $date): bool
    {
        $dt = new DateTimeImmutable($date);
        $jourSemaine = (int) $dt->format('N'); // 5 = vendredi, 6 = samedi, 7 = dimanche
        return $jourSemaine === 5 || $jourSemaine === 6;
    }

    /** Calcule le prix d'une nuit avec saison et week-end (R6). */
    public static function prixNuit(int $prixBase, string $date): array
    {
        $saison = self::saisonPourDate($date);
        $weekend = self::estWeekend($date) ? 120 : 100;

        $valeur = $prixBase * $saison * $weekend;
        $prix = (int) floor(($valeur + 5000) / 10000);

        $libelleSaison = $saison === 150 ? 'haute (150%)' : ($saison === 120 ? 'moyenne (120%)' : 'basse (100%)');
        $libelleWE = $weekend === 120 ? ' + WE (+20%)' : '';
        $calcul = "{$prixBase} Ar × {$libelleSaison}{$libelleWE}";

        return [$prix, $calcul];
    }

    /** Calcule le séjour minimal requis en nuits (R7). */
    public static function sejourMinimal(array $nuits): int
    {
        $min = 1;
        foreach ($nuits as $nuit) {
            $mmjj = substr($nuit, 5);
            // Entre le 24 décembre et le 1er janvier (inclus) : 12-24 à 12-31 ou 01-01
            if (($mmjj >= '12-24' && $mmjj <= '12-31') || $mmjj === '01-01') {
                $min = max($min, 5);
            }
            // Sinon si au moins une nuit est de haute saison : 3 nuits
            if (self::saisonPourDate($nuit) === 150) {
                $min = max($min, 3);
            }
        }
        return $min;
    }
}
