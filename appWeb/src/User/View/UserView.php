<?php
require_once __DIR__ . '/../../Common/Xss.php';
require_once __DIR__ . '/../Model/User.php';
require_once __DIR__ . '/PersonalUserLibrary.php';

class UserView
{

    private PersonalUserLibrary $personalLibrary;

    public function __construct()
    {
        $this->personalLibrary = new PersonalUserLibrary();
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
                <form class="mt-4" action="index.php?module=user&amp;route=signOut" method="post">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="btn btn-action">Se déconnecter</button>
                </form>
                <!-- Section Bibliothèque Personnelle -->
                <section class="mt-5 mb-5">
                    <?php $this->personalLibrary->display($user, $works); ?>
                </section>

                <section class="mt-4">
                    <h2>Modifier le profil</h2>
                    <?php if ($errors !== []): ?>
                        <div class="alert alerte-formulaire" role="alert">
                            <?php foreach ($errors as $error): ?>
                                <p><?= e($error) ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <form class="formulaire-compte d-grid gap-3" action="index.php?module=user&amp;route=profile" method="post">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <div>
                            <label class="form-label" for="pseudo">Pseudo</label>
                            <input class="form-control" type="text" id="pseudo" name="pseudo" maxlength="50" autocomplete="username" value="<?= e($values['pseudo']) ?>" required>
                        </div>
                        <div>
                            <label class="form-label" for="email">Adresse e-mail</label>
                            <input class="form-control" type="email" id="email" name="email" maxlength="255" autocomplete="email" value="<?= e($values['email']) ?>" required>
                        </div>
                        <div>
                            <label class="form-label" for="bio">Bio (facultative)</label>
                            <textarea class="form-control" id="bio" name="bio" rows="4" maxlength="10000"><?= e($values['bio']) ?></textarea>
                        </div>
                        <div>
                            <label class="form-label" for="mdp">Nouveau mot de passe (facultatif)</label>
                            <input class="form-control" type="password" id="mdp" name="mdp" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="aide-mdp">
                            <p class="form-text" id="aide-mdp">Renseigne au moins 8 caractères pour changer ton mot de passe.</p>
                        </div>
                        <button class="btn btn-action mt-1" type="submit">Enregistrer</button>
                    </form>
                </section>
            </main>

        </body>

        </html>
        <?php
    }
}
