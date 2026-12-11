<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Créer un compte - MULTIPLEX</title>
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
        <a href="index.php?module=user&route=signIn" class="btn-nav">Se connecter</a>
    </div>
</header>
<main class="container-fluid contenu-page">
    <h1>Créer un compte</h1>
    <?php if ($errors !== []): ?>
        <div class="alert alerte-formulaire" role="alert">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <form class="formulaire-compte d-grid gap-3" action="index.php?module=user&amp;route=registration" method="post">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div>
            <label class="form-label" for="pseudo">Pseudo</label>
            <input class="form-control" type="text" id="pseudo" name="pseudo" maxlength="50" autocomplete="username" value="<?= e($valeurs['pseudo']) ?>" required>
        </div>
        <div>
            <label class="form-label" for="mdp">Mot de passe</label>
            <input class="form-control" type="password" id="mdp" name="mdp" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="aide-mdp" required>
            <p class="form-text" id="aide-mdp">Au moins 8 caractères</p>
        </div>
        <div>
            <label class="form-label" for="email">Adresse e-mail</label>
            <input class="form-control" type="email" id="email" name="email" maxlength="255" autocomplete="email" value="<?= e($valeurs['email']) ?>" required>
        </div>
        <div>
            <label class="form-label" for="bio">Bio (facultative)</label>
            <textarea class="form-control" id="bio" name="bio" rows="4" maxlength="10000"><?= e($valeurs['bio']) ?></textarea>
        </div>
        <button class="btn btn-action mt-1" type="submit">S’inscrire</button>
    </form>
</main>
</body>
</html>
