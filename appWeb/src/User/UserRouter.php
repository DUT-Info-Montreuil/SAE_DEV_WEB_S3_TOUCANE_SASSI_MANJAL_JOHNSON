<?php
require_once __DIR__ . '/Model/UserRepository.php';
require_once __DIR__ . '/View/UserView.php';
require_once __DIR__ . '/Controller/UserController.php';

class UserRouter
{
    public function router(): void
    {
        $route = $_GET['route'] ?? 'profile';
        $controller = new UserController(new UserRepository(), new UserView());
        if ($route === 'profile') {
            $controller->profile();
        } elseif ($route === 'registration') {
            $controller->registration();
        } elseif ($route === 'signIn') {
            $controller->signIn();
        } elseif ($route === 'myLibrary') {
            $controller->myLibrary();
        } elseif ($route === 'signOut' || $route === 'deconnexion') {
            $controller->signOut();
        } elseif ($route === 'publicProfile') {
            $controller->publicProfile();
        } else {
            http_response_code(404);
            die('Route inconnue dans utilisateur');
        }
    }
}

