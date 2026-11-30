<?php

require_once __DIR__ . '/../../Commun/BDD.php';
require_once __DIR__ . '/Utilisateur.php';

class UtilisateurRepository extends BDD {
    public function findAll(): array {
        $pdo = self::getPDO();
        $requete = $pdo->prepare("select * from utilisateur"); 
        $requete->execute();
        $utilisateurs =$requete->fetchAll(PDO::FETCH_ASSOC);
        return $utilisateurs; 
    }

    public function findById(int $id): ?Utilisateur{
        $pdo = self::getPDO(); 
        $requete = $pdo->prepare("select * from utilisateur where id = :id");
        $requete->execute([
            'id' => $id
        ]);
        $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);
        return $utilisateur; 
    }

    public function save(utilisateur $utilisateur): bool {
        $pdo = self::getPDO(); 

        $requete = $pdo->prepare("insert into utilisateur(pseudo, email, avatar, bio) 
        values(:pseudo, :email, :avatar, :bio)");

        $requete->execute([
            'pseudo' => $utilisateur->getPseudo(),
            'email' => $utilisateur->getEmail(),
            'avatar' => $utilisateur->getAvatar(),
            'bio' => $utilisateur->getBio()
        ]);

        return $requete; 
    }

    public function delete(int $id): bool  {
        $pdo = self::getPDO();
        $requete = $pdo->prepare("delete from utilisateur where id = :id");
        $requete->execute([
            'id' => $id
        
        ]);

        return $requete; 
    }
}
