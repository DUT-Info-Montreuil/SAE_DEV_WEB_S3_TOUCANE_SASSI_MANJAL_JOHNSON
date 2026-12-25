<?php
require_once __DIR__ . '/../../Common/Csrf.php';
require_once __DIR__ . '/../../Library/Model/WorkRepository.php';
require_once __DIR__ . '/../Model/UserRepository.php';
require_once __DIR__ . '/../View/UserView.php';
require_once __DIR__ . '/../../Follow/Model/FollowRepository.php';

class UserController
{
    private UserRepository $userRepository;
    private UserView $userView;

    public function __construct(UserRepository $userRepository, UserView $userView)
    {
        $this->userRepository = $userRepository;
        $this->userView = $userView;
    }

    public function profile(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Un visiteur sans compte valide doit se connecter.
        if (!isset($_SESSION['utilisateur_id'])) {
            header('Location: index.php?module=user&route=signIn', true, 303);
            return;
        }

        $user = $this->userRepository->findById((int) $_SESSION['utilisateur_id']);

        if ($user === null) {
            unset($_SESSION['utilisateur_id'], $_SESSION['csrf_token']);
            session_regenerate_id(true);
            header('Location: index.php?module=user&route=signIn', true, 303);
            return;
        }

        $csrfToken = Csrf::token();

        $values = ['pseudo' => $user->getPseudo(), 'email' => $user->getEmail(), 'bio' => $user->getBio()];
        $errors = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $values = $this->readAccountValues();
            if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                $errors[] = 'Le formulaire a expiré. Merci de réessayer.';
            } else {
                $password = is_string($_POST['mdp'] ?? null) ? $_POST['mdp'] : '';
                $errors = $this->validateAccount($values, $password, false);

                if ($errors === []) {
                    try {
                        if ($this->userRepository->updateProfile(
                            (int) $user->getId(),
                            $values['pseudo'],
                            strtolower($values['email']),
                            $values['bio'],
                            $password === '' ? null : password_hash($password, PASSWORD_DEFAULT)
                        )) {
                            unset($_SESSION['csrf_token']);
                            header('Location: index.php?module=user&route=profile', true, 303);
                            return;
                        }
                        $errors[] = 'Ce pseudo ou cette adresse e-mail est déjà utilisé.';
                    } catch (PDOException $exception) {
                        error_log($exception->getMessage());
                        http_response_code(500);
                        $errors[] = 'Impossible de modifier le profil pour le moment. Merci de réessayer.';
                    }
                }
                if ($errors !== [] && http_response_code() !== 500) {
                    http_response_code(422);
                }
            }
        }

        $workRepository = new WorkRepository();
        $works = $workRepository->findUserFollowingWorkByUserId((int) $user->getId());

        $followRepository = new FollowRepository();

        $followers = $followRepository->getFollowersList($user->getId());
        $following = $followRepository->getFollowingList($user->getId());

        $this->userView->displayProfile($user, $csrfToken, $values, $errors, $works, $followers, $following);
    }

    public function registration(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($_SESSION['utilisateur_id'])) {
            header('Location: index.php?module=user&route=profile', true, 303);
            return;
        }
        $csrfToken = Csrf::token();
        $valeurs = ['pseudo' => '', 'email' => '', 'bio' => ''];
        $erreurs = [];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $valeurs = $this->readAccountValues();
            if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                $erreurs[] = 'Le formulaire a expiré. Merci de réessayer.';
            } else {
                $motDePasse = is_string($_POST['mdp'] ?? null) ? $_POST['mdp'] : '';
                $erreurs = $this->validateAccount($valeurs, $motDePasse, true);
                if ($erreurs === []) {
                    $user = new User(
                        null,
                        $valeurs['pseudo'],
                        strtolower($valeurs['email']),
                        password_hash($motDePasse, PASSWORD_DEFAULT),
                        '',
                        $valeurs['bio'],
                        time(),
                        false,
                        false,
                        2
                    );
                    try {
                        if (!$this->userRepository->save($user)) {
                            $erreurs[] = 'Ce pseudo ou cette adresse e-mail est déjà utilisé.';
                        } else {
                            session_regenerate_id(true);
                            $_SESSION['utilisateur_id'] = $user->getId();
                            unset($_SESSION['csrf_token']);
                            header('Location: index.php?module=user&route=profile', true, 303);
                            return;
                        }
                    } catch (PDOException $erreur) {
                        error_log($erreur->getMessage());
                        http_response_code(500);
                        $erreurs[] = 'Impossible de créer le compte pour le moment. Merci de réessayer.';
                    }
                }
                if ($erreurs !== [] && http_response_code() !== 500) {
                    http_response_code(422);
                }
            }
        }
        $this->userView->displayRegistration($valeurs, $erreurs, $csrfToken);
    }

    private function readAccountValues(): array
    {
        $values = [];
        foreach (['pseudo', 'email', 'bio'] as $field) {
            $values[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
        }
        return $values;
    }

    private function validateAccount(array $values, string $password, bool $passwordRequired): array
    {
        $errors = [];
        if ($values['pseudo'] === '' || mb_strlen($values['pseudo'], 'UTF-8') > 50) {
            $errors[] = 'Le pseudo doit contenir entre 1 et 50 caractères.';
        }
        if (strlen($values['email']) > 255 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'L’adresse e-mail est invalide.';
        }
        if (($passwordRequired || $password !== '') &&
            (mb_strlen($password, 'UTF-8') < 8 || strlen($password) > 72 || str_contains($password, "\0"))) {
            $errors[] = 'Le mot de passe doit contenir au moins 8 caractères et au maximum 72 octets.';
        }
        if (mb_strlen($values['bio'], 'UTF-8') > 10000) {
            $errors[] = 'La bio ne doit pas dépasser 10 000 caractères.';
        }
        return $errors;
    }

    public function signIn(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($_SESSION['utilisateur_id'])) {
            header('Location: index.php?module=user&route=profile', true, 303);
            return;
        }
        $csrfToken = Csrf::token();

        $valeurs = ['email' => ''];
        $erreurs = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $valeurs['email'] = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
            if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
                http_response_code(403);
                $erreurs[] = 'Le formulaire a expiré. Merci de réessayer.';
            } else {
                $motDePasse = is_string($_POST['mdp'] ?? null) ? $_POST['mdp'] : '';

                if ($valeurs['email'] === '' || $motDePasse === '') {
                    http_response_code(422);
                    $erreurs[] = 'Veuillez saisir votre adresse e-mail et votre mot de passe.';
                } else {
                    try {
                        $user = $this->userRepository->findByEmail($valeurs['email']);

                        if ($user === null || !password_verify($motDePasse, $user->getPassword())) {
                            http_response_code(401);
                            $erreurs[] = 'Identifiants incorrects.';
                        } elseif ($user->isSuspended()) {
                            http_response_code(403);
                            $erreurs[] = 'Ce compte est suspendu.';
                        } else {
                            session_regenerate_id(true);
                            $_SESSION['utilisateur_id'] = $user->getId();
                            unset($_SESSION['csrf_token']);
                            header('Location: index.php?module=user&route=profile', true, 303);
                            return;
                        }
                    } catch (PDOException $erreur) {
                        error_log($erreur->getMessage());
                        http_response_code(500);
                        $erreurs[] = 'Impossible de vous connecter pour le moment. Merci de réessayer.';
                    }
                }
            }
        }

        $this->userView->displaySignIn($valeurs, $erreurs, $csrfToken);
    }

    public function signOut(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Méthode non autorisée.');
        }

        if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
            http_response_code(403);
            exit('Jeton CSRF invalide.');
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $parametres = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 3600,
                'path' => $parametres['path'] ?: '/',
                'domain' => $parametres['domain'] ?? '',
                'secure' => (bool) ($parametres['secure'] ?? false),
                'httponly' => (bool) ($parametres['httponly'] ?? true),
                'samesite' => $parametres['samesite'] ?: 'Lax',
            ]);
        }

        session_destroy();

        header('Location: index.php?module=library&route=index', true, 303);
    }

    public function publicProfile(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $id = filter_var(
            $_GET['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        if ($id === false) {
            http_response_code(400);
            return;
        }

        $user = $this->userRepository->findById($id);

        if ($user === null || $user->profilPrivate() || $user->isSuspended()) {
            http_response_code(404);
            return;
        }

        $connectedId = isset($_SESSION['utilisateur_id'])
            ? (int) $_SESSION['utilisateur_id']
            : null;

        if ($connectedId === $id) {
            header('Location: index.php?module=user&route=profile', true, 303);
            return;
        }

        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $followRepository = new FollowRepository();

        $followers = $followRepository->getFollowers($id);
        $following = $followRepository->getFollowing($id);

        $follow = null;

        if ($connectedId !== null) {
            $follow = $followRepository->findById($connectedId, $id);
        }

        $this->userView->displayPublicProfile(
            $user,
            count($followers),
            count($following),
            $follow,
            $connectedId,
            $_SESSION['csrf_token']
        );
    }
}
