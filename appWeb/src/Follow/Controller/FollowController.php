<?php 
require_once __DIR__ . '/../Model/FollowService.php';

class FollowController {

	private FollowService $followService;

	public function __construct() {
		$this->followService = new FollowService();
	}

    public function acceptFollowRequest(): void {
        $this->request('accept');
    }

    public function refuseFollowRequest(): void {
        $this->request('refuse');
    }

    public function sendFollowRequest(): void {
        $this->request('send');
    }

	private function request(string $action): void {
		if (session_status() === PHP_SESSION_NONE) {
			session_start();
		}

		if (!isset($_SESSION['utilisateur_id'])) {
			header('Location: index.php?module=user&route=signIn', true, 303);
			return;
		}

		if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            return;
        }

		$jeton = $_POST['csrf_token'] ?? null;

        if (!is_string($jeton)
            || !isset($_SESSION['csrf_token'])
            || !hash_equals($_SESSION['csrf_token'], $jeton)) {

            http_response_code(403);
            return;
        }

        $userId = (int) $_SESSION['utilisateur_id'];

        $champ = $action === 'send' ? 'id_suivi' : 'id_suiveur';

        $otherId = filter_var(
            $_POST[$champ] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($otherId === false) {
            http_response_code(400);
            return;
        }

        try {
            switch ($action) {
                case 'send':
                    $resultat = $this->followService
                        ->sendFollowRequest($userId, $otherId);
                    break;

                case 'accept':
                    $resultat = $this->followService
                        ->acceptFollowRequest($otherId, $userId);
                    break;

                case 'refuse':
                    $resultat = $this->followService
                        ->refuseFollowRequest($otherId, $userId);
                    break;

                default:
                    http_response_code(400);
                    return;
            }

            $_SESSION['follow_message'] = $resultat
                ? 'Opération réussie.'
                : 'Opération impossible.';

        } catch (LogicException $e) {
            $_SESSION['follow_message'] = $e->getMessage();

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $_SESSION['follow_message'] = 'Une erreur est survenue.';
        }

        if ($action === 'send') {
            header('Location: index.php?module=user&route=publicProfile&id=' . $otherId, true, 303);
        } else {
            header('Location: index.php?module=notification&route=index', true, 303);
        }
	}
}