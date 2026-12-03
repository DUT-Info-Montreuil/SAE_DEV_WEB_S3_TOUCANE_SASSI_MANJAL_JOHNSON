<?php
require_once __DIR__ . '/../../Commun/Xss.php';
require_once __DIR__ . '/../Model/Utilisateur.php';

class UtilisateurView
{
    public function afficherInscription(array $valeurs, array $erreurs, string $csrfToken): void
    {
        require __DIR__ . '/InscriptionUtilisateur.php';
    }

    public function afficherProfil(Utilisateur $utilisateur, string $csrfToken): void
    {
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

        <h1>Modifier mon Profil</h1>
        <section class="bloc-profil">
            <form action="index.php?module=utilisateur&route=modifierProfil" method="post">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <label for="pseudo">Pseudo :</label>
                <input type="text" id="pseudo" name="pseudo" value="<?= e($utilisateur->getPseudo()) ?>" required>
                <label for="email">Adresse e-mail :</label>
                <input type="email" id="email" name="email" value="<?= e($utilisateur->getEmail()) ?>" required>
                <button type="submit">Modifier</button>
            </form>
        </section>

        <h1>Supprimer mon Profil</h1>
        <section class="bloc-profil">
            <form action="index.php?module=utilisateur&route=supprimerProfil" method="post">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button type="submit" onclick="return confirm('Êtes-vous sûr de vouloir supprimer votre profil ? Cette action est irréversible.')">Supprimer mon profil</button>
            </form>
        </section>
    </main>

        </body>
        </html>
        <?php
    }
}
