<?php

class Utilisateur {
    private ?int $id = null; 
    private ?string $pseudo = null; //à prendre dans le save de repository
    private ?string $email = null; //à prendre dans le save de repository
    private ?string $password = null;
    private ?string $avatar = null; //à prendre dans le save de repository
    private ?string $bio = null; //à prendre dans le save de repository
    private ?int $signInDate = null;
    private bool $profilPrivate = false;
    private bool $isSuspended = false;
    private int $idRole = 2;

    public function __construct(?int $id, string $pseudo, string $email, string $password, string $avatar, string $bio, int $signInDate, bool $profilPrivate, bool $isSuspended, int $idRole) {
        $this->id = $id;
        $this->pseudo = $pseudo;
        $this->email = $email;
        $this->password = $password;
        $this->avatar = $avatar;
        $this->bio = $bio;
        $this->signInDate = $signInDate;
        $this->profilPrivate = $profilPrivate;
        $this->isSuspended = $isSuspended;
        $this->idRole = $idRole;
    }

    public static function fromLigne(array $line): self {
        return new self(
            (int) $line['id'],
            $line['pseudo'],
            $line['email'],
            $line['mot_de_passe'],
            $line['avatar'] ?? '',
            $line['bio'] ?? '',
            is_numeric($line['date_inscription'])
                ? (int) $line['date_inscription']
                : (int) strtotime($line['date_inscription'] . ' UTC'),
            (bool) ($line['profil_prive'] ?? false),
            (bool) ($line['est_suspendu'] ?? false),
            (int) ($line['id_role'] ?? 2)
        );
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function attributeId(int $id): void {
        if ($this->id !== null || $id < 1) {
            throw new LogicException('Identifiant déjà attribué ou invalide.');
        }
        $this->id = $id;
    }

    public function getPassword(): string {
        return $this->password;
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

    public function getsignInDate(): int {
        return $this->signInDate;
    }

    public function profilPrivate(): bool {
        return $this->profilPrivate;
    }

    public function isSuspended(): bool {
        return $this->isSuspended;
    }

    public function getIdRole(): int {
        return $this->idRole;
    }
}
