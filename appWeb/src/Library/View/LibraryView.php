<?php
require_once __DIR__ . '/../../Common/Xss.php';
require_once __DIR__ . '/../Model/Work.php';

class LibraryView
{
    /**
     * @param Work[] $works
     */
    public function displayLibrary(array $works, bool $isConnected, array $filters = [], array $genres = [], array $years = []): void
    {
        $filters += ['q' => '', 'genre' => '', 'type' => '', 'note' => '', 'annee' => '', 'tri' => 'titre_asc'];
        $tris = [
            'titre_asc' => 'Titre : A à Z',
            'titre_desc' => 'Titre : Z à A',
            'annee_desc' => 'Plus récentes',
            'annee_asc' => 'Plus anciennes',
            'note_desc' => 'Meilleures notes',
        ];
        $this->renderPageStart('Catalogue - IML', 'index', $isConnected);
        ?>
        <main class="container-fluid contenu-page">
            <form method="GET" action="index.php">
                <input type="hidden" name="module" value="library">
                <input type="hidden" name="route" value="index">
                <div class="barre-recherche d-flex gap-2 gap-sm-3 mb-3">
                    <input class="form-control" type="text" name="q" aria-label="Rechercher un titre" placeholder="Rechercher un titre" value="<?= e($filters['q']) ?>">
                    <button type="submit" class="btn btn-action">Rechercher</button>
                </div>
                <?php $this->renderFilterControls($filters, $genres, $years, $tris, 'index', false); ?>
            </form>
            <?php $this->renderWorkGrid($works, false); ?>
        </main>
        </body>
        </html>
        <?php
    }

    /**
     * Affiche l'onglet Classement des œuvres les plus populaires.
     *
     * @param Work[] $works
     */
    public function displayRanking(array $works, bool $isConnected, array $filters = [], array $genres = [], array $years = []): void
    {
        $filters += ['q' => '', 'genre' => '', 'type' => '', 'note' => '', 'annee' => '', 'tri' => 'score', 'limite' => '50'];
        $criteres = [
            'score' => 'Popularité globale (suivis + avis)',
            'suivis' => 'Plus suivies',
            'avis' => 'Plus commentées / notées',
            'note' => 'Meilleures notes (min. 3 notes)',
        ];
        $this->renderPageStart('Classement - IML', 'ranking', $isConnected);
        ?>
        <main class="container-fluid contenu-page">
            <h1>Œuvres les plus populaires</h1>
            <p class="sous-titre">Classement basé sur les suivis, les avis et les notes des membres.</p>
            <form method="GET" action="index.php">
                <input type="hidden" name="module" value="library">
                <input type="hidden" name="route" value="ranking">
                <div class="barre-recherche d-flex gap-2 gap-sm-3 mb-3">
                    <input class="form-control" type="text" name="q" aria-label="Filtrer par titre" placeholder="Filtrer par titre" value="<?= e($filters['q']) ?>">
                    <button type="submit" class="btn btn-action">Filtrer</button>
                </div>
                <details class="filtres-repliables">
                    <summary>Filtres et tri</summary>
                    <?php $this->renderFilterControls($filters, $genres, $years, $criteres, 'ranking', true); ?>
                </details>
            </form>
            <?php $this->renderWorkGrid($works, true); ?>
        </main>
        </body>
        </html>
        <?php
    }

    private function renderPageStart(string $title, string $activeRoute, bool $isConnected): void
    {
        ?>
        <!doctype html>
        <html lang="fr">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?= e($title) ?></title>
            <?php require __DIR__ . '/../../Common/Styles.php'; ?>
        </head>
        <body class="page-catalogue<?= $activeRoute === 'ranking' ? ' page-classement' : '' ?>">
        <header class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center flex-wrap gap-3 gap-lg-4">
                <a href="index.php?module=library&route=index" class="logo">In the Mood for Log</a>
                <a href="index.php?module=library&route=index" class="btn-nav<?= $activeRoute === 'index' ? ' actif' : '' ?>">Catalogue</a>
                <a href="index.php?module=library&route=ranking" class="btn-nav<?= $activeRoute === 'ranking' ? ' actif' : '' ?>">Classement</a>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-3 gap-lg-4">
                <a href="#" class="btn-nav">Notifications</a>
                <?php if ($isConnected): ?>
                    <a href="index.php?module=user&route=profile" class="btn-nav">Profil</a>
                <?php else: ?>
                    <a href="index.php?module=user&route=signIn" class="btn-nav">Se connecter</a>
                    <a href="index.php?module=user&route=registration" class="btn-nav">Créer un compte</a>
                <?php endif; ?>
            </div>
        </header>
        <?php
    }

    private function renderFilterControls(array $filters, array $genres, array $years, array $sorts, string $resetRoute, bool $withLimit): void
    {
        ?>
        <div class="barre-filtres d-flex flex-wrap gap-2">
            <select class="form-select" name="genre" aria-label="Genre" <?= $genres === [] ? 'disabled' : '' ?>>
                <option value=""><?= $genres === [] ? 'Aucun genre disponible' : 'Tous les genres' ?></option>
                <?php foreach ($genres as $genre): ?>
                    <option value="<?= e((string) $genre['id_genre']) ?>" <?= $filters['genre'] === (string) $genre['id_genre'] ? 'selected' : '' ?>><?= e($genre['libelle']) ?></option>
                <?php endforeach; ?>
            </select>
            <select class="form-select" name="type" aria-label="Type">
                <option value="">Tous les types</option>
                <option value="film" <?= $filters['type'] === 'film' ? 'selected' : '' ?>>Films</option>
                <option value="serie" <?= $filters['type'] === 'serie' ? 'selected' : '' ?>>Séries</option>
            </select>
            <select class="form-select" name="note" aria-label="Note moyenne minimale">
                <option value="">Toutes les notes</option>
                <?php foreach (['sans_note' => 'Pas encore notées', '0' => 'Avec une note', '1' => '1/5 et plus', '2' => '2/5 et plus', '3' => '3/5 et plus', '4' => '4/5 et plus', '5' => '5/5'] as $valeur => $libelle): ?>
                    <option value="<?= e((string) $valeur) ?>" <?= $filters['note'] === (string) $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
                <?php endforeach; ?>
            </select>
            <select class="form-select" name="annee" aria-label="Année de sortie">
                <option value="">Toutes les années</option>
                <?php foreach ($years as $year): ?>
                    <option value="<?= e((string) $year) ?>" <?= $filters['annee'] === (string) $year ? 'selected' : '' ?>><?= e((string) $year) ?></option>
                <?php endforeach; ?>
            </select>
            <select class="form-select" name="tri" aria-label="Trier par">
                <?php foreach ($sorts as $valeur => $libelle): ?>
                    <option value="<?= e($valeur) ?>" <?= $filters['tri'] === $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if ($withLimit): ?>
                <select class="form-select" name="limite" aria-label="Nombre d'œuvres">
                    <?php foreach (['10' => 'Top 10', '20' => 'Top 20', '50' => 'Top 50', '100' => 'Top 100'] as $valeur => $libelle): ?>
                        <option value="<?= e((string) $valeur) ?>" <?= ($filters['limite'] ?? '50') === (string) $valeur ? 'selected' : '' ?>><?= e($libelle) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
            <button type="submit" class="btn btn-action">Appliquer</button>
            <a href="index.php?module=library&route=<?= e($resetRoute) ?>" class="btn btn-action">Réinitialiser</a>
        </div>
        <?php
    }

    /**
     * @param Work[] $works
     */
    private function renderWorkGrid(array $works, bool $showRank): void
    {
        ?>
        <section class="grille-oeuvres row row-cols-1 row-cols-md-2 row-cols-lg-4 gx-4 gy-5" aria-label="Œuvres">
            <?php if ($works === []): ?>
                <p class="w-100 grille-vide">Aucun résultat pour cette recherche.</p>
            <?php endif; ?>
            <?php foreach ($works as $index => $work): ?>
                <a class="col cliquable-carte" href="index.php?module=library&route=work&id=<?= e((string) $work->getId()) ?>">
                    <article class="carte d-flex flex-column">
                        <div class="carte-affiche d-flex align-items-center justify-content-center">
                            <?php if ($showRank): ?>
                                <span class="carte-rang">#<?= e((string) ($index + 1)) ?></span>
                            <?php endif; ?>
                            <?php if ($work->getCoverUrl() !== null): ?>
                                <img src="<?= e($work->getCoverUrl()) ?>" alt="Affiche de <?= e($work->getTitle()) ?>" loading="lazy" decoding="async">
                            <?php else: ?>
                                <span>Affiche de <?= e($work->getTitle()) ?></span>
                            <?php endif; ?>
                        </div>
                        <h2 class="carte-titre">
                            <?= e($work->getTitle()) ?>
                        </h2>
                        <p class="carte-meta">
                            <?php if ($work->getReleaseDate() !== null): ?>
                                <?= e((string) $work->getReleaseDate()) ?> ·
                            <?php endif; ?>
                            <?= $work->getAverageRating() === null ? 'Pas encore noté' : '★ ' . e(number_format($work->getAverageRating(), 1, ',', '')) . '/5' ?> · <?= e($work->getType()) ?>
                        </p>
                        <?php if ($showRank): ?>
                            <p class="carte-stats">
                                <?= e((string) $work->getFollowersCount()) ?> suivi<?= $work->getFollowersCount() > 1 ? 's' : '' ?> · <?= e((string) $work->getReviewsCount()) ?> avis
                            </p>
                        <?php endif; ?>
                    </article>
                </a>
            <?php endforeach; ?>
        </section>
        <?php
    }
}
