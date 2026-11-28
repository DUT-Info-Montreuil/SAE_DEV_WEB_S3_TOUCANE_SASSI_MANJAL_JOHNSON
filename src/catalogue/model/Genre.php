<?php 
    class Genre
    {
        private ?int $id;
        private string $libelle;

        public function __construct(?int $id = null)
        {
            $this->id = $id;
        }
        public static function fromLigne(array $ligne): self
        {
            $genre = new self((int) $ligne['id']);
            $genre->libelle = $ligne['libelle'];
            return $genre;
        }

        public function getId(): ?int
        {
            return $this->id;
        }
        public function getLibelle(): string
        {
            return $this->libelle;
        }
    }
?>