<?php

class Utilisateur {
    private ?int $id = null; 
    private string $pseudo; //à prendre dans le save de repository
    private string $email; //à prendre dans le save de repository
    private string $motDePasse; 
    private string $avatar; //à prendre dans le save de repository
    private string $bio; //à prendre dans le save de repository
    private int $dateInscription;
    private bool $profilPrive;
    private bool $estSuspendu;
    private int $idRole;

    public function __construct(?int $id, string $pseudo, string $email, string $motDePasse, string $avatar, string $bio, int $dateInscription, bool $profilPrive, bool $estSuspendu, int $idRole) {
        $this->id = $id;
        $this->pseudo = $pseudo;
        $this->email = $email;
        $this->motDePasse = $motDePasse;
        $this->avatar = $avatar;
        $this->bio = $bio;
        $this->dateInscription = $dateInscription;
        $this->profilPrive = $profilPrive;
        $this->estSuspendu = $estSuspendu;
        $this->idRole = $idRole;
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function getPseudo(): string {
        return $this->pseudo;
    }

    public function getEmail(): string {
        return $this->email;
    }

    public function getAvatar(): string {
        return $this->avatar;
    }

    public function getBio(): string {
        return $this->bio;
    }

    public function getDateInscription(): int {
        return $this->dateInscription;
    }

    public function profilPrive(): bool {
        return $this->profilPrive;
    }

    public function estSuspendu(): bool {
        return $this->estSuspendu;
    }

    public function getIdRole(): int {
        return $this->idRole;
    }
}