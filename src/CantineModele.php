<?php
declare(strict_types=1);

// fonction select * anaty menu
function lister_menus(PDO $db): array
{
    $stmt = $db->prepare('SELECT code, libelle, prix FROM menus ORDER BY code');
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// fonction select * anaty reservation
function lister_reservations(PDO $db): array
{
    $stmt = $db->prepare('SELECT * FROM reservations ORDER BY id DESC');
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// fonction insert anaty table reservation
function creer_reservation(PDO $db, array $input): array
{
    $stmt = $db->prepare(
        'INSERT INTO reservations (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :date_debut, :date_fin, 0, :statut, :date_reservation)'
    );

    $stmt->execute([
        ':client' => trim((string) ($input['client'] ?? '')),
        ':menu' => trim((string) ($input['menu'] ?? '')),
        ':couverts' => (int) ($input['couverts'] ?? 0),
        ':date_debut' => trim((string) ($input['date_debut'] ?? '')),
        ':date_fin' => trim((string) ($input['date_fin'] ?? '')),
        ':statut' => 'confirmee',
        ':date_reservation' => trim((string) ($input['date_jour'] ?? '')),
    ]);

    return [
        'ok' => true,
        'id' => (int) $db->lastInsertId(),
        'montant' => 0,
        'message' => 'Réservation enregistrée (montant : 0 Ar).',
    ];
}

// mi verifier format ana date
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

// validation R1 sy R2
function valider_et_preparer_reservation(PDO $db, array $input): array
{
    // R1 saisie
    $client = trim((string) ($input['client'] ?? ''));
    $lenClient = function_exists('mb_strlen') ? mb_strlen($client, 'UTF-8') : strlen($client);
    if ($lenClient < 1 || $lenClient > 40) {
        return ['ok' => false, 'erreur' => 'R1 : le nom du client doit contenir entre 1 et 40 caractères.'];
    }

    $couvertsRaw = trim((string) ($input['couverts'] ?? ''));
    if (preg_match('/^\d+$/', $couvertsRaw) !== 1) {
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

    // R2 date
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

    // duree en jours
    $nbJours = intdiv((int) $debut->diff($fin)->format('%a'), 1) + 1;
    if ($nbJours > 5) {
        return ['ok' => false, 'erreur' => 'R2 : la durée maximale est de 5 jours.'];
    }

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
        ],
    ];
}