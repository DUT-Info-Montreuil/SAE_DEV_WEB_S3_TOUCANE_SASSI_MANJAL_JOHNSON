<?php
require_once __DIR__ . '/../../Common/Database.php';

class SeriesRatingRepository extends Database
{
    public function findSeason(int $seasonId): ?array
    {
        $request = self::$pdo->prepare("SELECT s.id_saison AS id, s.num_saison AS number,
            s.nombre_episodes AS episode_count, o.id_oeuvre AS series_id, o.titre AS series_title
            FROM saison s INNER JOIN oeuvre o ON o.id_oeuvre = s.id_oeuvre
            WHERE s.id_saison = :id AND o.type = 'serie'");
        $request->execute(['id' => $seasonId]);
        $season = $request->fetch();

        return $season === false ? null : $season;
    }

    public function findSeasonRating(int $userId, int $seasonId): ?int
    {
        $table = self::$pdo->query("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = 'note_saison'");
        if ($table->fetchColumn() === false) {
            return null;
        }

        $request = self::$pdo->prepare('SELECT note_saison FROM note_saison
            WHERE id_utilisateur = :user_id AND id_saison = :season_id');
        $request->execute(['user_id' => $userId, 'season_id' => $seasonId]);
        $rating = $request->fetchColumn();

        return $rating === false ? null : (int) $rating;
    }

    public function findEpisodes(int $seasonId, ?int $userId, int $episodeCount): array
    {
        $request = self::$pdo->prepare('SELECT e.num_episode AS number, e.titre AS title, n.note_episode AS rating, v.id_episode IS NOT NULL AS watched
            FROM episode e
            LEFT JOIN note_episode n ON n.id_episode = e.id_episode AND n.id_utilisateur = :user_id
            LEFT JOIN visionnage v ON v.id_episode = e.id_episode AND v.id_utilisateur = :user_id
            WHERE e.id_saison = :season_id');
        $request->execute(['user_id' => $userId, 'season_id' => $seasonId]);
        $episodes = array_column($request->fetchAll(), null, 'number');

        for ($number = 1; $number <= $episodeCount; $number++) {
            $episodes[$number] ??= ['number' => $number, 'title' => null, 'rating' => null, 'watched' => false];
        }

        ksort($episodes, SORT_NUMERIC);
        return $episodes;
    }

    public function saveSeasonRating(int $userId, int $seasonId, int $rating): bool
    {
        if ($this->findSeason($seasonId) === null) {
            return false;
        }

        self::$pdo->exec("CREATE TABLE IF NOT EXISTS note_saison (
            id_utilisateur INTEGER NOT NULL REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
            id_saison INTEGER NOT NULL REFERENCES saison(id_saison) ON DELETE CASCADE,
            note_saison INTEGER NOT NULL CHECK (typeof(note_saison) = 'integer' AND note_saison BETWEEN 0 AND 5),
            PRIMARY KEY (id_utilisateur, id_saison)
        )");

        $request = self::$pdo->prepare("INSERT INTO note_saison (id_utilisateur, id_saison, note_saison)
            SELECT :user_id, s.id_saison, :rating FROM saison s
            INNER JOIN oeuvre o ON o.id_oeuvre = s.id_oeuvre
            WHERE s.id_saison = :season_id AND o.type = 'serie'
            ON CONFLICT (id_utilisateur, id_saison) DO UPDATE SET note_saison = excluded.note_saison");
        $request->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $request->bindValue(':season_id', $seasonId, PDO::PARAM_INT);
        $request->bindValue(':rating', $rating, PDO::PARAM_INT);
        $request->execute();

        return $request->rowCount() > 0;
    }

    public function saveEpisodeRating(int $userId, int $seasonId, int $episodeNumber, int $rating): bool
    {
        self::$pdo->beginTransaction();
        try {
            // A local catalogue may only have a season's episode count.
            $episode = self::$pdo->prepare("INSERT INTO episode (id_saison, num_episode)
                SELECT s.id_saison, :episode_number FROM saison s
                INNER JOIN oeuvre o ON o.id_oeuvre = s.id_oeuvre
                WHERE s.id_saison = :season_id AND o.type = 'serie'
                    AND :episode_number BETWEEN 1 AND s.nombre_episodes
                ON CONFLICT (id_saison, num_episode) DO NOTHING");
            $episode->bindValue(':season_id', $seasonId, PDO::PARAM_INT);
            $episode->bindValue(':episode_number', $episodeNumber, PDO::PARAM_INT);
            $episode->execute();

            $request = self::$pdo->prepare("INSERT INTO note_episode (id_utilisateur, id_episode, note_episode)
                SELECT :user_id, e.id_episode, :rating FROM episode e
                INNER JOIN saison s ON s.id_saison = e.id_saison
                INNER JOIN oeuvre o ON o.id_oeuvre = s.id_oeuvre
                WHERE e.id_saison = :season_id AND e.num_episode = :episode_number AND o.type = 'serie'
                ON CONFLICT (id_utilisateur, id_episode) DO UPDATE SET note_episode = excluded.note_episode");
            $request->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $request->bindValue(':season_id', $seasonId, PDO::PARAM_INT);
            $request->bindValue(':episode_number', $episodeNumber, PDO::PARAM_INT);
            $request->bindValue(':rating', $rating, PDO::PARAM_INT);
            $request->execute();

            $saved = $request->rowCount() > 0;
            self::$pdo->commit();
            return $saved;
        } catch (Throwable $exception) {
            if (self::$pdo->inTransaction()) {
                self::$pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function hasWatchedEpisode(int $userId, int $episodeId): bool
    {
        // Préparer la requête.
        // Fournir les paramètres.
        // Lire le résultat.
        // Renvoyer un booléen.


        $request = self::$pdo->prepare("SELECT 1 FROM visionnage where id_utilisateur = :user_id AND id_episode = :episode_id");
        $request->execute([
            "user_id" => $userId,
            "episode_id" => $episodeId
        ]);
        $result = $request->fetchColumn();
        return $result !== false;
    }

    public function setEpisodeWatched(int $userId, int $seasonId, int $episodeNumber, bool $watched): bool
    {
        if ($episodeNumber < 1) {
            return false;
        }
        self::$pdo->beginTransaction();

        try {
            $season = $this->findSeason($seasonId);
            if ($season === null || $season['episode_count'] === null || $episodeNumber > (int) $season['episode_count']) {
                self::$pdo->rollBack();
                return false;
            }
            // Un épisode affiché peut ne pas encore exister dans le catalogue.
            if ($watched) {
                $request = self::$pdo->prepare(
                    'INSERT INTO episode (id_saison, num_episode)
                 VALUES (:season_id, :episode_number)
                 ON CONFLICT (id_saison, num_episode) DO NOTHING'
                );

                $request->bindValue(':season_id', $seasonId, PDO::PARAM_INT);
                $request->bindValue(':episode_number', $episodeNumber, PDO::PARAM_INT);
                $request->execute();
            }

            $request = self::$pdo->prepare("SELECT id_episode from episode WHERE id_saison = :saison_id AND num_episode = :episode_number");
            $request->execute([
                "episode_number" => $episodeNumber,
                "saison_id" => $seasonId
            ]);

            $episodeId = $request->fetchColumn();
            if ($episodeId === false) {
                self::$pdo->commit();
                return true;
            }

            if ($watched) {
                $sql = 'INSERT INTO visionnage (id_utilisateur, id_episode)
                    VALUES (:user_id, :episode_id)
                    ON CONFLICT (id_utilisateur, id_episode) DO NOTHING';
            } else {
                $sql = 'DELETE FROM visionnage
                    WHERE id_utilisateur = :user_id
                      AND id_episode = :episode_id';
            }

            $request = self::$pdo->prepare($sql);
            $request->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $request->bindValue(':episode_id', (int) $episodeId, PDO::PARAM_INT);
            $request->execute();
            self::$pdo->commit();
            return true;



        } catch (Throwable $exception) {
            if (self::$pdo->inTransaction()) {
                self::$pdo->rollBack();
            }
            throw $exception;

        }
    }

}
