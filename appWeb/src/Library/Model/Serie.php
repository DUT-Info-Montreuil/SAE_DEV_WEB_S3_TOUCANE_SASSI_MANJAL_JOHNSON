<?php
require_once __DIR__ . '/Work.php';

class Serie extends Work
{
    private ?int $nbSeasons;
    private ?string $status;

    public function __construct(?int $id)
    {
        parent::__construct($id);
    }

    public static function fromLigne(array $line): self
    {
        $serie = new self((int) $line['id']);
        $serie->hydrateBase($line);
        $serie->nbSeasons = isset($line['nb_saisons']) ? (int) $line['nb_saisons'] : null;
        $serie->status = $line['statut'] ?? ($line['status'] ?? null);
        return $serie;
    }

    public function getType(): string { return 'Série'; }
    public function getNbSaisons(): ?int { return $this->nbSeasons; }
    public function getStatut(): ?string { return $this->status; }

    public function isFilm() : bool {
        return False;
    }
}

