<?php
require_once __DIR__ . '/../Model/OeuvreRepository.php';
require_once __DIR__ . '/../View/CatalogueView.php';

class CatalogueController
{
    private OeuvreRepository $oeuvreRepository;
    private CatalogueView $catalogueView;

    public function __construct(OeuvreRepository $oeuvreRepository, CatalogueView $catalogueView)
    {
        $this->oeuvreRepository = $oeuvreRepository;
        $this->catalogueView = $catalogueView;
    }

    public function index(): void
    {
        $recherche = trim($_GET['q'] ?? '');

        if ($recherche !== '') {
            $oeuvres = $this->oeuvreRepository->rechercherParTitre($recherche);
        } else {
            $oeuvres = $this->oeuvreRepository->findAll();
        }

        $estConnecte = isset($_SESSION['utilisateur_id']);
        $this->catalogueView->afficherCatalogue($oeuvres, $estConnecte, $recherche);
    }

}

