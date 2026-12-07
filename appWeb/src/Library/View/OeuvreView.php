
<?php
require_once __DIR__ . '/../../Commun/Xss.php';
require_once __DIR__ . '/../Model/Oeuvre.php';

class OeuvreView
{
    /**
     * Affiche les informations d'une œuvre.
     *
     * @param Oeuvre $oeuvre
     * @param bool $estConnecte
     * @param array|null $saisons
     */
    public function displayOeuvre(Oeuvre $oeuvre, bool $estConnecte, ?array $saisons = null): void
    {
        ?>
        <!doctype html>
        <html lang="fr">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?= e($oeuvre->getTitle()) ?> - IML</title>
            <link rel="stylesheet" href="css/style.css">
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
                </div>

                <div class="nav-droite">
                    <a href="#" class="btn-nav">Notifications</a>

                    <a href="index.php?module=utilisateur&route=<?= $estConnecte ? 'profile' : 'registration' ?>" class="btn-nav">
                        <?= $estConnecte ? 'Profile' : 'Créer un compte' ?>
                    </a>
                </div>
            </header>

            <main>
                <section class="page-oeuvre">
                    <section class="Oeuvre-details">

                        <div class="oeuvre-affiche">
                            <?php if ($oeuvre->getCoverUrl() !== null): ?>
                                <img
                                    src="<?= e($oeuvre->getCoverUrl()) ?>"
                                    alt="Affiche de <?= e($oeuvre->getTitle()) ?>"
                                >
                            <?php else: ?>
                                <span>Affiche de <?= e($oeuvre->getTitle()) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="oeuvre-info">
                            <h1><?= e($oeuvre->getTitle()) ?></h1>

                            <p>
                                <strong>Date de sortie :</strong>
                                <?= $oeuvre->getReleaseDate() !== null
                                    ? e((string) $oeuvre->getReleaseDate())
                                    : 'Inconnue'
                                ?>
                            </p>

                            <p>
                                <strong>Type :</strong>
                                <?= e($oeuvre->getType()) ?>
                            </p>

                            <p>
                                <strong>Note moyenne :</strong>
                                <?= $oeuvre->getAverageRating() === null
                                    ? 'Pas encore noté'
                                    : '★ ' . e(number_format($oeuvre->getAverageRating(), 1, ',', '')) . '/5'
                                ?>
                            </p>

                            <p>
                                <strong>Synopsis :</strong>
                                <?= e($oeuvre->getSynopsis() ?: 'Aucun synopsis disponible') ?>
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
