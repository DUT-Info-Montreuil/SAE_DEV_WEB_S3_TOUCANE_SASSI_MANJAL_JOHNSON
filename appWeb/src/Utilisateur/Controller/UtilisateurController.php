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

        // Un visiteur sans compte valide doit passer par l’inscription.
        if (!isset($_SESSION['utilisateur_id'])) {
            header('Location: index.php?module=utilisateur&route=inscription', true, 303);
            return;
        }

        $utilisateur = $this->utilisateurRepository->findById((int) $_SESSION['utilisateur_id']);

        if ($utilisateur === null) {
            unset($_SESSION['utilisateur_id'], $_SESSION['csrf_token']);
            session_regenerate_id(true);
            header('Location: index.php?module=utilisateur&route=inscription', true, 303);
            return;
        }

        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $this->utilisateurView->afficherProfil($utilisateur, $_SESSION['csrf_token']);
    }

    public function inscription(): void
    {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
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
                        null, $valeurs['pseudo'], strtolower($valeurs['email']),
                        password_hash($motDePasse, PASSWORD_DEFAULT), '', $valeurs['bio'],
                        time(), false, false, 2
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
                if ($erreurs !== [] && http_response_code() !== 500) { http_response_code(422); }
            }
        }
        $this->utilisateurView->afficherInscription($valeurs, $erreurs, $_SESSION['csrf_token']);
    }
}

