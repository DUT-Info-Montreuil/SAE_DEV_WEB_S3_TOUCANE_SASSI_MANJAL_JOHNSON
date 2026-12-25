<?php
require_once __DIR__ . '/../../Common/Xss.php';

class FollowListUser {

    public function display(array $followers, array $following): void {
        ?>
        <div class="d-flex gap-3 mt-4">

            <?php $this->displayList($followers, 'Abonnés'); ?>

            <?php $this->displayList($following, 'Abonnements'); ?>
        </div>
        <?php
    }

    private function displayList(array $users, string $title): void {
        ?>
        <details>
            <summary class="btn btn-action">
                <?= count($users) ?> <?= e($title) ?>
            </summary>
            <?php if (empty($users)): ?>
                <p>Liste vide.</p>
            <?php endif; ?>
            <?php foreach ($users as $user): ?>
                <p>
                    <?php if (!$user['profil_prive']): ?>
                        <a href="index.php?module=user&amp;route=publicProfile&amp;id=<?= (int) $user['id_utilisateur'] ?>">
                            <?= e($user['pseudo']) ?>
                        </a>
                    <?php else: ?>
                        <?= e($user['pseudo']) ?>
                    <?php endif; ?>
                </p>
            <?php endforeach; ?>
        </details>
        <?php
    }
}