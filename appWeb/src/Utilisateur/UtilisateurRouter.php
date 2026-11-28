<?php
require_once __DIR__ . '/model/UtilisateurRepository.php';
require_once __DIR__ . '/view/UtilisateurView.php';
require_once __DIR__ . '/controller/UtilisateurController.php';

class UtilisateurRouter
{
    public function router(): void
    {
        $route = $_GET['route'] ?? 'profil';
        $controller = new UtilisateurController(new UtilisateurRepository(), new UtilisateurView());

        if ($route === 'profil') {
            $controller->profil();
        } else {
            http_response_code(404);
            die('Route inconnue dans utilisateur');
        }
    }
}

