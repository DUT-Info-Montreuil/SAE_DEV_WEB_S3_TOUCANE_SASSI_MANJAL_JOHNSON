<?php

require_once __DIR__ . '/../../Commun/BDD.php';
require_once __DIR__ . '/Utilisateur.php';

class UtilisateurRepository extends BDD {
    public function findAll(): array {
        return [];
    }

    public function findById(int $id): ?Utilisateur {
        // Simulation temporaire sans BDD pour l'utilisateur id = 1
        if ($id === 1) {
            return new Utilisateur(
                1,
                'Jamza',
                'jamza@multiplex.fr',
                'motdepasse_hash',
                'avatar.png',
                'Ma bio Multiplex',
                2026,
                false,
                false,
                1
            );
        }
        return null;
    }


    public function save(Utilisateur $utilisateur): bool {
        return true;
    }

    public function delete(int $id): bool {
        return true;
    }
}
