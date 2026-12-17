<?php
require_once __DIR__ . '/../../Common/Xss.php';
require_once __DIR__ . '/../Model/Work.php';
require_once __DIR__ . '/../../Common/HeaderView.php';
require_once __DIR__ . '/ReviewView.php';

class WorkView
{
    /**
     * Affiche les informations d'une œuvre.
     *
     * @param Work $work
     * @param bool $estConnecte
     * @param array|null $saisons
     */
    public function displayWork(
        Work $work,
        bool $estConnecte,
        ?array $saisons = null,
        array $avis = [],
        ?int $userRating = null,
        ?string $csrfToken = null,
        ?string $userComment = null,
        bool $hasWatched = false
    ): void {
        $reviewView = new ReviewView();
        ?>
        <!doctype html>
        <html lang="fr">

        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?= e($work->getTitle()) ?> - IML</title>
            <?php require __DIR__ . '/../../Common/Styles.php'; ?>
        </head>

        <body>
            <?php
            $header = new HeaderView();
            $header->display($estConnecte, 'index');
            ?>

            <main class="container-fluid contenu-page">
                <section class="page-oeuvre">
                    <section class="Oeuvre-details row g-4">

                        <div class="oeuvre-affiche col-12 col-sm-5 col-lg-4">
                            <?php if ($work->getCoverUrl() !== null): ?>
                                <img class="img-fluid w-100" src="<?= e($work->getCoverUrl()) ?>"
                                    alt="Affiche de <?= e($work->getTitle()) ?>">
                            <?php else: ?>
                                <span>Affiche de <?= e($work->getTitle()) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="oeuvre-info col-12 col-sm-7 col-lg-8">
                            <h1><?= e($work->getTitle()) ?></h1>

                            <p>
                                <strong>Date de sortie :</strong>
                                <?= $work->getReleaseDate() !== null
                                    ? e((string) $work->getReleaseDate())
                                    : 'Inconnue'
                                    ?>
                            </p>

                            <p>
                                <strong>Type :</strong>
                                <?= e($work->getType()) ?>
                            </p>

                            <?php if ($work instanceof Series): ?>
                                <?php if ($work->getSeasonCount() !== null): ?>
                                    <p><strong>Nombre de saisons :</strong> <?= e((string) $work->getSeasonCount()) ?></p>
                                <?php endif; ?>
                                <?php if ($work->getEpisodeCount() !== null): ?>
                                    <p><strong>Nombre total d’épisodes :</strong> <?= e((string) $work->getEpisodeCount()) ?></p>
                                <?php endif; ?>
                            <?php endif; ?>

                            <p>
                                <strong>Synopsis :</strong>
                                <?= e($work->getSynopsis() ?: 'Aucun synopsis disponible') ?>
                            </p>
                        </div>
                    </section>
                    <section class="mt-4" id="notes" aria-labelledby="titre-notes">
                        <h2 id="titre-notes">Notes</h2>
                        <?php $reviewView->displayRatings($avis, $work->getAverageRating()); ?>
                        <?php if ($hasWatched && $csrfToken !== null): ?>
                            <?php $reviewView->displayRatingForm((int) $work->getId(), $userRating, $csrfToken); ?>
                        <?php elseif ($csrfToken !== null): ?>
                            <form class="mb-3" id="visionnage" action="index.php?module=library&amp;route=markWatched"
                                method="post">
                                <input type="hidden" name="id" value="<?= e((string) $work->getId()) ?>">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <button class="btn btn-action" type="submit">
                                    <?= $work->isFilm() ? 'Marquer ce film comme vu' : 'Marquer cette série comme terminée' ?>
                                </button>
                            </form>
                        <?php elseif (!$estConnecte): ?>
                            <p><a class="btn-nav" href="index.php?module=user&amp;route=signIn">Se connecter pour noter cette
                                    œuvre</a></p>
                        <?php endif; ?>
                    </section>
                    <?php if ($saisons !== null): ?>
                        <section class="saisons mt-4">
                            <h2>Saisons</h2>
                            <?php foreach ($saisons as $season): ?>
                                <p>
                                    <a class="btn-nav text-decoration-underline"
                                        href="index.php?module=library&amp;route=season&amp;id=<?= e((string) $season->getId()) ?>">
                                        Saison <?= e((string) $season->getNumber()) ?>
                                    </a>
                                    Nombre d'épisodes <?= e((string) ($season->getNbEpisodes() ?? 'non renseigné')) ?>
                                </p>
                            <?php endforeach; ?>
                        </section>
                    <?php endif; ?>
                    <?php $reviewView->displayAvis($avis, (int) $work->getId(), $userComment, $csrfToken, $hasWatched); ?>
                </section>
            </main>
        </body>

        </html>
        <?php
    }
}
