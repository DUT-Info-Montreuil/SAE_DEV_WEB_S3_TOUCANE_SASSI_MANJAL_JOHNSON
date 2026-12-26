<?php
require_once __DIR__ . '/../../Common/Database.php';
require_once __DIR__ . '/Film.php';
require_once __DIR__ . '/Series.php';
require_once __DIR__ . '/Season.php';

class WorkRepository extends Database
{
    /** @return Work[] */
    public function findAll(): array
    {
        return $this->findByTitle('');
    }

    /** @return Work[] */
    public function findByTitle(string $recherche): array
    {
        return $this->find(['q' => $recherche]);
    }

    /** @return Work[] */
    public function find(array $filters): array
    {
        $sql = 'SELECT o.*, o.id_oeuvre AS id, o.type AS type_oeuvre,
                    o.annee_sortie AS date_sortie, o.duree_minutes AS duree, n.note_moyenne
                FROM oeuvre o
                LEFT JOIN (SELECT id_oeuvre, avg(note) AS note_moyenne FROM avis GROUP BY id_oeuvre) n
                    ON n.id_oeuvre = o.id_oeuvre';
        $parameters = [];
        $sql .= $this->buildWhereClause($filters, $parameters);
        $tris = [
            'titre_asc' => 'lower(o.titre) ASC',
            'titre_desc' => 'lower(o.titre) DESC',
            'annee_desc' => 'o.annee_sortie IS NULL, o.annee_sortie DESC',
            'annee_asc' => 'o.annee_sortie IS NULL, o.annee_sortie ASC',
            'note_desc' => 'n.note_moyenne IS NULL, n.note_moyenne DESC',
        ];
        $sql .= ' ORDER BY ' . ($tris[$filters['tri'] ?? 'titre_asc'] ?? $tris['titre_asc']) . ', o.id_oeuvre';
        $request = self::$pdo->prepare($sql);
        $request->execute($parameters);
        return array_map(static fn(array $ligne): Work => $ligne['type_oeuvre'] === 'film'
            ? Film::fromLigne($ligne) : Series::fromLigne($ligne), $request->fetchAll());
    }

    /**
     * Retourne les œuvres classées par popularité selon les filtres et le critère choisis.
     *
     * @return Work[]
     */
    public function findRanking(array $filters, int $limit = 50): array
    {
        $sql = 'SELECT o.*, o.id_oeuvre AS id, o.type AS type_oeuvre,
                    o.annee_sortie AS date_sortie, o.duree_minutes AS duree,
                    n.note_moyenne, COALESCE(n.nb_avis, 0) AS nb_avis,
                    COALESCE(s.nb_suivis, 0) AS nb_suivis
                FROM oeuvre o
                LEFT JOIN (SELECT id_oeuvre, avg(note) AS note_moyenne, count(*) AS nb_avis FROM avis GROUP BY id_oeuvre) n
                    ON n.id_oeuvre = o.id_oeuvre
                LEFT JOIN (SELECT id_oeuvre, count(*) AS nb_suivis FROM suivi GROUP BY id_oeuvre) s
                    ON s.id_oeuvre = o.id_oeuvre';
        $parameters = [];
        $sql .= $this->buildWhereClause($filters, $parameters);

        $criteres = [
            'score' => '(COALESCE(s.nb_suivis, 0) + COALESCE(n.nb_avis, 0) * 2) DESC, COALESCE(n.note_moyenne, 0) DESC',
            'suivis' => 'COALESCE(s.nb_suivis, 0) DESC, COALESCE(n.note_moyenne, 0) DESC',
            'avis' => 'COALESCE(n.nb_avis, 0) DESC, COALESCE(n.note_moyenne, 0) DESC',
            'note' => '(COALESCE(n.nb_avis, 0) >= 3) DESC, COALESCE(n.note_moyenne, 0) DESC, COALESCE(n.nb_avis, 0) DESC',
        ];
        $sql .= ' ORDER BY ' . ($criteres[$filters['tri'] ?? 'score'] ?? $criteres['score']) . ', o.id_oeuvre LIMIT :limite';

        $request = self::$pdo->prepare($sql);
        foreach ($parameters as $cle => $valeur) {
            $request->bindValue(':' . $cle, $valeur);
        }
        $request->bindValue(':limite', max(1, min(100, $limit)), PDO::PARAM_INT);
        $request->execute();

        return array_map(static fn(array $ligne): Work => $ligne['type_oeuvre'] === 'film'
            ? Film::fromLigne($ligne) : Series::fromLigne($ligne), $request->fetchAll());
    }

    private function buildWhereClause(array $filters, array &$parameters): string
    {
        $terme = trim($filters['q'] ?? '');
        $conditions = [];
        if ($terme !== '') {
            self::$pdo->CreateFunction(
                'multiplex_minuscules',
                static fn(string $texte): string => mb_strtolower($texte, 'UTF-8'),
                1,
                PDO\Sqlite::DETERMINISTIC
            );
            $conditions[] = 'instr(multiplex_minuscules(o.titre), :recherche) > 0';
            $parameters['recherche'] = mb_strtolower($terme, 'UTF-8');
        }
        if (!empty($filters['type'])) {
            $conditions[] = 'o.type = :type';
            $parameters['type'] = $filters['type'];
        }
        if (!empty($filters['genre'])) {
            $conditions[] = 'EXISTS (SELECT 1 FROM oeuvre_genre og WHERE og.id_oeuvre = o.id_oeuvre AND og.id_genre = :genre)';
            $parameters['genre'] = $filters['genre'];
        }
        if (!empty($filters['annee'])) {
            $conditions[] = 'o.annee_sortie = :annee';
            $parameters['annee'] = $filters['annee'];
        }
        if (($filters['note'] ?? '') === 'sans_note') {
            $conditions[] = 'n.note_moyenne IS NULL';
        } elseif (isset($filters['note']) && $filters['note'] !== '') {
            $conditions[] = 'n.note_moyenne >= CAST(:note AS REAL)';
            $parameters['note'] = $filters['note'];
        }
        return $conditions !== [] ? ' WHERE ' . implode(' AND ', $conditions) : '';
    }

    public function findGenres(): array
    {
        return self::$pdo->query('SELECT id_genre, libelle FROM genre ORDER BY lower(libelle), id_genre')->fetchAll();
    }

    public function findyears(): array
    {
        return self::$pdo->query('SELECT DISTINCT annee_sortie FROM oeuvre WHERE annee_sortie IS NOT NULL ORDER BY annee_sortie DESC')->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findById(int $id): ?Work
    {
        $requete = self::$pdo->prepare('SELECT o.*, o.id_oeuvre AS id, o.type AS type_oeuvre,
                    o.annee_sortie AS date_sortie, o.duree_minutes AS duree, n.note_moyenne
                FROM oeuvre o
                LEFT JOIN (SELECT id_oeuvre, avg(note) AS note_moyenne FROM avis GROUP BY id_oeuvre) n
                    ON n.id_oeuvre = o.id_oeuvre
                WHERE o.id_oeuvre = :id');
        $requete->execute(['id' => $id]);
        $line = $requete->fetch();
        if ($line === false) { return null; }
        return $line['type_oeuvre'] === 'film' ? Film::fromLigne($line) : Series::fromLigne($line);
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

    /**
     * Récupère les œuvres suivies par un utilisateur.
     * @return Work[]
     */
    public function findUserFollowingWorkByUserId(int $userId, ?string $statutFilter = null): array
    {
        $sql = 'SELECT o.*, o.id_oeuvre AS id, o.type AS type_oeuvre,
                    o.annee_sortie AS date_sortie, o.duree_minutes AS duree,
                    n.note_moyenne, s.statut AS statut_suivi
                FROM oeuvre o
                INNER JOIN suivi s ON s.id_oeuvre = o.id_oeuvre
                LEFT JOIN (SELECT id_oeuvre, avg(note) AS note_moyenne FROM avis GROUP BY id_oeuvre) n
                    ON n.id_oeuvre = o.id_oeuvre
                WHERE s.id_utilisateur = :id_utilisateur';

        $params = ['id_utilisateur' => $userId];

        if ($statutFilter !== null && in_array($statutFilter, ['a_voir', 'en_cours', 'termine', 'abandonne'])) {
            $sql .= ' AND s.statut = :statut';
            $params['statut'] = $statutFilter;
        }

        $sql .= ' ORDER BY s.date_maj DESC, lower(o.titre) ASC';

        $request = self::$pdo->prepare($sql);
        $request->execute($params);

        return array_map(static fn(array $ligne): Work => $ligne['type_oeuvre'] === 'film'
            ? Film::fromLigne($ligne) : Series::fromLigne($ligne), $request->fetchAll());
    }

    /**
     * Récupère tous les avis public pour une œuvre donnée
     * @return array
     */
    public function findAvisByOeuvreId(int $idOeuvre): array
    {
        $sql = 'SELECT a.note, a.commentaire, a.date_publication, u.pseudo
                FROM avis a
                INNER JOIN utilisateur u ON u.id_utilisateur = a.id_utilisateur
                WHERE a.id_oeuvre = :id_oeuvre
                ORDER BY a.date_publication DESC';

        $request = self::$pdo->prepare($sql);
        $request->execute(['id_oeuvre' => $idOeuvre]);

        return $request->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateSuiviStatus(int $userId, int $workId, string $newStatus): bool
    {
        $statutsAutorises = ['a_voir', 'en_cours', 'termine', 'abandonne'];
        if (!in_array($newStatus, $statutsAutorises, true)) {
            return false;
        }

        $sql = 'UPDATE suivi 
                SET statut = :statut, date_maj = CURRENT_TIMESTAMP 
                WHERE id_utilisateur = :id_utilisateur AND id_oeuvre = :id_oeuvre';

        $request = self::$pdo->prepare($sql);
        $request->execute([
            'statut' => $newStatus,
            'id_utilisateur' => $userId,
            'id_oeuvre' => $workId
        ]);

        return $request->rowCount() > 0;
    }

    public function addToLibrary(int $userId, int $workId, string $status = 'a_voir'): bool
    {

        $statutsAutorises = ['a_voir', 'en_cours', 'termine', 'abandonne'];
        if (!in_array($status, $statutsAutorises, true)) {
            $status = 'a_voir';
        }


        $check = self::$pdo->prepare('SELECT 1 FROM suivi WHERE id_utilisateur = :uid AND id_oeuvre = :wid');
        $check->execute(['uid' => $userId, 'wid' => $workId]);

        if ($check->fetch()) {

            $sql = 'UPDATE suivi SET statut = :statut, date_maj = CURRENT_TIMESTAMP 
                    WHERE id_utilisateur = :uid AND id_oeuvre = :wid';
            $request = self::$pdo->prepare($sql);
            return $request->execute([
                'statut' => $status,
                'uid' => $userId,
                'wid' => $workId
            ]);
        } else {
            $sql = 'INSERT INTO suivi (id_utilisateur, id_oeuvre, statut) VALUES (:uid, :wid, :statut)';
            $request = self::$pdo->prepare($sql);
            return $request->execute([
                'uid' => $userId,
                'wid' => $workId,
                'statut' => $status
            ]);
        }
    }
}
