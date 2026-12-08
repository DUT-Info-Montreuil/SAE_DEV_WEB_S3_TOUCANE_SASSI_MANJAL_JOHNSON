<?php
require_once __DIR__ . '/../Model/UtilisateurRepository.php';
require_once __DIR__ . '/../View/UtilisateurView.php';

class UtilisateurController
{
    private UtilisateurRepository $utilisateurRepository;
    private UtilisateurView $utilisateurView;

    public function __construct(UtilisateurRepository $utilisateurRepository, UtilisateurView $utilisateurView)
    {
        $this->utilisateurRepository = $utilisateurRepository;
        $this->utilisateurView = $utilisateurView;
    }

    public function profil(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Un visiteur sans compte valide doit se connecter.
        if (!isset($_SESSION['utilisateur_id'])) {
            header('Location: index.php?module=utilisateur&route=connexion', true, 303);
            return;
        }

        $utilisateur = $this->utilisateurRepository->findById((int) $_SESSION['utilisateur_id']);

        if ($utilisateur === null) {
            unset($_SESSION['utilisateur_id'], $_SESSION['csrf_token']);
            session_regenerate_id(true);
            header('Location: index.php?module=utilisateur&route=connexion', true, 303);
            return;
        }

        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $this->utilisateurView->afficherProfil($utilisateur, $_SESSION['csrf_token']);
    }

    public function inscription(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($_SESSION['utilisateur_id'])) {
            header('Location: index.php?module=utilisateur&route=profil', true, 303);
            return;
        }
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        $valeurs = ['pseudo' => '', 'email' => '', 'bio' => ''];
        $erreurs = [];
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            foreach ($valeurs as $champ => $_) {
                $valeurs[$champ] = is_string($_POST[$champ] ?? null) ? trim($_POST[$champ]) : '';
            }
            $jeton = $_POST['csrf_token'] ?? null;
            if (!is_string($jeton) || !hash_equals($_SESSION['csrf_token'], $jeton)) {
                http_response_code(403);
                $erreurs[] = 'Le formulaire a expiré. Merci de réessayer.';
            } else {
                $motDePasse = is_string($_POST['mdp'] ?? null) ? $_POST['mdp'] : '';
                if ($valeurs['pseudo'] === '' || mb_strlen($valeurs['pseudo'], 'UTF-8') > 50) {
                    $erreurs[] = 'Le pseudo doit contenir entre 1 et 50 caractères.';
                }
                if (strlen($valeurs['email']) > 255 || !filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) {
                    $erreurs[] = 'L’adresse e-mail est invalide.';
                }
                if (mb_strlen($motDePasse, 'UTF-8') < 8 || strlen($motDePasse) > 72 || str_contains($motDePasse, "\0")) {
                    $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères et au maximum 72 octets.';
                }
                if (mb_strlen($valeurs['bio'], 'UTF-8') > 10000) {
                    $erreurs[] = 'La bio ne doit pas dépasser 10 000 caractères.';
                }
                if ($erreurs === []) {
                    $utilisateur = new Utilisateur(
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
                        if (!$this->utilisateurRepository->save($utilisateur)) {
                            $erreurs[] = 'Ce pseudo ou cette adresse e-mail est déjà utilisé.';
                        } else {
                            session_regenerate_id(true);
                            $_SESSION['utilisateur_id'] = $utilisateur->getId();
                            unset($_SESSION['csrf_token']);
                            header('Location: index.php?module=utilisateur&route=profil', true, 303);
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
        $this->utilisateurView->afficherInscription($valeurs, $erreurs, $_SESSION['csrf_token']);
    }

    public function connexion(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (isset($_SESSION['utilisateur_id'])) {
            header('Location: index.php?module=utilisateur&route=profil', true, 303);
            return;
        }
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $valeurs = ['email' => ''];
        $erreurs = [];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $valeurs['email'] = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
            $jeton = $_POST['csrf_token'] ?? null;

            if (!is_string($jeton) || !hash_equals($_SESSION['csrf_token'], $jeton)) {
                http_response_code(403);
                $erreurs[] = 'Le formulaire a expiré. Merci de réessayer.';
            } else {
                $motDePasse = is_string($_POST['mdp'] ?? null) ? $_POST['mdp'] : '';

                if ($valeurs['email'] === '' || $motDePasse === '') {
                    http_response_code(422);
                    $erreurs[] = 'Veuillez saisir votre adresse e-mail et votre mot de passe.';
                } else {
                    try {
                        $utilisateur = $this->utilisateurRepository->findByEmail($valeurs['email']);

                        if ($utilisateur === null || !password_verify($motDePasse, $utilisateur->getMotDePasse())) {
                            http_response_code(401);
                            $erreurs[] = 'Identifiants incorrects.';
                        } elseif ($utilisateur->estSuspendu()) {
                            http_response_code(403);
                            $erreurs[] = 'Ce compte est suspendu.';
                        } else {
                            session_regenerate_id(true);
                            $_SESSION['utilisateur_id'] = $utilisateur->getId();
                            unset($_SESSION['csrf_token']);
                            header('Location: index.php?module=utilisateur&route=profil', true, 303);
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

        $this->utilisateurView->afficherConnexion($valeurs, $erreurs, $_SESSION['csrf_token']);
    }

    public function deconnexion(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            http_response_code(405);
            header('Allow: POST');
            exit('Méthode non autorisée.');
        }

        $jeton = $_POST['csrf_token'] ?? null;
        if (!is_string($jeton) || !isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $jeton)) {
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

        header('Location: index.php?module=catalogue&route=index', true, 303);
    }
    
    public function modifierProfil(): void{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['utilisateur_id'])) {
        header('Location: index.php?module=utilisateur&route=connexion', true, 303);
        return;
    }

    $utilisateur = $this->utilisateurRepository->findById((int) $_SESSION['utilisateur_id']);

    if ($utilisateur === null) {
        unset($_SESSION['utilisateur_id'], $_SESSION['csrf_token']);
        session_regenerate_id(true);
        header('Location: index.php?module=utilisateur&route=connexion', true, 303);
        return;
    }

    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    // Pré-remplissage avec les données actuelles de l'utilisateur
    $valeurs = [
        'pseudo' => $utilisateur->getPseudo(),
        'email'  => $utilisateur->getEmail(),
        'bio'    => $utilisateur->getBio(),
    ];
    $erreurs = [];

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        foreach ($valeurs as $champ => $_) {
            $valeurs[$champ] = is_string($_POST[$champ] ?? null) ? trim($_POST[$champ]) : '';
        }

        $jeton = $_POST['csrf_token'] ?? null;
        if (!is_string($jeton) || !hash_equals($_SESSION['csrf_token'], $jeton)) {
            http_response_code(403);
            $erreurs[] = 'Le formulaire a expiré. Merci de réessayer.';
        } else {
            $motDePasse = is_string($_POST['mdp'] ?? null) ? $_POST['mdp'] : '';

            if ($valeurs['pseudo'] === '' || mb_strlen($valeurs['pseudo'], 'UTF-8') > 50) {
                $erreurs[] = 'Le pseudo doit contenir entre 1 et 50 caractères.';
            }
            if (strlen($valeurs['email']) > 255 || !filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) {
                $erreurs[] = 'L’adresse e-mail est invalide.';
            }
            // Le mot de passe n'est vérifié que s'il a été rempli
            if ($motDePasse !== '' && (mb_strlen($motDePasse, 'UTF-8') < 8 || strlen($motDePasse) > 72 || str_contains($motDePasse, "\0"))) {
                $erreurs[] = 'Le mot de passe doit contenir au moins 8 caractères et au maximum 72 octets.';
            }
            if (mb_strlen($valeurs['bio'], 'UTF-8') > 10000) {
                $erreurs[] = 'La bio ne doit pas dépasser 10 000 caractères.';
            }

            if ($erreurs === []) {
                // On garde l'ancien hash si le champ mot de passe est resté vide
                $hashMdp = $motDePasse !== ''
                    ? password_hash($motDePasse, PASSWORD_DEFAULT)
                    : $utilisateur->getMotDePasse();

                $utilisateurModifie = new Utilisateur(
                    $utilisateur->getId(),
                    $valeurs['pseudo'],
                    strtolower($valeurs['email']),
                    $hashMdp,
                    $utilisateur->getAvatar(), // ou l'attribut correspondant dans ta classe Utilisateur
                    $valeurs['bio'],
                    $utilisateur->getDateCreation(),
                    $utilisateur->estVerifie(),
                    $utilisateur->estSuspendu(),
                    $utilisateur->getRoleId()
                );

                try {
                    if (!$this->utilisateurRepository->update($utilisateurModifie)) {
                        $erreurs[] = 'Ce pseudo ou cette adresse e-mail est déjà utilisé.';
                    } else {
                        unset($_SESSION['csrf_token']);
                        header('Location: index.php?module=utilisateur&route=profil', true, 303);
                        return;
                    }
                } catch (PDOException $erreur) {
                    error_log($erreur->getMessage());
                    http_response_code(500);
                    $erreurs[] = 'Impossible de modifier le profil pour le moment. Merci de réessayer.';
                }
            }

            if ($erreurs !== [] && http_response_code() !== 500) {
                http_response_code(422);
            }
        }
    }

        $this->utilisateurView->afficherProfil($utilisateur, $_SESSION['csrf_token'], $valeurs, $erreurs);

}


}
