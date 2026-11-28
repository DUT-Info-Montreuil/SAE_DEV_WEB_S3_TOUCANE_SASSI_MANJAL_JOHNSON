<?php
session_start();

// ⚠️ LIGNE TEMPORAIRE POUR TESTER SANS PAGE DE CONNEXION :
// Simule que l'utilisateur avec l'ID 1 est connecté.
// (Commentez cette ligne avec // pour tester le blocage 401 d'un visiteur non connecté !)
$_SESSION['utilisateur_id'] = 1;

require_once __DIR__ . '/../Model/UtilisateurRepository.php';
require_once __DIR__ . '/../View/UtilisateurView.php';
require_once __DIR__ . '/../Controller/UtilisateurController.php';

$module = $_GET['module'] ?? 'utilisateur';
$route = $_GET['route'] ?? 'profil';

if ($module === 'utilisateur') {
    $repository = new UtilisateurRepository();
    $view = new UtilisateurView();
    $controller = new UtilisateurController($repository, $view);

    if ($route === 'profil') {
        $controller->profil();
    } else {
        http_response_code(404);
        die('Route inconnue');
    }
} else {
    http_response_code(404);
    die('Module inconnu');
}

