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

// mi verifier format ana date + tena misy (ex: 2026-02-30 )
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

// R4 : manisa couverts confirmes isan-andro (annulee tsy isaina)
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

// validation R1 -> R2 -> R3 -> R4
function valider_et_preparer_reservation(PDO $db, array $input): array
{
    // R1 saisie (client, couverts, menu)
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

    // R2 date (format, ordre, max 5 jours)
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

    // duree en jours (premier et dernier jour compris)
    $nbJours = intdiv((int) $debut->diff($fin)->format('%a'), 1) + 1;
    if ($nbJours > 5) {
        return ['ok' => false, 'erreur' => 'R2 : la durée maximale est de 5 jours.'];
    }

    // R3 delai : farafahakeliny +2 jours aorian'ny date_jour
    $dateJourStr = trim((string) ($input['date_jour'] ?? ''));
    $dateJour = analyser_date_iso($dateJourStr);
    if ($dateJour === null) {
        return ['ok' => false, 'erreur' => 'R3 : date du jour invalide (format attendu AAAA-MM-JJ).'];
    }

    $dateMinDebut = $dateJour->modify('+2 days');
    if ($debut < $dateMinDebut) {
        return ['ok' => false, 'erreur' => 'R3 : le premier jour doit être au moins 2 jours après la date du jour.'];
    }

    // R4 disponibilite : max 120 couverts / jour
    $capaciteMax = 120;
    $courant = $debut;
    while ($courant <= $fin) {
        $jourStr = $courant->format('Y-m-d');
        $dejaReserves = couverts_reserves_jour($db, $jourStr);
        if (($dejaReserves + $couverts) > $capaciteMax) {
            return [
                'ok' => false,
                'erreur' => "R4 : capacité dépassée le {$jourStr} ({$dejaReserves} déjà réservés + {$couverts} > {$capaciteMax}).",
            ];
        }
        $courant = $courant->modify('+1 day');
    }

    // ecart en jours (ho an'ny R5 niveau 2)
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

// kajy montant R5 -> R6 -> R7 (entiers fotsiny)
function calculer_montant_reservation(int $couverts, int $nbJours, int $prixCouvert, int $ecartJours): int
{
    $repas = $couverts * $nbJours;
    $montant = $repas * $prixCouvert;

    // R5 : +10% raha 2 ka hatramin'ny 4 andro ny elanelana
    if ($ecartJours >= 2 && $ecartJours <= 4) {
        $montant = $montant + intdiv($montant * 10, 100);
    }

    // R6 : -10% raha >= 100 repas (aorian'ny R5)
    if ($repas >= 100) {
        $montant = $montant - intdiv($montant * 10, 100);
    }

    // R7 : arrondi ambony (centaine superieure)
    $montant = intdiv($montant + 99, 100) * 100;

    return $montant;
}

// insert reservation miaraka amin'ny montant
function creer_reservation(PDO $db, array $input): array
{
    $check = valider_et_preparer_reservation($db, $input);
    if (!$check['ok']) {
        return $check;
    }

    $d = $check['donnees'];
    $montant = calculer_montant_reservation($d['couverts'], $d['nb_jours'], $d['prix_menu'], $d['ecart_jours']);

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

    return [
        'ok' => true,
        'id' => (int) $db->lastInsertId(),
        'montant' => $montant,
        'message' => 'Réservation enregistrée (montant : ' . $montant . ' Ar).',
    ];
    // R8 : fanafoanana reservation + calcul ana  remboursement (tsy fafana ny ligne)
    function annuler_reservation(PDO $db, int $id, string $dateJour): array
    {
        // verifier date_jour (format AAAA-MM-JJ)
        $jour = analyser_date_iso(trim($dateJour));
        if ($jour === null) {
            return ['ok' => false, 'erreur' => 'R8 : date du jour invalide (format attendu AAAA-MM-JJ).'];
        }

        // mitady reservation (requete preparee)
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

        // ecart en jours entre date_jour et date_debut (negatif raha efa nanomboka)
        $ecart = (int) $jour->diff($debut)->format('%r%a');
        if ($ecart < 0) {
            return ['ok' => false, 'erreur' => 'R8 : impossible d\'annuler une réservation déjà commencée.'];
        }

        // paliers de remboursement (entiers fotsiny)
        $pourcentage = 0;
        if ($ecart >= 7) {
            $pourcentage = 100;
        } elseif ($ecart >= 3) {
            $pourcentage = 50;
        }

        $montant = (int) $resa['montant'];
        $remboursement = intdiv($montant * $pourcentage, 100);
        $dateAnnulation = $jour->format('Y-m-d');

        // UPDATE fotsiny : tazomina ny montant, tsy fafana ny ligne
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
            'message' => "Réservation annulée (remboursement : {$remboursement} Ar, {$pourcentage} %). ",
        ];
    }
}