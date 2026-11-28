<?php
    abstract class BDD
    {
        protected static ?PDO $pdo = null;

        public function __construct()
        {
            if (self::$pdo === null) {
                $config = require __DIR__ . '/../../config/config.php';

                $dsn = sprintf(
                    'pgsql:host=%s;port=%s;dbname=%s;sslmode=require',
                    $config['db_host'],
                    $config['db_port'],
                    $config['db_name']
                );

                try {
                    self::$pdo = new PDO($dsn, $config['db_user'], $config['db_password'], [
                        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    ]);
                } catch (PDOException $e) {
                    error_log($e->getMessage());
                    http_response_code(500);
                    die('Connexion a la base impossible');
                }
            }
        }
    }
?>