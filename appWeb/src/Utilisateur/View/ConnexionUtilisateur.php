<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Se connecter - IML</title>
    <link rel="stylesheet" href="css/style.css?v=2">
</head>
<body>
<header>
    <div class="nav-gauche">
        <a href="index.php?module=catalogue&route=index" class="logo">In the Mood for Log</a>
        <a href="index.php?module=catalogue&route=index" class="btn-nav">Catalogue</a>
    </div>
    <div class="nav-droite">
        <a href="index.php?module=utilisateur&route=inscription" class="btn-nav">Créer un compte</a>
    </div>
</header>
<main>
    <h1>Se connecter</h1>
    <?php if ($erreurs !== []): ?>
        <div role="alert">
            <?php foreach ($erreurs as $erreur): ?>
                <p><?= e($erreur) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <form class="formulaire-connexion" action="index.php?module=utilisateur&amp;route=connexion" method="post">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div>
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" maxlength="255" autocomplete="email" value="<?= e($valeurs['email']) ?>" required>
        </div>
        <div>
            <label for="mdp">Mot de passe</label>
            <input type="password" id="mdp" name="mdp" maxlength="72" autocomplete="current-password" required>
        </div>
        <button type="submit">Se connecter</button>
    </form>
    <p class="lien-compte">Pas encore de compte ? <a href="index.php?module=utilisateur&route=inscription">Créer un compte</a></p>
</main>
</body>
</html>
