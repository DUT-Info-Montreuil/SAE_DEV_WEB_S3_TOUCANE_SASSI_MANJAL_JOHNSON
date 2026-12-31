<?php
class HeaderView
{
    /**
     * Affiche l'en-tête du site.
     * @param bool $isConnected Est-ce que l'utilisateur est connecté ?
     * @param string $activeRoute La route actuelle pour surligner le bon bouton (index, ranking, profile)
     */
    public function display(bool $isConnected = false, string $activeRoute = ''): void
    {
        ?>
        <header class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="d-flex align-items-center flex-wrap gap-3 gap-lg-4">
                <a href="index.php?module=library&route=index" class="logo">
                    In the Mood for Log
                </a>
                <a href="index.php?module=library&route=index" class="btn-nav <?= $activeRoute === 'index' ? 'actif' : '' ?>">
                    Catalogue
                </a>
                <a href="index.php?module=library&route=ranking" class="btn-nav <?= $activeRoute === 'ranking' ? 'actif' : '' ?>">
                    Classement
                </a>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-3 gap-lg-4">
                <a href="#" class="btn-nav">Notifications</a>

                <?php if ($isConnected): ?>
                    <a href="index.php?module=library&amp;route=myLibrary" class="btn-nav <?= $activeRoute === 'myLibrary' ? 'actif' : '' ?>">
                        Bibliothèque
                    </a>
                    <a href="index.php?module=user&route=profile" class="btn-nav <?= $activeRoute === 'profile' ? 'actif' : '' ?>">
                        Profil
                    </a>
                <?php else: ?>
                    <a href="index.php?module=user&route=signIn" class="btn-nav">Se connecter</a>
                    <a href="index.php?module=user&route=registration" class="btn-nav">Créer un compte</a>
                <?php endif; ?>
            </div>
        </header>
        <?php
    }
}
