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