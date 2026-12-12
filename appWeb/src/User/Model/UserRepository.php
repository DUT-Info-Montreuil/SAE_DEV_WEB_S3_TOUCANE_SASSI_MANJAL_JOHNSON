<?php
require_once __DIR__ . '/../../Common/Database.php';
require_once __DIR__ . '/User.php';

class UserRepository extends Database
{
    /** @return User[] */
    public function findAll(): array
    {
        return array_map(
            [User::class, 'fromLigne'],
            self::$pdo->query('SELECT *, id_utilisateur AS id FROM utilisateur ORDER BY lower(pseudo), id_utilisateur')->fetchAll()
        );
    }

    public function findById(int $id): ?User
    {
        $request = self::$pdo->prepare('SELECT *, id_utilisateur AS id FROM utilisateur WHERE id_utilisateur = :id');
        $request->execute(['id' => $id]);
        $line = $request->fetch();
        return $line === false ? null : User::fromLigne($line);
    }

    public function findByEmail(string $email): ?User
    {
        $request = self::$pdo->prepare('SELECT *, id_utilisateur AS id From utilisateur WHERE lower(email) = lower(:email)');
        $request->execute(['email' => trim($email)]);
        $line = $request->fetch();

        return $line === false ? null : User::fromLigne($line);
    }

    public function save(User $user): bool
    {
        // Fournir un hachage password_hash(), pas un mot de passe brut.
        if (password_get_info($user->getPassword())['algoName'] === 'unknown') {
            throw new InvalidArgumentException('Un mot de passe haché est requis.');
        }
        $valeurs = [
            'pseudo' => $user->getPseudo(),
            'email' => $user->getEmail(),
            'mot_de_passe' => $user->getPassword(),
            'avatar' => $user->getAvatar(),
            'bio' => $user->getBio(),
            'date_inscription' => gmdate('Y-m-d H:i:s', $user->getSignInDate()),
            'profil_prive' => (int) $user->profilPrivate(),
            'est_suspendu' => (int) $user->isSuspended(),
            'id_role' => $user->getIdRole(),
        ];
        if ($user->getId() === null) {
            $requete = self::$pdo->prepare('INSERT INTO utilisateur
                (pseudo, email, mot_de_passe, avatar, bio, date_inscription, profil_prive, est_suspendu, id_role)
                SELECT :pseudo, :email, :mot_de_passe, :avatar, :bio, :date_inscription, :profil_prive, :est_suspendu, :id_role
                WHERE NOT EXISTS (SELECT 1 FROM utilisateur
                    WHERE lower(trim(pseudo)) = lower(trim(:pseudo)) OR lower(trim(email)) = lower(trim(:email)))');
            $requete->execute($valeurs);
            if ($requete->rowCount() === 0) {
                return false;
            }
            $user->attributeId((int) self::$pdo->lastInsertId());
            return true;
        }
        $request = self::$pdo->prepare('UPDATE utilisateur SET pseudo = :pseudo, email = :email,
            mot_de_passe = :mot_de_passe, avatar = :avatar, bio = :bio, date_inscription = :date_inscription,
            profil_prive = :profil_prive, est_suspendu = :est_suspendu, id_role = :id_role WHERE id_utilisateur = :id');
        $request->execute($valeurs + ['id' => $user->getId()]);
        return $request->rowCount() > 0;
    }

    public function updateProfile(int $id, string $pseudo, string $email, string $bio, ?string $passwordHash): bool
    {
        $request = self::$pdo->prepare('UPDATE utilisateur
            SET pseudo = :pseudo, email = :email, bio = :bio, mot_de_passe = COALESCE(:password_hash, mot_de_passe)
            WHERE id_utilisateur = :id AND NOT EXISTS (
                SELECT 1 FROM utilisateur
                WHERE id_utilisateur <> :id AND (
                    lower(trim(pseudo)) = lower(trim(:pseudo)) OR lower(trim(email)) = lower(trim(:email))
                )
            )');
        $request->execute([
            'id' => $id,
            'pseudo' => $pseudo,
            'email' => $email,
            'bio' => $bio,
            'password_hash' => $passwordHash,
        ]);
        return $request->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $request = self::$pdo->prepare('DELETE FROM utilisateur WHERE id_utilisateur = :id');
        $request->execute(['id' => $id]);
        return $request->rowCount() > 0;
    }
}
