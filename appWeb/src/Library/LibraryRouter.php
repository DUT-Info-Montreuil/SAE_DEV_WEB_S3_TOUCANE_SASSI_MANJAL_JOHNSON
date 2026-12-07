<?php
require_once __DIR__ . '/Model/OeuvreRepository.php';
require_once __DIR__ . '/View/LibraryView.php';
require_once __DIR__ . '/View/OeuvreView.php';
require_once __DIR__ . '/Controller/LibraryController.php';

class LibraryRouter
{
    public function router(): void
    {
        $route = $_GET['route'] ?? 'index';
        $controller = new LibraryController(new OeuvreRepository(), new LibraryView());

        if ($route === 'index') {
            $controller->index();
        } 
        else if ($route === 'oeuvre') {
            $controller->oeuvre();
        }
        else {
            http_response_code(404);
            die('Route inconnue dans catalogue');
        }
    }
}

