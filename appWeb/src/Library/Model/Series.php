<?php
require_once __DIR__ . '/Work.php';

class Series extends Work
{
    private ?int $seasonCount = null;
    private ?int $episodeCount = null;
    private ?string $status = null;

    public function __construct(?int $id)
    {
        parent::__construct($id);
    }

    public static function fromLigne(array $line): self
    {
        $series = new self((int) $line['id']);
        $series->hydrateBase($line);
        $series->seasonCount = isset($line['nb_saisons']) ? (int) $line['nb_saisons'] : null;
        $series->episodeCount = isset($line['nb_episodes']) ? (int) $line['nb_episodes'] : null;
        $series->status = $line['statut'] ?? ($line['status'] ?? null);
        return $series;
    }

    public function getType(): string { return 'Série'; }
    public function getSeasonCount(): ?int { return $this->seasonCount; }
    public function getEpisodeCount(): ?int { return $this->episodeCount; }
    public function getStatus(): ?string { return $this->status; }

    public function isFilm() : bool {
        return False;
    }
}

