<?php
    class Env
    {
        private static ?array $valeurs = null;

        public static function get(string $cle, ?string $defaut = null): ?string
        {
            if (self::$valeurs === null) {
                self::charger(__DIR__ . '/../../.env');
            }
            return self::$valeurs[$cle] ?? $defaut;
        }

        private static function charger(string $chemin): void
        {
            self::$valeurs = [];
            if (!is_file($chemin)) {
                return;
            }
            foreach (file($chemin, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $ligne) {
                $ligne = trim($ligne);
                if ($ligne === '' || $ligne[0] === '#' || !str_contains($ligne, '=')) {
                    continue;
                }
                [$cle, $valeur] = explode('=', $ligne, 2);
                self::$valeurs[trim($cle)] = trim($valeur, " \t\"'");
            }
        }
    }
?>