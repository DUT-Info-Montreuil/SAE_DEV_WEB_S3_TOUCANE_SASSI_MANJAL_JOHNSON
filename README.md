# SAE_DEV_S3_TOUCANE_SASSI_MANJAL_JOHNSON
Projet étudiant (SAE) : Multiplex est une application web de suivi de films et séries. Suivez votre progression, notez et commentez les œuvres. Prototype académique en cours de développement.

## Exécution locale avec SQLite

Initialiser le catalogue avec `php appWeb/scripts/initialiser-sqlite.php`, puis servir le dossier `appWeb/public`. Voir [database/README.md](database/README.md) pour les imports CSV.

L’inscription est accessible depuis « Créer un compte » dans le catalogue, ou à l’adresse `index.php?module=utilisateur&route=inscription`. Le formulaire issu de la branche `creer_un_compte_0.1-Musa-Version` est adapté au schéma SQLite : pseudo, e-mail, mot de passe et bio facultative. Après inscription, une session est ouverte et le profil s’affiche. PHP nécessite les extensions PDO SQLite et mbstring.
