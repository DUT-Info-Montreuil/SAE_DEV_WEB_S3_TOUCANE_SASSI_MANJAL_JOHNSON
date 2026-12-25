<?php
    session_start();

    require_once __DIR__ . '/../src/Library/LibraryRouter.php';
    require_once __DIR__ . '/../src/User/UserRouter.php';
    require_once __DIR__ . '/../src/Follow/FollowRouter.php';
    require_once __DIR__ . '/../src/Notification/NotificationRouter.php';

    // Une ancienne session peut référencer un compte absent de la base SQLite.
    if (isset($_SESSION['utilisateur_id'])) {
        $idSession = filter_var($_SESSION['utilisateur_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $users = new UserRepository();
        if ($idSession === false || $users->findById($idSession) === null) {
            unset($_SESSION['utilisateur_id'], $_SESSION['csrf_token']);
            session_regenerate_id(true);
        }
    }

    $module = $_GET['module'] ?? 'library';

    if ($module === 'library') {
        $router = new LibraryRouter();
        $router->router();
    } elseif ($module === 'user') {
        $router = new UserRouter();
        $router->router();
    } elseif ($module === 'follow') {
        $router = new FollowRouter();
        $router->router(); 
    } elseif ($module === 'follow') {
        $router = new FollowRouter();
        $router->router();

    } elseif ($module === 'notification') {
        $router = new NotificationRouter();
        $router->router();
    } else {
        http_response_code(404);
        die('Module inconnu');
    } 


