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
        $filtres = [];
        foreach (['q', 'genre', 'type', 'note', 'annee', 'tri'] as $nom) {
            $filtres[$nom] = is_string($_GET[$nom] ?? null) ? trim($_GET[$nom]) : '';
        }
        if (!in_array($filtres['type'], ['film', 'serie'], true)) { $filtres['type'] = ''; }
        if (!in_array($filtres['note'], ['sans_note', '0', '1', '2', '3', '4', '5'], true)) { $filtres['note'] = ''; }
        if (!in_array($filtres['tri'], ['titre_asc', 'titre_desc', 'annee_desc', 'annee_asc', 'note_desc'], true)) { $filtres['tri'] = 'titre_asc'; }
        $genres = $this->oeuvreRepository->findGenres();
        $annees = $this->oeuvreRepository->findAnnees();
        if (!in_array($filtres['genre'], array_map('strval', array_column($genres, 'id_genre')), true)) { $filtres['genre'] = ''; }
        if (!in_array($filtres['annee'], array_map('strval', $annees), true)) { $filtres['annee'] = ''; }
        $oeuvres = $this->oeuvreRepository->rechercher($filtres);
        $estConnecte = isset($_SESSION['utilisateur_id']);
        $this->catalogueView->afficherCatalogue($oeuvres, $estConnecte, $filtres, $genres, $annees);
    }
}

