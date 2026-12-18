<?php
declare(strict_types=1);

namespace Bungalows;

final class Annulation
{
    /** Calcule la pénalité d'annulation (R13, R14). */
    public static function penalite(int $net, int $joursAvant, bool $arriveeHauteSaison): int
    {
        // En haute saison (nuit d'arrivée en haute saison), les seuils sont doublés.
        $seuil2 = $arriveeHauteSaison ? 28 : 14;
        $seuil1 = $arriveeHauteSaison ? 14 : 7;
        $seuil0 = $arriveeHauteSaison ? 4 : 2;

        $pourcentage = 0;
        if ($joursAvant >= $seuil2) {
            $pourcentage = 0;
        } elseif ($joursAvant >= $seuil1) {
            $pourcentage = 30;
        } elseif ($joursAvant >= $seuil0) {
            $pourcentage = 70;
        } else {
            $pourcentage = 100;
        }

        // Pénalité arrondie à l'ariary le plus proche (0,5 vers le haut) : (net * % + 50) / 100
        return (int) floor(($net * $pourcentage + 50) / 100);
    }
}
