<?php
require_once __DIR__ . '/../../Commun/BDD.php';
require_once __DIR__ . '/Film.php';
require_once __DIR__ . '/Serie.php';
require_once __DIR__ . '/Season.php';

class OeuvreRepository extends BDD
{
    /** @return Oeuvre[] */
    public function findAll(): array
    {
        return $this->rechercherParTitre('');
    }

    /** @return Oeuvre[] */
    public function rechercherParTitre(string $recherche): array
    {
        return $this->rechercher(['q' => $recherche]);
    }

    /** @return Oeuvre[] */
    public function rechercher(array $filtres): array
    {
        $terme = trim($filtres['q'] ?? '');
        $sql = 'SELECT o.*, o.id_oeuvre AS id, o.type AS type_oeuvre,
                    o.annee_sortie AS date_sortie, o.duree_minutes AS duree, n.note_moyenne
                FROM oeuvre o
                LEFT JOIN (SELECT id_oeuvre, avg(note) AS note_moyenne FROM avis GROUP BY id_oeuvre) n
                    ON n.id_oeuvre = o.id_oeuvre';
        $parametres = [];
        $conditions = [];
        if ($terme !== '') {
            self::$pdo->sqliteCreateFunction(
                'multiplex_minuscules',
                static fn(string $texte): string => mb_strtolower($texte, 'UTF-8'),
                1,
                PDO::SQLITE_DETERMINISTIC
            );
            $conditions[] = 'instr(multiplex_minuscules(o.titre), :recherche) > 0';
            $parametres['recherche'] = mb_strtolower($terme, 'UTF-8');
        }
        if (!empty($filtres['type'])) {
            $conditions[] = 'o.type = :type';
            $parametres['type'] = $filtres['type'];
        }
        if (!empty($filtres['genre'])) {
            $conditions[] = 'EXISTS (SELECT 1 FROM oeuvre_genre og WHERE og.id_oeuvre = o.id_oeuvre AND og.id_genre = :genre)';
            $parametres['genre'] = $filtres['genre'];
        }
        if (!empty($filtres['annee'])) {
            $conditions[] = 'o.annee_sortie = :annee';
            $parametres['annee'] = $filtres['annee'];
        }
        if (($filtres['note'] ?? '') === 'sans_note') {
            $conditions[] = 'n.note_moyenne IS NULL';
        } elseif (isset($filtres['note']) && $filtres['note'] !== '') {
            $conditions[] = 'n.note_moyenne >= CAST(:note AS REAL)';
            $parametres['note'] = $filtres['note'];
        }
        if ($conditions !== []) { $sql .= ' WHERE ' . implode(' AND ', $conditions); }
        $tris = [
            'titre_asc' => 'lower(o.titre) ASC',
            'titre_desc' => 'lower(o.titre) DESC',
            'annee_desc' => 'o.annee_sortie IS NULL, o.annee_sortie DESC',
            'annee_asc' => 'o.annee_sortie IS NULL, o.annee_sortie ASC',
            'note_desc' => 'n.note_moyenne IS NULL, n.note_moyenne DESC',
        ];
        $sql .= ' ORDER BY ' . ($tris[$filtres['tri'] ?? 'titre_asc'] ?? $tris['titre_asc']) . ', o.id_oeuvre';
        $requete = self::$pdo->prepare($sql);
        $requete->execute($parametres);
        return array_map(static fn(array $ligne): Oeuvre => $ligne['type_oeuvre'] === 'film'
            ? Film::fromLigne($ligne) : Serie::fromLigne($ligne), $requete->fetchAll());
    }

    public function findGenres(): array
    {
        return self::$pdo->query('SELECT id_genre, libelle FROM genre ORDER BY lower(libelle), id_genre')->fetchAll();
    }

    public function findAnnees(): array
    {
        return self::$pdo->query('SELECT DISTINCT annee_sortie FROM oeuvre WHERE annee_sortie IS NOT NULL ORDER BY annee_sortie DESC')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findById(int $id): ?Oeuvre
    {
        $requete = self::$pdo->prepare('SELECT o.*, o.id_oeuvre AS id, o.type AS type_oeuvre,
                    o.annee_sortie AS date_sortie, o.duree_minutes AS duree, n.note_moyenne
                FROM oeuvre o
                LEFT JOIN (SELECT id_oeuvre, avg(note) AS note_moyenne FROM avis GROUP BY id_oeuvre) n
                    ON n.id_oeuvre = o.id_oeuvre
                WHERE o.id_oeuvre = :id');
        $requete->execute(['id' => $id]);
        $ligne = $requete->fetch();
        if ($ligne === false) { return null; }
        return $ligne['type_oeuvre'] === 'film' ? Film::fromLigne($ligne) : Serie::fromLigne($ligne);
    }

    public function findSeasonsBySerieId(int $idSerie): array
    {
        $oeuvre = $this->findById($idSerie);
        if ($oeuvre === null) {
            throw new InvalidArgumentException("La série avec l'ID $idSerie n'existe pas.");
        }
        else if ($oeuvre->isFilm()) {
            throw new InvalidArgumentException("L'id de cette oeuvre corespond a un film");
        }
        else {
            $requete = self::$pdo->prepare('SELECT s.num_saison, s.id_saison AS id, s.nombre_episodes
                FROM saison s
                WHERE s.id_oeuvre = :idSerie
                ORDER BY s.num_saison');
            $requete->execute(['idSerie' => $idSerie]);
            return array_map(static fn(array $ligne): Season => Season::fromLigne($ligne), $requete->fetchAll());
        }
        return [];
    }
}
