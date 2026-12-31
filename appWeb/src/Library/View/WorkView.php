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
        $canReview = $progress !== null && in_array($progress['statut'], ['termine', 'abandonne'], true);
        ?>
        <!doctype html>
        <html lang="fr">

        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?= e($work->getTitle()) ?> - IML</title>
            <?php require __DIR__ . '/../../Common/Styles.php'; ?>
        </head>

        <body class="fiche-oeuvre">
            <?php
            $header = new HeaderView();
            $header->display($estConnecte, 'index');
            ?>

            <main class="container-fluid contenu-page">
                <section class="page-oeuvre">
                    <section class="oeuvre-details" aria-labelledby="titre-oeuvre">

                        <div class="oeuvre-affiche">
                            <?php if ($work->getCoverUrl() !== null): ?>
                                <img class="img-fluid w-100" src="<?= e($work->getCoverUrl()) ?>"
                                    alt="Affiche de <?= e($work->getTitle()) ?>">
                            <?php else: ?>
                                <span>Affiche indisponible</span>
                            <?php endif; ?>
                        </div>

                        <div class="oeuvre-entete">
                            <h1 id="titre-oeuvre"><?= e($work->getTitle()) ?></h1>
                            <ul class="oeuvre-meta">
                                <li><?= e($work->getType()) ?></li>
                                <?php if ($work->getReleaseDate() !== null): ?>
                                    <li><?= $work->getReleaseDate() ?></li>
                                <?php endif; ?>
                                <?php if ($work instanceof Film && $work->getDuration() > 0): ?>
                                    <li><?= $work->getDuration() ?> min</li>
                                <?php endif; ?>
                                <?php if ($work instanceof Series && $work->getSeasonCount() !== null): ?>
                                    <li><?= $work->getSeasonCount() ?> saison<?= $work->getSeasonCount() > 1 ? 's' : '' ?></li>
                                <?php endif; ?>
                                <?php if ($work instanceof Series && $work->getEpisodeCount() !== null): ?>
                                    <li><?= $work->getEpisodeCount() ?> épisode<?= $work->getEpisodeCount() > 1 ? 's' : '' ?></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        <div class="oeuvre-info">
                            <nav class="oeuvre-liens" aria-label="Sur cette fiche">
                                <?php if ($saisons !== null): ?>
                                    <a href="#saisons">Saisons</a>
                                <?php endif; ?>
                                <a href="#notes">Notes</a>
                                <a href="#avis">Avis publics</a>
                            </nav>
                            <h2>Synopsis</h2>
                            <p class="oeuvre-synopsis"><?= e($work->getSynopsis() ?: 'Aucun synopsis disponible') ?></p>
                            <?php if (!$work->isFilm() && $progress !== null && $csrfToken !== null): ?>
                                <section id="progression" aria-labelledby="titre-progression">
                                    <h2 id="titre-progression">Ma progression</h2>
                                    <?php if ($progress['dernier_episode_vu'] !== null): ?>
                                        <p>Dernier épisode vu — saison <?= e((string) $progress['derniere_saison_vue']) ?>,
                                            épisode <?= e((string) $progress['dernier_episode_vu']) ?></p>
                                    <?php else: ?>
                                        <p>Progression non renseignée.</p>
                                    <?php endif; ?>
                                    <?php if ($progress['statut'] === 'en_cours'): ?>
                                        <form class="formulaire-compte" data-bs-theme="dark" method="post" action="index.php?module=library&amp;route=saveProgress">
                                            <input type="hidden" name="id" value="<?= e((string) $work->getId()) ?>">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <div class="progression-champs">
                                                <div>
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
                                                <div>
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
                                        <?php if ($progress['statut'] !== 'termine'): ?>
                                            <form method="post" action="index.php?module=library&amp;route=resumeSeries">
                                                <input type="hidden" name="id" value="<?= e((string) $work->getId()) ?>">
                                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                                <button class="btn btn-action" type="submit">
                                                    <?= $progress['statut'] === 'a_voir' ? 'Commencer cette série' : 'Reprendre cette série' ?>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </section>
                            <?php endif; ?>

                            <?php if ($estConnecte && $csrfToken !== null): ?>
                                <?php if ($progress === null): ?>
                                    <div class="mt-4">
                                        <form action="index.php?module=library&amp;route=add" method="post">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id_oeuvre" value="<?= e((string) $work->getId()) ?>">
                                            <button type="submit" class="btn btn-action">Ajouter à ma bibliothèque</button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <div class="mt-4">
                                        <form action="index.php?module=library&amp;route=add" method="post"
                                              class="d-flex flex-wrap align-items-center gap-2">
                                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                            <input type="hidden" name="id_oeuvre" value="<?= e((string) $work->getId()) ?>">
                                            <label class="visually-hidden" for="statut-suivi">Statut dans ma bibliothèque</label>
                                            <select id="statut-suivi" name="statut" class="btn btn-action"
                                                    onchange="this.form.submit()">
                                                <option value="a_voir" style="color: black;" <?= $progress['statut'] === 'a_voir' ? 'selected' : '' ?>>À voir</option>
                                                <option value="en_cours" style="color: black;" <?= $progress['statut'] === 'en_cours' ? 'selected' : '' ?>>En cours</option>
                                                <option value="termine" style="color: black;" <?= $progress['statut'] === 'termine' ? 'selected' : '' ?>>Terminé</option>
                                                <option value="abandonne" style="color: black;" <?= $progress['statut'] === 'abandonne' ? 'selected' : '' ?>>Abandonné</option>
                                            </select>
                                            <noscript>
                                                <button type="submit" class="btn btn-action">Mettre à jour</button>
                                            </noscript>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            <?php elseif (!$estConnecte): ?>
                                <div class="mt-4">
                                    <a href="index.php?module=user&amp;route=signIn" class="btn btn-action">
                                        Se connecter pour ajouter à ma bibliothèque
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                        <section id="notes" aria-labelledby="titre-notes">
                            <h2 id="titre-notes">Notes</h2>
                            <?php $reviewView->displayRatings($avis, $work->getAverageRating()); ?>
                            <?php if ($canReview && $csrfToken !== null): ?>
                                <?php $reviewView->displayRatingForm((int) $work->getId(), $userRating, $csrfToken); ?>
                            <?php elseif ($estConnecte && $csrfToken !== null): ?>
                                <p class="mt-2">
                                    Pour noter cette œuvre, vous devez d’abord la marquer comme
                                    <strong>terminée</strong> ou <strong>abandonnée</strong> dans le sélecteur ci-dessus.
                                </p>
                            <?php elseif (!$estConnecte): ?>
                                <p>
                                    <a class="btn-nav" href="index.php?module=user&amp;route=signIn">
                                        Se connecter pour noter cette œuvre
                                    </a>
                                </p>
                            <?php endif; ?>
                        </section>
                    </section>
                    <?php if ($saisons !== null): ?>
                        <section id="saisons" class="saisons saisons-liste" aria-labelledby="titre-saisons">
                            <h2 id="titre-saisons">Saisons</h2>
                            <?php if ($saisons === []): ?>
                                <p>Aucune saison répertoriée pour cette série.</p>
                            <?php endif; ?>
                            <?php foreach ($saisons as $season): ?>
                                <a class="saison-carte" href="index.php?module=library&amp;route=season&amp;id=<?= e((string) $season->getId()) ?>">
                                    <?php if ($work->getCoverUrl() !== null): ?>
                                        <img class="saison-miniature" src="<?= e($work->getCoverUrl()) ?>" alt="" loading="lazy">
                                    <?php endif; ?>
                                    <div class="saison-description">
                                        <h3>Saison <?= e((string) $season->getNumber()) ?></h3>
                                        <p><?= $season->getNbEpisodes() === null ? 'Nombre d’épisodes inconnu' : $season->getNbEpisodes() . ($season->getNbEpisodes() === 1 ? ' épisode' : ' épisodes') ?></p>
                                    </div>
                                    <div class="saison-moyenne">
                                        <?php if ($season->getAverageRating() !== null): ?>
                                            <span class="saison-score">
                                                <span class="visually-hidden">Note moyenne de la saison</span>
                                                ★ <?= e(number_format($season->getAverageRating(), 1, ',', '')) ?>/5
                                            </span>
                                            <small><?= $season->getRatingCount() ?> note<?= $season->getRatingCount() > 1 ? 's' : '' ?></small>
                                        <?php else: ?>
                                            <span class="saison-sans-note">Pas encore notée</span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="saison-ouvrir"><span class="d-none d-md-inline">Voir les épisodes </span><span aria-hidden="true">→</span></span>
                                </a>
                            <?php endforeach; ?>
                        </section>
                    <?php endif; ?>
                    <?php $reviewView->displayAvis($avis, (int) $work->getId(), $userComment, $csrfToken, $canReview); ?>
                </section>
            </main>
        </body>

        </html>
        <?php
    }
}
