<?php

abstract class Oeuvre
{
    protected ?int $id;
    protected string $titre;
    protected ?string $synopsis;
    protected ?int $dateSortie;
    protected ?string $afficheUrl;

    public function __construct(?int $id)
    {
        $this->id = $id;
    }

    public function getId(): ?int { return $this->id; }
    public function getTitre(): string { return $this->titre; }
    public function getSynopsis(): ?string { return $this->synopsis; }
    public function getDateSortie(): ?int { return $this->dateSortie; }
    public function getAfficheUrl(): ?string { return $this->afficheUrl; }

}

