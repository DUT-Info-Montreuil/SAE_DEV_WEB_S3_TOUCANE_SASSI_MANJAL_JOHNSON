<?php
require_once __DIR__ . '/../../Common/Xss.php';
require_once __DIR__ . '/../Model/User.php';

class EditProfileUser
{
    public function display(string $csrfToken, array $values, array $errors): void
    {
        ?>
        <section class="mt-4">
            <h2>Modifier le profil</h2>
            <?php if ($errors !== []): ?>
                <div class="alert alerte-formulaire" role="alert">
                    <?php foreach ($errors as $error): ?>
                        <p><?= e($error) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form class="formulaire-compte d-grid gap-3" action="index.php?module=user&amp;route=profile&amp;edit=1" method="post">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div>
                    <label class="form-label" for="pseudo">Pseudo</label>
                    <input class="form-control" type="text" id="pseudo" name="pseudo" maxlength="50" autocomplete="username" value="<?= e($values['pseudo']) ?>" required>
                </div>
                <div>
                    <label class="form-label" for="email">Adresse e-mail</label>
                    <input class="form-control" type="email" id="email" name="email" maxlength="255" autocomplete="email" value="<?= e($values['email']) ?>" required>
                </div>
                <div>
                    <label class="form-label" for="bio">Bio (facultative)</label>
                    <textarea class="form-control" id="bio" name="bio" rows="4" maxlength="10000"><?= e($values['bio']) ?></textarea>
                </div>
                <div>
                    <label class="form-label" for="mdp">Nouveau mot de passe (facultatif)</label>
                    <input class="form-control" type="password" id="mdp" name="mdp" minlength="8" maxlength="72" autocomplete="new-password" aria-describedby="aide-mdp">
                    <p class="form-text" id="aide-mdp">Renseigne au moins 8 caractères pour changer ton mot de passe.</p>
                </div>
                <div class="d-flex gap-3 mt-1">
                    <a href="index.php?module=user&route=profile" class="btn btn-action">Annuler</a>
                    <button class="btn btn-action mt-1" type="submit">Enregistrer</button>
                </div>
            </form>
        </section>
    <?php
    }
}
?>