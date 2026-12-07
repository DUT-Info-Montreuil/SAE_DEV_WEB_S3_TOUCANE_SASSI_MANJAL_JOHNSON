<?php
require_once __DIR__ . '/../Model/OeuvreRepository.php';
require_once __DIR__ . '/../View/LibraryView.php';

class LibraryController
{
    private OeuvreRepository $oeuvreRepository;
    private LibraryView $libraryView;

    public function __construct(OeuvreRepository $oeuvreRepository, LibraryView $libraryView)
    {
        $this->oeuvreRepository = $oeuvreRepository;
        $this->libraryView = $libraryView;
    }

    public function index(): void
    {
        $filters = [];
        foreach (['q', 'genre', 'type', 'note', 'annee', 'tri'] as $nom) {
            $filters[$nom] = is_string($_GET[$nom] ?? null) ? trim($_GET[$nom]) : '';
        }
        if (!in_array($filters['type'], ['film', 'serie'], true)) { $filters['type'] = ''; }
        if (!in_array($filters['note'], ['sans_note', '0', '1', '2', '3', '4', '5'], true)) { $filters['note'] = ''; }
        if (!in_array($filters['tri'], ['titre_asc', 'titre_desc', 'annee_desc', 'annee_asc', 'note_desc'], true)) { $filters['tri'] = 'titre_asc'; }
        $genres = $this->oeuvreRepository->findGenres();
        $years = $this->oeuvreRepository->findyears();
        if (!in_array($filters['genre'], array_map('strval', array_column($genres, 'id_genre')), true)) { $filters['genre'] = ''; }
        if (!in_array($filters['annee'], array_map('strval', $years), true)) { $filters['annee'] = ''; }
        $oeuvres = $this->oeuvreRepository->find($filters);
        $isConnected = isset($_SESSION['utilisateur_id']);
        $this->libraryView->displayLibrary($oeuvres, $isConnected, $filters, $genres, $years);
    }

    public function oeuvre(): void
    {
        $idOeuvre = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idOeuvre === false) {
            http_response_code(400);
            die('ID d\'œuvre invalide');
        }
        $oeuvre = $this->oeuvreRepository->findById($idOeuvre);
        if ($oeuvre === null) {
            http_response_code(404);
            die('Œuvre non trouvée');
        }
        $isConnected = isset($_SESSION['utilisateur_id']);
        $oeuvreView = new OeuvreView();
        if (!$oeuvre->isFilm()) {
            $seasons = $this->oeuvreRepository->findSeasonsBySerieId($idOeuvre);
            $oeuvreView->displayOeuvre($oeuvre, $isConnected, $seasons);
        } else {
            $oeuvreView->displayOeuvre($oeuvre, $isConnected);
        }
    }
}

