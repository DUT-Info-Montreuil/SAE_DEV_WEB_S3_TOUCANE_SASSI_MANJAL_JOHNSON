<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Créer un compte - MULTIPLEX</title>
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
        <a href="index.php?module=user&route=signIn" class="btn-nav">Se connecter</a>
    </div>
</header>
<main>
    <h1>Créer un compte</h1>
    <?php if ($errors !== []): ?>
        <div role="alert">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <form class="formulaire-inscription" action="index.php?module=user&amp;route=registration" method="post">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div>
            <label for="pseudo">Pseudo</label>
            <input type="text" id="pseudo" name="pseudo" maxlength="50" autocomplete="username" value="<?= e($valeurs['pseudo']) ?>" required>
        </div>
        <div>
            <label for="mdp">Mot de passe</label>
            <input type="password" id="mdp" name="mdp" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="aide-mdp" required>
            <p id="aide-mdp">Au moins 8 caractères</p>
        </div>
        <div>
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" maxlength="255" autocomplete="email" value="<?= e($valeurs['email']) ?>" required>
        </div>
        <div>
            <label for="bio">Bio (facultative)</label>
            <textarea id="bio" name="bio" rows="4" maxlength="10000"><?= e($valeurs['bio']) ?></textarea>
        </div>
        <button type="submit">S’inscrire</button>
    </form>
</main>
</body>
</html>
