<?php

require_once __DIR__ . '/../../Common/Xss.php';
require_once __DIR__ . '/../../Common/HeaderView.php';

class NotificationView {

    public function displayNotifications(array $notifications, string $csrfToken): void {
        ?>

        <!DOCTYPE html>
        <html lang="fr">

        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Notifications - MULTIPLEX</title>
            <?php require __DIR__ . '/../../Common/Styles.php'; ?>
        </head>

        <body>

        <?php
        $header = new HeaderView();
        $header->display(true, 'notification');
        ?>

        <main class="container-fluid contenu-page">
            <h1>Mes notifications</h1>
            <?php if (empty($notifications)): ?>
                <p>Aucune demande de suivi en attente.</p>
            <?php endif; ?>
            <?php foreach ($notifications as $notification): ?>
                <section class="bloc-profil mb-3">
                    <p><?= e($notification->getMessage()) ?></p>
                    <form method="POST">
                        <input type="hidden"
                               name="csrf_token"
                               value="<?= e($csrfToken) ?>">
                        <input type="hidden"
                               name="id_suiveur"
                               value="<?= (int) $notification->getSenderId() ?>">
                        <button type="submit"
                                class="btn btn-action"
                                formaction="index.php?module=follow&amp;route=accept">
                            Accepter
                        </button>
                        <button type="submit"
                                class="btn btn-action"
                                formaction="index.php?module=follow&amp;route=refuse">
                            Refuser
                        </button>
                    </form>
                </section>
            <?php endforeach; ?>
        </main>
        </body>
        </html>
        <?php
    }
}