<?php
declare(strict_types=1);

namespace Bungalows;

/** Calcule l'acompte en ligne à partir du net. */
final class Acompte
{
    public static function calculer(int $net, int $joursAvantArrivee): int
    {
        if ($joursAvantArrivee < 7) {
            return $net;
        }

        $milliers = intdiv($net * 30 + 99999, 100000);
        return min($net, $milliers * 1000);
    }
}
