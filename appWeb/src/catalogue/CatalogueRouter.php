<?php
require_once __DIR__ . '/Model/OeuvreRepository.php';
require_once __DIR__ . '/view/CatalogueView.php';
require_once __DIR__ . '/controller/CatalogueController.php';

class CatalogueRouter
{
    public function router(): void
    {
        $route = $_GET['route'] ?? 'index';
        $controller = new CatalogueController(new OeuvreRepository(), new CatalogueView());

        if ($route === 'index') {
            $controller->index();
        } else {
            http_response_code(404);
            die('Route inconnue dans catalogue');
        }
    }
}

