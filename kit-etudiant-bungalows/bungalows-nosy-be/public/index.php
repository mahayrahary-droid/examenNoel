<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Dates;
use Bungalows\Disponibilite;
use Bungalows\Tarification;
use Bungalows\RemiseDuree;
use Bungalows\RemiseFidelite;
use Bungalows\TaxeSejour;
use Bungalows\Acompte;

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

    $nuitsList = Dates::nuits($s['arrivee'], $s['depart']);
    $nuitsCount = count($nuitsList);

    if ($nuitsCount > 30) {
        $erreurs[] = "Le séjour ne peut pas dépasser 30 nuits.";
    }
    if ($s['adultes'] < 1) {
        $erreurs[] = "Il faut au moins un adulte.";
    }

    $db = Base::ouvrir();
    
    $stmt = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
    $stmt->execute([$s['id_bungalow']]);
    $bungalow = $stmt->fetch();

    if (!$bungalow) {
        $erreurs[] = "Bungalow inexistant.";
    } else {
        $places = (int) ceil($s['adultes'] + $s['enfants'] / 2.0);
        if ($places > (int) $bungalow['capacite']) {
            $erreurs[] = "Capacité insuffisante pour ce bungalow.";
        }
    }

    if (empty($erreurs)) {
        $erreursDispo = Disponibilite::verifier($db, $s['id_bungalow'], $s['arrivee'], $s['depart']);
        foreach ($erreursDispo as $err) {
            $erreurs[] = $err;
        }
    }

    if (empty($erreurs)) {
        $minNuits = Tarification::sejourMinimal($nuitsList);
        if ($nuitsCount < $minNuits) {
            $erreurs[] = "Le séjour minimal requis est de {$minNuits} nuits pour cette période.";
        }
    }

    if (!empty($erreurs)) {
        page([
            'saisie' => $s,
            'resultat' => ['erreurs' => $erreurs, 'lignes' => [], 'detail' => [], 'reservable' => false]
        ]);
        return;
    }

    // Calcul du sous-total, des remises, de la taxe et de l'acompte
    $sousTotal = 0;
    $detail = [];
    $prixBase = (int) $bungalow['prix_base'];

    foreach ($nuitsList as $nuit) {
        [$prixNuit, $calcul] = Tarification::prixNuit($prixBase, $nuit);
        $sousTotal += $prixNuit;
        $detail[] = [$nuit . ' (' . $calcul . ')', $prixNuit];
    }

    $dureeRes = RemiseDuree::calculer($nuitsCount, $sousTotal);
    $fideliteRes = RemiseFidelite::calculer($db, $s['email'], $jour, $nuitsList, $sousTotal);

    // R10: non cumulables, on garde la plus forte. En cas d'égalité, durée.
    if ($fideliteRes['montant'] > $dureeRes['montant']) {
        $remiseNom = "Remise de fidélité ({$fideliteRes['pourcentage']}%)";
        $remiseMontant = $fideliteRes['montant'];
    } elseif ($dureeRes['montant'] > $fideliteRes['montant']) {
        $remiseNom = "Remise de longue durée ({$dureeRes['pourcentage']}%)";
        $remiseMontant = $dureeRes['montant'];
    } else {
        if ($fideliteRes['pourcentage'] >= $dureeRes['pourcentage'] && $fideliteRes['pourcentage'] > 0) {
            $remiseNom = "Remise de fidélité ({$fideliteRes['pourcentage']}%)";
            $remiseMontant = $fideliteRes['montant'];
        } else {
            $remiseNom = "Remise de longue durée ({$dureeRes['pourcentage']}%)";
            $remiseMontant = $dureeRes['montant'];
        }
    }

    $net = $sousTotal - $remiseMontant;
    $taxe = TaxeSejour::calculer($s['adultes'], $nuitsCount);
    $total = $net + $taxe;

    $joursAvantArrivee = Dates::ecartJours($jour, $s['arrivee']);
    $acompte = Acompte::calculer($net, $joursAvantArrivee);

    $lignes = [
        ['Sous-total des nuits', $sousTotal],
    ];
    if ($remiseMontant > 0) {
        $lignes[] = [$remiseNom, -$remiseMontant];
    }
    $lignes[] = ['Net (séjour)', $net];
    $lignes[] = ['Taxe de séjour (sur place)', $taxe];
    $lignes[] = ['Total', $total];
    $lignes[] = ["Acompte exigé (versé)", $acompte];

    page([
        'saisie' => $s,
        'resultat' => [
            'erreurs' => [],
            'lignes' => $lignes,
            'detail' => $detail,
            'reservable' => true
        ]
    ]);
});

Flight::route('POST /reserver', function () {
    $s = demande();
    $jour = jourDuFormulaire();

    $nuitsList = Dates::nuits($s['arrivee'], $s['depart']);
    $nuitsCount = count($nuitsList);

    $db = Base::ouvrir();
    $transactionOuverte = false;
    $indisponible = false;
    try {
        // PDO beginTransaction() ouvre une transaction SQLite différée.
        // BEGIN IMMEDIATE réserve le verrou d'écriture avant toute lecture.
        $db->exec('BEGIN IMMEDIATE');
        $transactionOuverte = true;

        $erreursDispo = Disponibilite::verifier($db, $s['id_bungalow'], $s['arrivee'], $s['depart']);
        if (!empty($erreursDispo)) {
            $db->exec('ROLLBACK');
            $transactionOuverte = false;
            $indisponible = true;
        } else {
            $stmt = $db->prepare('SELECT * FROM bungalow WHERE id = ?');
            $stmt->execute([$s['id_bungalow']]);
            $bungalow = $stmt->fetch();

            $sousTotal = 0;
            $prixBase = (int) $bungalow['prix_base'];
            foreach ($nuitsList as $nuit) {
                [$prixNuit] = Tarification::prixNuit($prixBase, $nuit);
                $sousTotal += $prixNuit;
            }

            $dureeRes = RemiseDuree::calculer($nuitsCount, $sousTotal);
            $fideliteRes = RemiseFidelite::calculer($db, $s['email'], $jour, $nuitsList, $sousTotal);
            $remiseMontant = max($dureeRes['montant'], $fideliteRes['montant']);
            $net = $sousTotal - $remiseMontant;
            $taxe = TaxeSejour::calculer($s['adultes'], $nuitsCount);
            $joursAvantArrivee = Dates::ecartJours($jour, $s['arrivee']);
            $acompte = Acompte::calculer($net, $joursAvantArrivee);
            $creeLe = date('Y-m-d H:i:s');

            $ins = $db->prepare('INSERT INTO reservation (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le) VALUES (?, ?, ?, ?, ?, ?, ?, "CONFIRMEE", ?, ?, ?, ?)');
            $ins->execute([
                $s['id_bungalow'],
                $s['nom_client'],
                $s['email'],
                $s['arrivee'],
                $s['depart'],
                $s['adultes'],
                $s['enfants'],
                $net,
                $taxe,
                $acompte,
                $creeLe
            ]);
            $db->exec('COMMIT');
            $transactionOuverte = false;
        }
    } catch (\Throwable $e) {
        if ($transactionOuverte) {
            $db->exec('ROLLBACK');
        }
        page([
            'saisie' => $s,
            'message' => ['type' => 'erreur', 'texte' => 'Erreur lors de la réservation : ' . $e->getMessage()]
        ]);
        return;
    }

    if ($indisponible) {
        page([
            'saisie' => $s,
            'message' => ['type' => 'erreur', 'texte' => 'Réservation impossible : le bungalow n\'est plus disponible.']
        ]);
        return;
    }

    page([
        'message' => ['type' => 'ok', 'texte' => 'Réservation enregistrée avec succès ! Acompte versé : ' . number_format($acompte, 0, ',', ' ') . ' Ar.']
    ]);
});

Flight::start();
