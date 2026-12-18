# NOTES du binôme

## Le binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A | RAZANAMPARANY Aina Maharisoa | ETU004948 | razanamparany535-cpu |
| Étudiant B | RAVAKINIAINA Landry | ETU004890 | landryx119 |
Adresse du dépôt public : https://github.com/razanamparany535-cpu/cantine-S3-Aina-Landry

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---
## Nos décisions

- **R1 à R4 dans `src/CantineModele.php`** : on a mis toute la validation (`valider_et_preparer_reservation`) et le calcul des couverts (`couverts_reserves_jour`) au même endroit pour garder les routes de `public/index.php` simples.
- **Typage strict et requêtes préparées** : `declare(strict_types=1);` et `PDO::prepare` pour éviter les conversions silencieuses et les injections SQL.
- **Difficultés** : vérifier qu'une date comme `2026-02-30` n'existe pas vraiment, et ne pas compter les réservations annulées dans R4.

---

## Réponses aux questions de réflexion

### Niveau 1

1. **Pourquoi ne pas compter seulement sur les contrôles du navigateur ?**  
   On peut facilement contourner le HTML (inspecter la page ou envoyer une requête directe), et les champs sont en texte libre. Le PHP vérifie donc tout avant d'enregistrer.
2. **Où est appliquée la règle sur les réservations annulées, et que verrait Mme Hanta si on l'oubliait ?**  
   C'est dans `couverts_reserves_jour()` avec `statut = 'confirmee'`. Sans ça, les réservations annulées bloquent des places et Mme Hanta a des refus R4 faux (comme `N1-22`).
3. **Pourquoi un ordre fixe des règles + exemple ?**  
   Pour avoir un seul message clair et toujours le même résultat. Exemple : nom vide (`R1`) + date `2026-02-30` (`R2`) → seul `R1 : ...` s'affiche.

### Niveau 2

1. **Flottants (`0.1 + 0.2 == 0.3` faux) ?**  
   Oui, faux en binaire ; on calcule en entiers (`intdiv`).
2. **Ordre R5 → R6 → R7 ?**  
   Pour garder un calcul déterministe et fidèle au barème (les paliers et troncatures changent le total).
3. **Annulation : `UPDATE` au lieu de `DELETE` ?**  
   Pour garder l'historique (`montant` intact, `date_annulation`, `remboursement`) et libérer les places via `statut = 'confirmee'`.