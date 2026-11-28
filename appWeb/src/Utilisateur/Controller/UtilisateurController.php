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
        // Critère d'acceptation : Un visiteur non connecté ne peut pas accéder à cette page (401)
        if (!isset($_SESSION['utilisateur_id'])) {
            http_response_code(401);
            die('Authentification requise');
        }

        $utilisateur = $this->utilisateurRepository->findById((int) $_SESSION['utilisateur_id']);

        if ($utilisateur === null) {
            http_response_code(401);
            die('Utilisateur introuvable');
        }

        $this->utilisateurView->afficherProfil($utilisateur);
    }
}

