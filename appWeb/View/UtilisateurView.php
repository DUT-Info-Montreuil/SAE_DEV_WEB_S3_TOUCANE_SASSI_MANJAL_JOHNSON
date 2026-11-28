<?php
require_once __DIR__ . '/../Commun/Xss.php';
require_once __DIR__ . '/../Model/Utilisateur.php';

class UtilisateurView
{
    public function afficherProfil(Utilisateur $utilisateur): void
    {
        ?>
        <!doctype html>
        <html lang="fr">
        <head>
            <meta charset="utf-8">
            <title>Profil de <?= e($utilisateur->getPseudo()) ?></title>
        </head>
        <body>
        <h1>Mon Profil</h1>
        <ul>
            <li><strong>Pseudo :</strong> <?= e($utilisateur->getPseudo()) ?></li>
            <li><strong>Adresse e-mail :</strong> <?= e($utilisateur->getEmail()) ?></li>
        </ul>
        </body>
        </html>
        <?php
    }
}

