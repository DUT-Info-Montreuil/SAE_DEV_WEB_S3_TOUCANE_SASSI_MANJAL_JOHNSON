<?php
require_once __DIR__ . '/Model/UtilisateurRepository.php';
require_once __DIR__ . '/View/UtilisateurView.php';
require_once __DIR__ . '/Controller/UtilisateurController.php';

class UtilisateurRouter
{
    public function router(): void
    {
        $route = $_GET['route'] ?? 'profile';
        $controller = new UtilisateurController(new UtilisateurRepository(), new UtilisateurView());
        if ($route === 'profile') {
            $controller->profile();
        } elseif ($route === 'registration') {
            $controller->registration();
        } elseif ($route === 'signIn') {
            $controller->signIn();
        } elseif ($route === 'signOut') {
            $controller->signOut();
        } else {
            http_response_code(404);
            die('Route inconnue dans utilisateur');
        }
    }
}

