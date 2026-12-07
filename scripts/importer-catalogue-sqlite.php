<?php
/** Importe le catalogue et ses genres, sans toucher aux données des utilisateurs. */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script réservé à la ligne de commande.');
}
if ($argc < 2 || array_diff(array_slice($argv, 2), ['--export-demo', '--sync-series']) !== []) {
    fwrite(STDERR, "Usage : php scripts/importer-catalogue-sqlite.php dossier-csv [--export-demo] [--sync-series]\n");
    exit(1);
}

function lireCatalogueCsv(string $chemin, array $colonnes, array $cles = ['id']): array {
    $flux = fopen($chemin, 'rb');
    if ($flux === false) { throw new RuntimeException("CSV introuvable : $chemin"); }
    try {
        $entete = fgetcsv($flux, 0, ',', '"', '');
        if ($entete !== false) { $entete[0] = preg_replace('/^\xEF\xBB\xBF/', '', $entete[0]); }
        if ($entete !== $colonnes) { throw new RuntimeException("Colonnes CSV inattendues : $chemin"); }
        $resultat = [];
        while (($champs = fgetcsv($flux, 0, ',', '"', '')) !== false) {
            if ($champs === [null]) { continue; }
            if (count($champs) !== count($entete)) { throw new RuntimeException("Ligne CSV invalide : $chemin"); }
            $ligne = array_combine($entete, $champs);
            $cle = implode(':', array_map(static fn(string $colonne): string => $ligne[$colonne], $cles));
            if (isset($resultat[$cle])) { throw new RuntimeException("Identifiant CSV dupliqué : $chemin / $cle"); }
            $resultat[$cle] = $ligne;
        }
        return $resultat;
    } finally { fclose($flux); }
}

function entierCatalogue(?string $valeur, int $minimum = 0): ?int {
    if ($valeur === null || trim($valeur) === '') { return null; }
    if (!ctype_digit($valeur) || (int) $valeur < $minimum) {
        throw new RuntimeException("Entier invalide : $valeur");
    }
    return (int) $valeur;
}

function parcourirEpisodesCsv(string $chemin): Generator {
    $flux = fopen($chemin, 'rb');
    if ($flux === false) { throw new RuntimeException('CSV des épisodes introuvable.'); }
    try {
        $colonnes = ['id', 'numero', 'titre', 'date_sortie', 'duree', 'synopsis', 'image_url', 'saison_id'];
        $entete = fgetcsv($flux, 0, ',', '"', '');
        if ($entete !== false) { $entete[0] = preg_replace('/^\xEF\xBB\xBF/', '', $entete[0]); }
        if ($entete !== $colonnes) { throw new RuntimeException('Colonnes CSV inattendues : episodes.csv'); }
        while (($champs = fgetcsv($flux, 0, ',', '"', '')) !== false) {
            if ($champs === [null]) { continue; }
            if (count($champs) !== count($colonnes)) { throw new RuntimeException('Ligne épisode invalide.'); }
            yield array_combine($colonnes, $champs);
        }
    } finally { fclose($flux); }
}

$pdo = null;
$transactionOuverte = false;
try {
    $dossier = rtrim($argv[1], '/\\');
    $commun = ['id', 'titre', 'synopsis', 'date_sortie', 'affiche_url'];
    $films = lireCatalogueCsv($dossier . '/films.csv', [...$commun, 'duree', 'realisateur']);
    $series = lireCatalogueCsv($dossier . '/series.csv', [...$commun, 'nb_saisons', 'nb_episodes']);
    $saisons = lireCatalogueCsv($dossier . '/saisons.csv', ['id', 'numero', 'nb_episodes', 'serie_id']);
    $avecEpisodes = is_file($dossier . '/episodes.csv');
    $avecGenres = is_file($dossier . '/genres.csv');
    if ($avecGenres !== is_file($dossier . '/oeuvre_genre.csv')) {
        throw new RuntimeException('genres.csv et oeuvre_genre.csv doivent être fournis ensemble.');
    }
    $genres = $avecGenres ? lireCatalogueCsv($dossier . '/genres.csv', ['id_genre', 'libelle'], ['id_genre']) : [];
    $associations = $avecGenres ? lireCatalogueCsv($dossier . '/oeuvre_genre.csv', ['type', 'id_tmdb', 'id_genre'], ['type', 'id_tmdb', 'id_genre']) : [];
    $fichier = getenv('MULTIPLEX_SQLITE_PATH') ?: __DIR__ . '/../appWeb/data/multiplex.sqlite';
    if (!is_file($fichier)) { throw new RuntimeException('Initialiser la base SQLite avant l’import.'); }
    $pdo = new PDO('sqlite:' . $fichier, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000; BEGIN IMMEDIATE');
    $transactionOuverte = true;
    $enregistrer = $pdo->prepare('INSERT INTO oeuvre
        (id_tmdb, type, titre, synopsis, annee_sortie, affiche_url, duree_minutes, realisateur, nb_saisons, nb_episodes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON CONFLICT(type, id_tmdb) DO UPDATE SET titre = excluded.titre, synopsis = excluded.synopsis,
        annee_sortie = excluded.annee_sortie, affiche_url = excluded.affiche_url,
        duree_minutes = excluded.duree_minutes, realisateur = excluded.realisateur,
        nb_saisons = excluded.nb_saisons, nb_episodes = excluded.nb_episodes');
    $chercher = $pdo->prepare('SELECT id_oeuvre FROM oeuvre WHERE type = ? AND id_tmdb = ?');
    $idsSeries = [];
    $idsOeuvres = ['film' => [], 'serie' => []];
    foreach (['film' => $films, 'serie' => $series] as $type => $lignes) {
        foreach ($lignes as $sourceId => $ligne) {
            $annee = entierCatalogue($ligne['date_sortie'], 1);
            $synopsis = $ligne['synopsis'] === '' ? null : $ligne['synopsis'];
            $affiche = $ligne['affiche_url'] === '' ? null : $ligne['affiche_url'];
            $enregistrer->execute([
                entierCatalogue((string) $sourceId, 1), $type, $ligne['titre'], $synopsis, $annee, $affiche,
                $type === 'film' ? entierCatalogue($ligne['duree'], 1) : null,
                $ligne['realisateur'] ?? null,
                $type === 'serie' ? entierCatalogue($ligne['nb_saisons']) : null,
                $type === 'serie' ? entierCatalogue($ligne['nb_episodes']) : null,
            ]);
            $chercher->execute([$type, $sourceId]);
            $id = (int) $chercher->fetchColumn();
            // Conserver le type : un film et une série peuvent partager leur id TMDB.
            $idsOeuvres[$type][$sourceId] = $id;
            if ($type === 'serie') { $idsSeries[$sourceId] = $id; }
        }
    }
    $saison = $pdo->prepare('INSERT INTO saison (id_saison, id_oeuvre, num_saison, nombre_episodes) VALUES (?, ?, ?, ?) ON CONFLICT(id_oeuvre, num_saison) DO UPDATE SET nombre_episodes = excluded.nombre_episodes');
    $clesSaisons = [];
    $idsSaisons = [];
    $chercherSaison = $pdo->prepare('SELECT id_saison FROM saison WHERE id_oeuvre = ? AND num_saison = ?');
    foreach ($saisons as $ligne) {
        if (!isset($idsSeries[$ligne['serie_id']])) { throw new RuntimeException('Série absente : ' . $ligne['serie_id']); }
        $numero = entierCatalogue($ligne['numero']);
        if ($numero === null) { throw new RuntimeException('Numéro de saison manquant.'); }
        $cle = $ligne['serie_id'] . ':' . $numero;
        if (isset($clesSaisons[$cle])) { throw new RuntimeException('Saison dupliquée : ' . $cle); }
        $clesSaisons[$cle] = true;
        $saison->execute([entierCatalogue($ligne['id'], 1), $idsSeries[$ligne['serie_id']], $numero, entierCatalogue($ligne['nb_episodes'])]);
        $chercherSaison->execute([$idsSeries[$ligne['serie_id']], $numero]);
        $idsSaisons[$ligne['id']] = (int) $chercherSaison->fetchColumn();
    }
    $episodesImportes = 0;
    if ($avecEpisodes) {
        $colonnesEpisodes = array_column($pdo->query('PRAGMA table_info(episode)')->fetchAll(PDO::FETCH_ASSOC), 'name');
        foreach (['id_tmdb' => 'INTEGER', 'synopsis' => 'TEXT', 'image_url' => 'TEXT'] as $nom => $typeColonne) {
            if (!in_array($nom, $colonnesEpisodes, true)) { $pdo->exec("ALTER TABLE episode ADD COLUMN $nom $typeColonne"); }
        }
        $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_episode_tmdb ON episode(id_tmdb) WHERE id_tmdb IS NOT NULL');
        $episode = $pdo->prepare('INSERT INTO episode
            (id_tmdb, num_episode, titre, date_sortie, duree, synopsis, image_url, id_saison)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON CONFLICT(id_saison, num_episode) DO UPDATE SET id_tmdb = excluded.id_tmdb,
            titre = excluded.titre, date_sortie = excluded.date_sortie, duree = excluded.duree,
            synopsis = excluded.synopsis, image_url = excluded.image_url');
        $clesEpisodes = [];
        $idsEpisodes = [];
        foreach (parcourirEpisodesCsv($dossier . '/episodes.csv') as $ligne) {
            $idSource = entierCatalogue($ligne['id'], 1);
            $numero = entierCatalogue($ligne['numero'], 1);
            if ($idSource === null || $numero === null || !isset($idsSaisons[$ligne['saison_id']])) {
                throw new RuntimeException('Épisode sans identifiant, numéro ou saison valide.');
            }
            $cle = $ligne['saison_id'] . ':' . $numero;
            if (isset($clesEpisodes[$cle]) || isset($idsEpisodes[$idSource])) { throw new RuntimeException('Épisode CSV dupliqué.'); }
            $clesEpisodes[$cle] = $idsEpisodes[$idSource] = true;
            $date = $ligne['date_sortie'] === '' ? null : $ligne['date_sortie'];
            if ($date !== null) {
                $validee = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
                if ($validee === false || $validee->format('Y-m-d') !== $date) { throw new RuntimeException('Date d’épisode invalide.'); }
            }
            $episode->execute([$idSource, $numero, $ligne['titre'], $date, entierCatalogue($ligne['duree'], 1),
                $ligne['synopsis'] === '' ? null : $ligne['synopsis'], $ligne['image_url'] === '' ? null : $ligne['image_url'],
                $idsSaisons[$ligne['saison_id']]]);
            $episodesImportes++;
        }
    }
    if ($avecGenres) {
        // Les identifiants de genres du CSV sont externes : retrouver le genre
        // local par libellé, sans écraser un genre existant ayant un autre id.
        $ajouterGenre = $pdo->prepare('INSERT INTO genre (libelle) VALUES (?) ON CONFLICT(libelle) DO NOTHING');
        $chercherGenre = $pdo->prepare('SELECT id_genre FROM genre WHERE libelle = ?');
        $idsGenres = [];
        foreach ($genres as $ligne) {
            $sourceId = entierCatalogue($ligne['id_genre'], 1);
            $libelle = trim($ligne['libelle']);
            if ($sourceId === null || $libelle === '') { throw new RuntimeException('Genre CSV incomplet.'); }
            $ajouterGenre->execute([$libelle]);
            $chercherGenre->execute([$libelle]);
            $idsGenres[$sourceId] = (int) $chercherGenre->fetchColumn();
        }
        $viderGenres = $pdo->prepare('DELETE FROM oeuvre_genre WHERE id_oeuvre = ?');
        foreach ($idsOeuvres as $idsDuType) {
            foreach ($idsDuType as $id) { $viderGenres->execute([$id]); }
        }
        $lierGenre = $pdo->prepare('INSERT INTO oeuvre_genre (id_oeuvre, id_genre) VALUES (?, ?)');
        foreach ($associations as $ligne) {
            $type = $ligne['type'];
            $sourceOeuvre = entierCatalogue($ligne['id_tmdb'], 1);
            $sourceGenre = entierCatalogue($ligne['id_genre'], 1);
            if (!isset($idsOeuvres[$type][$sourceOeuvre])) {
                throw new RuntimeException('Œuvre absente des CSV : ' . $type . ':' . $ligne['id_tmdb']);
            }
            if (!isset($idsGenres[$sourceGenre])) { throw new RuntimeException('Genre absent du CSV : ' . $ligne['id_genre']); }
            $lierGenre->execute([$idsOeuvres[$type][$sourceOeuvre], $idsGenres[$sourceGenre]]);
        }
    }
    if (in_array('--sync-series', $argv, true)) {
        $pdo->exec('CREATE TEMP TABLE series_importees (id_tmdb INTEGER PRIMARY KEY)');
        $garder = $pdo->prepare('INSERT INTO series_importees VALUES (?)');
        foreach (array_keys($series) as $sourceId) { $garder->execute([$sourceId]); }
        $retirees = $pdo->query("SELECT id_oeuvre FROM oeuvre WHERE type = 'serie' AND id_tmdb IS NOT NULL
            AND NOT EXISTS (SELECT 1 FROM series_importees si WHERE si.id_tmdb = oeuvre.id_tmdb)")->fetchAll(PDO::FETCH_COLUMN);
        $proteger = $pdo->prepare('SELECT
            EXISTS(SELECT 1 FROM suivi WHERE id_oeuvre = :id)
            OR EXISTS(SELECT 1 FROM avis WHERE id_oeuvre = :id)
            OR EXISTS(SELECT 1 FROM visionnage v JOIN episode e ON e.id_episode = v.id_episode JOIN saison s ON s.id_saison = e.id_saison WHERE s.id_oeuvre = :id)
            OR EXISTS(SELECT 1 FROM note_episode n JOIN episode e ON e.id_episode = n.id_episode JOIN saison s ON s.id_saison = e.id_saison WHERE s.id_oeuvre = :id)
            OR EXISTS(SELECT 1 FROM notification n JOIN episode e ON e.id_episode = n.id_episode JOIN saison s ON s.id_saison = e.id_saison WHERE s.id_oeuvre = :id)');
        $retirer = $pdo->prepare('DELETE FROM oeuvre WHERE id_oeuvre = ?');
        foreach ($retirees as $id) {
            $proteger->execute(['id' => $id]);
            if ($proteger->fetchColumn()) { throw new RuntimeException('Une série à retirer possède des données utilisateur : ' . $id); }
            $retirer->execute([$id]);
        }
    }
    if ($pdo->query('PRAGMA foreign_key_check')->fetchAll() !== []) { throw new RuntimeException('Relations SQLite invalides.'); }
    $pdo->exec('COMMIT');
    $transactionOuverte = false;
    echo count($films) . ' films, ' . count($series) . ' séries et ' . count($saisons) . " saisons importés.\n";
    if ($avecGenres) { echo count($genres) . ' genres et ' . count($associations) . " associations importés.\n"; }
    if ($avecEpisodes) { echo $episodesImportes . " épisodes importés.\n"; }

    if (in_array('--export-demo', $argv, true)) {
        $sql = "-- Catalogue importé des CSV, genres inclus si fournis. Aucun compte ni suivi fictif.\n";
        $sql .= "-- Identifiants internes : les identifiants source des films et séries se chevauchent.\n";
        foreach ([
            'oeuvre' => 'id_oeuvre, id_tmdb, type, titre, synopsis, annee_sortie, affiche_url, duree_minutes, realisateur, nb_saisons, nb_episodes, statut',
            'saison' => 'id_saison, id_oeuvre, num_saison, nombre_episodes',
            'genre' => 'id_genre, libelle',
            'oeuvre_genre' => 'id_oeuvre, id_genre',
            'episode' => $avecEpisodes ? 'id_episode, id_tmdb, num_episode, titre, date_sortie, duree, synopsis, image_url, id_saison' : 'id_episode, num_episode, titre, date_sortie, duree, id_saison',
        ] as $table => $colonnes) {
            foreach ($pdo->query("SELECT $colonnes FROM $table ORDER BY $colonnes") as $ligne) {
                $valeurs = [];
                foreach (explode(', ', $colonnes) as $colonne) {
                    $valeur = $ligne[$colonne];
                    $valeurs[] = $valeur === null ? 'NULL' : (is_int($valeur) ? (string) $valeur : $pdo->quote($valeur));
                }
                $sql .= "INSERT INTO $table ($colonnes) VALUES (" . implode(', ', $valeurs) . ");\n";
            }
        }
        $destination = __DIR__ . '/../database/demo_sqlite.sql';
        if (file_put_contents($destination, $sql, LOCK_EX) === false) { throw new RuntimeException('Échec de l’export SQL.'); }
        echo "Catalogue exporté dans database/demo_sqlite.sql.\n";
    }
} catch (Throwable $erreur) {
    if ($pdo !== null && $transactionOuverte) { $pdo->exec('ROLLBACK'); }
    fwrite(STDERR, $erreur->getMessage() . "\n");
    exit(1);
}
