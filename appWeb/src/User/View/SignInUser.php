<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Se connecter - IML</title>
    <?php require __DIR__ . '/../../Common/Styles.php'; ?>
</head>
<body>
<header class="d-flex align-items-center justify-content-between flex-wrap gap-3">
    <div class="d-flex align-items-center flex-wrap gap-3 gap-lg-4">
        <a href="index.php?module=library&route=index" class="logo">In the Mood for Log</a>
        <a href="index.php?module=library&route=index" class="btn-nav">Catalogue</a>
        <a href="index.php?module=library&route=ranking" class="btn-nav">Classement</a>
    </div>
    <div class="d-flex align-items-center flex-wrap gap-3 gap-lg-4">
        <a href="index.php?module=user&route=registration" class="btn-nav">Créer un compte</a>
    </div>
</header>
<main class="container-fluid contenu-page">
    <h1>Se connecter</h1>
    <?php if ($errors !== []): ?>
        <div class="alert alerte-formulaire" role="alert">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <form class="formulaire-compte d-grid gap-3" action="index.php?module=user&amp;route=signIn" method="post">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div>
            <label class="form-label" for="email">Adresse e-mail</label>
            <input class="form-control" type="email" id="email" name="email" maxlength="255" autocomplete="email" value="<?= e($valeurs['email']) ?>" required>
        </div>
        <div>
            <label class="form-label" for="mdp">Mot de passe</label>
            <input class="form-control" type="password" id="mdp" name="mdp" maxlength="72" autocomplete="current-password" required>
        </div>
        <button class="btn btn-action mt-1" type="submit">Se connecter</button>
    </form>
    <p class="lien-compte">Pas encore de compte ? <a href="index.php?module=user&route=registration">Créer un compte</a></p>
</main>
</body>
</html>
