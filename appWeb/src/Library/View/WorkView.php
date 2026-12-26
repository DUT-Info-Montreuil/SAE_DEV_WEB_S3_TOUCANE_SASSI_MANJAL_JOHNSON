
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
    public function displayWork(Work $work, bool $estConnecte, ?array $saisons = null, array $avis = []): void
    {
        ?>
        <!doctype html>
        <html lang="fr">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?= e($work->getTitle()) ?> - IML</title>
            <?php require __DIR__ . '/../../Common/Styles.php'; ?>
        </head>

        <body>
            <?php
            $header = new HeaderView();
            $header->display($estConnecte, 'index');
            ?>

            <main class="container-fluid contenu-page">
                <section class="page-oeuvre">
                    <section class="Oeuvre-details row g-4">

                        <div class="oeuvre-affiche col-12 col-sm-5 col-lg-4">
                            <?php if ($work->getCoverUrl() !== null): ?>
                                <img
                                    class="img-fluid w-100"
                                    src="<?= e($work->getCoverUrl()) ?>"
                                    alt="Affiche de <?= e($work->getTitle()) ?>"
                                >
                            <?php else: ?>
                                <span>Affiche de <?= e($work->getTitle()) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="oeuvre-info col-12 col-sm-7 col-lg-8">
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

                            <?php if ($work instanceof Series): ?>
                                <?php if ($work->getSeasonCount() !== null): ?>
                                    <p><strong>Nombre de saisons :</strong> <?= e((string) $work->getSeasonCount()) ?></p>
                                <?php endif; ?>
                                <?php if ($work->getEpisodeCount() !== null): ?>
                                    <p><strong>Nombre total d’épisodes :</strong> <?= e((string) $work->getEpisodeCount()) ?></p>
                                <?php endif; ?>
                            <?php endif; ?>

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

                            <?php if ($estConnecte): ?>
                                <form action="index.php?module=library&route=add" method="post" class="mt-4 d-flex flex-wrap align-items-center gap-2">

                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token'] ?? '') ?>">
                                    <input type="hidden" name="id_oeuvre" value="<?= e((string)$work->getId()) ?>">


                                    <select name="statut" class="btn btn-action">
                                        <option value="a_voir" style="color: black;">À voir</option>
                                        <option value="en_cours" style="color: black;">En cours</option>
                                        <option value="termine" style="color: black;">Terminé</option>
                                        <option value="abandonne" style="color: black;">Abandonné</option>
                                    </select>

                                    <button type="submit" class="btn btn-action">Ajouter</button>
                                </form>
                            <?php else: ?>
                                <div class="mt-4">
                                    <a href="index.php?module=user&route=signIn" class="btn btn-action">Se connecter pour ajouter à ma bibliothèque</a>
                                </div>
                            <?php endif; ?>

                        </div>
                    </section>
                    <?php if ($saisons !== null): ?>
                        <section class="saisons mt-4">
                            <h2>Saisons</h2>
                            <?php foreach ($saisons as $season): ?>
                                <p>Saison <?= e((string) $season->getNumber()) ?> - Nombre d'épisodes : <?= e((string) ($season->getNbEpisodes() ?? 'Non renseigné')) ?></p>
                            <?php endforeach; ?>
                        </section>
                    <?php endif; ?>
                        <section>
                            <?php
                            $reviewView = new ReviewView();
                            $reviewView->displayAvis($avis);
                            ?>
                        </section>
                </section>
            </main>
        </body>
        </html>
        <?php
    }
}
