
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
    public function afficherOeuvre(Oeuvre $oeuvre, bool $estConnecte, array $saisons = null): void
    {
        ?>
        <!doctype html>
        <html lang="fr">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?= e($oeuvre->getTitre()) ?> - IML</title>
            <link rel="stylesheet" href="css/style.css">
        </head>

        <body>
            <header>
                <div class="nav-gauche">
                    <a href="index.php?module=catalogue&route=index" class="logo">
                        In the Mood for Log
                    </a>

                    <a href="index.php?module=catalogue&route=index" class="btn-nav">
                        Catalogue
                    </a>
                </div>

                <div class="nav-droite">
                    <a href="#" class="btn-nav">Notifications</a>

                    <a href="index.php?module=utilisateur&route=<?= $estConnecte ? 'profil' : 'inscription' ?>" class="btn-nav">
                        <?= $estConnecte ? 'Profil' : 'Créer un compte' ?>
                    </a>
                </div>
            </header>

            <main>
                <section class="page-oeuvre">
                    <section class="Oeuvre-details">

                        <div class="oeuvre-affiche">
                            <?php if ($oeuvre->getAfficheUrl() !== null): ?>
                                <img
                                    src="<?= e($oeuvre->getAfficheUrl()) ?>"
                                    alt="Affiche de <?= e($oeuvre->getTitre()) ?>"
                                >
                            <?php else: ?>
                                <span>Affiche de <?= e($oeuvre->getTitre()) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="oeuvre-info">
                            <h1><?= e($oeuvre->getTitre()) ?></h1>

                            <p>
                                <strong>Date de sortie :</strong>
                                <?= $oeuvre->getDateSortie() !== null
                                    ? e((string) $oeuvre->getDateSortie())
                                    : 'Inconnue'
                                ?>
                            </p>

                            <p>
                                <strong>Type :</strong>
                                <?= e($oeuvre->getType()) ?>
                            </p>

                            <p>
                                <strong>Note moyenne :</strong>
                                <?= $oeuvre->getNoteMoyenne() === null
                                    ? 'Pas encore noté'
                                    : '★ ' . e(number_format($oeuvre->getNoteMoyenne(), 1, ',', '')) . '/5'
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
                                <p>Saison <?= e($season->getNumero()) ?> - Nombre d'épisodes : <?= e($season->getNbEpisodes()) ?> </p>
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
