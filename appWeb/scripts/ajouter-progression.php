<?php
require_once __DIR__ . '/../src/Common/Database.php';

$pdo = (new Database())->getPDO();
$pdo->beginTransaction();

try {
    $columns = array_column($pdo->query('PRAGMA table_info(suivi)')->fetchAll(), 'name');
    if ($columns === []) {
        throw new RuntimeException('La table suivi doit exister avant cette migration.');
    }

    // Vérifier les colonnes permet de relancer le script sans perdre les suivis.
    if (!in_array('derniere_saison_vue', $columns, true)) {
        $pdo->exec('ALTER TABLE suivi ADD COLUMN derniere_saison_vue INTEGER
            CHECK (derniere_saison_vue >= 0)');
    }
    if (!in_array('dernier_episode_vu', $columns, true)) {
        $pdo->exec('ALTER TABLE suivi ADD COLUMN dernier_episode_vu INTEGER
            CHECK (dernier_episode_vu >= 1)');
    }

    $pdo->commit();
    echo "Colonnes de progression disponibles dans suivi.\n";
} catch (Throwable $exception) {
    $pdo->rollBack();
    throw $exception;
}
