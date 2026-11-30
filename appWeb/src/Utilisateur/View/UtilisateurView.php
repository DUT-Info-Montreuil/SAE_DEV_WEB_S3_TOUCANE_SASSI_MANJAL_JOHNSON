<?php
require_once __DIR__ . '/../../Commun/Xss.php';
require_once __DIR__ . '/../Model/Utilisateur.php';

class UtilisateurView
{
    public function afficherInscription(array $valeurs, array $erreurs, string $csrfToken): void
    {
        require __DIR__ . '/InscriptionUtilisateur.php';
    }

    public function afficherProfil(Utilisateur $utilisateur): void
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
        </main>

        </body>
        </html>
        <?php
    }
}
