<?php
require_once __DIR__ . '/../../Commun/Xss.php';
require_once __DIR__ . '/../Model/Oeuvre.php';

class CatalogueView
{
    /**
     * @param Oeuvre[] $oeuvres
     */
    public function afficherCatalogue(array $oeuvres, bool $estConnecte, string $recherche = ''): void
    {
        ?>
        <!doctype html>
        <html lang="fr">
        <head>
            <meta charset="utf-8">
            <title>Catalogue - MULTIPLEX</title>
            <link rel="stylesheet" href="css/style.css">
        </head>
        <body>

        <header>
            <div class="nav-gauche">
                <a href="index.php?module=catalogue&route=index" class="logo">MULTIPLEX</a>
                <a href="index.php?module=catalogue&route=index" class="btn-nav">Catalogue</a>
            </div>
            <div class="nav-droite">
                <a href="#" class="btn-nav">Notifications</a>
                <a href="index.php?module=utilisateur&route=profil" class="btn-nav">
                    <?= $estConnecte ? 'Profil' : 'Se connecter' ?>
                </a>
            </div>
        </header>

        <main>
            <form class="barre-recherche" method="GET" action="index.php">
                <input type="hidden" name="module" value="catalogue">
                <input type="hidden" name="route" value="index">
                <input type="text" name="q" placeholder="Rechercher un titre" value="<?= e($_GET['q'] ?? '') ?>">
                <button type="submit" class="btn-action">Rechercher</button>
            </form>

            <div class="barre-filtres">
                <select name="genre"><option value="">Genre</option></select>
                <select name="type"><option value="">Type</option></select>
                <select name="note"><option value="">Note</option></select>
                <select name="annee"><option value="">Année</option></select>
                <select name="tri"><option value="">Tri</option></select>
                <a href="index.php?module=catalogue&route=index" class="btn-action">Réinitialiser</a>
            </div>

            <?php if (empty($oeuvres)): ?>
                <p class="aucun-resultat">
                    Aucune œuvre trouvée pour « <?= e($recherche) ?> ».
                </p>
            <?php else: ?>
                <section class="grille">
                    <?php foreach ($oeuvres as $oeuvre): ?>
                        <article class="carte">
                            <div class="carte-affiche">
                                <?php if ($oeuvre->getAfficheUrl() !== null): ?>
                                    <img src="<?= e($oeuvre->getAfficheUrl()) ?>" alt="Affiche de <?= e($oeuvre->getTitre()) ?>">
                                <?php else: ?>
                                    <span>Affiche</span>
                                <?php endif; ?>
                            </div>
                            <h2 class="carte-titre">
                                <?= e($oeuvre->getTitre()) ?>
                                <?php if ($oeuvre->getDateSortie() !== null): ?>
                                    <?= e((string) $oeuvre->getDateSortie()) ?>
                                <?php endif; ?>
                            </h2>
                            <p class="carte-meta">
                                ★★★☆ 4.0 · <?= e($oeuvre->getType()) ?>
                            </p>
                        </article>
                    <?php endforeach; ?>
                </section>
            <?php endif; ?>


        </main>

        </body>
        </html>
        <?php
    }
}
