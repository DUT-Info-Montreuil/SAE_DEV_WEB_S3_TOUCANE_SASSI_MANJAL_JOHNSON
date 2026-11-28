<?php

class BDD {
    protected static ?PDO $pdo = null;

    public function __construct() {
        // Connexion désactivée temporairement pour tester sans BDD
    }

    public function getPDO(): ?PDO {
        return self::$pdo;
    }
}
