<?php
require_once __DIR__ . '/../../Commun/BDD.php';
require_once __DIR__ . '/Utilisateur.php';

class UtilisateurRepository extends BDD
{
    /** @return Utilisateur[] */
    public function findAll(): array
    {
        return array_map(
            [Utilisateur::class, 'fromLigne'],
            self::$pdo->query('SELECT *, id_utilisateur AS id FROM utilisateur ORDER BY lower(pseudo), id_utilisateur')->fetchAll()
        );
    }

    public function findById(int $id): ?Utilisateur
    {
        $request = self::$pdo->prepare('SELECT *, id_utilisateur AS id FROM utilisateur WHERE id_utilisateur = :id');
        $request->execute(['id' => $id]);
        $line = $request->fetch();
        return $line === false ? null : Utilisateur::fromLigne($line);
    }

    public function findByEmail(string $email): ?Utilisateur
    {
        $request = self::$pdo->prepare('SELECT *, id_utilisateur AS id From utilisateur WHERE lower(email) = lower(:email)');
        $request->execute(['email' => trim($email)]);
        $line = $request->fetch();

        return $line === false ? null : Utilisateur::fromLigne($line);
    }

    public function save(Utilisateur $utilisateur): bool
    {
        // Fournir un hachage password_hash(), pas un mot de passe brut.
        if (password_get_info($utilisateur->getPassword())['algoName'] === 'unknown') {
            throw new InvalidArgumentException('Un mot de passe haché est requis.');
        }
        $valeurs = [
            'pseudo' => $utilisateur->getPseudo(),
            'email' => $utilisateur->getEmail(),
            'mot_de_passe' => $utilisateur->getPassword(),
            'avatar' => $utilisateur->getAvatar(),
            'bio' => $utilisateur->getBio(),
            'date_inscription' => gmdate('Y-m-d H:i:s', $utilisateur->getSignInDate()),
            'profil_prive' => (int) $utilisateur->profilPrivate(),
            'est_suspendu' => (int) $utilisateur->isSuspended(),
            'id_role' => $utilisateur->getIdRole(),
        ];
        if ($utilisateur->getId() === null) {
            $requete = self::$pdo->prepare('INSERT INTO utilisateur
                (pseudo, email, mot_de_passe, avatar, bio, date_inscription, profil_prive, est_suspendu, id_role)
                SELECT :pseudo, :email, :mot_de_passe, :avatar, :bio, :date_inscription, :profil_prive, :est_suspendu, :id_role
                WHERE NOT EXISTS (SELECT 1 FROM utilisateur
                    WHERE lower(trim(pseudo)) = lower(trim(:pseudo)) OR lower(trim(email)) = lower(trim(:email)))');
            $requete->execute($valeurs);
            if ($requete->rowCount() === 0) {
                return false;
            }
            $utilisateur->attributeId((int) self::$pdo->lastInsertId());
            return true;
        }
        $request = self::$pdo->prepare('UPDATE utilisateur SET pseudo = :pseudo, email = :email,
            mot_de_passe = :mot_de_passe, avatar = :avatar, bio = :bio, date_inscription = :date_inscription,
            profil_prive = :profil_prive, est_suspendu = :est_suspendu, id_role = :id_role WHERE id_utilisateur = :id');
        $request->execute($valeurs + ['id' => $utilisateur->getId()]);
        return $request->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $request = self::$pdo->prepare('DELETE FROM utilisateur WHERE id_utilisateur = :id');
        $request->execute(['id' => $id]);
        return $request->rowCount() > 0;
    }
}
