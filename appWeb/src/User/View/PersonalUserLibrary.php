<?php
require_once __DIR__ . '/../../Common/Xss.php';
require_once __DIR__ . '/../Model/User.php';

class PersonalUserLibrary
{
    /**
     * Affiche la bibliothèque personnelle.
     *
     * @param User $user
     * @param array $works
     */
    public function display(User $user, array $works, string $csrfToken): void
    {
        ?>
        <section class="mt-5 mb-5">
            <h2 class="text-white">
                Bonjour <?= e($user->getPseudo()) ?>
            </h2>

            <!-- Filtres (visuels pour le moment) -->
            <div class="d-flex flex-wrap gap-2 mb-3">
                <a href="index.php?module=user&route=profile" class="btn btn-action <?= !isset($_GET['statut']) ? 'actif' : '' ?>">Tous</a>
                <a href="index.php?module=user&route=profile&statut=a_voir" class="btn btn-action <?= ($_GET['statut'] ?? '') === 'a_voir' ? 'actif' : '' ?>">À voir</a>
                <a href="index.php?module=user&route=profile&statut=en_cours" class="btn btn-action <?= ($_GET['statut'] ?? '') === 'en_cours' ? 'actif' : '' ?>">En cours</a>
                <a href="index.php?module=user&route=profile&statut=termine" class="btn btn-action <?= ($_GET['statut'] ?? '') === 'termine' ? 'actif' : '' ?>">Terminé</a>
                <a href="index.php?module=user&route=profile&statut=abandonne" class="btn btn-action <?= ($_GET['statut'] ?? '') === 'abandonne' ? 'actif' : '' ?>">Abandonné</a>
            </div>

            <div class="barre-recherche d-flex gap-2 gap-sm-3 mb-3">
                <input class="form-control" type="text" name="q" aria-label="Rechercher dans ma liste"
                    placeholder="Rechercher dans ma liste">
                <button type="submit" class="btn btn-action">
                    Rechercher
                </button>
            </div>

            <?php if ($works === []): ?>
                <p class="text-white">
                    Votre bibliothèque est vide pour le moment.
                    <a href="index.php?module=library&amp;route=index" class="text-info">
                        Découvrez le catalogue
                    </a>.
                </p>
            <?php else: ?>
                <div class="row row-cols-2 row-cols-md-3 row-cols-lg-4 row-cols-xl-5 gx-3 gx-md-4 gy-4">
                    <?php foreach ($works as $work): ?>
                        <div class="col">
                            <a class="carte-affiche d-flex align-items-center justify-content-center" href="index.php?module=library&amp;route=work&amp;id=<?= e((string) $work->getId()) ?>">
                                <?php if ($work->getCoverUrl()): ?>
                                    <img src="<?= e($work->getCoverUrl()) ?>" alt="Affiche de <?= e($work->getTitle()) ?>" loading="lazy">
                                <?php else: ?>
                                    <span class="text-center text-break px-2" title="<?= e($work->getTitle()) ?>">
                                        Affiche indisponible
                                        <span class="visually-hidden">
                                            pour <?= e($work->getTitle()) ?>
                                        </span>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <!-- Infos -->
                            <div class="flex-grow-1">
                                <h3 class="h6 mb-1 fw-bold"><?= e($work->getTitle()) ?></h3>
                                <p class="text-light small mb-0">
                                    <?= e($work->getType()) ?> ·
                                    <?= $work->getReleaseDate() ? e((string)$work->getReleaseDate()) : 'Date inconnue' ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <?php
    }
}
