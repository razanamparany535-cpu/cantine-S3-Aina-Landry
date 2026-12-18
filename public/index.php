<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;
use App\Dates;
use App\Disponibilite;
use App\Validation;

Flight::set('flight.views.path', __DIR__ . '/../views');

/**
 * Réaffiche la page unique (même variables que la route GET /).
 * Les routes POST l'utilisent pour montrer le message de succès ou d'erreur.
 *
 * @param array<string, string> $saisie valeurs à remettre dans le formulaire
 */
function afficherPage(PDO $pdo, ?string $message, string $type, array $saisie, string $dateJour): void
{
    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

// T1 : enregistrer une réservation après contrôle des règles R1, R2, R3, R4 (dans cet ordre).
Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();

    // On lit chaque champ comme un TEXTE (un champ absent, ou envoyé sous forme de tableau, devient '').
    $lire = static fn (string $cle): string => is_string($donnees[$cle] ?? null) ? $donnees[$cle] : '';

    $saisie = [
        'client' => $lire('client'),
        'menu' => $lire('menu'),
        'couverts' => $lire('couverts'),
        'date_debut' => $lire('date_debut'),
        'date_fin' => $lire('date_fin'),
        'date_jour' => $lire('date_jour'),
    ];

    // Le « ?? » s'arrête au premier refus : une règle qui renvoie un message empêche d'exécuter les suivantes.
    $erreur = Validation::r1($saisie['client'], $saisie['couverts'], $saisie['menu'], $pdo)
        ?? Validation::r2($saisie['date_debut'], $saisie['date_fin'], $saisie['date_jour']);

    if ($erreur === null) {
        // R2 a validé les trois dates : on peut les transformer sans risque.
        $dateJour = Dates::lire(trim($saisie['date_jour']));
        $debut = Dates::lire(trim($saisie['date_debut']));
        $fin = Dates::lire(trim($saisie['date_fin']));
        $couverts = (int) trim($saisie['couverts']);

        $erreur = Disponibilite::r3($dateJour, $debut)
            ?? Disponibilite::r4($pdo, $debut, $fin, $couverts);
    }

    // Un refus n'enregistre rien : on réaffiche la page avec le message et la saisie.
    if ($erreur !== null) {
        afficherPage($pdo, $erreur, 'erreur', $saisie, $saisie['date_jour']);
        return;
    }

    // Tout est correct : enregistrement (requête préparée). Le montant reste à 0 jusqu'au niveau 2.
    $requete = $pdo->prepare(
        "INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :debut, :fin, 0, 'confirmee', :jour)"
    );
    $requete->execute([
        ':client' => trim($saisie['client']),
        ':menu' => $saisie['menu'],
        ':couverts' => $couverts,
        ':debut' => $debut->format('Y-m-d'),
        ':fin' => $fin->format('Y-m-d'),
        ':jour' => $dateJour->format('Y-m-d'),
    ]);

    $message = 'Réservation n° ' . $pdo->lastInsertId() . ' enregistrée pour ' . trim($saisie['client'])
        . ' : ' . $couverts . ' couverts par jour du ' . $debut->format('Y-m-d') . ' au ' . $fin->format('Y-m-d') . '.';

    afficherPage($pdo, $message, 'succes', [], $dateJour->format('Y-m-d'));
});

// Les routes du niveau 2 (POST /annuler/@id) viendront ici, avant Flight::start().

Flight::start();
