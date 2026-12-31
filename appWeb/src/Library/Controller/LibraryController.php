<?php
require_once __DIR__ . '/../../Common/Csrf.php';
require_once __DIR__ . '/../Model/ReviewRepository.php';
require_once __DIR__ . '/../Model/SeriesRatingRepository.php';
require_once __DIR__ . '/../Model/WorkRepository.php';
require_once __DIR__ . '/../View/LibraryView.php';
require_once __DIR__ . '/../View/SeasonView.php';
require_once __DIR__ . '/../View/WorkView.php';

class LibraryController
{
    private const EPISODES_PER_PAGE = 25;

    public function __construct(
        private WorkRepository $workRepository,
        private ReviewRepository $reviewRepository,
        private LibraryView $libraryView,
        private WorkView $workView,
        private SeriesRatingRepository $seriesRatingRepository,
        private SeasonView $seasonView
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
        if (!in_array($filters['type'], ['film', 'serie'], true)) {
            $filters['type'] = '';
        }
        if (!in_array($filters['note'], ['sans_note', '0', '1', '2', '3', '4', '5'], true)) {
            $filters['note'] = '';
        }
        if (!in_array($filters['tri'], $allowedSorts, true)) {
            $filters['tri'] = $defaultSort;
        }
        $genres = $this->workRepository->findGenres();
        $years = $this->workRepository->findyears();
        if (!in_array($filters['genre'], array_map('strval', array_column($genres, 'id_genre')), true)) {
            $filters['genre'] = '';
        }
        if (!in_array($filters['annee'], array_map('strval', $years), true)) {
            $filters['annee'] = '';
        }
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
        $canRate = $isConnected && $this->workRepository->canRate((int) $userId, $idWork);
        $userRating = null;
        $userComment = null;
        $csrfToken = $isConnected ? Csrf::token() : null;
        if ($canRate) {
            $userRating = $this->reviewRepository->findUserRating((int) $userId, $idWork);
            $userComment = $this->reviewRepository->findUserComment((int) $userId, $idWork);
        }

        $avis = $this->reviewRepository->findByWorkId($idWork, $isConnected ? (int) $userId : null);
        $seasons = $work->isFilm() ? null : $this->workRepository->findSeasonsBySerieId($idWork);
        $progress = $isConnected ? $this->workRepository->findProgress((int) $userId, $idWork) : null;
        $this->workView->displayWork($work, $isConnected, $seasons, $avis, $userRating, $csrfToken, $userComment, $canRate, $progress);
    }

    public function markWatched(): void
    {
        $userId = $this->requireReviewUser();
        $idWork = $this->readPositiveId($_POST['id'] ?? null, 'Identifiant d’œuvre invalide.');

        if (!$this->workRepository->markAsWatched($userId, $idWork)) {
            http_response_code(404);
            exit('Œuvre non trouvée.');
        }

        header('Location: index.php?module=library&route=work&id=' . $idWork . '#notation', true, 303);
    }

    public function rateWork(): void
    {
        $userId = $this->requireReviewUser();
        $idWork = $this->readPositiveId($_POST['id'] ?? null, 'Identifiant d’œuvre invalide.');
        $rating = $this->readRating();
        $this->requireWatchedWork($userId, $idWork);

        if (!$this->reviewRepository->saveRating($userId, $idWork, $rating)) {
            http_response_code(404);
            exit('Œuvre non trouvée.');
        }

        header('Location: index.php?module=library&route=work&id=' . $idWork . '#notation', true, 303);
    }

    public function commentWork(): void
    {
        $userId = $this->requireReviewUser();
        $idWork = $this->readPositiveId($_POST['id'] ?? null, 'Identifiant d’œuvre invalide.');
        $input = $_POST['commentaire'] ?? null;
        $comment = is_string($input) ? preg_replace('/\A[\p{Z}\s]+|[\p{Z}\s]+\z/u', '', $input) : null;
        if ($comment === null || $comment === '') {
            http_response_code(422);
            exit('Écris un commentaire avant de le publier.');
        }

        $this->requireWatchedWork($userId, $idWork);
        if (!$this->reviewRepository->createComment($userId, $idWork, $comment)) {
            http_response_code(409);
            exit('Un commentaire existe déjà. Utilise son action Modifier.');
        }

        header('Location: index.php?module=library&route=work&id=' . $idWork . '#avis', true, 303);
    }

    public function reportComment(): void
    {
        // Réutilise les contrôles de session, de méthode POST et de jeton CSRF.
        $userId = $this->requireReviewUser();
        $workId = $this->readPositiveId($_POST['id'] ?? null, 'Identifiant d’œuvre invalide.');
        $reviewId = $this->readPositiveId($_POST['review_id'] ?? null, 'Identifiant de commentaire invalide.');
        $avis = $this->reviewRepository->findById($reviewId);
        if ($avis === null) {
            http_response_code(404);
            exit('Commentaire introuvable.');

        }
        if ((int) $avis['id_utilisateur'] === $userId) {
            http_response_code(403);
            exit('Tu ne peux pas signaler ton propre commentaire');
        }


        if (!$this->reviewRepository->reportComment($userId, $reviewId, $workId)) {
            http_response_code(404);
            exit('Commentaire non trouvé pour cette œuvre.');
        }

        header('Location: index.php?module=library&route=work&id=' . $workId . '#avis', true, 303);
    }

    private function requireWatchedWork(int $userId, int $workId): void
    {
        if ($this->workRepository->canRate($userId, $workId)) {
            return;
        }
        if ($this->workRepository->findById($workId) === null) {
            http_response_code(404);
            exit('Œuvre non trouvée.');
        }

        http_response_code(403);
        exit('Indique que tu as terminé cette œuvre avant de donner ton avis.');
    }

    public function season(): void
    {
        $seasonId = $this->readPositiveId($_GET['id'] ?? null, 'Identifiant de saison invalide.');
        $season = $this->seriesRatingRepository->findSeason($seasonId);
        if ($season === null) {
            http_response_code(404);
            exit('Saison non trouvée.');
        }

        $userId = isset($_SESSION['utilisateur_id']) ? (int) $_SESSION['utilisateur_id'] : null;
        $rating = $userId === null ? null : $this->seriesRatingRepository->findSeasonRating($userId, $seasonId);
        $csrfToken = $userId === null ? null : Csrf::token();
        $episodes = $this->seriesRatingRepository->findEpisodes($seasonId, $userId, (int) $season['episode_count']);

        $pageCount = max(1, (int) ceil(count($episodes) / self::EPISODES_PER_PAGE));
        $requestedPage = filter_var($_GET['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $page = min($requestedPage ?: 1, $pageCount);
        $episodesOnPage = array_slice($episodes, ($page - 1) * self::EPISODES_PER_PAGE, self::EPISODES_PER_PAGE);
        $this->seasonView->display($season, $episodesOnPage, $rating, $csrfToken, $page, $pageCount);
    }

    public function rateSeason(): void
    {
        $userId = $this->requireReviewUser();
        $seasonId = $this->readPositiveId($_POST['id'] ?? null, 'Identifiant de saison invalide.');
        $rating = $this->readRating();

        if (!$this->seriesRatingRepository->saveSeasonRating($userId, $seasonId, $rating)) {
            http_response_code(404);
            exit('Saison non trouvée.');
        }

        $this->redirectToSeason($seasonId, 'season-rating');
    }

    public function rateEpisode(): void
    {
        $userId = $this->requireReviewUser();
        $seasonId = $this->readPositiveId($_POST['id'] ?? null, 'Identifiant de saison invalide.');
        $episodeNumber = $this->readPositiveId($_POST['episode'] ?? null, 'Numéro d’épisode invalide.');
        $rating = $this->readRating();

        if (!$this->seriesRatingRepository->saveEpisodeRating($userId, $seasonId, $episodeNumber, $rating)) {
            http_response_code(404);
            exit('Épisode non trouvé dans cette saison.');
        }

        $this->redirectToSeason($seasonId, 'episode-' . $episodeNumber);
    }

    private function requireReviewUser(): int
    {
        $userId = $_SESSION['utilisateur_id'] ?? null;
        if ($userId === null) {
            http_response_code(401);
            exit('Connecte-toi pour donner ton avis.');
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

        return (int) $userId;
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


        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Méthode non autorisée.');
        }

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Jeton CSRF invalide.');
        }

        $workId = $this->readPositiveId($_POST['id_oeuvre'] ?? null, 'Identifiant d’œuvre invalide.');
        $statut = is_string($_POST['statut'] ?? null) ? trim($_POST['statut']) : null;
        if (!in_array($statut, ['a_voir', 'en_cours', 'termine', 'abandonne'], true)) {
            $statut = null;
        }

        $userId = (int) $_SESSION['utilisateur_id'];
        $this->workRepository->addToLibrary($userId, $workId, $statut);

        header('Location: index.php?module=library&route=work&id=' . $workId, true, 303);
        exit;
    }



    private function readPositiveId(mixed $value, string $errorMessage): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            http_response_code(400);
            exit($errorMessage);
        }

        return $id;
    }

    private function readRating(): int
    {
        $rating = filter_var($_POST['note'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 5]]);
        if ($rating === false) {
            http_response_code(422);
            exit('Choisis une note entière entre 0 et 5 étoiles.');
        }

        return $rating;
    }

    private function redirectToSeason(int $seasonId, string $anchor): void
    {
        $page = filter_var($_POST['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        header('Location: index.php?module=library&route=season&id=' . $seasonId . '&page=' . $page . '#' . $anchor, true, 303);
    }

    public function resumeSeries(): void
    {
        $userId = $this->requireReviewUser();
        $workId = $this->readPositiveId($_POST['id'] ?? null, 'Identifiant de série invalide.');
        if (!$this->workRepository->resumeSeries($userId, $workId)) {
            http_response_code(404);
            exit('Série absente de ta bibliothèque.');
        }
        header('Location: index.php?module=library&route=work&id=' . $workId . '#progression', true, 303);
    }

    public function saveProgress(): void
    {
        $userId = $this->requireReviewUser();
        $workId = $this->readPositiveId($_POST['id'] ?? null, 'Identifiant de série invalide.');
        $episodeNumber = $this->readPositiveId($_POST['episode'] ?? null, 'Numéro d’épisode invalide.');
        $seasonNumber = filter_var($_POST['season'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($seasonNumber === false) {
            http_response_code(422);
            exit('Numéro de saison invalide.');
        }
        $saved = $this->workRepository->saveProgress($userId, $workId, $seasonNumber, $episodeNumber);
        if ($saved === false) {
            http_response_code(422);
            exit('Impossible d’enregistrer cette progression.');
        }
        header('Location: index.php?module=library&route=work&id=' . $workId . '#progression', true, 303);
    }

    public function setEpisodeWatched(): void
    {
        $userId = $this->requireReviewUser();

        $seasonId = $this->readPositiveId(
            $_POST['id'] ?? null,
            'Identifiant de saison invalide.'
        );

        $episodeNumber = $this->readPositiveId(
            $_POST['episode'] ?? null,
            'Numéro d’épisode invalide.'
        );

        $watchedInput = $_POST['watched'] ?? null;

        if (!in_array($watchedInput, ['0', '1'], true)) {
            http_response_code(422);
            exit('État de visionnage invalide.');
        }

        $watched = $watchedInput === '1';
        $saved = $this->seriesRatingRepository->setEpisodeWatched($userId, $seasonId, $episodeNumber, $watched);
        if ($saved === false) {
            http_response_code(422);
            exit('Impossible de modifier le visionnage de cet épisode.');
        }
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode([
            'success' => true,
            'watched' => $watched,
        ]);

    }

    public function updateComment(): void
    {
        $userId = $this->requireReviewUser();
        $reviewId = $this->readPositiveId($_POST['review_id'] ?? null, 'Identifiant de review invalide');
        $avis = $this->reviewRepository->findById($reviewId);
        if ($avis === null) {
            http_response_code(404);
            exit('commentaire invalide');
        }
        if ((int) $avis['id_utilisateur'] !== $userId) {
            http_response_code(403);
            exit('Tu ne peux pas modifier le commentaire d’un autre utilisateur.');
        }
        $input = $_POST['commentaire'] ?? null;
        $comment = is_string($input) ? preg_replace('/\A[\p{Z}\s]+|[\p{Z}\s]+\z/u', '', $input) : null;
        if ($comment === null || $comment === '') {
            http_response_code(422);
            exit('Écris un commentaire avant de le publier.');
        }
        $saved = $this->reviewRepository->updateComment($userId, $reviewId, $comment);
        if ($saved === false) {
            http_response_code(422);
            exit('Impossible de modifier ce commentaire.');

        }

        header('Location: index.php?module=library&route=work&id=' . (int) $avis['id_oeuvre'] . '#avis', true, 303);
    }
    public function deleteComment(): void
    {
        $userId = $this->requireReviewUser();
        $reviewId = $this->readPositiveId($_POST['review_id'] ?? null, 'Identifiant de review invalide');
        $avis = $this->reviewRepository->findById($reviewId);
        if ($avis === null) {
            http_response_code(404);
            exit('commentaire invalide');
        }
        if ((int) $avis['id_utilisateur'] !== $userId) {
            http_response_code(403);
            exit('Tu ne peux pas supprimer le commentaire d’un autre utilisateur.');
        }
        $deleted = $this->reviewRepository->deleteComment(
            $userId,
            $reviewId
        );
        if ($deleted === false) {
            http_response_code(422);
            exit('Impossible de supprimer ce commentaire.');
        }
        header('Location: index.php?module=library&route=work&id=' . (int) $avis['id_oeuvre'] . '#avis', true, 303);
    }

    public function myLibrary(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['utilisateur_id'])) {
            header('Location: index.php?module=user&route=signIn', true, 303);
            exit;
        }

        $userId = (int) $_SESSION['utilisateur_id'];

        $statut = is_string($_GET['statut'] ?? null) ? trim($_GET['statut']) : null;
        if (!in_array($statut, ['a_voir', 'en_cours', 'termine', 'abandonne'], true)) {
            $statut = null;
        }

        $recherche = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';

        $works = $this->workRepository->findUserFollowingWorkByUserId($userId, $statut, $recherche);

        require_once __DIR__ . '/../../User/Model/UserRepository.php';
        $userRepository = new UserRepository();
        $user = $userRepository->findById($userId);

        if ($user === null) {
            http_response_code(404);
            exit('Utilisateur introuvable.');
        }

        require_once __DIR__ . '/../../User/View/PersonalLibraryView.php';
        $view = new PersonalLibraryView();
        $view->display($user, $works, Csrf::token());
    }

}

