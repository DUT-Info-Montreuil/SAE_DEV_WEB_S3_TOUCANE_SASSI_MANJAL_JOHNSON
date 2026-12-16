<?php
require_once __DIR__ . '/../../Common/Xss.php';

class ReviewView
{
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

    public function displayAvis(array $avis): void
    {
        ?>
        <section class="avis mt-5">
            <h2>Avis publics</h2>

            <?php if (empty($avis)): ?>
                <p>Aucun avis n'a encore été publié pour cette œuvre.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($avis as $unAvis): ?>

                        <div class="carte p-3 review-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="avatar-circle">
                                        <?= e(strtoupper(substr($unAvis['pseudo'], 0, 1))) ?>
                                    </div>
                                    <strong class="fs-5"><?= e($unAvis['pseudo']) ?></strong>
                                </div>

                                <span class="review-rating">
                                    <?= e((string)$unAvis['note']) ?>/5 ★
                                </span>
                            </div>

                            <p class="mb-0 fs-6"><?= e($unAvis['commentaire'] ?? 'Aucun commentaire.') ?></p>

                            <small class="mt-2 d-block text-secondary">
                                Publié le <?= e((string)$unAvis['date_publication']) ?>
                            </small>
                        </div>

                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <?php
    }
}
