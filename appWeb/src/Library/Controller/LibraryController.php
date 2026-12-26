<?php
require_once __DIR__ . '/../Model/WorkRepository.php';
require_once __DIR__ . '/../View/LibraryView.php';

class LibraryController
{
    private WorkRepository $workRepository;
    private LibraryView $libraryView;

    public function __construct(WorkRepository $workRepository, LibraryView $libraryView)
    {
        $this->workRepository = $workRepository;
        $this->libraryView = $libraryView;
    }

    public function index(): void
    {
        [$filters, $genres, $years] = $this->prepareFilters(
            ['titre_asc', 'titre_desc', 'annee_desc', 'annee_asc', 'note_desc'],
            'titre_asc'
        );
        $works = $this->workRepository->find($filters);
        $isConnected = isset($_SESSION['utilisateur_id']);
        $this->libraryView->displayLibrary($works, $isConnected, $filters, $genres, $years);
    }

    public function ranking(): void
    {
        [$filters, $genres, $years] = $this->prepareFilters(
            ['score', 'suivis', 'avis', 'note'],
            'score'
        );
        $limit = is_string($_GET['limite'] ?? null) ? trim($_GET['limite']) : '50';
        $filters['limite'] = in_array($limit, ['10', '20', '50', '100'], true) ? $limit : '50';
        $works = $this->workRepository->findRanking($filters, (int) $filters['limite']);
        $isConnected = isset($_SESSION['utilisateur_id']);
        $this->libraryView->displayRanking($works, $isConnected, $filters, $genres, $years);
    }

    private function prepareFilters(array $allowedSorts, string $defaultSort): array
    {
        $filters = [];
        foreach (['q', 'genre', 'type', 'note', 'annee', 'tri'] as $nom) {
            $filters[$nom] = is_string($_GET[$nom] ?? null) ? trim($_GET[$nom]) : '';
        }
        if (!in_array($filters['type'], ['film', 'serie'], true)) { $filters['type'] = ''; }
        if (!in_array($filters['note'], ['sans_note', '0', '1', '2', '3', '4', '5'], true)) { $filters['note'] = ''; }
        if (!in_array($filters['tri'], $allowedSorts, true)) { $filters['tri'] = $defaultSort; }
        $genres = $this->workRepository->findGenres();
        $years = $this->workRepository->findyears();
        if (!in_array($filters['genre'], array_map('strval', array_column($genres, 'id_genre')), true)) { $filters['genre'] = ''; }
        if (!in_array($filters['annee'], array_map('strval', $years), true)) { $filters['annee'] = ''; }
        return [$filters, $genres, $years];
    }

    public function work(): void
    {
        $idWork = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idWork === false) {
            http_response_code(400);
            die('ID d\'œuvre invalide');
        }

        $work = $this->workRepository->findById($idWork);
        if ($work === null) {
            http_response_code(404);
            die('Œuvre non trouvée');
        }

        $isConnected = isset($_SESSION['utilisateur_id']);
        $WorkView = new WorkView();
        $avis = $this->workRepository->findAvisByOeuvreId($idWork);
        $seasons = null;

        if (!$work->isFilm()) {
            $seasons = $this->workRepository->findSeasonsBySerieId($idWork);

        }

        $WorkView->displayWork($work, $isConnected, $seasons, $avis);


    }

    public function addToLibrary(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }


        if (!isset($_SESSION['utilisateur_id'])) {
            header('Location: index.php?module=user&route=signIn', true, 303);
            return;
        }


        if ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
            !isset($_POST['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
            http_response_code(403);
            die('Jeton CSRF invalide ou méthode non autorisée.');
        }

        $workId = filter_var($_POST['id_oeuvre'] ?? null, FILTER_VALIDATE_INT);
        $statut = is_string($_POST['statut'] ?? null) ? trim($_POST['statut']) : 'a_voir';

        if ($workId !== false) {
            $userId = (int) $_SESSION['utilisateur_id'];

            $this->workRepository->addToLibrary($userId, $workId, $statut);
        }

        header('Location: index.php?module=library&route=work&id=' . $workId, true, 303);
        exit;
    }


}

