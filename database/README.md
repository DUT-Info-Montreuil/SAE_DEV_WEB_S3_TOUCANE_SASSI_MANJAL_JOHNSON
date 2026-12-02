# Base SQLite Multiplex

`schema_postgresql.sql` conserve le schéma fourni dans `multiplex.sql`.
`schema_sqlite.sql` en est l’adaptation SQLite, utilisée par l’application.
`demo_sqlite.sql` contient les 1 000 films, 1 000 séries et 13 395 saisons des CSV fournis.

Adaptations du schéma de référence :

- Les identités PostgreSQL deviennent des clés `INTEGER PRIMARY KEY AUTOINCREMENT`.
- `UNIQUE (type, id_tmdb)` remplace l’unicité globale de TMDB : 28 identifiants sont communs aux films et aux séries.
- `num_saison >= 0` conserve les 593 saisons spéciales numérotées 0.
- `oeuvre` reçoit les colonnes complémentaires `realisateur`, `nb_saisons`, `nb_episodes` et `statut` pour conserver les métadonnées du catalogue. Aucun statut absent des CSV n’est inventé.
- Les rôles administrateur (1) et membre (2) sont initialisés pour l’application.

Les identifiants CSV des œuvres sont conservés dans `id_tmdb` ; leurs clés internes sont distinctes. Les identifiants des saisons sont conservés dans `id_saison`, et leur relation utilise la clé interne de la série. Les valeurs manquantes deviennent `NULL`. Les nombres d’épisodes et de saisons sont ceux des CSV, sans recalcul. Aucun épisode, genre, plateforme ou compte n’est inventé.

Depuis la racine du projet, avec PHP et PDO SQLite :

```powershell
php appWeb/scripts/initialiser-sqlite.php
```

Cette commande crée `appWeb/data/multiplex.sqlite` avec le catalogue complet et ne modifie pas une base existante. `--empty` crée uniquement le schéma et les rôles.

Pour réimporter les fichiers `films.csv`, `series.csv` et `saisons.csv` d’un dossier :

```powershell
php appWeb/scripts/importer-catalogue-sqlite.php C:/chemin/vers/csv
```

L’import est transactionnel et relançable, sans doublons. Il met à jour le catalogue sans supprimer les œuvres ni les données des utilisateurs. Il nécessite le nouveau schéma SQLite. L’option `--export-demo` régénère aussi `database/demo_sqlite.sql` à partir du catalogue de la base, pour une installation sur base vide.

La variable `MULTIPLEX_SQLITE_PATH` permet de sélectionner une autre base pour les deux scripts et l’application. Une sauvegarde de la base avant cette importation est conservée dans `appWeb/data/multiplex.avant-import.sqlite`.
