
<?php
require_once __DIR__ . '/../../Commun/Xss.php';
require_once __DIR__ . '/../Model/Work.php';

class WorkView
{
    /**
     * Affiche les informations d'une œuvre.
     *
     * @param Work $work
     * @param bool $estConnecte
     * @param array|null $saisons
     */
    public function displayWork(Work $work, bool $estConnecte, ?array $saisons = null): void
    {
        ?>
        <!doctype html>
        <html lang="fr">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?= e($work->getTitle()) ?> - IML</title>
            <link rel="stylesheet" href="css/style.css?v=3">
        </head>

        <body>
            <header>
                <div class="nav-gauche">
                    <a href="index.php?module=library&route=index" class="logo">
                        In the Mood for Log
                    </a>

                    <a href="index.php?module=library&route=index" class="btn-nav">
                        Catalogue
                    </a>

                    <a href="index.php?module=library&route=ranking" class="btn-nav">
                        Classement
                    </a>
                </div>

                <div class="nav-droite">
                    <a href="#" class="btn-nav">Notifications</a>

                    <a href="index.php?module=user&route=<?= $estConnecte ? 'profile' : 'registration' ?>" class="btn-nav">
                        <?= $estConnecte ? 'Profile' : 'Créer un compte' ?>
                    </a>
                </div>
            </header>

            <main>
                <section class="page-oeuvre">
                    <section class="Oeuvre-details">

                        <div class="oeuvre-affiche">
                            <?php if ($work->getCoverUrl() !== null): ?>
                                <img
                                    src="<?= e($work->getCoverUrl()) ?>"
                                    alt="Affiche de <?= e($work->getTitle()) ?>"
                                >
                            <?php else: ?>
                                <span>Affiche de <?= e($work->getTitle()) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="oeuvre-info">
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

                            <p>
                                <strong>Note moyenne :</strong>
                                <?= $work->getAverageRating() === null
                                    ? 'Pas encore noté'
                                    : '★ ' . e(number_format($work->getAverageRating(), 1, ',', '')) . '/5'
                                ?>
                            </p>

                            <p>
                                <strong>Synopsis :</strong>
                                <?= e($work->getSynopsis() ?: 'Aucun synopsis disponible') ?>
                            </p>
                        </div>
                    </section>
                    <?php if ($saisons !== null): ?>
                        <section class="saisons">
                            <h2>Saisons</h2>    
                            <?php foreach ($saisons as $season): ?>
                                <p>Saison <?= e($season->getNumber()) ?> - Nombre d'épisodes : <?= e($season->getNbEpisodes()) ?> </p>
                            <?php endforeach; ?>
                        </section>
                    <?php endif; ?>
                </section>
            </main>
        </body>
        </html>
        <?php
    }
}
