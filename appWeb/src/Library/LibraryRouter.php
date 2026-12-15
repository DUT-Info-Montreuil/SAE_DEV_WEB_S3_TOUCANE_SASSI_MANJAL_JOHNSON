<?php
require_once __DIR__ . '/Controller/LibraryController.php';

class LibraryRouter
{
    public function router(): void
    {
        $route = $_GET['route'] ?? 'index';
        $controller = new LibraryController(new WorkRepository(), new ReviewRepository(), new LibraryView(), new WorkView());

        if ($route === 'index') {
            $controller->index();
        } elseif ($route === 'ranking') {
            $controller->ranking();
        } elseif ($route === 'work') {
            $controller->work();
        } elseif ($route === 'rateWork') {
            $controller->rateWork();
        } else {
            http_response_code(404);
            die('Route inconnue dans catalogue');
        }
    }
}

