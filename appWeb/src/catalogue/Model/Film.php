<?php
require_once __DIR__ . '/Oeuvre.php';

class Film extends Oeuvre
{
    private ?int $duree;
    private ?string $realisateur;

    public function __construct(?int $id)
    {
        parent::__construct($id);
    }

    public static function fromLigne(array $ligne): self
    {
        $film = new self((int) $ligne['id']);
        $film->titre = $ligne['titre'];
        $film->synopsis = $ligne['synopsis'] ?? null;
        $film->dateSortie = isset($ligne['date_sortie']) ? (int) $ligne['date_sortie'] : null;
        $film->afficheUrl = $ligne['affiche_url'] ?? null;
        $film->duree = isset($ligne['duree']) ? (int) $ligne['duree'] : null;
        $film->realisateur = $ligne['realisateur'] ?? null;
        $film->noteMoyenne = isset($ligne['note_moyenne']) ? (float) $ligne['note_moyenne'] : null;
        return $film;
    }

    public function getType(): string { return 'Film'; }
    public function getDuree(): ?int { return $this->duree; }
    public function getRealisateur(): ?string { return $this->realisateur; }

    public function isFilm() : bool {
        return True;
    }
}

