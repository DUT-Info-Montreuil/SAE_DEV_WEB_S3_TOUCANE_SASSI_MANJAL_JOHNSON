<?php

class BDD {
	private static ?PDO $pdo = null;

	public function__construct(){
		try {
			self::$pdo = new PDO(idk);
			self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
		} catch (PDOException $e) {
			die("Erreur avec la bd" . $e->getMessage());
	}

	public function getPDO(): PDO{
		return self::$pdo;
	}

}