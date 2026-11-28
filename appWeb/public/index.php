<?php
session_start();

// Ligne temporaire, je creer un profil
$_SESSION['utilisateur_id'] = 1;

require_once __DIR__ . '/../Model/UtilisateurRepository.php';
require_once __DIR__ . '/../View/UtilisateurView.php';
require_once __DIR__ . '/../Controller/UtilisateurController.php';

require_once __DIR__ . '/../Model/OeuvreRepository.php';
require_once __DIR__ . '/../View/CatalogueView.php';
require_once __DIR__ . '/../Controller/CatalogueController.php';

$module = $_GET['module'] ?? 'catalogue';
$route = $_GET['route'] ?? 'index';

if ($module === 'utilisateur') {
    $controller = new UtilisateurController(new UtilisateurRepository(), new UtilisateurView());
    if ($route === 'profil') {
        $controller->profil();
    } else {
        http_response_code(404);
        die('Route inconnue');
    }
} elseif ($module === 'catalogue') {
    $controller = new CatalogueController(new OeuvreRepository(), new CatalogueView());
    if ($route === 'index') {
        $controller->index();
    } else {
        http_response_code(404);
        die('Route inconnue');
    }
} else {
    http_response_code(404);
    die('Module inconnu');
}

