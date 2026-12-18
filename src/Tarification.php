<?php

declare(strict_types=1);

namespace App;

use DateTimeInterface;

class Tarification
{
    /**
     * R5, R6, R7 : calcule le montant en Ariary entiers.
     * Ordre strict : base (R5) -> majoration (R5) -> remise (R6) -> arrondi (R7).
     */
    public static function montant(
        int $prixCouvert,
        int $couverts,
        DateTimeInterface $debut,
        DateTimeInterface $fin,
        DateTimeInterface $dateJour
    ): int {
        // Nombre de jours, premier et dernier compris
        $jours = (int) $debut->diff($fin)->days + 1;
        $repas = $couverts * $jours;

        // R5 : prix de base
        $base = $repas * $prixCouvert;

        // Écart entre la date du jour et le premier jour
        $ecart = (int) $dateJour->diff($debut)->format('%r%a');

        // R5 : majoration express de 10 % si écart entre 2 et 4 jours
        $majoration = 0;
        if ($ecart >= 2 && $ecart <= 4) {
            $majoration = intdiv($base * 10, 100);
        }
        $apresMajoration = $base + $majoration;

        // R6 : remise de 10 % si repas >= 100 (après majoration)
        $remise = 0;
        if ($repas >= 100) {
            $remise = intdiv($apresMajoration * 10, 100);
        }
        $apresRemise = $apresMajoration - $remise;

        // R7 : arrondi à la centaine supérieure (montant déjà rond inchangé)
        return intdiv($apresRemise + 99, 100) * 100;
    }
}