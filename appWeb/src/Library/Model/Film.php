<?php
require_once __DIR__ . '/Work.php';

class Film extends Work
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
        $film->hydrateBase($line);
        $film->duration = isset($line['duree']) ? (int) $line['duree'] : (isset($line['duration']) ? (int) $line['duration'] : null);
        $film->director = $line['realisateur'] ?? null;
        return $film;
    }

    public function getType(): string { return 'Film'; }
    public function getDuration(): ?int { return $this->duration; }
    public function getDirector(): ?string { return $this->director; }

    public function isFilm() : bool {
        return True;
    }
}

