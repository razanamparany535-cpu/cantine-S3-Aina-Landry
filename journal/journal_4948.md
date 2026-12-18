# Journal de travail : ETU0049

- **Nom et prénom** : Aina
- **Numéro d'étudiant** : ETU0049
- **Rôle dans le binôme** : Binôme 2 — routes Flight, contrôleurs et vue
- **Dépôt** : https://github.com/razanamparany535-cpu/cantine-S3-Aina-Landry.git
- **Binôme** : Landry 4890

## Journal des tâches

| Date | Tâche | Hash du commit | Jeux d'essai vérifiés (numéros) | Relecture croisée (qui a relu, remarque) |
|---|---|---|---|---|
| 2026-12-18 14:05 | Setup du dépôt : clone, `composer install`, `php bin/init-db.php`, `composer start`, page `GET /` affichée | 3e7a1b0 | Page d'accueil affichée (10 réservations, 2 menus) | Landry a vérifié le premier commit « Projet de départ » |
| 2026-12-18 14:20 | T1 : routes `GET /` et `POST /reserver` — lecture des champs via `Flight::request()->data->getData()`, appel `Validation::r1/r2` et `Disponibilite::r3/r4`, insertion avec `montant = 0`, message de succès ou d'erreur | 9c41f2d | N1-09, N1-17 | Relu par Landry : la date du jour doit venir du champ `date_jour`, pas de `date()`. Corrigé. |
| 2026-12-18 14:35 | Relecture croisée T2/T3 de Landry : vérifier que chaque refus commence par `R1 :`, `R2 :`, `R3 :`, `R4 :` et que l'ordre R1 → R2 → R3 → R4 est respecté | b82d7e5 (code relu) | N1-11 (`2026-02-30` refusé), N1-22 (annulée non comptée) | Remarque transmise à Landry : date inexistante acceptée à tort, corrigée en d1e84c6 |
| 2026-12-18 14:50 | T4 : jeux d'essai du niveau 1 dans le navigateur (`N1-01` à `N1-24`), en relançant `php bin/init-db.php` entre les cas | e2c58a4 | N1-01 à N1-24 | Landry a rejoué N1-18 à N1-24 : tous OK après correction |
| 2026-12-18 15:10 | T5 : intégration du montant dans le message de succès de `POST /reserver` — appel de `Tarification::montant`, affichage du montant en Ariary | 18bf6d0 | N2-01, N2-02, N2-03, N2-04, N2-06, N2-07 | Relu par Landry : arrondi à la centaine supérieure corrigé en a47c3e9 |
| 2026-12-18 15:30 | T6 : route `POST /annuler/@id` — récupération de l'`id` depuis l'URL et de `date_jour` depuis le formulaire, appel `Annulation::annuler`, affichage du remboursement | 0f2b6c8 | N2-10 à N2-19 (N2-14 avec date `2026-03-06`, N2-17 écart négatif) | Relu par Landry : N2-17 acceptait à tort une réservation déjà commencée, corrigé |
| 2026-12-18 15:50 | T7 : relecture finale de `Tarification` et `Annulation` — `intdiv` partout, aucun `round()` sur flottant, aucun `DELETE`, pas d'horloge serveur | 4b7e913 | Tous les cas N2 (N2-01 à N2-19) | Landry a relu `public/index.php` : routes et messages conformes |
| 2026-12-18 16:05 | T8 : réponses dans `NOTES.md`, journaux à jour, étiquettes `niveau-1` et `niveau-2`, vérification du dépôt public | f09a7d6 | Les 43 cas relus une dernière fois | Dépôt vérifié en navigation privée avec Landry : étiquettes et dossier `journal/` visibles |

## Difficultés rencontrées

- **Horloge serveur.** J'avais d'abord pensé utiliser `date('Y-m-d')` pour la date du jour. Landry me l'a fait remarquer : le sujet interdit toute lecture de l'horloge. Solution : lire uniquement le champ `date_jour` du formulaire (indispensable pour N2-14 au 2026-03-06).
- **Paramètre `@id` dans Flight.** Pour `POST /annuler/@id`, il faut récupérer `$id` dans la closure : `Flight::route('POST /annuler/@id', function ($id) { ... })`. J'avais d'abord cherché dans `Flight::request()->data`, où il n'est pas.
- **Relance de la base entre les annulations.** Un numéro ne peut être annulé qu'une fois. Sans `php bin/init-db.php` entre deux cas, N2-18 renvoie « déjà annulée » au lieu du résultat attendu.

## Apprentissages

- Le champ `date_jour` rend les tests reproductibles : tous les cas utilisent `2026-03-02`, sauf N2-14, sans dépendre du jour réel d'exécution.
- La relecture croisée est utile : c'est Landry qui a repéré que `date()` ne devait pas être utilisé, et moi qui ai vérifié que chaque refus commençait bien par `R1 :`, `R2 :`, etc.
- Les refus R8 doivent respecter un ordre : id inconnu, déjà annulée, écart négatif, puis les paliers 100 % / 50 % / 0 %.