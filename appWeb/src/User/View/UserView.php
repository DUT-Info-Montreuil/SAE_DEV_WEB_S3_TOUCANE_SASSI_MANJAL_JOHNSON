<?php
require_once __DIR__ . '/../../Commun/Xss.php';
require_once __DIR__ . '/../Model/User.php';

class UserView
{
    public function displayRegistration(array $valeurs, array $errors, string $csrfToken): void
    {
        require __DIR__ . '/RegistrationUser.php';
    }

    public function displaySignIn(array $valeurs, array $errors, string $csrfToken): void
    {
        require __DIR__ . '/SignInUser.php';
    }

    public function displayProfile(User $user, string $csrfToken): void
    {
        ?>
        <!doctype html>
        <html lang="fr">

        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Profil de <?= e($user->getPseudo()) ?> - MULTIPLEX</title>
            <link rel="stylesheet" href="css/style.css?v=3">
        </head>

        <body>

            <header>
                <div class="nav-gauche">
                    <a href="index.php?module=library&route=index" class="logo">MULTIPLEX</a>
                    <a href="index.php?module=library&route=index" class="btn-nav">Catalogue</a>
                    <a href="index.php?module=library&route=ranking" class="btn-nav">Classement</a>
                </div>
                <div class="nav-droite">
                    <a href="#" class="btn-nav">Notifications</a>
                    <a href="index.php?module=user&route=profile" class="btn-nav">Profil</a>
                </div>
            </header>

            <main>
                <h1>Mon Profil</h1>
                <section class="bloc-profil">
                    <p><strong>Pseudo :</strong> <?= e($user->getPseudo()) ?></p>
                    <p><strong>Adresse e-mail :</strong> <?= e($user->getEmail()) ?></p>
                </section>
                <form class="actions-profil" action="index.php?module=user&amp;route=deconnexion" method="post">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="btn-action">Se déconnecter</button>
                </form>
            </main>

        </body>

        </html>
        <?php
    }
}
