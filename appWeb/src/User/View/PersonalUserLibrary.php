<?php
require_once __DIR__ . '/../../Common/Xss.php';
require_once __DIR__ . '/../Model/User.php';

class PersonalUserLibrary
{
    /**
     * Affiche la section "Bibliothèque personnelle"
     * @param User $user
     * @param array $works
     */
    public function display(User $user, array $works): void
    {
        ?>
        <section class="mt-5 mb-5">
            <h2 class="text-white">Bonjour <?= e($user->getPseudo()) ?></h2>

            <div class="d-flex flex-wrap gap-2 mb-3">
                <a href="index.php?module=user&route=profile" class="btn btn-action <?= !isset($_GET['statut']) ? 'actif' : '' ?>">Tous</a>
                <a href="index.php?module=user&route=profile&statut=a_voir" class="btn btn-action <?= ($_GET['statut'] ?? '') === 'a_voir' ? 'actif' : '' ?>">À voir</a>
                <a href="index.php?module=user&route=profile&statut=en_cours" class="btn btn-action <?= ($_GET['statut'] ?? '') === 'en_cours' ? 'actif' : '' ?>">En cours</a>
                <a href="index.php?module=user&route=profile&statut=termine" class="btn btn-action <?= ($_GET['statut'] ?? '') === 'termine' ? 'actif' : '' ?>">Terminé</a>
                <a href="index.php?module=user&route=profile&statut=abandonne" class="btn btn-action <?= ($_GET['statut'] ?? '') === 'abandonne' ? 'actif' : '' ?>">Abandonné</a>
            </div>
            <div class="barre-recherche d-flex gap-2 gap-sm-3 mb-3">
                <input class="form-control" type="text" name="q" aria-label="Rechercher dans ma liste" placeholder="Rechercher dans ma liste">
                <button type="submit" class="btn btn-action">Rechercher</button>
            </div>

            <!-- Liste des œuvres suivies -->
            <div class="d-flex flex-column gap-3">
                <?php if (empty($works)): ?>
                    <p class="text-white">Votre bibliothèque est vide pour le moment. <a href="index.php?module=library&route=index" class="text-info">Découvrez le catalogue</a>.</p>
                <?php endif; ?>

                <?php foreach ($works as $work): ?>
                    <div class="card bg-dark border-secondary text-white">
                        <div class="card-body d-flex flex-row align-items-center gap-3">
                            <div class="flex-shrink-0" style="width: 60px; height: 90px; overflow: hidden; border-radius: 4px;">
                                <?php if ($work->getCoverUrl()): ?>
                                    <img src="<?= e($work->getCoverUrl()) ?>" alt="Affiche" class="w-100 h-100 object-fit-cover">
                                <?php else: ?>
                                    <div class="w-100 h-100 d-flex align-items-center justify-content-center bg-secondary text-white small">Affiche</div>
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
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
    }
}