<?php
require_once __DIR__ . '/../../Common/Database.php';

class ReviewRepository extends Database
{
    public function findByWorkId(int $workId, ?int $userId = null): array
    {
        $request = self::$pdo->prepare('SELECT a.id_avis, a.note, a.commentaire, a.date_publication, u.pseudo,
            EXISTS (SELECT 1 FROM signalement s
                WHERE s.id_avis = a.id_avis AND s.id_auteur = :user_id) AS reported ,  a.id_utilisateur = :user_id AS is_owner
            FROM avis a
            INNER JOIN utilisateur u ON u.id_utilisateur = a.id_utilisateur
            WHERE a.id_oeuvre = :work_id
            ORDER BY a.date_publication DESC');
        $request->execute(['work_id' => $workId, 'user_id' => $userId]);
        return $request->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $reviewId): ?array
    {
        // Préparer la recherche de l’avis.
        // Exécuter avec son identifiant.
        // Récupérer la ligne.
        // Renvoyer la ligne ou null.
        $request = self::$pdo->prepare("SELECT id_avis, id_utilisateur, id_oeuvre, commentaire,note FROM avis WHERE id_avis = :review_id");
        $request->execute(["review_id" => $reviewId]);
        $review = $request->fetch();

        return $review === false ? null : $review;


    }

    public function updateComment(int $userId, int $reviewId, string $comment): bool
    {
        // Préparer l’UPDATE.
        // Exécuter avec les paramètres.
        // Renvoyer le résultat.

        $request = self::$pdo->prepare('UPDATE avis SET commentaire = :comment, date_modification = CURRENT_TIMESTAMP WHERE id_avis = :review_id
        AND id_utilisateur = :user_id');
        $request->execute(['review_id' => $reviewId, 'comment' => $comment, 'user_id' => $userId]);
        return $request->rowCount() === 1;
    }

    public function reportComment(int $userId, int $reviewId, int $workId): bool
    {
        // Une seule instruction teste et insère pour éviter les doubles envois concurrents.
        $request = self::$pdo->prepare("INSERT INTO signalement (motif, id_auteur, id_avis)
            SELECT :reason, :user_id, a.id_avis FROM avis a
            WHERE a.id_avis = :review_id AND a.id_oeuvre = :work_id
                AND TRIM(COALESCE(a.commentaire, '')) <> ''
                AND NOT EXISTS (SELECT 1 FROM signalement s
                    WHERE s.id_avis = a.id_avis AND s.id_auteur = :user_id)");
        $request->execute([
            'reason' => 'Commentaire signalé par un utilisateur.',
            'user_id' => $userId,
            'review_id' => $reviewId,
            'work_id' => $workId,
        ]);

        if ($request->rowCount() > 0) {
            return true;
        }

        // Un signalement déjà enregistré est aussi un succès pour un nouvel envoi.
        $request = self::$pdo->prepare("SELECT 1 FROM avis a
            INNER JOIN signalement s ON s.id_avis = a.id_avis
            WHERE a.id_avis = :review_id AND a.id_oeuvre = :work_id
                AND TRIM(COALESCE(a.commentaire, '')) <> '' AND s.id_auteur = :user_id");
        $request->execute(['review_id' => $reviewId, 'work_id' => $workId, 'user_id' => $userId]);
        return $request->fetchColumn() !== false;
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

    public function createComment(int $userId, int $workId, string $comment): bool
    {
        $this->allowCommentsWithoutRating();

        $request = self::$pdo->prepare('INSERT INTO avis (id_utilisateur, id_oeuvre, commentaire)
            SELECT :user_id, id_oeuvre, :comment FROM oeuvre WHERE id_oeuvre = :work_id
            ON CONFLICT (id_utilisateur, id_oeuvre) DO UPDATE
                SET commentaire = excluded.commentaire, date_modification = CURRENT_TIMESTAMP
                WHERE TRIM(COALESCE(avis.commentaire, \'\')) = \'\'');
        $request->execute(['user_id' => $userId, 'work_id' => $workId, 'comment' => $comment]);

        return $request->rowCount() > 0;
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

    public function deleteComment(int $userId, int $reviewId): bool
    {
        self::$pdo->beginTransaction();

        try {
            // Effacer le texte sans modifier la note de l'auteur.
            $request = self::$pdo->prepare(
                'UPDATE avis
                 SET commentaire = NULL, date_modification = CURRENT_TIMESTAMP
                 WHERE id_avis = :review_id AND id_utilisateur = :user_id'
            );
            $request->execute(['review_id' => $reviewId, 'user_id' => $userId]);

            if ($request->rowCount() === 0) {
                self::$pdo->rollBack();
                return false;
            }

            // Un avis sans texte ni note peut être retiré entièrement.
            $request = self::$pdo->prepare(
                'DELETE FROM avis
                 WHERE id_avis = :review_id AND id_utilisateur = :user_id
                   AND commentaire IS NULL AND note IS NULL'
            );
            $request->execute(['review_id' => $reviewId, 'user_id' => $userId]);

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
