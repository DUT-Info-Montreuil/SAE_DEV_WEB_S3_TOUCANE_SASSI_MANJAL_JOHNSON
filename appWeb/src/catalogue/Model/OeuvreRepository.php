<?php

require_once __DIR__ . '/../../Commun/BDD.php';
require_once __DIR__ . '/Film.php';
require_once __DIR__ . '/Serie.php';


class OeuvreRepository extends BDD
{
    private array $oeuvresEnMemoire = [];

    /**
     * @return Oeuvre[]
     */
    public function findAll(): array
    {
        if (empty($this->oeuvresEnMemoire)) {
            $this->importerDepuisTmdb();
        }

        $oeuvres = [];
        foreach ($this->oeuvresEnMemoire as $ligne) {
            if ($ligne['type'] === 'film') {
                $oeuvres[] = Film::fromLigne($ligne);
            } else {
                $oeuvres[] = Serie::fromLigne($ligne);
            }
        }
        return $oeuvres;
    }

    public function rechercherParTitre(string $recherche): array
    {
        $toutesLesOeuvres = $this->findAll();
        $terme = strtolower(trim($recherche));

        if ($terme === '') {
            return $toutesLesOeuvres;
        }

//        $pdo = $this->getPDO();
//        $requete = $pdo->prepare("SELECT * FROM oeuvre WHERE titre ILIKE :recherche");
//        $requete->execute(['recherche' => '%' . $terme . '%']);

        // Filtrage en mémoire en attendant la connexion BDD
        $resultats = [];
        foreach ($toutesLesOeuvres as $oeuvre) {
            if (str_contains(strtolower($oeuvre->getTitre()), $terme)) {
                $resultats[] = $oeuvre;
            }
        }
        return $resultats;
    }

    private function importerDepuisTmdb(): void
    {
        $apiKey = ''; // Ajoutez votre clé API TMDB ici quand vous l'aurez

        if (!empty($apiKey)) {
            // 1. Récupération des films populaires
            $jsonFilms = @file_get_contents("https://themoviedb.org{$apiKey}&language=fr-FR&page=1");
            if ($jsonFilms !== false) {
                $dataFilms = json_decode($jsonFilms, true);
                foreach ($dataFilms['results'] ?? [] as $item) {
                    $this->oeuvresEnMemoire[] = [
                        'type'        => 'film',
                        'id'          => $item['id'],
                        'titre'       => $item['title'],
                        'synopsis'    => $item['overview'] ?? '',
                        'date_sortie' => !empty($item['release_date']) ? (int) substr($item['release_date'], 0, 4) : null,
                        'affiche_url' => !empty($item['poster_path']) ? 'https://tmdb.org' . $item['poster_path'] : null,
                    ];
                }
            }

            // 2. Récupération des séries populaires
            $jsonSeries = @file_get_contents("https://themoviedb.org{$apiKey}&language=fr-FR&page=1");
            if ($jsonSeries !== false) {
                $dataSeries = json_decode($jsonSeries, true);
                foreach ($dataSeries['results'] ?? [] as $item) {
                    $this->oeuvresEnMemoire[] = [
                        'type'        => 'serie',
                        'id'          => $item['id'],
                        'titre'       => $item['name'],
                        'synopsis'    => $item['overview'] ?? '',
                        'date_sortie' => !empty($item['first_air_date']) ? (int) substr($item['first_air_date'], 0, 4) : null,
                        'affiche_url' => !empty($item['poster_path']) ? 'https://tmdb.org' . $item['poster_path'] : null,
                    ];
                }
            }

            if (!empty($this->oeuvresEnMemoire)) {
                return;
            }
        }

        // Données de test sans api
        $this->oeuvresEnMemoire = [
            [
                'type'        => 'film',
                'id'          => 1,
                'titre'       => 'Inception',
                'synopsis'    => 'Un voleur qui s’infiltre dans les rêves...',
                'date_sortie' => 2010,
                'affiche_url' => 'https://tmdb.org/oYuLEt3zVCKq57qu2F8dT7NIa6f.jpg',
            ],
            [
                'type'        => 'serie',
                'id'          => 2,
                'titre'       => 'Breaking Bad',
                'synopsis'    => 'Un professeur de chimie atteint d’un cancer se lance dans la fabrication de méthamphétamine.',
                'date_sortie' => 2008,
                'affiche_url' => 'https://tmdb.org/ztkUQFLlC19CCMYHW9o1zWhJRNq.jpg',
            ],
            [
                'type'        => 'film',
                'id'          => 3,
                'titre'       => 'Interstellar',
                'synopsis'    => 'Une équipe d’explorateurs voyage à travers un trou de ver...',
                'date_sortie' => 2014,
                'affiche_url' => 'https://tmdb.org/gEU2QniE6E77NI6lCU6MxlNBvIx.jpg',
            ],
            [
                'type'        => 'serie',
                'id'          => 4,
                'titre'       => 'Stranger Things',
                'synopsis'    => 'À Hawkins en 1983, la disparition d’un jeune garçon révèle des expériences secrètes.',
                'date_sortie' => 2016,
                'affiche_url' => 'https://tmdb.org/49WJfeN0moxb9IPfGn8AIqMGskD.jpg',
            ],
        ];
    }
}

