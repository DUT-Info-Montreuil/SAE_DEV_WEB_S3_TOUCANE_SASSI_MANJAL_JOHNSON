<?php

require_once __DIR__ . '/../../Common/Database.php';
require_once __DIR__ . '/FollowRepository.php';
require_once __DIR__ . '/../../User/Model/UserRepository.php';
require_once __DIR__ . '/../../Notification/Model/NotificationRepository.php';
require_once __DIR__ . '/../../Notification/Model/NotificationFollow.php';

class FollowService extends Database {
	private FollowRepository $followRepository;
	private UserRepository $userRepository;
	private NotificationRepository $notificationRepository;
	public function __construct() {
		$this->followRepository = new FollowRepository();
		$this->userRepository = new UserRepository();
		$this->notificationRepository = new NotificationRepository();
	}
	public function acceptFollowRequest(int $idSuiveur, int $idSuivi): bool {
		return $this->followRepository->accept($idSuiveur, $idSuivi);
	}
	public function refuseFollowRequest(int $idSuiveur, int $idSuivi): bool {
		return $this->followRepository->refuse($idSuiveur, $idSuivi);
	}

	public function sendFollowRequest(int $idSuiveur, int $idSuivi): bool {
		$suiveur = $this->userRepository->findById($idSuiveur);
		$suivi = $this->userRepository->findById($idSuivi);
		if ($suiveur === null || $suivi === null) {
			throw new LogicException('Utilisateur non trouvé.');
		}
		if ($suiveur->getId() === $suivi->getId()) {
			throw new LogicException('Impossible de se suivre soi-même.');
		}
		$follow = new Follow($suiveur->getId(), $suivi->getId(), gmdate('Y-m-d H:i:s'), 'en_attente');
		$saved = $this->followRepository->save($follow);
		if ($saved) {
			$notificationFollow = NotificationFollow::create($suiveur, $suivi);
			return $this->notificationRepository->save($notificationFollow);
		}
		return false;
	}
}