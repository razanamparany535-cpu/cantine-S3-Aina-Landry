# To-Do List — Binôme 1 : Landry (`ETU004890`)
**Rôle** : SQLite, PDO & Couche Modèle (`src/CantineModele.php`)
**Binôme 2** : Aina (Flight PHP : routes `public/index.php`, contrôleurs, vue `views/accueil.php`)

> **Règles d'or du TP**
> - **Argent** : uniquement des nombres entiers en Ariary (`intdiv`, jamais de `float` ni `round()`).
> - **Date du jour** : toujours passée en paramètre (`$dateJour`, ex. `2026-03-02`). **Jamais** de `date()`, `time()` ou `new DateTime()` sans argument.
> - **Annulation** : `UPDATE` du statut (`statut = 'annulee'`), **jamais** de `DELETE`.
> - **Sécurité SQL** : requêtes préparées (`prepare` + `execute`) uniquement.
> - **Fichiers intouchables** : ne pas modifier `schema.sql` ni `seed.sql`.
> - **Git** : `vendor/` et `data/*.db` ne doivent **jamais** être commités.

---

## 1. Structure du projet & Tables SQLite

### Arborescence utile
```text
cantine-s3-<nom1>-<nom2>/
├── bin/init-db.php              # Recrée la base SQLite (à relancer pour réinitialiser les tests)
├── data/                        # Base SQLite locale (ignorée par Git)
├── journal/
│   ├── journal-ETU004890.md     # Carnet de bord (obligatoire)
│   └── journal-ia-ETU004890.md  # Journal IA (obligatoire)
├── modeles/                     # Modèles à copier dans journal/
├── public/index.php             # Routes Flight (géré par Aina)
├── src/
│   ├── Database.php             # Connexion PDO SQLite (déjà prête)
│   └── CantineModele.php        # Mon fichier principal (à créer)
├── views/accueil.php            # Vue unique (gérée par Aina)
├── schema.sql                   # Structure des tables (ne pas modifier)
├── seed.sql                     # Données de démo (ne pas modifier)
├── NOTES.md                     # Réponses aux questions de réflexion
└── .gitignore                   # Ignore vendor/ et data/*.db
```

### Schéma des tables (rappel)

**Table `menus`**
| Colonne | Détails |
|---|---|
| `code` | `'classique'` ou `'zebu'` |
| `libelle` | `'riz, légumes et laoka'` / `'riz et romazava de zébu'` |
| `prix_couvert` | `3000` Ar (`classique`) / `4500` Ar (`zebu`) |

**Table `reservations`** (capacité cuisine : **120 couverts / jour**)
| Colonne | Détails |
|---|---|
| `id` | Identifiant entier |
| `client` | Nom du groupe (1 à 40 caractères) |
| `menu` | Code du menu (ex. `'classique'`, `'zebu'`) |
| `couverts` | Nombre de couverts **par jour** (1 à 50) |
| `date_debut` / `date_fin` | Format `AAAA-MM-JJ` |
| `montant` | Entier en Ar (`0` en Niveau 1, calculé en Niveau 2) |
| `statut` | `'confirmee'` ou `'annulee'` |
| `date_reservation` | Date du jour (`$dateJour`) lors de l'ajout |
| `date_annulation` | Date du jour lors de l'annulation |
| `remboursement` | Entier en Ar lors de l'annulation |

---

## 2. Contrat de fonctions partagé avec Aina (`src/CantineModele.php`)

**Format de retour commun :**
- **Succès** : `['ok' => true, 'data' => ...]` (ou `'montant'` / `'remboursement'` + `'message'`)
- **Refus** : `['ok' => false, 'regle' => 'R1'|'R2'|'R3'|'R4'|'R8'|'B1', 'message' => 'R3 : ...']`

| Nom exact de la fonction | Rôle | Utilisée par Aina dans |
|---|---|---|
| `lister_menus(PDO $db): array` | Retourne tous les menus | `GET /` |
| `lister_reservations(PDO $db): array` | Retourne toutes les réservations | `GET /` |
| `couverts_reserves_jour(PDO $db, string $date): int` | Somme des couverts `confirmee` couvrant `$date` | `valider_et_preparer_reservation` / tests R4 |
| `valider_et_preparer_reservation(PDO $db, array $input): array` | Applique **R1 → R2 → R3 → R4** (puis **B1**) sans écrire en base | `POST /reserver` |
| `calculer_montant_reservation(int $prixCouvert, int $couverts, string $dateDebut, string $dateFin, string $dateJour): array` | Applique **R5 → R6 → R7** en entiers (`intdiv`) | `POST /reserver` |
| `creer_reservation(PDO $db, array $input): array` | Valide, calcule le montant (`0` en N1), fait l'`INSERT` (`confirmee`) | `POST /reserver` |
| `annuler_reservation(PDO $db, int $id, string $dateJour): array` | Applique **R8**, fait l'`UPDATE` (jamais `DELETE`) | `POST /annuler/@id` |

---

## 3. Étape 0 — Mise en route (avant de coder)

- [x ] Décompresser le kit `cantine-tp-s3.zip` (ou cloner le dépôt `cantine-s3-<nom1>-<nom2>`).
- [ x] Vérifier que `composer.json`, `schema.sql`, `seed.sql` et `src/Database.php` sont présents.
- [ x] Installer les dépendances :
  ```bash
  composer install
  ```
- [ x] Créer la base SQLite avec les données de démo :
  ```bash
  php bin/init-db.php
  ```
- [ x] Vérifier le site de départ (`composer start` puis ouvrir `http://localhost:8000`).
- [ x] Vérifier que `.gitignore` contient bien `vendor/` et `data/*.db`.
- [ x] Copier les modèles de `modeles/` vers :
  - `journal/journal-ETU004890.md`
  - `journal/journal-ia-ETU004890.md`
- [ x] Faire le **premier commit** « Projet de départ » ou récupérer le dépôt d'Aina (`git pull --rebase origin main`).
- [ x] **Journal** : noter le hash du commit initial dans `journal/journal-ETU004890.md`.

---

## 4. Niveau 1 — Validation & disponibilité (`montant = 0`)

### T1 — Squelette de `src/CantineModele.php`
- [x] Créer `src/CantineModele.php` (sans modifier `src/Database.php`).
- [x] Écrire `lister_menus(PDO $db): array` (requête sur `menus`).
- [x] Écrire `lister_reservations(PDO $db): array` (requête sur `reservations`).
- [x] Écrire `creer_reservation(PDO $db, array $input): array` avec `montant = 0`, `statut = 'confirmee'`, `date_reservation = $input['date_jour']` (requête préparée `INSERT`).
- [x] **Commit & Push** :
  ```bash
  git pull --rebase origin main
  git add src/CantineModele.php
  git commit -m "T1 : squelette CantineModele (menus, liste, insert)"
  git push origin main
  ```
- [x] **Journal** : noter la tâche T1 et le hash (`git rev-parse --short HEAD`) dans `journal/journal-ETU004890.md`.

### T2 — Règles R1 & R2 (`valider_et_preparer_reservation`)
- [x] **R1 (Saisies)** :
  - Nom client : `trim()`, longueur entre **1 et 40** caractères.
  - Couverts/jour : entier strict de **1 à 50** (refuser `0`, `51`, `abc`, `12,5`).
  - Menu : vérifier qu'il existe dans la table `menus`.
- [x] **R2 (Dates)** :
  - Format `AAAA-MM-JJ` **et date réelle** (reformatter le `DateTime` et comparer au texte saisi pour refuser `2026-02-30`).
  - `date_fin >= date_debut` (même jour = 1 jour).
  - Durée `<= 5` jours (premier et dernier jour compris).
- [x] Vérifier que le **premier** refus s'affiche seul avec un message commençant par `R1 :` ou `R2 :`.
- [x] Tester les cas **`N1-01` à `N1-14`**.
- [x] **Commit & Push** :
  ```bash
  git add src/CantineModele.php
  git commit -m "T2 : validation R1 et R2 dans CantineModele"
  git push origin main
  ```
- [x] **Journal** : noter `N1-01` à `N1-14` et le piège `2026-02-30` dans `journal/journal-ETU004890.md` (et `journal-ia-ETU004890.md` si IA utilisée).

### T3 — Règles R3 & R4
- [x] **R3 (Délai)** : `date_debut` doit être au moins **2 jours après** `$dateJour` (ex. `2026-03-02` → `2026-03-04` OK, `2026-03-03` refusé).
- [x] **R4 (Disponibilité)** :
  - Écrire `couverts_reserves_jour(PDO $db, string $date): int` avec `COALESCE(SUM(couverts), 0)` et **`statut = 'confirmee'`** (les annulées ne comptent pas).
  - Boucler sur chaque jour de `date_debut` à `date_fin` : `deja_reserves + demandes <= 120`.
- [x] Tester les cas **`N1-15` à `N1-24`** (attention à **`N1-22`** : réservation annulée non comptée).
- [x] **Commit & Push** :
  ```bash
  git add src/CantineModele.php
  git commit -m "T3 : delai R3 et disponibilite R4"
  git push origin main
  ```
- [ ] **Journal** : noter T3, le hash et `N1-15` à `N1-24` dans `journal/journal-ETU004890.md`.

### T4 — Recette Niveau 1 & Tag `niveau-1`
- [ ] Relire `public/index.php` d'Aina et tester ses routes avec les 24 cas **`N1-01` à `N1-24`**. //
- [x] Répondre aux **3 questions de réflexion (Niveau 1)** dans `NOTES.md`.
- [x] Mettre à jour `journal/journal-ETU004890.md` (relecture croisée, difficultés, apprentissages).
- [x] **Commit, Push & Tag `niveau-1`** :
  ```bash
  git add NOTES.md journal/
  git commit -m "T4 : recette niveau 1, NOTES et journaux"
  git push origin main
  git tag -a niveau-1 -m "Fin niveau 1"
  git push origin niveau-1
  ```

---

## 5. Niveau 2 — Calcul du prix & annulation

### T5 — Règles R5, R6 & R7 (`calculer_montant_reservation`)
- [ ] Écrire `calculer_montant_reservation(...)` **strictement en entiers** (`intdiv`), dans l'ordre exact :
  1. `repas = couverts * nb_jours`, `base = repas * prix_couvert`.
  2. **R5** : si `ecart` entre `$dateJour` et `date_debut` est de **2 à 4 jours**, ajouter `intdiv(base * 10, 100)` (+10 %).
  3. **R6** : si `repas >= 100`, retirer `intdiv(montant * 10, 100)` (-10 % après majoration).
  4. **R7** : arrondir à la centaine **supérieure** : `intdiv($montant + 99, 100) * 100`.
- [ ] Brancher `calculer_montant_reservation` dans `creer_reservation` (remplacer `montant = 0`).
- [ ] Tester les cas **`N2-01` à `N2-09`** (notamment `N2-05` = `5 000 Ar` et `N2-09` = `467 800 Ar`).
- [ ] **Commit & Push** :
  ```bash
  git add src/CantineModele.php
  git commit -m "T5 : calcul montant R5-R7 en entiers"
  git push origin main
  ```
- [ ] **Journal** : noter T5, le hash et `N2-01` à `N2-09` dans `journal/journal-ETU004890.md` (et toute correction d'arrondi dans `journal-ia-ETU004890.md`).

### T6 — Règle R8 (`annuler_reservation`)
- [ ] Écrire `annuler_reservation(PDO $db, int $id, string $dateJour): array` :
  - Refuser (`R8 : ...`) si : réservation **inconnue**, **déjà annulée**, ou écart **négatif** (`< 0`, déjà commencée).
  - Paliers de remboursement (`intdiv($montant * $pourcentage, 100)`) :
    - `ecart >= 7` jours → `100 %`
    - `3 <= ecart <= 6` jours → `50 %`
    - `0 <= ecart <= 2` jours → `0 %`
  - Exécuter `UPDATE reservations SET statut = 'annulee', date_annulation = ?, remboursement = ? WHERE id = ?` (**ne jamais supprimer la ligne** et garder `montant` intact).
- [ ] Tester les cas **`N2-10` à `N2-19`** (relancer `php bin/init-db.php` si besoin entre les essais).
- [ ] **Commit & Push** :
  ```bash
  git add src/CantineModele.php
  git commit -m "T6 : annulation et remboursement R8"
  git push origin main
  ```
- [ ] **Journal** : noter T6, le hash et `N2-10` à `N2-19` dans `journal/journal-ETU004890.md`.

### T7 — Recette Niveau 2
- [ ] Tester avec Aina l'intégration de `POST /annuler/@id` et l'affichage des montants / remboursements sur `views/accueil.php`.
- [ ] Répondre aux **3 questions de réflexion (Niveau 2)** dans `NOTES.md` (dont `0.1 + 0.2 == 0.3`).
- [ ] **Commit & Push** :
  ```bash
  git add NOTES.md
  git commit -m "T7 : verification niveau 2 et reponses NOTES"
  git push origin main
  ```

### T8 — Clôture & Push final (`niveau-2`)
- [ ] Vérifier sur GitHub/GitLab (en navigation privée si possible) qu'il n'y a **ni `vendor/`, ni `data/*.db`, ni mot de passe/token**.
- [ ] Finaliser `journal/journal-ETU004890.md` et `journal/journal-ia-ETU004890.md`.
- [ ] **Commit, Push final & Tag `niveau-2`** :
  ```bash
  git add journal/
  git commit -m "T8 : finalisation journaux et cloture niveau 2"
  git push origin main
  git tag -a niveau-2 -m "Fin niveau 2"
  git push origin niveau-2
  ```

---

## 6. Bonus B1 (optionnel — seulement après `niveau-2`)

- [ ] Après R4, bloquer si le même client (comparaison insensible à la casse : `LOWER(client)`) a déjà une réservation `confirmee` qui chevauche la période (message `B1 : ...`).
- [ ] Tester **`B1-01` à `B1-04`**.
- [ ] Commit & push : `git commit -m "B1 : controle anti-chevauchement client" && git push origin main`.

---

## 7. Antisèche rapide

- **Réinitialiser la base** : `php bin/init-db.php`
- **Voir le hash du dernier commit** : `git rev-parse --short HEAD`
- **Mettre à jour avant de coder** : `git pull --rebase origin main`
- **Lancer le serveur local** : `composer start` → `http://localhost:8000`