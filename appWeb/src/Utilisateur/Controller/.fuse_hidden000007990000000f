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
    
    public function inscription(): void {
    
    	if (session_status() === PHP_SESSION_NONE) {
    		session_start();
	}
    
    	if (isset($_POST['nom'], $_POST['pseudo'], $_POST['email'], $_POST['bio'], $_POST['csrf_token']) && $_SESSION['csrf_token'] == $_POST['csrf_token']){
    		$nom = trim($_POST['nom']);
    		$pseudo = trim($_POST['pseudo']);
    		$email = trim($_POST['email']);
    		$bio = trim($_POST['bio']); 

            $utilisateur = new Utilisateur($pseudo, $email, $motDePasse, null, $bio, null, null, null, null);
    		
    		$this->utilisateurRepository.save($utilisateur); 
    	} 
    
    }
}

