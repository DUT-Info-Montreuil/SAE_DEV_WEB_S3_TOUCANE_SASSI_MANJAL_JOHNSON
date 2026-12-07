<?php

abstract class Work
{
    protected ?int $id;
    protected string $title;
    protected ?string $synopsis;
    protected ?int $releaseDate;
    protected ?string $coverUrl;
    protected ?float $averageRating = null;
    protected int $followersCount = 0;
    protected int $reviewsCount = 0;

    public function __construct(?int $id)
    {
        $this->id = $id;
    }

    protected function hydrateBase(array $line): void
    {
        $this->title = $line['titre'];
        $this->synopsis = $line['synopsis'] ?? null;
        $this->releaseDate = isset($line['date_sortie']) ? (int) $line['date_sortie'] : null;
        $this->coverUrl = $line['affiche_url'] ?? null;
        $this->averageRating = isset($line['note_moyenne']) ? (float) $line['note_moyenne'] : null;
        $this->followersCount = isset($line['nb_suivis']) ? (int) $line['nb_suivis'] : 0;
        $this->reviewsCount = isset($line['nb_avis']) ? (int) $line['nb_avis'] : 0;
    }

    public function getId(): ?int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function getSynopsis(): ?string { return $this->synopsis ? $this->synopsis : null; }
    public function getReleaseDate(): ?int { return $this->releaseDate; }
    public function getCoverUrl(): ?string { return $this->coverUrl; }
    public function getAverageRating(): ?float { return $this->averageRating; }
    public function getFollowersCount(): int { return $this->followersCount; }
    public function getReviewsCount(): int { return $this->reviewsCount; }
    public function getType(): ?string { return "film"; }

    public abstract function isFilm() : bool;

}

