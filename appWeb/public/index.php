<?php
session_start();

// Ligne temporaire, je creer un profil
$_SESSION['utilisateur_id'] = 1;

require_once __DIR__ . '/../src/catalogue/CatalogueRouter.php';
require_once __DIR__ . '/../src/Utilisateur/UtilisateurRouter.php';

$module = $_GET['module'] ?? 'catalogue';

if ($module === 'catalogue') {
    $router = new CatalogueRouter();
    $router->router();
} elseif ($module === 'utilisateur') {
    $router = new UtilisateurRouter();
    $router->router();
} else {
    http_response_code(404);
    die('Module inconnu');
}


