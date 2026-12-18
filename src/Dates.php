<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Petites fonctions sur les dates, partagées par les règles R2, R3 et R4.
 *
 * Aucune fonction ne lit l'horloge du serveur : la date du jour vient toujours du formulaire.
 */
final class Dates
{
    /**
     * Transforme un texte « AAAA-MM-JJ » en date, ou renvoie null si le texte est faux.
     *
     * createFromFormat accepte des choses étranges (« 2026-02-30 » devient le 2 mars).
     * On refait donc le chemin inverse : si la date reformatée n'est pas identique au texte
     * de départ, c'est que la date n'existe pas ou que le format n'est pas le bon.
     */
    public static function lire(string $texte): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $texte, new DateTimeZone('UTC'));

        if ($date === false || $date->format('Y-m-d') !== $texte) {
            return null;
        }

        return $date;
    }

    /**
     * Nombre de jours entre deux dates : positif si $a est après $de, négatif sinon.
     */
    public static function ecart(DateTimeImmutable $de, DateTimeImmutable $a): int
    {
        return (int) $de->diff($a)->format('%r%a');
    }

    /**
     * Durée en jours, premier et dernier jour compris (du 10 au 10 = 1 jour).
     */
    public static function duree(DateTimeImmutable $debut, DateTimeImmutable $fin): int
    {
        return self::ecart($debut, $fin) + 1;
    }

    /**
     * Liste de tous les jours de la période, au format AAAA-MM-JJ.
     *
     * @return string[]
     */
    public static function jours(DateTimeImmutable $debut, DateTimeImmutable $fin): array
    {
        $jours = [];

        for ($jour = $debut; $jour <= $fin; $jour = $jour->modify('+1 day')) {
            $jours[] = $jour->format('Y-m-d');
        }

        return $jours;
    }
}
