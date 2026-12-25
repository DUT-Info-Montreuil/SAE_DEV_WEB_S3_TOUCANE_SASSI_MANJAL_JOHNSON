<?php

require_once __DIR__ . '/../../Common/Database.php';
require_once __DIR__ . '/Notification.php';
require_once __DIR__ . '/NotificationFollow.php';

class NotificationRepository extends Database {
	public function save(Notification $notification): bool {
		$pdo = self::getPdo();
		$requete = $pdo->prepare('INSERT INTO notification (type, message, date_envoi, est_lue, id_utilisateur, id_episode, id_expediteur) VALUES (:type, :message, :date_envoi, :est_lue, :id_utilisateur, :id_episode, :id_expediteur)');
		$requete->execute([
			':type' => $notification->getType(),
			':message' => $notification->getMessage(),
			':date_envoi' => gmdate('Y-m-d H:i:s', $notification->getSendDate()),
			':est_lue' => $notification->isRead() ? 1 : 0,
			':id_utilisateur' => $notification->getUserId(),
			':id_episode' => $notification->getEpisodeId(),
			':id_expediteur' => $notification->getSenderId()
		]);
		
		if ($requete->rowCount() === 0) {
			return false;
		}

		$notification->attributeId((int) $pdo->lastInsertId());

		return true;

	}

	public function findFollowNotificationsByUserId(int $userId): array {
		$pdo = self::getPdo();
		$requete = $pdo->prepare('SELECT * FROM notification WHERE id_utilisateur = :id_utilisateur AND type = "abonnement" ORDER BY date_envoi DESC');
		$requete->execute([
			':id_utilisateur' => $userId
		]);
		$resultats = $requete->fetchAll(PDO::FETCH_ASSOC);
		return array_map(fn($ligne) => NotificationFollow::fromLigne($ligne), $resultats);
	}

	public function findSentFollowNotificationsByUserId(int $userId): array {
		$pdo = self::getPdo();
		$requete = $pdo->prepare('SELECT * FROM notification WHERE id_expediteur = :id_expediteur AND type = "abonnement" ORDER BY date_envoi DESC');
		$requete->execute([
			':id_expediteur' => $userId
		]);
		$resultats = $requete->fetchAll(PDO::FETCH_ASSOC);
		return array_map(fn($ligne) => NotificationFollow::fromLigne($ligne), $resultats);
	}

	public function markAsRead(int $notificationId, int $userId): bool {

		$pdo = self::getPdo();

		$requete = $pdo->prepare('UPDATE notification SET est_lue = 1 WHERE id_notification = :id AND id_utilisateur = :userId');

		$requete->execute([
			':id' => $notificationId,
			':userId' => $userId
		]);

		return $requete->rowCount() > 0;
	}

	public function getPendingFollowNotifications(int $userId): array {
		$pdo = $this->getPDO();

		$requete = $pdo->prepare("SELECT * FROM notification JOIN abonnement ON notification.id_expediteur = abonnement.id_suiveur AND notification.id_utilisateur = abonnement.id_suivi WHERE notification.id_utilisateur = :id AND notification.type = 'abonnement' AND abonnement.statut = 'en_attente' ORDER BY notification.date_envoi DESC");

		$requete->execute([
			':id' => $userId
		]);

		$resultats = $requete->fetchAll(PDO::FETCH_ASSOC);

		return array_map(
			fn($ligne) => NotificationFollow::fromLigne($ligne),
			$resultats
		);
	}
}	