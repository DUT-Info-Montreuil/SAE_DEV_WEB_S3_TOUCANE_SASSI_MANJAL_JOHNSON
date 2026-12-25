<?php

require_once __DIR__ . '/Notification.php';
require_once __DIR__ . '/../../User/Model/User.php';

class NotificationFollow extends Notification {

    public function __construct(?int $id, string $message, int $sendDate, bool $isRead, int $userId, ?int $senderId) {
        parent::__construct($id, 'abonnement', $message, $sendDate, $isRead, $userId, null, $senderId);
    }

    public static function create(User $sender, User $receiver): NotificationFollow {
        if ($sender->getId() === null || $receiver->getId() === null) {
            throw new LogicException('utilisateur non enregistrew.');
        }

        if ($sender->getId() === $receiver->getId()) {
            throw new LogicException('impossible de se suivre soi-même.');
        }

        $NotifactionFollow = new NotificationFollow(
            null,
            $sender->getPseudo() . ' souhaite vous suivre.',
            time(),
            false,
            $receiver->getId(),
            $sender->getId()
        );

        return $NotifactionFollow;
    }

    public static function fromLigne(array $line): self {
        return new self(
            (int) $line['id_notification'],
            $line['message'],
            is_numeric($line['date_envoi'])
                ? (int) $line['date_envoi']
                : (int) strtotime($line['date_envoi'] . ' UTC'),
            (bool) $line['est_lue'],
            (int) $line['id_utilisateur'],
            $line['id_expediteur'] === null
                ? null
                : (int) $line['id_expediteur']
        );
    }
}