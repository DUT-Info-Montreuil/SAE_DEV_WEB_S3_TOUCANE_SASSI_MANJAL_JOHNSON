<?php

require_once __DIR__ . '/Model/NotificationRepository.php';
require_once __DIR__ . '/View/NotificationView.php';
require_once __DIR__ . '/Controller/NotificationController.php';

class NotificationRouter {

    public function router(): void {

        $route = $_GET['route'] ?? 'index';

        $controller = new NotificationController(
            new NotificationRepository(),
            new NotificationView()
        );

        if ($route === 'index') {
            $controller->index();
        } else {
            http_response_code(404);
            die('Route inconnue dans Notification');
        }
    }
}