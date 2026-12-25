<?php

class Database
{
    protected static ?PDO $pdo = null;

    public function __construct(?PDO $connexion = null)
    {
        if ($connexion !== null) {
            self::$pdo = $connexion;
        }
        if (self::$pdo === null) {
            $fichier = getenv('MULTIPLEX_SQLITE_PATH') ?: __DIR__ . '/../../data/multiplex.sqlite';
            if (!is_file($fichier)) {
                throw new RuntimeException('Initialiser SQLite : php scripts/initialiser-sqlite.php');
            }
        $dsn = 'sqlite:' . $fichier;
            self::$pdo = class_exists(PDO\Sqlite::class)
                ? new PDO\Sqlite($dsn)
                : new PDO($dsn);
        }
        self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        self::$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        self::$pdo->exec('PRAGMA foreign_keys = ON');
        self::$pdo->exec('PRAGMA busy_timeout = 5000');
    }

    public function getPDO(): ?PDO
    {
        return self::$pdo;
    }
}
