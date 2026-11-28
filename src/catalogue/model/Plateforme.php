<?php 
    class plateforme 
    {
        private ?int $id;
        private string $nom;
        private ?string $logoUrl;
        private ?string $url;

        public function __construct(?int $id) 
        {
            $this->id = $id;
        }
        public static function fromLigne(array $ligne): self 
        {
            $plateforme = new self((int) $ligne['id']);
            $plateforme->nom = $ligne['nom'];
            $plateforme->logoUrl = $ligne['logo_url'];
            $plateforme->url = $ligne['url'];
            return $plateforme;
        }

        public function getId(): ?int 
        {
            return $this->id;
        }
        public function getNom(): string 
        {
            return $this->nom;
        }
        public function getLogoUrl(): ?string 
        {
            return $this->logoUrl;
        }
        public function getUrl(): ?string 
        {
            return $this->url;
        }
    }
?>