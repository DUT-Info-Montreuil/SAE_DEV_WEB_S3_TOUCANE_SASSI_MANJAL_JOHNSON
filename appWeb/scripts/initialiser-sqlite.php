<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Script réservé à la ligne de commande.');
}
if (array_diff(array_slice($argv, 1), ['--empty']) !== []) {
    fwrite(STDERR, "Usage : php appWeb/scripts/initialiser-sqlite.php [--empty]\n");
    exit(1);
}
$fichier = getenv('MULTIPLEX_SQLITE_PATH') ?: __DIR__ . '/../data/multiplex.sqlite';
$temporaire = null;
$verrou = null;
try {
    if (file_exists($fichier)) {
        echo "La base existe déjà, aucune donnée modifiée : $fichier\n";
        exit(0);
    }
    if (!is_dir(dirname($fichier))) { throw new RuntimeException('Le dossier de destination doit exister.'); }
    $verrou = fopen($fichier . '.lock', 'c');
    if ($verrou === false || !flock($verrou, LOCK_EX)) {
        throw new RuntimeException('Impossible de verrouiller l’initialisation.');
    }
    if (file_exists($fichier)) {
        echo "La base existe déjà, aucune donnée modifiée.\n";
        exit(0);
    }
    $temporaire = $fichier . '.' . bin2hex(random_bytes(6)) . '.tmp';
    $pdo = new PDO('sqlite:' . $temporaire, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec(file_get_contents(__DIR__ . '/../../database/schema_sqlite.sql'));
    if (!in_array('--empty', $argv, true)) {
        $pdo->beginTransaction();
        $pdo->exec(file_get_contents(__DIR__ . '/../../database/demo_sqlite.sql'));
        $pdo->commit();
    }
    $pdo = null;
    // Le verrou sérialise les initialisations ; le renommage publie le fichier complet.
    if (!rename($temporaire, $fichier)) { throw new RuntimeException('Impossible de publier la base.'); }
    $temporaire = null;
    echo "Base SQLite créée : " . realpath($fichier) . "\n";
} catch (Throwable $erreur) {
    $pdo = null;
    if ($temporaire !== null && is_file($temporaire)) { unlink($temporaire); }
    fwrite(STDERR, $erreur->getMessage() . "\n");
    exit(1);
} finally {
    if (is_resource($verrou)) { fclose($verrou); }
}
