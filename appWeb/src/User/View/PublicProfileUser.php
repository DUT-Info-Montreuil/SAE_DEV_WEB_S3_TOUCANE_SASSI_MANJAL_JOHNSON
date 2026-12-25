<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>Profil de <?= e($user->getPseudo()) ?> - MULTIPLEX</title>

    <?php require __DIR__ . '/../../Common/Styles.php'; ?>
</head>

<body>

<?php
$header = new HeaderView();
$header->display($connectedId !== null, 'profile');
?>
<main class="container-fluid contenu-page">
    <section class="bloc-profil">
        <h1><?= e($user->getPseudo()) ?></h1>
        <p><?= e($user->getBio()) ?></p>
        <div class="d-flex gap-4">
            <p>
                <strong><?= $followers ?></strong> abonnés
            </p>
            <p>
                <strong><?= $following ?></strong> abonnements
            </p>
        </div>
        <?php if ($connectedId === null): ?>
            <a href="index.php?module=user&route=signIn"
               class="btn btn-primary">
                Se connecter pour suivre
            </a>
        <?php elseif ($follow === null): ?>
            <form method="POST"
                  action="index.php?module=follow&route=send">
                <input type="hidden"
                       name="csrf_token"
                       value="<?= e($csrfToken) ?>">
                <input type="hidden"
                       name="id_suivi"
                       value="<?= $user->getId() ?>">
                <button type="submit" class="btn btn-primary">
                    Suivre
                </button>
            </form>
        <?php elseif ($follow->getStatut() === 'en_attente'): ?>
            <button class="btn btn-secondary" disabled>
                Demande envoyée
            </button>
        <?php elseif ($follow->getStatut() === 'accepte'): ?>
            <button class="btn btn-success" disabled>
                Abonné
            </button>
        <?php elseif ($follow->getStatut() === 'refuse'): ?>
            <button class="btn btn-secondary" disabled>
                Demande refusée
            </button>
        <?php endif; ?>
    </section>
</main>
</body>
</html>