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
        bool $hasWatched = false,
        ?array $progress = null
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
                            <?php if (!$work->isFilm() && $progress !== null && $csrfToken !== null): ?>
                                <section id="progression" class="mt-4 pt-3 border-top" aria-labelledby="titre-progression">
                                    <h2 id="titre-progression" class="h4">Ma progression</h2>
                                    <?php if ($progress['dernier_episode_vu'] !== null): ?>
                                        <p>Dernier épisode vu — saison <?= e((string) $progress['derniere_saison_vue']) ?>,
                                            épisode <?= e((string) $progress['dernier_episode_vu']) ?></p>
                                    <?php else: ?>
                                        <p>Progression non renseignée.</p>
                                    <?php endif; ?>
                                    <?php if ($progress['statut'] === 'en_cours'): ?>
                                        <form class="formulaire-compte" method="post" action="index.php?module=library&amp;route=saveProgress">
                                            <input type="hidden" name="id" value="<?= e((string) $work->getId()) ?>">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <div class="row g-3 mb-3">
                                                <div class="col-12 col-sm-6">
                                                    <label class="form-label" for="progress-season">Saison</label>
                                                    <select class="form-select choix-note" id="progress-season" name="season" required>
                                                        <option value="">Choisir une saison</option>
                                                        <?php foreach ($saisons ?? [] as $season): ?>
                                                            <option value="<?= e((string) $season->getNumber()) ?>"
                                                                <?= $progress['derniere_saison_vue'] !== null && (int) $progress['derniere_saison_vue'] === $season->getNumber() ? 'selected' : '' ?>
                                                                <?= ($season->getNbEpisodes() ?? 0) < 1 ? 'disabled' : '' ?>>
                                                                Saison <?= e((string) $season->getNumber()) ?>
                                                                (<?= e((string) ($season->getNbEpisodes() ?? '?')) ?> épisodes)
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-12 col-sm-6">
                                                    <label class="form-label" for="progress-episode">Dernier épisode vu</label>
                                                    <input class="form-control" id="progress-episode" type="number" name="episode" min="1"
                                                        value="<?= e((string) ($progress['dernier_episode_vu'] ?? '')) ?>" required>
                                                </div>
                                            </div>
                                            <button class="btn btn-action" type="submit">Enregistrer ma progression</button>
                                        </form>
                                    <?php else: ?>
                                        <p>Cette série est actuellement
                                            <?= e(['a_voir' => 'à voir', 'termine' => 'terminée', 'abandonne' => 'abandonnée'][$progress['statut']] ?? $progress['statut']) ?>.
                                        </p>
                                        <form method="post" action="index.php?module=library&amp;route=resumeSeries">
                                            <input type="hidden" name="id" value="<?= e((string) $work->getId()) ?>">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <button class="btn btn-action" type="submit">
                                                <?= $progress['statut'] === 'a_voir' ? 'Commencer cette série' : 'Reprendre cette série' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </section>
                            <?php endif; ?>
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
