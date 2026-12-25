<?php
require_once __DIR__ . '/../../Common/Csrf.php';
require_once __DIR__ . '/../Model/NotificationRepository.php';
require_once __DIR__ . '/../View/NotificationView.php';

class NotificationController {

    private NotificationRepository $notificationRepository;
    private NotificationView $notificationView;

    public function __construct(NotificationRepository $notificationRepository, NotificationView $notificationView) {
        $this->notificationRepository = $notificationRepository;
        $this->notificationView = $notificationView;
    }

    public function index(): void {

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['utilisateur_id'])) {
            header('Location: index.php?module=user&route=signIn', true, 303);
            return;
        }

        $userId = (int) $_SESSION['utilisateur_id'];

        $notifications = $this->notificationRepository->getPendingFollowNotifications($userId);

        $csrfToken = Csrf::token();

        $this->notificationView->displayNotifications($notifications, $csrfToken);
    }
}