<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

Flight::route('GET /', fn () => page());

Flight::route('POST /devis', function () {
    $s = demande();
    $jour = jourDuFormulaire();
    $erreurs = [];

    // R1: Validation des dates
    $dateJour = Dates::lire($jour);
    $arr = Dates::lire($s['arrivee']);
    $dep = Dates::lire($s['depart']);

    if ($dateJour === null) {
        $erreurs[] = "Date du jour invalide.";
    }
    if ($arr === null || $dep === null) {
        $erreurs[] = "Date d'arrivée ou de départ invalide.";
    } else {
        if ($arr < $dateJour) {
            $erreurs[] = "L'arrivée ne peut pas être dans le passé.";
        }
        if ($dep <= $arr) {
            $erreurs[] = "Le départ doit être strictement après l'arrivée.";
        }
    }

    if (!empty($erreurs)) {
        page([
            'saisie' => $s,
            'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false]
        ]);
        return;
    }

    page([
        'saisie' => $s,
        'resultat' => ['erreurs' => [], 'lignes' => [['Statut', 'Demande acceptable']], 'detail' => [], 'reservable' => true]
    ]);
});

Flight::start();
