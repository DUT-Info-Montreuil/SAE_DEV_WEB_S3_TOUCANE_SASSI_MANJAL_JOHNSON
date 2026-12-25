<?php

abstract class Notification {
    private ?int $id = null;
    private string $type;
    private string $message;
    private int $sendDate;
    private bool $isRead;
    private int $userId;
    private ?int $episodeId;
    private ?int $senderId; 

    public function __construct(?int $id, string $type, string $message, int $sendDate, bool $isRead, int $userId, ?int $episodeId = null, ?int $senderId = null) {
        $this->id = $id;
        $this->type = $type;
        $this->message = $message;
        $this->sendDate = $sendDate;
        $this->isRead = $isRead;
        $this->userId = $userId;
        $this->episodeId = $episodeId;
        $this->senderId = $senderId;
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function getType(): string {
        return $this->type;
    }

    public function getMessage(): string {
        return $this->message;
    }

    public function getSendDate(): int {
        return $this->sendDate;
    }

    public function isRead(): bool {
        return $this->isRead;
    }

    public function getUserId(): int {
        return $this->userId;
    }

    public function getEpisodeId(): ?int {
        return $this->episodeId;
    }

    public function markAsRead(): void {
        $this->isRead = true;
    }

    public function attributeId(int $id): void{
        if ($this->id !== null || $id < 1) {
            throw new LogicException('Identifiant déjà attribué ou invalide.');
        }

        $this->id = $id;
    }

    public function getSenderId(): ?int {
        return $this->senderId;
    }
}