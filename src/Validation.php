<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * T2 : règles R1 (saisies correctes) et R2 (dates correctes).
 *
 * Chaque règle renvoie null si tout est correct, ou le message d'erreur (qui commence
 * par le numéro de la règle) au premier problème trouvé.
 */
final class Validation
{
    public const NOM_MAX = 40;
    public const COUVERTS_MIN = 1;
    public const COUVERTS_MAX = 50;
    public const DUREE_MAX = 5;

    /**
     * R1 : nom de 1 à 40 caractères, couverts entiers de 1 à 50, menu existant.
     */
    public static function r1(string $client, string $couverts, string $menu, PDO $pdo): ?string
    {
        // Nom : on enlève les espaces du début et de la fin AVANT de compter.
        // mb_strlen compte les lettres (« é » = 1), alors que strlen compterait les octets (« é » = 2).
        $longueur = mb_strlen(trim($client), 'UTF-8');
        if ($longueur < 1 || $longueur > self::NOM_MAX) {
            return 'R1 : le nom du client doit compter de 1 à ' . self::NOM_MAX . ' caractères (espaces du début et de la fin exclus).';
        }

        // Couverts : uniquement des chiffres (ça refuse « abc », « 12,5 », « -3 », « 1e1 »),
        // puis on vérifie l'intervalle. Le D final évite d'accepter un retour à la ligne caché.
        $couverts = trim($couverts);
        if (
            preg_match('/^[0-9]{1,3}$/D', $couverts) !== 1
            || (int) $couverts < self::COUVERTS_MIN
            || (int) $couverts > self::COUVERTS_MAX
        ) {
            return 'R1 : le nombre de couverts par jour doit être un entier de '
                . self::COUVERTS_MIN . ' à ' . self::COUVERTS_MAX . '.';
        }

        // Menu : il doit exister dans la table menus (requête préparée, aucune variable collée dans le SQL).
        $requete = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $requete->execute([':code' => $menu]);
        if ((int) $requete->fetchColumn() === 0) {
            return 'R1 : ce menu n\'existe pas.';
        }

        return null;
    }

    /**
     * R2 : dates au bon format et réelles, fin pas avant début, durée de 5 jours au plus.
     *
     * La date du jour est contrôlée ici aussi : c'est un champ libre, et les règles R3 et R4
     * ont besoin d'une vraie date pour calculer.
     */
    public static function r2(string $dateDebut, string $dateFin, string $dateJour): ?string
    {
        $jour = Dates::lire(trim($dateJour));
        if ($jour === null) {
            return 'R2 : la date du jour doit être au format AAAA-MM-JJ et exister.';
        }

        $debut = Dates::lire(trim($dateDebut));
        if ($debut === null) {
            return 'R2 : le premier jour doit être au format AAAA-MM-JJ et exister.';
        }

        $fin = Dates::lire(trim($dateFin));
        if ($fin === null) {
            return 'R2 : le dernier jour doit être au format AAAA-MM-JJ et exister.';
        }

        if ($fin < $debut) {
            return 'R2 : le dernier jour ne peut pas être avant le premier jour.';
        }

        if (Dates::duree($debut, $fin) > self::DUREE_MAX) {
            return 'R2 : la réservation dure au plus ' . self::DUREE_MAX . ' jours (premier et dernier jour compris).';
        }

        return null;
    }
}
