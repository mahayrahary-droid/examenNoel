<?php
declare(strict_types=1);

namespace Bungalows;

/** Calcule la taxe de séjour, limitée aux sept premières nuits. */
final class TaxeSejour
{
    public static function calculer(int $adultes, int $nuits): int
    {
        return $adultes * min($nuits, 7) * 2000;
    }
}
