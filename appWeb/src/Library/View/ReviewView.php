<?php
require_once __DIR__ . '/../../Common/Xss.php';

class ReviewView
{
    public function displayRatings(array $avis, ?float $averageRating): void
    {
        $ratings = array_filter($avis, static fn(array $review): bool => $review['note'] !== null);
        ?>
        <?php if ($averageRating === null): ?>
            <p>Pas encore noté.</p>
        <?php else: ?>
            <p>Note moyenne <strong class="review-rating"><?= e(number_format($averageRating, 1, ',', '')) ?>/5 ★</strong></p>
        <?php endif; ?>

        <?php if ($ratings !== []): ?>
            <details class="review-card p-3 mb-3">
                <summary class="fw-semibold">Notes individuelles (<?= count($ratings) ?>)</summary>
                <ul class="list-unstyled mb-0 mt-2">
                    <?php foreach ($ratings as $rating): ?>
                        <li class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                            <span><?= e($rating['pseudo']) ?></span>
                            <span class="review-rating"><?= e((string) $rating['note']) ?>/5 ★</span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </details>
        <?php endif; ?>
        <?php
    }

    public function displayRatingForm(int $workId, ?int $userRating, string $csrfToken): void
    {
        ?>
        <form id="notation" class="mb-3" action="index.php?module=library&amp;route=rateWork" method="post">
            <input type="hidden" name="id" value="<?= e((string) $workId) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <fieldset class="mb-3">
                <legend class="h6">Ta note</legend>
                <div class="d-flex flex-wrap gap-2">
                    <?php for ($stars = 0; $stars <= 5; $stars++): ?>
                        <input class="btn-check" type="radio" name="note" id="note-<?= $stars ?>"
                               value="<?= $stars ?>" required<?= $userRating === $stars ? ' checked' : '' ?>>
                        <label class="btn btn-action" for="note-<?= $stars ?>">
                            <?= $stars ?><span aria-hidden="true">&nbsp;★</span><span class="visually-hidden"><?= $stars === 1 ? ' étoile' : ' étoiles' ?></span>
                        </label>
                    <?php endfor; ?>
                </div>
            </fieldset>
            <button class="btn btn-action" type="submit">Enregistrer ma note</button>
        </form>
        <?php
    }

    public function displayAvis(array $avis, int $workId, ?string $userComment, ?string $csrfToken, bool $hasWatched): void
    {
        $comments = array_filter($avis, static fn(array $review): bool => trim($review['commentaire'] ?? '') !== '');
        ?>
        <section class="avis mt-5" id="avis">
            <h2>Avis publics</h2>

            <?php if ($hasWatched && $csrfToken !== null): ?>
                <form class="formulaire-compte d-grid gap-2 mb-4" action="index.php?module=library&amp;route=commentWork" method="post">
                    <input type="hidden" name="id" value="<?= $workId ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <div>
                        <label class="form-label" for="commentaire">Ton commentaire</label>
                        <textarea class="form-control" id="commentaire" name="commentaire" rows="4" required><?= e($userComment ?? '') ?></textarea>
                    </div>
                    <button class="btn btn-action" type="submit">
                        <?= $userComment === null || trim($userComment) === '' ? 'Publier le commentaire' : 'Mettre à jour le commentaire' ?>
                    </button>
                </form>
            <?php elseif ($csrfToken !== null): ?>
                <p><a class="btn-nav text-decoration-underline" href="#visionnage">Indiquer que j’ai terminé cette œuvre pour commenter</a></p>
            <?php else: ?>
                <p><a class="btn-nav text-decoration-underline" href="index.php?module=user&amp;route=signIn">Se connecter pour commenter</a></p>
            <?php endif; ?>

            <?php if ($comments === []): ?>
                <p>Aucun commentaire n’a encore été publié pour cette œuvre.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($comments as $comment): ?>
                        <div class="carte p-3 review-card">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <div class="avatar-circle">
                                    <?= e(strtoupper(substr($comment['pseudo'], 0, 1))) ?>
                                </div>
                                <strong class="fs-5"><?= e($comment['pseudo']) ?></strong>
                            </div>

                            <p class="mb-0 fs-6 text-break"><?= nl2br(e($comment['commentaire'])) ?></p>

                            <small class="mt-2 d-block text-secondary">
                                Publié le <?= e((string) $comment['date_publication']) ?>
                            </small>
                            <?php if ($csrfToken !== null): ?>
                                <?php if (!empty($comment['reported'])): ?>
                                    <p class="mt-2 mb-0">Signalement enregistré</p>
                                <?php else: ?>
                                    <form class="mt-2" action="index.php?module=library&amp;route=reportComment" method="post">
                                        <input type="hidden" name="id" value="<?= $workId ?>">
                                        <input type="hidden" name="review_id" value="<?= e((string) $comment['id_avis']) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <button class="btn btn-action" type="submit" aria-label="Signaler le commentaire de <?= e($comment['pseudo']) ?>">Signaler</button>
                                    </form>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <?php
    }
}
