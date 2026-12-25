<?php

require_once __DIR__ . '/../../Common/Database.php';
require_once __DIR__ . '/Follow.php';

class FollowRepository extends Database{
	public function save(Follow $follow): bool {
		$pdo = self::getPdo();

		$requete = $pdo->prepare('INSERT INTO abonnement (id_suiveur, id_suivi, date_demande, statut) VALUES (:id_suiveur, :id_suivi, :date_demande, :statut)');

		$requete->execute([
			':id_suiveur' => $follow->getidDuSuiveur(),
			':id_suivi' => $follow->getidDuReceveur(),
			':date_demande' => $follow->getDateSuivi(),
			':statut' => $follow->getStatut()
		]);

		return $requete->rowCount() > 0;
	}

	public function findById(int $idDuSuiveur, int $idDuReceveur): ?Follow {
		$pdo = self::getPdo();
		$requete = $pdo->prepare('SELECT * FROM abonnement WHERE id_suiveur = :id_suiveur AND id_suivi = :id_suivi');
		$requete->execute([
			':id_suiveur' => $idDuSuiveur,
			':id_suivi' => $idDuReceveur
		]);
		$resultat = $requete->fetch(PDO::FETCH_ASSOC);
		if ($resultat === false) {
			return null;
		}
		return Follow::fromLigne($resultat);
	}

	public function findEnAttenteRequests(int $idDuReceveur): array {
		$pdo = self::getPdo();
		$requete = $pdo->prepare('SELECT * FROM abonnement WHERE id_suivi = :id_suivi AND statut = "en_attente"');
		$requete->execute([
			':id_suivi' => $idDuReceveur
		]);
		$resultats = $requete->fetchAll(PDO::FETCH_ASSOC);
		return array_map(fn($ligne) => Follow::fromLigne($ligne), $resultats);
	}

	private function updateStatus(int $idSuiveur, int $idSuivi, string $statut): bool {
		$pdo = self::getPdo();
		$requete = $pdo->prepare('UPDATE abonnement SET statut = :statut WHERE id_suiveur = :id_suiveur AND id_suivi = :id_suivi');
		return $requete->execute([
			':statut' => $statut,
			':id_suiveur' => $idSuiveur,
			':id_suivi' => $idSuivi
		]);
	}

	public function accept(int $idSuiveur, int $idSuivi): bool {
        return $this->updateStatus($idSuiveur, $idSuivi, 'accepte');
    }

	public function refuse(int $idSuiveur, int $idSuivi): bool {
		return $this->updateStatus($idSuiveur, $idSuivi, 'refuse');
	}
	
	public function getFollowers(int $idDuReceveur): array {
		$pdo = self::getPdo();
		$requete = $pdo->prepare('SELECT * FROM abonnement WHERE id_suivi = :id_suivi AND statut = "accepte"');
		$requete->execute([
			':id_suivi' => $idDuReceveur
		]);
		$resultats = $requete->fetchAll(PDO::FETCH_ASSOC);
		return array_map(fn($ligne) => Follow::fromLigne($ligne), $resultats);
	}

	public function getFollowing(int $idDuSuiveur): array {
		$pdo = self::getPdo();
		$requete = $pdo->prepare('SELECT * FROM abonnement WHERE id_suiveur = :id_suiveur AND statut = "accepte"');
		$requete->execute([
			':id_suiveur' => $idDuSuiveur
		]);
		$resultats = $requete->fetchAll(PDO::FETCH_ASSOC);
		return array_map(fn($ligne) => Follow::fromLigne($ligne), $resultats);
	}
}