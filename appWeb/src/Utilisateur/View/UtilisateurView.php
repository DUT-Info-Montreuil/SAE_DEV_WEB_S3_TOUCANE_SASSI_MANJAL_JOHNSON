<?php
require_once __DIR__ . '/../../Commun/Xss.php';
require_once __DIR__ . '/../Model/Utilisateur.php';

class UtilisateurView
{
    public function afficherInscription(array $valeurs, array $erreurs, string $csrfToken): void
    {
        require __DIR__ . '/InscriptionUtilisateur.php';
    }

    public function afficherProfil(
        Utilisateur $utilisateur,
        string $csrfToken,
        array $valeurs = [],
        array $erreurs = []
    ): void {
        $valeurs = [
            'pseudo' => $valeurs['pseudo'] ?? $utilisateur->getPseudo(),
            'email'  => $valeurs['email'] ?? $utilisateur->getEmail(),
            'bio'    => $valeurs['bio'] ?? $utilisateur->getBio(),
        ];
        ?>
        <!doctype html>
        <html lang="fr">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Profil de <?= e($utilisateur->getPseudo()) ?> - MULTIPLEX</title>
            <link rel="stylesheet" href="css/style.css">
        </head>
        <body>

        <header>
            <div class="nav-gauche">
                <a href="index.php?module=catalogue&route=index" class="logo">MULTIPLEX</a>
                <a href="index.php?module=catalogue&route=index" class="btn-nav">Catalogue</a>
            </div>
            <div class="nav-droite">
                <a href="#" class="btn-nav">Notifications</a>
                <a href="index.php?module=utilisateur&route=profil" class="btn-nav">Profil</a>
            </div>
        </header>

        <main>
            <h1>Mon Profil</h1>
            <section class="bloc-profil">
                <p><strong>Pseudo :</strong> <?= e($utilisateur->getPseudo()) ?></p>
                <p><strong>Adresse e-mail :</strong> <?= e($utilisateur->getEmail()) ?></p>
            </section>

            <section class="bloc-modification">
                <h2>Modifier profil</h2>
                <?php if ($erreurs !== []): ?>
                    <div role="alert">
                        <?php foreach ($erreurs as $erreur): ?>
                            <p><?= e($erreur) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form class="formulaire-modification" action="index.php?module=utilisateur&amp;route=modifierProfil" method="post">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <div>
                        <label for="pseudo">Nouveau - Pseudo</label>
                        <input type="text" id="pseudo" name="pseudo" maxlength="50" autocomplete="username" value="<?= e($valeurs['pseudo']) ?>" required>
                    </div>
                    <div>
                        <label for="mdp">Nouveau - Mot De Passe (facultatif)</label>
                        <input type="password" id="mdp" name="mdp" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="aide-mdp">
                        <p id="aide-mdp">Au moins 8 caractères</p>
                    </div>
                    <div>
                        <label for="email">Nouvelle - Adresse e-mail</label>
                        <input type="email" id="email" name="email" maxlength="255" autocomplete="email" value="<?= e($valeurs['email']) ?>" required>
                    </div>
                    <div>
                        <label for="bio">Nouvelle - Bio (facultative)</label>
                        <textarea id="bio" name="bio" rows="4" maxlength="10000"><?= e($valeurs['bio']) ?></textarea>
                    </div>
                    <button type="submit">Mettre à jour</button>
                </form>
            </section>
        </main>
        </body>
        </html>
        <?php
    }
}

