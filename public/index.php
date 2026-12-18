<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../src/CantineModele.php';

Flight::set('flight.views.path', __DIR__ . '/../views');

/**
 * Mampiseho ny pejy tokana miaraka amin'ny lisitra sy hafatra
 * 
 *
 * @param array<string, string> $saisie
 */
function afficherPage(PDO $pdo, ?string $message, string $type, array $saisie, string $dateJour): void
{
    Flight::render('accueil', [
        'reservations' => lister_reservations($pdo),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

// Mampiditra ireo routes rehetra / Charge toutes les routes
require __DIR__ . '/../routes/route.php';

Flight::start();