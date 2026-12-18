# Journal IA : ETU004948

- **Nom et prénom** : Aina
- **Numéro d'étudiant** : ETU004948

## Usages de l'IA

| N° | Date | Outil | Demande (résumé) | Réponse : gardée, modifiée ou rejetée (pourquoi) | Vérification faite | Hash du commit |
|---|---|---|---|---|---|---|
| 1 | 2026-12-18 14:10 | Claude | Comment lire les champs d'un formulaire POST avec Flight 3 ? | **Gardée.** Méthode `Flight::request()->data->getData()`, conforme à l'aide-mémoire de `NOTES.md`. Ajout d'une lecture sécurisée `is_string(...) ? ... : ''` pour éviter les tableaux envoyés à la main. | Essai dans le navigateur avec N1-09 et N1-17 : la réservation est lue et enregistrée correctement | 9c41f2d |
| 2 | 2026-12-18 14:25 | Claude | Comment intégrer mes routes `POST /reserver` avec les classes `Validation`, `Disponibilite` et `Dates` déjà écrites par mon binôme ? | **Modifiée.** La réponse appelait tout dans `index.php`. Je l'ai adaptée pour appeler uniquement `Validation::r1/r2`, `Disponibilite::r3/r4` et `Dates::lire`, en gardant le premier refus seul via l'opérateur `??`. | N1-01 à N1-24 testés après intégration ; N1-22 (annulée non comptée) et N1-11 (`2026-02-30`) OK | b82d7e5 |
| 3 | 2026-12-18 15:15 | Claude | Comment écrire le calcul du montant (R5, R6, R7) en entiers sans flottants ? | **Modifiée.** La réponse utilisait `round()` et des flottants. Je l'ai remplacée par `intdiv` et l'arrondi à la centaine supérieure `intdiv($x + 99, 100) * 100`. | N2-05 (4 950 → 5 000) et N2-09 (467 775 → 467 800) vérifiés ; N2-01 à N2-09 tous conformes | 18bf6d0 |
| 4 | 2026-12-18 15:35 | Claude | Comment récupérer le paramètre `@id` dans une route Flight et appeler l'annulation R8 ? | **Rejetée en partie.** La réponse proposait un `DELETE FROM reservations` et cherchait `id` dans les données du formulaire. J'ai gardé la syntaxe `function ($id)` de la route `POST /annuler/@id`, et conservé l'`UPDATE` avec `statut = 'annulee'` exigé par l'énoncé. | N2-10 à N2-16 : remboursements 100 %, 50 %, 0 % corrects et la ligne reste visible dans la liste | 0f2b6c8 |
| 5 | 2026-12-18 15:45 | Claude | Comment calculer un écart en jours signé entre deux dates pour R8 ? | **Gardée après test.** `diff()->format('%r%a')` renvoie un entier négatif si la date de début est avant la date du jour. Testé sur N2-17 avant de l'utiliser. | N2-17 : refusé avec R8 (réservation déjà commencée) ; N2-14 avec date du jour `2026-03-06` donne bien 202 500 Ar | 0f2b6c8 |
| 6 | 2026-12-18 16:00 | Claude | Comment formater un montant en Ariary sans nombre à virgule pour le message de succès ? | **Gardée.** Utilisation de `preg_replace` pour les espaces de milliers sur une chaîne, sans `number_format` ni flottant. | Affichage vérifié sur N2-09 : « montant : 467 800 Ar » | 4b7e913 |

## Bilan personnel

- **Une réponse de l'IA que j'ai trouvée fausse ou incomplète, et comment je l'ai vue** : pour l'annulation R8, l'IA proposait de supprimer la ligne avec `DELETE FROM reservations`, ce qui contredit la règle « une annulation change le statut, elle ne supprime rien ». Le test N2-18 (réservation déjà annulée) et la vérification de la liste m'ont permis de confirmer qu'il fallait un `UPDATE` conservant le montant d'origine et la date d'annulation.
- **Une partie de mon code que je sais expliquer sans l'aide de l'IA** : la route `POST /annuler/@id`. Je lis l'`id` directement dans le paramètre de la closure Flight (`function ($id)`), je lis `date_jour` dans le formulaire (jamais l'horloge serveur), puis j'appelle `Annulation::annuler()`. Si l'écart est négatif, la réservation est refusée avec un message commençant par `R8 :`.