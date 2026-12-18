<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Disponibilite
{
    /** Vérifie la disponibilité et peut ignorer une réservation donnée. */
    public static function verifier(
        PDO $db,
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?int $idReservationIgnoree = null
    ): array {
        $bungalow = $db->prepare('SELECT COUNT(*) FROM bungalow WHERE id = :id');
        $bungalow->execute(['id' => $idBungalow]);
        if ((int) $bungalow->fetchColumn() === 0) {
            return ['Le bungalow demandé n’existe pas.'];
        }

        $sql = <<<'SQL'
            SELECT COUNT(*) FROM (
                SELECT r.id
                FROM reservation r
                WHERE r.id_bungalow = :id_reservation
                  AND r.statut = 'CONFIRMEE'
                  AND r.arrivee < :depart_reservation
                  AND r.depart > :arrivee_reservation
                  AND (:id_ignoree IS NULL OR r.id <> :id_ignoree)
                UNION ALL
                SELECT f.id
                FROM fermeture f
                WHERE f.id_bungalow = :id_fermeture
                  AND f.debut < :depart_fermeture
                  AND f.fin > :arrivee_fermeture
            ) AS periodes_occupees
            SQL;

        $conflits = $db->prepare($sql);
        $conflits->execute([
            'id_reservation' => $idBungalow,
            'depart_reservation' => $depart,
            'arrivee_reservation' => $arrivee,
            'id_ignoree' => $idReservationIgnoree,
            'id_fermeture' => $idBungalow,
            'depart_fermeture' => $depart,
            'arrivee_fermeture' => $arrivee,
        ]);

        if ((int) $conflits->fetchColumn() > 0) {
            return ['Le bungalow est indisponible sur ces dates.'];
        }

        return [];
    }
}
