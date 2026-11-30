<?php
    abstract class BDD
    {
        protected static ?PDO $pdo = null;

        public function construct()
        {
            if (self::$pdo === null) {
                $host = "aws-0-eu-west-1.pooler.supabase.com";
                $port = "5432";
                $dbname = "postgres";
                $user = "postgres.juchscepjnalqzqudvxe";
                $password = "ManjalSassi";
                $config = require DIR__ . '/../../config/config.php';

                $dsn = sprintf(
                    'pgsql:host=%s;port=%s;dbname=%s;sslmode=require',
                    $host,
                    $port,
                    $dbname
                );

                try {
                    self::$pdo = new PDO($dsn, $user, $config['db_password'], [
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