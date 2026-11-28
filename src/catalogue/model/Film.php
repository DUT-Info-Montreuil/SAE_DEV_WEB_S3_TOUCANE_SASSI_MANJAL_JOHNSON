<?php
    require_once __DIR__ . '/Oeuvre.php';

    class Film extends Oeuvre 
    {
        private ?int $duree;
        private ?string $realisateur;

        public function __construct(?int $id) 
        {
            parent::__construct($id);
        }
        public static function fromLigne(array $ligne): self
        {
            $film = new self((int) $ligne['id']);
            $film->titre = $ligne['titre'];
            $film->synopsis = $ligne['synopsis'];
            $film->dateSortie = (int) $ligne['date_sortie'];
            $film->afficheUrl = $ligne['affiche_url'];
            $film->duree = $ligne['duree'] !== null ? (int) $ligne['duree'] : null;
            $film->realisateur = $ligne['realisateur'];
            return $film;
        }

        public function getDuree(): ?int 
        {
            return $this->duree;
        }
        public function getRealisateur(): ?string 
        {
            return $this->realisateur;
        }
    }
?>