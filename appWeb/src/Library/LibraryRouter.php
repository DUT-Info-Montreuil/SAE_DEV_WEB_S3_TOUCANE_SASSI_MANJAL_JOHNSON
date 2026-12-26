<?php
require_once __DIR__ . '/Model/WorkRepository.php';
require_once __DIR__ . '/View/LibraryView.php';
require_once __DIR__ . '/View/WorkView.php';
require_once __DIR__ . '/Controller/LibraryController.php';

class LibraryRouter
{
    public function router(): void
    {
        $route = $_GET['route'] ?? 'index';
        $controller = new LibraryController(new WorkRepository(), new LibraryView());

        if ($route === 'index') {
            $controller->index();
        } elseif ($route === 'ranking') {
            $controller->ranking();
        } elseif ($route === 'add') {
            $controller->addToLibrary();
        } elseif ($route === 'work') {
            $controller->work();
        } else {
            http_response_code(404);
            die('Route inconnue dans catalogue');
        }
    }
}

