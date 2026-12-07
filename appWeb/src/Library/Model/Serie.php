<?php
require_once __DIR__ . '/Oeuvre.php';

class Serie extends Oeuvre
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
        $serie->title = $line['titre'];
        $serie->synopsis = $line['synopsis'] ?? null;
        $serie->releaseDate = isset($line['date_sortie']) ? (int) $line['date_sortie'] : null;
        $serie->coverUrl = $line['affiche_url'] ?? null;
        $serie->nbSeasons = isset($line['nb_saisons']) ? (int) $line['nb_saisons'] : null;
        $serie->status = $line['status'] ?? null;
        $serie->averageRating = isset($line['note_moyenne']) ? (float) $line['note_moyenne'] : null;
        return $serie;
    }

    public function getType(): string { return 'Série'; }
    public function getNbSaisons(): ?int { return $this->nbSeasons; }
    public function getStatut(): ?string { return $this->status; }

    public function isFilm() : bool {
        return False;
    }
}

