<?php
require_once __DIR__ . '/../../Common/Xss.php';
require_once __DIR__ . '/../Model/User.php';
require_once __DIR__ . '/PersonalUserLibrary.php';
require_once __DIR__ . '/EditProfileUser.php';
require_once __DIR__ . '/../../Common/HeaderView.php';
require_once __DIR__ . '/FollowListUser.php';

class UserView
{
    private EditProfileUser $editProfileUser;
    private PersonalUserLibrary $personalLibrary;
    private FollowListUser $followListUser;

    public function __construct()
    {
        $this->personalLibrary = new PersonalUserLibrary();
        $this->editProfileUser = new EditProfileUser();
        $this->followListUser = new FollowListUser();
    }

    public function displayRegistration(array $valeurs, array $errors, string $csrfToken): void
    {
        require __DIR__ . '/RegistrationUser.php';
    }

    public function displaySignIn(array $valeurs, array $errors, string $csrfToken): void
    {
        require __DIR__ . '/SignInUser.php';
    }

    public function displayProfile(User $user, string $csrfToken, array $values, array $errors, array $works = [], array $followers = [], array $following = []): void {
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

            <?php
            $header = new HeaderView();
            $header->display(true, 'profile');
            ?>

            <main class="container-fluid contenu-page">
                <h1>Mon Profil</h1>
                <section class="bloc-profil">
                    <p><strong>Pseudo :</strong> <?= e($user->getPseudo()) ?></p>
                    <p><strong>Adresse e-mail :</strong> <?= e($user->getEmail()) ?></p>
                </section>
                <?php $this->followListUser->display($followers, $following); ?>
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
                        <?php $this->personalLibrary->display($user, $works, $csrfToken); ?>
                    </section>
                <?php endif; ?>
            </main>
        </body>

        </html>
        <?php
    }

    public function displayPublicProfile(User $user, int $followers, int $following, ?Follow $follow, ?int $connectedId, string $csrfToken): void {
        require __DIR__ . '/PublicProfileUser.php';
    }
}
