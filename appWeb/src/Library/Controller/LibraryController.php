<?php
require_once __DIR__ . '/../../Common/Csrf.php';
require_once __DIR__ . '/../Model/ReviewRepository.php';
require_once __DIR__ . '/../Model/WorkRepository.php';
require_once __DIR__ . '/../View/LibraryView.php';
require_once __DIR__ . '/../View/WorkView.php';

class LibraryController
{
    public function __construct(
        private WorkRepository $workRepository,
        private ReviewRepository $reviewRepository,
        private LibraryView $libraryView,
        private WorkView $workView
    ) {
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

        $userId = $_SESSION['utilisateur_id'] ?? null;
        $isConnected = $userId !== null;
        $userRating = null;
        $csrfToken = null;
        if ($isConnected) {
            $userRating = $this->reviewRepository->findUserRating((int) $userId, $idWork);
            $csrfToken = Csrf::token();
        }

        $avis = $this->reviewRepository->findByWorkId($idWork);
        $seasons = $work->isFilm() ? null : $this->workRepository->findSeasonsBySerieId($idWork);
        $this->workView->displayWork($work, $isConnected, $seasons, $avis, $userRating, $csrfToken);
    }

    public function rateWork(): void
    {
        $userId = $_SESSION['utilisateur_id'] ?? null;
        if ($userId === null) {
            http_response_code(401);
            exit('Connecte-toi pour noter cette œuvre.');
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Méthode non autorisée.');
        }

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Jeton CSRF invalide.');
        }

        $idWork = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($idWork === false) {
            http_response_code(400);
            exit('Identifiant d’œuvre invalide.');
        }

        $rating = filter_var($_POST['note'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 5]]);
        if ($rating === false) {
            http_response_code(422);
            exit('Choisis une note entière entre 0 et 5 étoiles.');
        }

        if (!$this->reviewRepository->saveRating((int) $userId, $idWork, $rating)) {
            http_response_code(404);
            exit('Œuvre non trouvée.');
        }

        header('Location: index.php?module=library&route=work&id=' . $idWork . '#notation', true, 303);
    }
}

