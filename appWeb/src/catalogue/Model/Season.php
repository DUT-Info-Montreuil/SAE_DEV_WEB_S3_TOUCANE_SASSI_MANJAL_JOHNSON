<?php
require_once __DIR__ . '/Oeuvre.php';

class Season
{
    private ?int $id;
    private ?int $numero;
    private ?int $nbEpisodes;

    public function __construct(?int $id)
    {
        $this->id = $id;
    }

    public static function fromLigne(array $ligne): self
    {
        $season = new self((int) $ligne['id']);
        $season->numero = isset($ligne['num_saison']) ? (int) $ligne['num_saison'] : null;
        $season->nbEpisodes = isset($ligne['nombre_episodes']) ? (int) $ligne['nombre_episodes'] : null;
        return $season;
    }

    public function getType(): string { return 'Saison'; }
    public function getNumero(): ?int { return $this->numero; }
    public function getNbEpisodes(): ?int { return $this->nbEpisodes; }

}

