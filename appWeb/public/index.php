<?php
    session_start();

    require_once __DIR__ . '/../src/catalogue/CatalogueRouter.php';
    require_once __DIR__ . '/../src/Utilisateur/UtilisateurRouter.php';

    // Une ancienne session peut référencer un compte absent de la base SQLite.
    if (isset($_SESSION['utilisateur_id'])) {
        $idSession = filter_var($_SESSION['utilisateur_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $utilisateurs = new UtilisateurRepository();
        if ($idSession === false || $utilisateurs->findById($idSession) === null) {
            unset($_SESSION['utilisateur_id'], $_SESSION['csrf_token']);
            session_regenerate_id(true);
        }
    }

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


