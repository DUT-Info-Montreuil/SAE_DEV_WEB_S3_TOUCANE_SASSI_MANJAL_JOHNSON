<?php
require_once __DIR__ . '/../../Common/Xss.php';

class ReviewView
{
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