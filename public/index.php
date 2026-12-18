<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Annulation;
use App\Database;
use App\Dates;
use App\Disponibilite;
use App\Tarification;
use App\Validation;

Flight::set('flight.views.path', __DIR__ . '/../views');

/**
 * Formate un montant entier en Ariary avec espaces de milliers (sans flottant).
 */
function formaterAr(int $montant): string
{
    return preg_replace('/\B(?=(\d{3})+(?!\d))/', ' ', (string) $montant) . ' Ar';
}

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

// T1 + T5 : enregistrer une réservation après contrôle R1→R4, avec calcul du montant R5→R7.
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

    // T5 : récupérer le prix du couvert pour le menu validé, puis calculer le montant (R5, R6, R7).
    $requetePrix = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
    $requetePrix->execute([':code' => $saisie['menu']]);
    $prixCouvert = (int) $requetePrix->fetchColumn();

    $montant = Tarification::montant($prixCouvert, $couverts, $debut, $fin, $dateJour);

    // Tout est correct : enregistrement (requête préparée) avec le montant calculé.
    $requete = $pdo->prepare(
        "INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :jour)"
    );
    $requete->execute([
        ':client' => trim($saisie['client']),
        ':menu' => $saisie['menu'],
        ':couverts' => $couverts,
        ':debut' => $debut->format('Y-m-d'),
        ':fin' => $fin->format('Y-m-d'),
        ':montant' => $montant,
        ':jour' => $dateJour->format('Y-m-d'),
    ]);

    $message = 'Réservation n° ' . $pdo->lastInsertId() . ' enregistrée pour ' . trim($saisie['client'])
        . ' : ' . $couverts . ' couverts par jour du ' . $debut->format('Y-m-d')
        . ' au ' . $fin->format('Y-m-d') . ' — montant : ' . formaterAr($montant) . '.';

    afficherPage($pdo, $message, 'succes', [], $dateJour->format('Y-m-d'));
});

// T6 : annulation avec remboursement (R8).
Flight::route('POST /annuler/@id', function ($id) {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();

    $lire = static fn (string $cle): string => is_string($donnees[$cle] ?? null) ? $donnees[$cle] : '';
    $dateJourTexte = trim($lire('date_jour'));

    // La date du jour vient du formulaire (jamais de l'horloge serveur).
    $dateJour = $dateJourTexte !== '' ? Dates::lire($dateJourTexte) : null;
    if ($dateJour === null) {
        afficherPage($pdo, 'R8 : la date du jour est invalide.', 'erreur', [], $dateJourTexte);
        return;
    }

    $resultat = Annulation::annuler($pdo, (int) $id, $dateJour, $dateJour->format('Y-m-d'));

    if ($resultat['ok']) {
        afficherPage($pdo, $resultat['message'], 'succes', [], $dateJour->format('Y-m-d'));
    } else {
        afficherPage($pdo, $resultat['message'], 'erreur', [], $dateJour->format('Y-m-d'));
    }
});

Flight::start();