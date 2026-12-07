<?php
require_once __DIR__ . '/../../Commun/Xss.php';
require_once __DIR__ . '/../Model/Oeuvre.php';

class LibraryView
{
    /**
     * @param Oeuvre[] $oeuvres
     */
    public function displayLibrary(array $oeuvres, bool $isConnected, array $filters = [], array $genres = [], array $years = []): void
    {
        
        $filters += ['q' => '', 'genre' => '', 'type' => '', 'note' => '', 'annee' => '', 'tri' => 'titre_asc'];
        ?>
        <!doctype html>
        <html lang="fr">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>Catalogue - IML</title>
            <link rel="stylesheet" href="css/style.css?v=2">
        </head>
        <body>

        <header>
            <div class="nav-gauche">
                <a href="index.php?module=library&route=index" class="logo">In the Mood for Log</a>
                <a href="index.php?module=library&route=index" class="btn-nav">Catalogue</a>
            </div>
            <div class="nav-droite">
                <a href="#" class="btn-nav">Notifications</a>
                <?php if ($isConnected): ?>
                    <a href="index.php?module=utilisateur&route=profile" class="btn-nav">Profil</a>
                <?php else: ?>
                    <a href="index.php?module=utilisateur&route=signIn" class="btn-nav">Se connecter</a>
                    <a href="index.php?module=utilisateur&route=registration" class="btn-nav">Créer un compte</a>
                <?php endif; ?>
            </div>
        </header>

        <main>
            <form method="GET" action="index.php">
                <input type="hidden" name="module" value="library">
                <input type="hidden" name="route" value="index">
                <div class="barre-recherche">
                <input type="text" name="q" aria-label="Rechercher un titre" placeholder="Rechercher un titre" value="<?= e($filters['q']) ?>">
                <button type="submit" class="btn-action">Rechercher</button>
                </div>

                <div class="barre-filtres">
                    <select name="genre" aria-label="Genre" <?= $genres === [] ? 'disabled' : '' ?>>
                        <option value=""><?= $genres === [] ? 'Aucun genre disponible' : 'Tous les genres' ?></option>
                        <?php foreach ($genres as $genre): ?>
                            <option value="<?= e((string) $genre['id_genre']) ?>" <?= $filters['genre'] === (string) $genre['id_genre'] ? 'selected' : '' ?>><?= e($genre['libelle']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="type" aria-label="Type">
                        <option value="">Tous les types</option>
                        <option value="film" <?= $filters['type'] === 'film' ? 'selected' : '' ?>>Films</option>
                        <option value="serie" <?= $filters['type'] === 'serie' ? 'selected' : '' ?>>Séries</option>
                    </select>
                    <select name="note" aria-label="Note moyenne minimale">
                        <option value="">Toutes les notes</option>
                        <?php foreach (['sans_note' => 'Pas encore notées', '0' => 'Avec une note', '1' => '1/5 et plus', '2' => '2/5 et plus', '3' => '3/5 et plus', '4' => '4/5 et plus', '5' => '5/5'] as $valeur => $libelle): ?>
                            <option value="<?= e((string) $valeur) ?>" <?= $filters['note'] === (string) $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="annee" aria-label="Année de sortie">
                        <option value="">Toutes les années</option>
                        <?php foreach ($years as $year): ?>
                            <option value="<?= e((string) $year) ?>" <?= $filters['annee'] === (string) $year ? 'selected' : '' ?>><?= e((string) $year) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="tri" aria-label="Trier par">
                        <?php foreach (['titre_asc' => 'Titre : A à Z', 'titre_desc' => 'Titre : Z à A', 'annee_desc' => 'Plus récentes', 'annee_asc' => 'Plus anciennes', 'note_desc' => 'Meilleures notes'] as $valeur => $libelle): ?>
                            <option value="<?= e($valeur) ?>" <?= $filters['tri'] === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Appliquer</button>
                    <a href="index.php?module=library&route=index" class="btn-action">Réinitialiser</a>
                </div>
            </form>

            <section class="grille">
                <?php if ($oeuvres === [] ): ?>
                    <p>Aucun résultat pour cette recherche.</p>
                <?php endif; ?>
                <?php foreach ($oeuvres as $oeuvre): ?>
                    <a class="cliquable-carte" href="index.php?module=library&route=oeuvre&id=<?= e((string) $oeuvre->getId()) ?>">
                        <article class="carte" method="GET" action="index.php?module=library&route=oeuvre" type="submit">
                            <div class="carte-affiche">
                                <?php if ($oeuvre->getCoverUrl() !== null): ?>
                                    <img src="<?= e($oeuvre->getCoverUrl()) ?>" alt="Affiche de <?= e($oeuvre->getTitle()) ?>">
                                <?php else: ?>
                                    <span>Affiche de <?= e($oeuvre->getTitle()) ?></span>
                                <?php endif; ?>
                            </div>
                            <h2 class="carte-titre">
                                <?= e($oeuvre->getTitle()) ?>
                                <?php if ($oeuvre->getReleaseDate() !== null): ?>
                                    <?= e((string) $oeuvre->getReleaseDate()) ?>
                                <?php endif; ?>
                            </h2>
                            <p class="carte-meta">
                                <?= $oeuvre->getAverageRating() === null ? 'Pas encore noté' : '★ ' . e(number_format($oeuvre->getAverageRating(), 1, ',', '')) . '/5' ?> · <?= e($oeuvre->getType()) ?>
                            </p>
                        </article>
                    </a>
                <?php endforeach; ?>
            </section>

        </main>

        </body>
        </html>
        <?php
    }
}
