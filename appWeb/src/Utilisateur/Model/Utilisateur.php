<?php

class Utilisateur {
    private ?int $id = null; 
    private ?string $pseudo = null; //à prendre dans le save de repository
    private ?string $email = null; //à prendre dans le save de repository
    private ?string $motDePasse = null; //il faut le hasher avant de le mettre dans la base de données
    private ?string $avatar = null; //à prendre dans le save de repository
    private ?string $bio = null; //à prendre dans le save de repository
    private ?int $dateInscription = null;
    private bool $profilPrive = false;
    private bool $estSuspendu = false;
    private int $idRole = 2;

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

    public static function fromLigne(array $ligne): self {
        return new self(
            (int) $ligne['id'],
            $ligne['pseudo'],
            $ligne['email'],
            $ligne['mot_de_passe'],
            $ligne['avatar'] ?? '',
            $ligne['bio'] ?? '',
            is_numeric($ligne['date_inscription'])
                ? (int) $ligne['date_inscription']
                : (int) strtotime($ligne['date_inscription'] . ' UTC'),
            (bool) ($ligne['profil_prive'] ?? false),
            (bool) ($ligne['est_suspendu'] ?? false),
            (int) ($ligne['id_role'] ?? 2)
        );
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function attribuerId(int $id): void {
        if ($this->id !== null || $id < 1) {
            throw new LogicException('Identifiant déjà attribué ou invalide.');
        }
        $this->id = $id;
    }

    public function getMotDePasse(): string {
        return $this->motDePasse;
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


    public function definirMotDePasse(string $motDePasseEnClair): void {
        $this->motDePasse = password_hash($motDePasseEnClair, PASSWORD_DEFAULT);
    }

    public function setMotDePasse(string $motDePasseHache): void {
        $this->motDePasse = $motDePasseHache;
    }

    public function verifierMotDePasse(string $motDePasseSaisi): bool {
        return password_verify($motDePasseSaisi, $this->motDePasse);
    }

    
}
