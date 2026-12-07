<?php
require_once __DIR__ . '/Model/UtilisateurRepository.php';
require_once __DIR__ . '/View/UtilisateurView.php';
require_once __DIR__ . '/Controller/UtilisateurController.php';

class UtilisateurRouter
{
    public function router(): void
    {
        $route = $_GET['route'] ?? 'profil';
        $controller = new UtilisateurController(new UtilisateurRepository(), new UtilisateurView());
        if ($route === 'profil') {
            $controller->profil();
        } elseif ($route === 'inscription') {
            $controller->inscription();
        } elseif ($route === 'connexion') {
            $controller->connexion();
        } elseif ($route === 'deconnexion') {
            $controller->deconnexion();
        } else {
            http_response_code(404);
            die('Route inconnue dans utilisateur');
        }
    }
}

