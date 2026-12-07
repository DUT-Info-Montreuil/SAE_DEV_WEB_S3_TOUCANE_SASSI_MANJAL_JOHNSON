<?php
require_once __DIR__ . '/Oeuvre.php';

class Film extends Oeuvre
{
    private ?int $duration;
    private ?string $director;

    public function __construct(?int $id)
    {
        parent::__construct($id);
    }

    public static function fromLigne(array $line): self
    {
        $film = new self((int) $line['id']);
        $film->title = $line['titre'];
        $film->synopsis = $line['synopsis'] ?? null;
        $film->releaseDate = isset($line['date_sortie']) ? (int) $line['date_sortie'] : null;
        $film->coverUrl = $line['affiche_url'] ?? null;
        $film->duration = isset($line['duration']) ? (int) $line['duration'] : null;
        $film->director = $line['realisateur'] ?? null;
        $film->averageRating = isset($line['note_moyenne']) ? (float) $line['note_moyenne'] : null;
        return $film;
    }

    public function getType(): string { return 'Film'; }
    public function getDuration(): ?int { return $this->duration; }
    public function getDirector(): ?string { return $this->director; }

    public function isFilm() : bool {
        return True;
    }
}

