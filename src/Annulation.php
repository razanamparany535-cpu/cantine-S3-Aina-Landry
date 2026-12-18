<?php

declare(strict_types=1);

namespace App;

use DateTimeInterface;
use PDO;

class Annulation
{
    /**
     * R8 : annule une réservation et calcule le remboursement.
     * Ne supprime jamais la ligne : UPDATE uniquement.
     *
     * @return array{ok: bool, message: string}
     */
    public static function annuler(PDO $pdo, int $id, DateTimeInterface $dateJour, string $dateJourTexte): array
    {
        $requete = $pdo->prepare('SELECT id, montant, statut, date_debut FROM reservations WHERE id = :id');
        $requete->execute([':id' => $id]);
        $reservation = $requete->fetch();

        if ($reservation === false) {
            return ['ok' => false, 'message' => 'R8 : numéro de réservation inconnu.'];
        }

        if ($reservation['statut'] === 'annulee') {
            return ['ok' => false, 'message' => 'R8 : cette réservation est déjà annulée.'];
        }

        $debut = Dates::lire((string) $reservation['date_debut']);
        if ($debut === null) {
            return ['ok' => false, 'message' => 'R8 : date de début invalide dans la base.'];
        }

        // Écart entre la date du jour et le premier jour de la réservation
        $ecart = (int) $dateJour->diff($debut)->format('%r%a');

        // Réservation déjà commencée
        if ($ecart < 0) {
            return ['ok' => false, 'message' => 'R8 : impossible d\'annuler une réservation déjà commencée.'];
        }

        // Paliers R8
        if ($ecart >= 7) {
            $pourcentage = 100;
        } elseif ($ecart >= 3) {
            $pourcentage = 50;
        } else {
            $pourcentage = 0;
        }

        $montant = (int) $reservation['montant'];
        $remboursement = intdiv($montant * $pourcentage, 100);

        $maj = $pdo->prepare(
            "UPDATE reservations
             SET statut = 'annulee',
                 date_annulation = :date_annulation,
                 remboursement = :remboursement
             WHERE id = :id"
        );
        $maj->execute([
            ':date_annulation' => $dateJourTexte,
            ':remboursement' => $remboursement,
            ':id' => $id,
        ]);

        return [
            'ok' => true,
            'message' => 'Réservation n° ' . $id . ' annulée (' . $pourcentage . ' %) — remboursement : '
                . $remboursement . ' Ar.',
        ];
    }
}