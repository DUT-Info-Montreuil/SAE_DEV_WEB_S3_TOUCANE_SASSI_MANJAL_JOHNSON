<?php
require_once __DIR__ . '/Oeuvre.php';

class Serie extends Oeuvre
{
    private ?int $nbSaisons;
    private ?string $statut;

    public function __construct(?int $id)
    {
        parent::__construct($id);
    }

    public static function fromLigne(array $ligne): self
    {
        $serie = new self((int) $ligne['id']);
        $serie->titre = $ligne['titre'];
        $serie->synopsis = $ligne['synopsis'] ?? null;
        $serie->dateSortie = isset($ligne['date_sortie']) ? (int) $ligne['date_sortie'] : null;
        $serie->afficheUrl = $ligne['affiche_url'] ?? null;
        $serie->nbSaisons = isset($ligne['nb_saisons']) ? (int) $ligne['nb_saisons'] : null;
        $serie->statut = $ligne['statut'] ?? null;
        $serie->noteMoyenne = isset($ligne['note_moyenne']) ? (float) $ligne['note_moyenne'] : null;
        return $serie;
    }

    public function getType(): string { return 'Série'; }
    public function getNbSaisons(): ?int { return $this->nbSaisons; }
    public function getStatut(): ?string { return $this->statut; }

    public function isFilm() : bool {
        return False;
    }
}

