<?php
declare(strict_types=1);

namespace Bungalows;

/** Calcule la remise accordée selon la durée du séjour. */
final class RemiseDuree
{
    /** Retourne le pourcentage et le montant de la remise en ariary. */
    public static function calculer(int $nuits, int $sousTotal): array
    {
        if ($nuits >= 14) {
            $pourcentage = 15;
        } elseif ($nuits >= 7) {
            $pourcentage = 10;
        } else {
            $pourcentage = 0;
        }

        $montant = intdiv($sousTotal * $pourcentage + 50, 100);

        return [
            'pourcentage' => $pourcentage,
            'montant' => $montant,
        ];
    }
}
