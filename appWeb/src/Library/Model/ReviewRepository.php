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

        return $rating === false ? null : (int) $rating;
    }

    /** Returns true when the rating is saved, including a repeated submission. */
    public function saveRating(int $userId, int $workId, int $rating): bool
    {
        $request = self::$pdo->prepare('INSERT INTO avis (id_utilisateur, id_oeuvre, note)
            SELECT :user_id, id_oeuvre, :rating FROM oeuvre WHERE id_oeuvre = :work_id
            ON CONFLICT (id_utilisateur, id_oeuvre) DO UPDATE
                SET note = excluded.note, date_modification = CURRENT_TIMESTAMP
                WHERE avis.note <> excluded.note');
        $request->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $request->bindValue(':work_id', $workId, PDO::PARAM_INT);
        $request->bindValue(':rating', $rating, PDO::PARAM_INT);
        $request->execute();

        return $request->rowCount() > 0 || $this->findUserRating($userId, $workId) !== null;
    }
}
