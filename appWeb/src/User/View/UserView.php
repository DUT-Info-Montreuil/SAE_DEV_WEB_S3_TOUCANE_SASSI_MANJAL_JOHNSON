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
            <?php require __DIR__ . '/../../Commun/Styles.php'; ?>
        </head>

        <body>

            <header class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center flex-wrap gap-3 gap-lg-4">
                    <a href="index.php?module=library&route=index" class="logo">MULTIPLEX</a>
                    <a href="index.php?module=library&route=index" class="btn-nav">Catalogue</a>
                    <a href="index.php?module=library&route=ranking" class="btn-nav">Classement</a>
                </div>
                <div class="d-flex align-items-center flex-wrap gap-3 gap-lg-4">
                    <a href="#" class="btn-nav">Notifications</a>
                    <a href="index.php?module=user&route=profile" class="btn-nav">Profil</a>
                </div>
            </header>

            <main class="container-fluid contenu-page">
                <h1>Mon Profil</h1>
                <section class="bloc-profil">
                    <p><strong>Pseudo :</strong> <?= e($user->getPseudo()) ?></p>
                    <p><strong>Adresse e-mail :</strong> <?= e($user->getEmail()) ?></p>
                </section>
                <form class="mt-4" action="index.php?module=user&amp;route=deconnexion" method="post">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="btn btn-action">Se déconnecter</button>
                </form>
            </main>

        </body>

        </html>
        <?php
    }
}
