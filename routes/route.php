<?php

declare(strict_types=1);

use App\Database;

// Page d'accueil
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    afficherPage($pdo, null, 'succes', [], '2026-03-02');
});

// T1–T5 : manoratra reservation (R1 -> R2 -> R3 -> R4 -> R5 -> R6 -> R7)

Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();

    // Lit chaque champ comme une chaîne
    $lire = static fn (string $cle): string => is_string($donnees[$cle] ?? null) ? $donnees[$cle] : '';

    $saisie = [
        'client' => $lire('client'),
        'menu' => $lire('menu'),
        'couverts' => $lire('couverts'),
        'date_debut' => $lire('date_debut'),
        'date_fin' => $lire('date_fin'),
        'date_jour' => $lire('date_jour'),
    ];

    $res = creer_reservation($pdo, $saisie);
    $dateJourAff = $saisie['date_jour'] !== '' ? $saisie['date_jour'] : '2026-03-02';

    if (!$res['ok']) {
        afficherPage($pdo, $res['erreur'], 'erreur', $saisie, $dateJourAff);
        return;
    }

    afficherPage($pdo, $res['message'], 'succes', [], $dateJourAff);
});

// T6 : manafoana reservation (R8) / Annulation et remboursement par paliers
Flight::route('POST /annuler/@id', function (string $id) {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();
    $dateJour = is_string($donnees['date_jour'] ?? null) ? $donnees['date_jour'] : '2026-03-02';

    if (preg_match('/^\d+$/', $id) !== 1) {
        afficherPage($pdo, 'R8 : identifiant de réservation invalide.', 'erreur', [], $dateJour);
        return;
    }

    $res = annuler_reservation($pdo, (int) $id, $dateJour);
    if (!$res['ok']) {
        afficherPage($pdo, $res['erreur'], 'erreur', [], $dateJour);
        return;
    }

    afficherPage($pdo, $res['message'], 'succes', [], $dateJour);
});