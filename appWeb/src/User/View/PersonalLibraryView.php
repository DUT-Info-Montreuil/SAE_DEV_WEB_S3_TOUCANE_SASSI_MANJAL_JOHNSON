<?php
require_once __DIR__ . '/../../Common/Xss.php';
require_once __DIR__ . '/../../Common/HeaderView.php';
require_once __DIR__ . '/../Model/User.php';

class PersonalLibraryView
{
    /**
     * Affiche la bibliothèque personnelle.
     *
     * @param User $user
     * @param array $works
     */
    public function display(User $user, array $works, string $csrfToken): void
    {
        ?>
        <!doctype html>
        <html lang="fr">

        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Ma bibliothèque</title>
            <?php require __DIR__ . '/../../Common/Styles.php'; ?>
        </head>

        <body>
        <?php
        $header = new HeaderView();
        $header->display(true, 'myLibrary');
        ?>

        <main class="container-fluid contenu-page">
        <section class="mt-5 mb-5">
            <h2 class="text-white">
                Bonjour <?= e($user->getPseudo()) ?>
            </h2>


            <div class="d-flex flex-wrap gap-2 mb-3">
                <a href="index.php?module=library&route=myLibrary" class="btn btn-action <?= !isset($_GET['statut']) ? 'actif' : '' ?>">Tous</a>
                <a href="index.php?module=library&route=myLibrary&statut=a_voir" class="btn btn-action <?= ($_GET['statut'] ?? '') === 'a_voir' ? 'actif' : '' ?>">À voir</a>
                <a href="index.php?module=library&route=myLibrary&statut=en_cours" class="btn btn-action <?= ($_GET['statut'] ?? '') === 'en_cours' ? 'actif' : '' ?>">En cours</a>
                <a href="index.php?module=library&route=myLibrary&statut=termine" class="btn btn-action <?= ($_GET['statut'] ?? '') === 'termine' ? 'actif' : '' ?>">Terminé</a>
                <a href="index.php?module=library&route=myLibrary&statut=abandonne" class="btn btn-action <?= ($_GET['statut'] ?? '') === 'abandonne' ? 'actif' : '' ?>">Abandonné</a>
            </div>

            <form class="barre-recherche d-flex gap-2 gap-sm-3 mb-3" method="get" action="index.php">
                <input type="hidden" name="module" value="library">
                <input type="hidden" name="route" value="myLibrary">
                <?php if (($_GET['statut'] ?? '') !== ''): ?>
                    <input type="hidden" name="statut" value="<?= e($_GET['statut']) ?>">
                <?php endif; ?>
                <input class="form-control" type="text" name="q"
                       value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>"
                       aria-label="Rechercher dans ma liste" placeholder="Rechercher dans ma liste">
                <button type="submit" class="btn btn-action">Rechercher</button>
            </form>

            <?php if ($works === []): ?>
                <p class="text-white">
                    Votre bibliothèque est vide pour le moment.
                    <a href="index.php?module=library&amp;route=index" class="text-info">
                        Découvrez le catalogue
                    </a>.
                </p>
            <?php else: ?>
                <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-5 gx-3 gx-md-4 gy-4">
                    <?php foreach ($works as $work): ?>
                        <div class="col">
                            <a class="carte-affiche d-flex align-items-center justify-content-center" href="index.php?module=library&amp;route=work&amp;id=<?= e((string) $work->getId()) ?>">
                                <?php if ($work->getCoverUrl()): ?>
                                    <img src="<?= e($work->getCoverUrl()) ?>" alt="Affiche de <?= e($work->getTitle()) ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="text-center text-break px-2" title="<?= e($work->getTitle()) ?>">
                                        Affiche indisponible
                                        <span class="visually-hidden">
                                            pour <?= e($work->getTitle()) ?>
                                        </span>
                                    </span>
                                <?php endif; ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <?php
    }
}
