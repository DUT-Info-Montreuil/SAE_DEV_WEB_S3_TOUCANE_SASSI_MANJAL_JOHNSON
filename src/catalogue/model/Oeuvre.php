<?php 

    abstract class Oeuvre 
    {
        protected ?int $id;
        protected string $titre;
        protected ?string $synopsis;
        protected ?int $dateSortie;
        protected ?string $afficheUrl;

        public function __construct(?int $id) 
        {
            $this->id = $id;
        }
        public static function fromLigne(array $ligne): self 
        {
            $oeuvre = new self((int) $ligne['id']);
            $oeuvre->titre = $ligne['titre'];
            $oeuvre->synopsis = $ligne['synopsis'];
            $oeuvre->dateSortie = (int) $ligne['date_sortie'];
            $oeuvre->afficheUrl = $ligne['affiche_url'];
            return $oeuvre;
        }

        public function getId(): ?int 
        {
            return $this->id;
        }
        public function getTitre(): string 
        {
            return $this->titre;
        }
        public function getSynopsis(): ?string 
        {
            return $this->synopsis;
        }
        public function getDateSortie(): ?int 
        {
            return $this->dateSortie;
        }
        public function getAfficheUrl(): ?string 
        {
            return $this->afficheUrl;
        }
    
    }

?>