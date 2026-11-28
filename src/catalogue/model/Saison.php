<?php 
    class Saison 
    {
        private ?int $id;
        private ?int $numero;
        private ?int $nbEpisodes;
        private ?Serie $serie;

        public function __construct(?int $id) 
        {
            $this->id = $id;
        }
        public static function fromLigne(array $ligne, Serie $serie): self 
        {
            $saison = new self((int) $ligne['id']);
            $saison->numero = (int) $ligne['numero'];
            $saison->nbEpisodes = (int) $ligne['nb_episodes'];
            $saison->serie = $serie;
            return $saison;
        }
        
        public function getId(): ?int 
        {
            return $this->id;
        }
        public function getNumero(): ?int 
        {
            return $this->numero;
        }
        public function getNbEpisodes(): ?int 
        {
            return $this->nbEpisodes;
        }
        public function getSerie(): ?Serie 
        {
            return $this->serie;
        }
    }
?>