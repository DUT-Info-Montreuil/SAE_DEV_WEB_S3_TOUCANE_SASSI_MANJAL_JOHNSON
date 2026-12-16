<?php
require_once __DIR__ . '/Work.php';

class Season
{
    private ?int $id;
    private ?int $number;
    private ?int $nbEpisodes;

    public function __construct(?int $id)
    {
        $this->id = $id;
    }

    public static function fromLigne(array $line): self
    {
        $season = new self((int) $line['id']);
        $season->number = isset($line['num_saison']) ? (int) $line['num_saison'] : null;
        $season->nbEpisodes = isset($line['nombre_episodes']) ? (int) $line['nombre_episodes'] : null;
        return $season;
    }

    public function getType(): string { return 'Saison'; }
    public function getId(): ?int { return $this->id; }
    public function getNumber(): ?int { return $this->number; }
    public function getNbEpisodes(): ?int { return $this->nbEpisodes; }
}

