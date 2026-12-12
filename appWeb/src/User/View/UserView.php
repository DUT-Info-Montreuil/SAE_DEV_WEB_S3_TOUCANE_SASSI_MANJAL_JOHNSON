<?php
require_once __DIR__ . '/../../Common/Xss.php';
require_once __DIR__ . '/../Model/User.php';
require_once __DIR__ . '/PersonalUserLibrary.php';
require_once __DIR__ . '/EditProfileUser.php';

class UserView
{
    private EditProfileUser $editProfileUser;
    private PersonalUserLibrary $personalLibrary;

    public function __construct()
    {
        $this->personalLibrary = new PersonalUserLibrary();
        $this->editProfileUser = new EditProfileUser();
    }

    public function displayRegistration(array $valeurs, array $errors, string $csrfToken): void
    {
        require __DIR__ . '/RegistrationUser.php';
    }

    public function displaySignIn(array $valeurs, array $errors, string $csrfToken): void
    {
        require __DIR__ . '/SignInUser.php';
    }

    public function displayProfile(User $user, string $csrfToken, array $values, array $errors, array $works = []): void
    {
        ?>
        <!doctype html>
        <html lang="fr">

        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Profil de <?= e($user->getPseudo()) ?> - MULTIPLEX</title>
            <?php require __DIR__ . '/../../Common/Styles.php'; ?>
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
                <div class="d-flex align-items-center gap-3 mt-4">
                    <form action="index.php?module=user&amp;route=signOut" method="post" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <button type="submit" class="btn btn-action">Se déconnecter</button>
                    </form>
                    <a href="index.php?module=user&amp;route=profile&amp;edit=1" class="btn btn-action">
                        Modifier Profil
                    </a>
                </div>
                <?php if (isset($_GET['edit']) && $_GET['edit'] === '1'): ?>
                    <!-- Si on clique sur "Modifier Profil", on affiche le formulaire -->
                    <?php $this->editProfileUser->display($csrfToken, $values, $errors); ?>
                <?php else: ?>
                    <!-- Sinon, on affiche la bibliothèque personnelle -->
                    <section class="mt-5 mb-5">
                        <?php $this->personalLibrary->display($user, $works); ?>
                    </section>
                <?php endif; ?>
            </main>
        </body>
        </html>
        <?php
    }
}
