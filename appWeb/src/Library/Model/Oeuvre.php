<?php

abstract class Oeuvre
{
    protected ?int $id;
    protected string $title;
    protected ?string $synopsis;
    protected ?int $releaseDate;
    protected ?string $coverUrl;
    protected ?float $averageRating = null;

    public function __construct(?int $id)
    {
        $this->id = $id;
    }

    public function getId(): ?int { return $this->id; }
    public function getTitle(): string { return $this->title; }
    public function getSynopsis(): ?string { return $this->synopsis ? $this->synopsis : null; }
    public function getReleaseDate(): ?int { return $this->releaseDate; }
    public function getCoverUrl(): ?string { return $this->coverUrl; }
    public function getAverageRating(): ?float { return $this->averageRating; }
    public function getType(): ?string { return "film"; }

    public abstract function isFilm() : bool;

}

