# Journal IA : ETU<numéro>

- **Nom et prénom** : 
- **Numéro d'étudiant** : ETU<numéro>

> Si vous n'avez utilisé aucune IA, écrivez-le ici et laissez le tableau vide.

## Usages de l'IA
| N° | Date | Outil | Demande (résumé) | Réponse : gardée, modifiée ou rejetée (pourquoi) | Vérification faite | Hash du commit |
|---|---|---|---|---|---|---|

| 1 | 2026-12-18 | Gemini | Rôle de `declare(strict_types=1)` (typage strict en PHP) | Gardée | Compris la portée fichier et la limite face à R1 | df461a1 |
| 2 | 2026-12-18 | Gemini | Fonction de vérification du format et de la validité des dates (`AAAA-MM-JJ`) | Gardée | Tests CLI N1-01 à N1-14 (14/14 OK, 2026-02-30 refusé) | 53a02d1 |
| 3 | 2026-12-18 | Gemini | comment vérifier R3 (+2 jours) et R4 (max 120 couverts/jour, sans compter les annulées) | Gardée | Vérifié `COALESCE(SUM(...))` + tests N1-15 à N1-24 sur base propre | ac68623 |
| 4 | 2026-12-18 | Gemini | Question 1 : pourquoi `calculer_montant_reservation` et `creer_reservation` n'étaient pas trouvées (doublons + placement dans `valider_et_preparer_reservation`) | Gardée | Nettoyage + test `N2-01` à `N2-09` avec `zebu` (4500 Ar) | 229283f |
| 5 | 2026-12-18 | Gemini | Question 2 : comment garder l'ordre R5 → R6 → R7 en entiers avec `intdiv` et l'arrondi à la centaine supérieure | Gardée | Vérifié `4950->5000`, `5000->5000`, `5001->5100` | 229283f |
| 6| 2026-12-18 | Gemini | comment gerer le refus d'annulation R8 (ID inconnu, deje annuleee, ecart negatif) et les paliers 100% / 50% / 0% en entiers | Gardée | Vérifié `date_annulation` et `remboursement` via `PRAGMA table_info(reservations)` + tests R8 | 409761b |
| 7 | 2026-12-18 | Gemini | Question 2 : comment garder l'historique intact dans `reservations` lors d'une annulation (UPDATE sans DELETE ni modification de `montant`) | Gardée | Appliqué dans `annuler_reservation()` | 409761b |
## Bilan personnel

- **Une réponse de l'IA que j'ai trouvée fausse ou incomplète, et comment je l'ai vue** : 
- **Une partie de mon code que je sais expliquer sans l'aide de l'IA** : 