<?php
/** Importe les trois CSV du catalogue, sans toucher aux données des utilisateurs. */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script réservé à la ligne de commande.');
}
if ($argc < 2 || $argc > 3 || ($argc === 3 && $argv[2] !== '--export-demo')) {
    fwrite(STDERR, "Usage : php appWeb/scripts/importer-catalogue-sqlite.php dossier-csv [--export-demo]\n");
    exit(1);
}

function lireCatalogueCsv(string $chemin, array $colonnes): array {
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
            if (isset($resultat[$ligne['id']])) { throw new RuntimeException("Identifiant CSV dupliqué : $chemin / {$ligne['id']}"); }
            $resultat[$ligne['id']] = $ligne;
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

$pdo = null;
try {
    $dossier = rtrim($argv[1], '/\\');
    $commun = ['id', 'titre', 'synopsis', 'date_sortie', 'affiche_url'];
    $films = lireCatalogueCsv($dossier . '/films.csv', [...$commun, 'duree', 'realisateur']);
    $series = lireCatalogueCsv($dossier . '/series.csv', [...$commun, 'nb_saisons', 'nb_episodes']);
    $saisons = lireCatalogueCsv($dossier . '/saisons.csv', ['id', 'numero', 'nb_episodes', 'serie_id']);
    $fichier = getenv('MULTIPLEX_SQLITE_PATH') ?: __DIR__ . '/../data/multiplex.sqlite';
    if (!is_file($fichier)) { throw new RuntimeException('Initialiser la base SQLite avant l’import.'); }
    $pdo = new PDO('sqlite:' . $fichier, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('PRAGMA foreign_keys = ON; PRAGMA busy_timeout = 5000; BEGIN IMMEDIATE');
    $enregistrer = $pdo->prepare('INSERT INTO oeuvre
        (id_tmdb, type, titre, synopsis, annee_sortie, affiche_url, duree_minutes, realisateur, nb_saisons, nb_episodes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON CONFLICT(type, id_tmdb) DO UPDATE SET titre = excluded.titre, synopsis = excluded.synopsis,
        annee_sortie = excluded.annee_sortie, affiche_url = excluded.affiche_url,
        duree_minutes = excluded.duree_minutes, realisateur = excluded.realisateur,
        nb_saisons = excluded.nb_saisons, nb_episodes = excluded.nb_episodes');
    $chercher = $pdo->prepare('SELECT id_oeuvre FROM oeuvre WHERE type = ? AND id_tmdb = ?');
    $idsSeries = [];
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
            if ($type === 'serie') {
                $chercher->execute([$type, $sourceId]);
                $id = (int) $chercher->fetchColumn();
                // Les identifiants externes des films et des séries peuvent se chevaucher.
                $idsSeries[$sourceId] = $id;
            }
        }
    }
    $saison = $pdo->prepare('INSERT INTO saison (id_saison, id_oeuvre, num_saison, nombre_episodes) VALUES (?, ?, ?, ?) ON CONFLICT(id_oeuvre, num_saison) DO UPDATE SET nombre_episodes = excluded.nombre_episodes');
    $clesSaisons = [];
    foreach ($saisons as $ligne) {
        if (!isset($idsSeries[$ligne['serie_id']])) { throw new RuntimeException('Série absente : ' . $ligne['serie_id']); }
        $numero = entierCatalogue($ligne['numero']);
        if ($numero === null) { throw new RuntimeException('Numéro de saison manquant.'); }
        $cle = $ligne['serie_id'] . ':' . $numero;
        if (isset($clesSaisons[$cle])) { throw new RuntimeException('Saison dupliquée : ' . $cle); }
        $clesSaisons[$cle] = true;
        $saison->execute([entierCatalogue($ligne['id'], 1), $idsSeries[$ligne['serie_id']], $numero, entierCatalogue($ligne['nb_episodes'])]);
    }
    if ($pdo->query('PRAGMA foreign_key_check')->fetchAll() !== []) { throw new RuntimeException('Relations SQLite invalides.'); }
    $pdo->exec('COMMIT');
    echo count($films) . ' films, ' . count($series) . ' séries et ' . count($saisons) . " saisons importés.\n";

    if (in_array('--export-demo', $argv, true)) {
        $sql = "-- Catalogue importé des CSV films, series et saisons. Aucun compte ni suivi fictif.\n";
        $sql .= "-- Identifiants internes : les identifiants source des films et séries se chevauchent.\n";
        foreach ([
            'oeuvre' => 'id_oeuvre, id_tmdb, type, titre, synopsis, annee_sortie, affiche_url, duree_minutes, realisateur, nb_saisons, nb_episodes, statut',
            'saison' => 'id_saison, id_oeuvre, num_saison, nombre_episodes',
        ] as $table => $colonnes) {
            foreach ($pdo->query("SELECT $colonnes FROM $table ORDER BY 1") as $ligne) {
                $valeurs = [];
                foreach (explode(', ', $colonnes) as $colonne) {
                    $valeur = $ligne[$colonne];
                    $valeurs[] = $valeur === null ? 'NULL' : (is_int($valeur) ? (string) $valeur : $pdo->quote($valeur));
                }
                $sql .= "INSERT INTO $table ($colonnes) VALUES (" . implode(', ', $valeurs) . ");\n";
            }
        }
        $destination = __DIR__ . '/../../database/demo_sqlite.sql';
        if (file_put_contents($destination, $sql, LOCK_EX) === false) { throw new RuntimeException('Échec de l’export SQL.'); }
        echo "Catalogue exporté dans database/demo_sqlite.sql.\n";
    }
} catch (Throwable $erreur) {
    if ($pdo !== null && $pdo->inTransaction()) { $pdo->exec('ROLLBACK'); }
    fwrite(STDERR, $erreur->getMessage() . "\n");
    exit(1);
}
