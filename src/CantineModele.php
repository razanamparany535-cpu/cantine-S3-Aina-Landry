<?php

declare(strict_types=1);

// Select * anaty menus / Liste tous les menus triés par code
function lister_menus(PDO $db): array
{
    $stmt = $db->prepare('SELECT code, libelle, prix FROM menus ORDER BY code');
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Select * anaty reservations / Liste toutes les réservations
function lister_reservations(PDO $db): array
{
    $stmt = $db->prepare('SELECT * FROM reservations ORDER BY date_debut, id');
    $stmt->execute();

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Mi-verifier format date AAAA-MM-JJ + tena misy (ex: 2026-02-30 nolavina)
// Vérifie qu'une date ISO est au bon format et existe réellement
function analyser_date_iso(string $texte): ?DateTimeImmutable
{
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $texte) !== 1) {
        return null;
    }

    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $texte);
    if ($dt === false || $dt->format('Y-m-d') !== $texte) {
        return null;
    }

    return $dt;
}

// R4 : manisa couverts confirmés isan-andro (annulee tsy isaina)
// Compte les couverts confirmés pour un jour donné (hors réservations annulées)
function couverts_reserves_jour(PDO $db, string $date): int
{
    $stmt = $db->prepare(
        'SELECT COALESCE(SUM(couverts), 0) AS total
         FROM reservations
         WHERE statut = :statut
           AND date_debut <= :date_jour
           AND date_fin >= :date_jour'
    );
    $stmt->execute([
        ':statut' => 'confirmee',
        ':date_jour' => $date,
    ]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return (int) ($row['total'] ?? 0);
}

// Validation R1 -> R2 -> R3 -> R4 (araky ny filaharany / dans l'ordre exact)
function valider_et_preparer_reservation(PDO $db, array $input): array
{
    // R1 : anarana client (1..40), couverts (1..50), menu misy
    // Nom 1 à 40 caractères, couverts entier 1 à 50, menu existant
    $client = trim((string) ($input['client'] ?? ''));
    $lenClient = function_exists('mb_strlen') ? mb_strlen($client, 'UTF-8') : strlen($client);
    if ($lenClient < 1 || $lenClient > 40) {
        return ['ok' => false, 'erreur' => 'R1 : le nom du client doit contenir entre 1 et 40 caractères.'];
    }

    $couvertsRaw = trim((string) ($input['couverts'] ?? ''));
    if (preg_match('/^[0-9]{1,3}$/D', $couvertsRaw) !== 1) {
        return ['ok' => false, 'erreur' => 'R1 : le nombre de couverts doit être un entier entre 1 et 50.'];
    }
    $couverts = (int) $couvertsRaw;
    if ($couverts < 1 || $couverts > 50) {
        return ['ok' => false, 'erreur' => 'R1 : le nombre de couverts doit être compris entre 1 et 50.'];
    }

    $menu = trim((string) ($input['menu'] ?? ''));
    $stmt = $db->prepare('SELECT code, prix FROM menus WHERE code = :code');
    $stmt->execute([':code' => $menu]);
    $ligneMenu = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($ligneMenu === false) {
        return ['ok' => false, 'erreur' => 'R1 : menu inconnu.'];
    }

    // R2 : format date, date_fin >= date_debut, max 5 jours
    // Dates valides, fin >= début, durée maximale de 5 jours
    $dateDebutStr = trim((string) ($input['date_debut'] ?? ''));
    $dateFinStr = trim((string) ($input['date_fin'] ?? ''));

    $debut = analyser_date_iso($dateDebutStr);
    $fin = analyser_date_iso($dateFinStr);
    if ($debut === null || $fin === null) {
        return ['ok' => false, 'erreur' => 'R2 : dates invalides (format attendu AAAA-MM-JJ).'];
    }

    if ($fin < $debut) {
        return ['ok' => false, 'erreur' => 'R2 : la date de fin ne peut pas être avant la date de début.'];
    }

    $nbJours = (int) $debut->diff($fin)->format('%a') + 1;
    if ($nbJours > 5) {
        return ['ok' => false, 'erreur' => 'R2 : la durée maximale est de 5 jours.'];
    }

    // R3 : délai minimum +2 jours aorian'ny date_jour
    // Le premier jour doit être au moins 2 jours après la date du jour
    $dateJourStr = trim((string) ($input['date_jour'] ?? ''));
    $dateJour = analyser_date_iso($dateJourStr);
    if ($dateJour === null) {
        return ['ok' => false, 'erreur' => 'R3 : date du jour invalide (format attendu AAAA-MM-JJ).'];
    }

    $dateMinDebut = $dateJour->modify('+2 days');
    if ($debut < $dateMinDebut) {
        return ['ok' => false, 'erreur' => 'R3 : le premier jour doit être au moins 2 jours après la date du jour.'];
    }

    // R4 : disponibilité max 120 couverts / jour (isan-andro)
    // Vérifie la capacité maximale de 120 couverts sur chaque jour
    $capaciteMax = 120;
    for ($courant = $debut; $courant <= $fin; $courant = $courant->modify('+1 day')) {
        $jourStr = $courant->format('Y-m-d');
        $dejaReserves = couverts_reserves_jour($db, $jourStr);
        if (($dejaReserves + $couverts) > $capaciteMax) {
            return [
                'ok' => false,
                'erreur' => "R4 : capacité dépassée le {$jourStr} ({$dejaReserves} déjà réservés + {$couverts} > {$capaciteMax}).",
            ];
        }
    }

    // Elanelana andro (ho an'ny R5) / Écart en jours (pour la règle R5)
    $ecartJours = (int) $dateJour->diff($debut)->format('%r%a');

    return [
        'ok' => true,
        'donnees' => [
            'client' => $client,
            'menu' => $menu,
            'prix_menu' => (int) $ligneMenu['prix'],
            'couverts' => $couverts,
            'date_debut' => $dateDebutStr,
            'date_fin' => $dateFinStr,
            'nb_jours' => $nbJours,
            'date_jour' => $dateJourStr,
            'ecart_jours' => $ecartJours,
        ],
    ];
}

// Kajy montant R5 -> R6 -> R7 (entiers fotsiny / calculs en entiers uniquement)
function calculer_montant_reservation(int $couverts, int $nbJours, int $prixCouvert, int $ecartJours): int
{
    $repas = $couverts * $nbJours;
    $montant = $repas * $prixCouvert;

    // R5 : +10% raha 2 ka hatramin'ny 4 andro ny elanelana
    // Majoration +10% si écart entre 2 et 4 jours inclus
    if ($ecartJours >= 2 && $ecartJours <= 4) {
        $montant += intdiv($montant * 10, 100);
    }

    // R6 : -10% raha >= 100 repas (aorian'ny R5)
    // Remise -10% si au moins 100 repas (appliquée après R5)
    if ($repas >= 100) {
        $montant -= intdiv($montant * 10, 100);
    }

    // R7 : arrondi ambony (centaine supérieure)
    return intdiv($montant + 99, 100) * 100;
}

// Insert reservation miaraka amin'ny montant (requête préparée)
// Enregistre la réservation avec son montant calculé
function creer_reservation(PDO $db, array $input): array
{
    $check = valider_et_preparer_reservation($db, $input);
    if (!$check['ok']) {
        return $check;
    }

    $d = $check['donnees'];
    $montant = calculer_montant_reservation(
        $d['couverts'],
        $d['nb_jours'],
        $d['prix_menu'],
        $d['ecart_jours']
    );

    $sql = 'INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
            VALUES (:client, :menu, :couverts, :date_debut, :date_fin, :montant, :statut, :date_reservation)';
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':client' => $d['client'],
        ':menu' => $d['menu'],
        ':couverts' => $d['couverts'],
        ':date_debut' => $d['date_debut'],
        ':date_fin' => $d['date_fin'],
        ':montant' => $montant,
        ':statut' => 'confirmee',
        ':date_reservation' => $d['date_jour'],
    ]);

    $id = (int) $db->lastInsertId();

    return [
        'ok' => true,
        'id' => $id,
        'montant' => $montant,
        'message' => "Réservation n° {$id} enregistrée pour {$d['client']} ({$d['couverts']} couverts/jour du {$d['date_debut']} au {$d['date_fin']}, montant : {$montant} Ar).",
    ];
}

// R8 : fanafoanana reservation + kajy remboursement (tsy fafana ny ligne)
// Annule une réservation par UPDATE (conserve la ligne et le montant initial)
function annuler_reservation(PDO $db, int $id, string $dateJour): array
{
    // Verifier date_jour / Vérifie la date du jour
    $jour = analyser_date_iso(trim($dateJour));
    if ($jour === null) {
        return ['ok' => false, 'erreur' => 'R8 : date du jour invalide (format attendu AAAA-MM-JJ).'];
    }

    // Mitady reservation / Recherche la réservation par ID
    $stmt = $db->prepare('SELECT id, date_debut, montant, statut FROM reservations WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $resa = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($resa === false) {
        return ['ok' => false, 'erreur' => 'R8 : réservation inconnue.'];
    }

    if ($resa['statut'] === 'annulee') {
        return ['ok' => false, 'erreur' => 'R8 : cette réservation est déjà annulée.'];
    }

    $debut = analyser_date_iso((string) $resa['date_debut']);
    if ($debut === null) {
        return ['ok' => false, 'erreur' => 'R8 : date de début invalide sur la réservation.'];
    }

    // Elanelana andro (negatif raha efa nanomboka) / Écart négatif si déjà commencée
    $ecart = (int) $jour->diff($debut)->format('%r%a');
    if ($ecart < 0) {
        return ['ok' => false, 'erreur' => 'R8 : impossible d\'annuler une réservation déjà commencée.'];
    }

    // Paliers de remboursement (entiers fotsiny / en entiers uniquement)
    $pourcentage = 0;
    if ($ecart >= 7) {
        $pourcentage = 100;
    } elseif ($ecart >= 3) {
        $pourcentage = 50;
    }

    $montant = (int) $resa['montant'];
    $remboursement = intdiv($montant * $pourcentage, 100);
    $dateAnnulation = $jour->format('Y-m-d');

    // UPDATE fotsiny : tazonina ny montant, tsy fafana ny ligne

    $upd = $db->prepare(
        'UPDATE reservations
         SET statut = :statut,
             date_annulation = :date_annulation,
             remboursement = :remboursement
         WHERE id = :id'
    );
    $upd->execute([
        ':statut' => 'annulee',
        ':date_annulation' => $dateAnnulation,
        ':remboursement' => $remboursement,
        ':id' => $id,
    ]);

    return [
        'ok' => true,
        'id' => $id,
        'pourcentage' => $pourcentage,
        'remboursement' => $remboursement,
        'message' => "Réservation n° {$id} annulée (remboursement : {$remboursement} Ar, {$pourcentage} %).",
    ];
}