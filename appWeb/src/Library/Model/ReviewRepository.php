<?php
require_once __DIR__ . '/../../Common/Database.php';

class ReviewRepository extends Database
{
    public function findByWorkId(int $workId): array
    {
        $request = self::$pdo->prepare('SELECT a.note, a.commentaire, a.date_publication, u.pseudo
            FROM avis a
            INNER JOIN utilisateur u ON u.id_utilisateur = a.id_utilisateur
            WHERE a.id_oeuvre = :work_id
            ORDER BY a.date_publication DESC');
        $request->execute(['work_id' => $workId]);
        return $request->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findUserRating(int $userId, int $workId): ?int
    {
        $request = self::$pdo->prepare('SELECT note FROM avis
            WHERE id_utilisateur = :user_id AND id_oeuvre = :work_id');
        $request->execute(['user_id' => $userId, 'work_id' => $workId]);
        $rating = $request->fetchColumn();

        return $rating === false || $rating === null ? null : (int) $rating;
    }

    /** Returns true when the rating is saved, including a repeated submission. */
    public function saveRating(int $userId, int $workId, int $rating): bool
    {
        $request = self::$pdo->prepare('INSERT INTO avis (id_utilisateur, id_oeuvre, note)
            SELECT :user_id, id_oeuvre, :rating FROM oeuvre WHERE id_oeuvre = :work_id
            ON CONFLICT (id_utilisateur, id_oeuvre) DO UPDATE
                SET note = excluded.note, date_modification = CURRENT_TIMESTAMP
                WHERE avis.note IS NOT excluded.note');
        $request->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $request->bindValue(':work_id', $workId, PDO::PARAM_INT);
        $request->bindValue(':rating', $rating, PDO::PARAM_INT);
        $request->execute();

        return $request->rowCount() > 0 || $this->findUserRating($userId, $workId) !== null;
    }

    public function findUserComment(int $userId, int $workId): ?string
    {
        $request = self::$pdo->prepare('SELECT commentaire FROM avis
            WHERE id_utilisateur = :user_id AND id_oeuvre = :work_id');
        $request->execute(['user_id' => $userId, 'work_id' => $workId]);
        $comment = $request->fetchColumn();

        return is_string($comment) ? $comment : null;
    }

    public function saveComment(int $userId, int $workId, string $comment): bool
    {
        $this->allowCommentsWithoutRating();

        $request = self::$pdo->prepare('INSERT INTO avis (id_utilisateur, id_oeuvre, commentaire)
            SELECT :user_id, id_oeuvre, :comment FROM oeuvre WHERE id_oeuvre = :work_id
            ON CONFLICT (id_utilisateur, id_oeuvre) DO UPDATE
                SET commentaire = excluded.commentaire, date_modification = CURRENT_TIMESTAMP
                WHERE avis.commentaire IS NOT excluded.commentaire');
        $request->execute(['user_id' => $userId, 'work_id' => $workId, 'comment' => $comment]);

        return $request->rowCount() > 0 || $this->findUserComment($userId, $workId) !== null;
    }

    private function requiresRating(): bool
    {
        return (bool) self::$pdo->query("SELECT \"notnull\" FROM pragma_table_info('avis') WHERE name = 'note'")
            ->fetchColumn();
    }

    private function allowCommentsWithoutRating(): void
    {
        if (!$this->requiresRating()) {
            return;
        }

        $pdo = self::$pdo;
        $pdo->exec('PRAGMA foreign_keys = OFF');
        try {
            $pdo->exec('BEGIN IMMEDIATE');
            try {
                if ($this->requiresRating()) {
                    $this->removeRatingConstraint();
                }
                $pdo->exec('COMMIT');
            } catch (Throwable $exception) {
                $pdo->exec('ROLLBACK');
                throw $exception;
            }
        } finally {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }
    }

    private function removeRatingConstraint(): void
    {
        $pdo = self::$pdo;
        $version = $pdo->query('SELECT sqlite_version()')->fetchColumn();
        if (version_compare($version, '3.53.0', '>=')) {
            $pdo->exec('ALTER TABLE avis ALTER COLUMN note DROP NOT NULL');
            return;
        }

        // Older versions require rebuilding the table while keeping its IDs and constraints.
        $create = $pdo->query("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'avis'")->fetchColumn();
        $definition = substr($create, strpos($create, '('));
        $definition = preg_replace('/(\bnote\s+[a-z]+)\s+NOT\s+NULL\b/i', '$1', $definition, 1, $changes);
        if ($changes !== 1) {
            throw new RuntimeException('Le schéma des avis ne permet pas la migration automatique.');
        }

        $schemaObjects = $pdo->query("SELECT sql FROM sqlite_master
            WHERE tbl_name = 'avis' AND type IN ('index', 'trigger') AND sql IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
        $lastId = $pdo->query("SELECT seq FROM sqlite_sequence WHERE name = 'avis'")->fetchColumn();
        $pdo->exec('CREATE TABLE avis_comment_migration ' . $definition);
        $pdo->exec('INSERT INTO avis_comment_migration SELECT * FROM avis');
        $pdo->exec('DROP TABLE avis');
        $pdo->exec('ALTER TABLE avis_comment_migration RENAME TO avis');

        foreach ($schemaObjects as $sql) {
            $pdo->exec($sql);
        }
        if ($lastId !== false) {
            $pdo->exec("INSERT INTO sqlite_sequence (name, seq) SELECT 'avis', 0
                WHERE NOT EXISTS (SELECT 1 FROM sqlite_sequence WHERE name = 'avis')");
            $request = $pdo->prepare("UPDATE sqlite_sequence SET seq = MAX(seq, :last_id) WHERE name = 'avis'");
            $request->bindValue(':last_id', (int) $lastId, PDO::PARAM_INT);
            $request->execute();
        }
        if ($pdo->query('PRAGMA foreign_key_check')->fetch() !== false) {
            throw new RuntimeException('La migration des avis a été annulée à cause de références invalides.');
        }
    }
}
