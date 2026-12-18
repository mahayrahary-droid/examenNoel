<?php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

use Bungalows\Disponibilite;

const ID_BUNGALOW_TEST = 1;
const ARRIVEE_TEST = '2027-02-10';
const DEPART_TEST = '2027-02-13';

function ouvrirConnexion(string $chemin): PDO
{
    $db = new PDO('sqlite:' . $chemin);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('PRAGMA foreign_keys = ON');
    return $db;
}

function exiger(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function insererReservation(PDO $db, string $client): void
{
    $stmt = $db->prepare(
        'INSERT INTO reservation
            (id_bungalow, nom_client, email, arrivee, depart, adultes, enfants, statut, net, taxe, verse, cree_le)
         VALUES (?, ?, ?, ?, ?, 2, 0, "CONFIRMEE", 300000, 12000, 90000, ?)'
    );
    $stmt->execute([
        ID_BUNGALOW_TEST,
        $client,
        strtolower(str_replace(' ', '.', $client)) . '@example.test',
        ARRIVEE_TEST,
        DEPART_TEST,
        date('Y-m-d H:i:s'),
    ]);
}

function reserverAvecVerrou(PDO $db, string $client): bool
{
    $transactionOuverte = false;
    try {
        $db->exec('BEGIN IMMEDIATE');
        $transactionOuverte = true;

        if (Disponibilite::verifier($db, ID_BUNGALOW_TEST, ARRIVEE_TEST, DEPART_TEST) !== []) {
            $db->exec('ROLLBACK');
            $transactionOuverte = false;
            return false;
        }

        insererReservation($db, $client);
        $db->exec('COMMIT');
        $transactionOuverte = false;
        return true;
    } catch (Throwable $e) {
        if ($transactionOuverte) {
            $db->exec('ROLLBACK');
        }
        throw $e;
    }
}

$chemin = tempnam(sys_get_temp_dir(), 'bungalows-concurrence-');
if ($chemin === false) {
    throw new RuntimeException('Impossible de créer la base SQLite temporaire.');
}

$initialisation = null;
$connexionA = null;
$connexionB = null;

try {
    $initialisation = ouvrirConnexion($chemin);
    $schema = file_get_contents(__DIR__ . '/schema.sql');
    if ($schema === false) {
        throw new RuntimeException('Impossible de lire schema.sql.');
    }
    $initialisation->exec($schema);
    $initialisation->exec(
        "INSERT INTO bungalow (id, nom, capacite, prix_base) VALUES (1, 'Test', 4, 100000)"
    );
    $initialisation = null;

    $connexionA = ouvrirConnexion($chemin);
    $connexionB = ouvrirConnexion($chemin);

    echo "1) Sans verrou :\n";
    exiger(
        Disponibilite::verifier($connexionA, ID_BUNGALOW_TEST, ARRIVEE_TEST, DEPART_TEST) === [],
        'La première vérification devrait trouver le bungalow libre.'
    );
    exiger(
        Disponibilite::verifier($connexionB, ID_BUNGALOW_TEST, ARRIVEE_TEST, DEPART_TEST) === [],
        'La deuxième vérification devrait aussi voir le bungalow libre avant insertion.'
    );

    insererReservation($connexionA, 'Client A');
    insererReservation($connexionB, 'Client B');
    $sansVerrou = (int) $connexionA->query(
        "SELECT COUNT(*) FROM reservation WHERE statut = 'CONFIRMEE'"
    )->fetchColumn();
    exiger($sansVerrou === 2, 'Le scénario sans verrou devait enregistrer deux réservations.');
    echo "   Les deux connexions ont vu les dates libres; réservations confirmées : {$sansVerrou}.\n";

    $connexionA->exec('DELETE FROM reservation');
    $connexionB->exec('PRAGMA busy_timeout = 0');

    echo "2) Avec BEGIN IMMEDIATE :\n";
    $connexionA->exec('BEGIN IMMEDIATE');
    exiger(
        Disponibilite::verifier($connexionA, ID_BUNGALOW_TEST, ARRIVEE_TEST, DEPART_TEST) === [],
        'La première réservation protégée devrait trouver les dates libres.'
    );

    $verrouRefuse = false;
    try {
        $connexionB->exec('BEGIN IMMEDIATE');
    } catch (PDOException $e) {
        $codeSqlite = (int) ($e->errorInfo[1] ?? 0);
        if (!in_array($codeSqlite, [5, 6], true)) {
            throw $e;
        }
        $verrouRefuse = true;
    }
    exiger($verrouRefuse, 'La deuxième connexion aurait dû attendre le verrou ou être refusée.');
    echo "   La deuxième connexion est refusée tant que la première détient le verrou.\n";

    insererReservation($connexionA, 'Client A');
    $connexionA->exec('COMMIT');

    exiger(
        !reserverAvecVerrou($connexionB, 'Client B'),
        'La deuxième réservation devait être refusée après le commit de la première.'
    );
    $avecVerrou = (int) $connexionA->query(
        "SELECT COUNT(*) FROM reservation WHERE statut = 'CONFIRMEE'"
    )->fetchColumn();
    exiger($avecVerrou === 1, 'Le scénario protégé devait conserver une seule réservation.');
    echo "   Après le commit, la vérification refuse les dates occupées; réservations confirmées : {$avecVerrou}.\n";
    echo "R15 vérifiée : aucune double réservation avec BEGIN IMMEDIATE.\n";
} finally {
    $connexionA = null;
    $connexionB = null;
    $initialisation = null;

    foreach ([$chemin, $chemin . '-journal', $chemin . '-wal', $chemin . '-shm'] as $fichier) {
        if (is_file($fichier) && !unlink($fichier)) {
            throw new RuntimeException("Impossible de supprimer le fichier temporaire {$fichier}.");
        }
    }
}
