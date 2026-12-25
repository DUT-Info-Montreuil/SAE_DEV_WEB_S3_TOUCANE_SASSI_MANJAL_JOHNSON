<?php
require_once __DIR__ . '/../../Common/Xss.php';
require_once __DIR__ . '/../../Common/HeaderView.php';

class SeasonView
{
    public function display(
        array $season,
        array $episodes,
        ?int $seasonRating,
        ?string $csrfToken,
        int $page,
        int $pageCount
    ): void {
        $seasonId = (int) $season['id'];
        $seasonLabel = 'Saison ' . $season['number'];
        $seasonUrl = 'index.php?module=library&route=season&id=' . $seasonId;
        ?>
        <!doctype html>
        <html lang="fr">

        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?= e($seasonLabel . ' · ' . $season['series_title']) ?> - IML</title>
            <?php require __DIR__ . '/../../Common/Styles.php'; ?>
            <link rel="stylesheet" href="css/season.css?v=1">
        </head>

        <body class="page-saison">
            <?php (new HeaderView())->display($csrfToken !== null, 'index'); ?>
            <main class="container-fluid contenu-page">
                <p><a class="btn-nav text-decoration-underline"
                        href="index.php?module=library&amp;route=work&amp;id=<?= e((string) $season['series_id']) ?>"><?= e($season['series_title']) ?></a>
                </p>
                <h1><?= e($seasonLabel) ?></h1>
                <?php if ($csrfToken !== null): ?>
                    <div class="mb-4" id="season-rating">
                        <?php $this->displayForm($seasonId, $page, $csrfToken, $seasonRating); ?>
                    </div>
                <?php else: ?>
                    <p><a class="btn-nav text-decoration-underline" href="index.php?module=user&amp;route=signIn">Se connecter pour
                            noter la saison et ses épisodes</a></p>
                <?php endif; ?>

                <section id="episodes">
                    <h2>Épisodes</h2>
                    <?php if ($episodes === []): ?>
                        <p>Aucun épisode répertorié pour cette saison.</p>
                    <?php else: ?>
                        <ul class="list-unstyled">
                            <?php foreach ($episodes as $episode): ?>
                                <?php $number = (int) $episode['number']; ?>
                                <li class="episode-ligne"
                                    id="episode-<?= $number ?>">
                                    <span class="episode-titre">
                                        Épisode <?= $number ?>
                                        <?php if (($episode['title'] ?? '') !== ''): ?>
                                            · <?= e($episode['title']) ?>
                                        <?php endif; ?>
                                    </span>
                                    <?php if ($csrfToken !== null): ?>
                                        <?php $rating = $episode['rating'] === null ? null : (int) $episode['rating']; ?>
                                        <div class="episode-actions">
                                            <details class="episode-notation">
                                                <summary aria-label="<?= $rating === null ? 'Noter' : 'Modifier la note de' ?> l’épisode <?= $number ?>">
                                                    <?= $rating === null ? '☆ Noter' : '★ ' . $rating . '/5' ?>
                                                </summary>
                                                <div class="episode-note-panneau">
                                                    <?php $this->displayForm($seasonId, $page, $csrfToken, $rating, $number); ?>
                                                </div>
                                            </details>
                                            <div class="episode-visionnage">
                                                <input type="checkbox" class="episode-watched" id="watched-<?= $number ?>"
                                                    data-season-id="<?= $seasonId ?>" data-episode-number="<?= $number ?>"
                                                    data-csrf-token="<?= e($csrfToken) ?>" <?= $episode['watched'] ? 'checked' : '' ?>>
                                                <label for="watched-<?= $number ?>">Vu</label>
                                                <span class="watch-status" role="status"></span>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <?php if ($pageCount > 1): ?>
                        <nav class="d-flex flex-wrap align-items-center gap-3" aria-label="Pagination des épisodes">
                            <?php if ($page > 1): ?>
                                <a class="btn btn-action"
                                    href="<?= e($seasonUrl . '&page=' . ($page - 1) . '#episodes') ?>">Précédent</a>
                            <?php endif; ?>
                            <span>Page <?= $page ?> sur <?= $pageCount ?></span>
                            <?php if ($page < $pageCount): ?>
                                <a class="btn btn-action" href="<?= e($seasonUrl . '&page=' . ($page + 1) . '#episodes') ?>">Suivant</a>
                            <?php endif; ?>
                        </nav>
                    <?php endif; ?>
                </section>
            </main>
            <script src="js/episode-watched.js" defer></script>
        </body>

        </html>
        <?php
    }

    private function displayForm(int $seasonId, int $page, string $csrfToken, ?int $rating, ?int $episodeNumber = null): void
    {
        $isEpisode = $episodeNumber !== null;
        $route = $isEpisode ? 'rateEpisode' : 'rateSeason';
        $selectId = $isEpisode ? 'rating-episode-' . $episodeNumber : 'rating-season';
        $label = $isEpisode ? 'Note de l’épisode ' . $episodeNumber : 'Ta note pour la saison';
        ?>
        <form class="d-flex flex-wrap align-items-center gap-2 m-0" data-bs-theme="dark"
            action="index.php?module=library&amp;route=<?= e($route) ?>" method="post">
            <input type="hidden" name="id" value="<?= $seasonId ?>">
            <input type="hidden" name="page" value="<?= $page ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <?php if ($isEpisode): ?>
                <input type="hidden" name="episode" value="<?= $episodeNumber ?>">
            <?php endif; ?>
            <label for="<?= e($selectId) ?>" <?= $isEpisode ? ' class="visually-hidden"' : '' ?>><?= e($label) ?></label>
            <select class="form-select choix-note w-auto" id="<?= e($selectId) ?>" name="note" required>
                <option value="" disabled<?= $rating === null ? ' selected' : '' ?>>Choisir une note</option>
                <?php for ($stars = 0; $stars <= 5; $stars++): ?>
                    <option value="<?= $stars ?>" <?= $rating === $stars ? ' selected' : '' ?>><?= $stars ?> / 5</option>
                <?php endfor; ?>
            </select>
            <button type="submit" class="btn btn-action" <?= $isEpisode ? ' aria-label="Enregistrer la note de l’épisode ' . $episodeNumber . '"' : '' ?>>Enregistrer</button>
        </form>
        <?php
    }
}
