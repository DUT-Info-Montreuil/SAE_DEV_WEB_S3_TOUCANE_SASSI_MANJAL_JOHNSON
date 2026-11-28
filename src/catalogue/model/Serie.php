<?php
    require_once __DIR__ . '/Oeuvre.php';

    class Serie extends Oeuvre 
    {
        private ?int $nbSaisons;
        private ?int $nbEpisodes;
        private ?array $saisons;

        public function __construct(?int $id) 
        {
            parent::__construct($id);
        }
        public static function fromLigne(array $ligne): self
        {
            $serie = new self((int) $ligne['id']);
            $serie->titre = $ligne['titre'];
            $serie->synopsis = $ligne['synopsis'];
            $serie->dateSortie = (int) $ligne['date_sortie'];
            $serie->afficheUrl = $ligne['affiche_url'];
            $serie->nbSaisons = (int) $ligne['nb_saisons'];
            $serie->nbEpisodes = (int) $ligne['nb_episodes'];
            return $serie;
        }

        public function getNbSaisons(): ?int 
        {
            return $this->nbSaisons;
        }
        public function getNbEpisodes(): ?int 
        {
            return $this->nbEpisodes;
        }
        public function getSaisons(): ?array 
        {
            return $this->saisons;
        }
    }
?>