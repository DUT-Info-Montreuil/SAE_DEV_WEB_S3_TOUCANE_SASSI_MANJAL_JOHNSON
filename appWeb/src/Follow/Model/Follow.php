<?php
class Follow {
	private int $idDuSuiveur;
	private int $idDuReceveur;
	private string $dateSuivi;
	private string $statut;

	public function __construct(int $idDuSuiveur, int $idDuReceveur, string $dateSuivi, string $statut = 'en_attente') {
		$this->idDuSuiveur = $idDuSuiveur;
		$this->idDuReceveur = $idDuReceveur;
		$this->dateSuivi = $dateSuivi;
		$this->statut = $statut;
	}

	public function getidDuSuiveur(): int {
		return $this->idDuSuiveur;
	}

	public function getidDuReceveur(): int {
		return $this->idDuReceveur;
	}

	public function getDateSuivi(): string {
		return $this->dateSuivi;
	}

	public function getStatut(): string {
		return $this->statut;
	}

	public static function fromLigne(array $line): self {
        return new self(
            (int) $line['id_suiveur'],
            (int) $line['id_suivi'],
            $line['date_demande'],
            $line['statut']
        );
    }
}
