<?php
require_once __DIR__ . '/Controller/FollowController.php';
class FollowRouter {
    public function router(): void {
        $route = $_GET['route'] ?? null;
        $controller = new FollowController();
        if ($route === 'accept') {
            $controller->acceptFollowRequest();
        } elseif ($route === 'refuse') {
            $controller->refuseFollowRequest();
        } elseif ($route === 'send') {
            $controller->sendFollowRequest();
        } else {
            http_response_code(404);
            die('Route inconnue dans follow');
        }
    }
}
