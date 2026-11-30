<form action="/traitement" method="post">
  <div>
    <label for="nom">Nom :</label>
    <input type="text" id="nom" name="nom" required>
  </div>
  
  <div>
    <label for="pseudp">Pseudo :</label>
    <input type="text" id="pseudo" name="pseudo" required>
  </div>

  <div>
    <label for="mdp">Mot de passe :</label>
    <input type="password" id="mdp" name="mdp" required>
  </div>

  <div>
    <label for="email">E-mail :</label>
    <input type="email" id="email" name="email" required>
  </div>

  <div>
    <label for="bio">Bio :</label>
    <textarea id="text" name="bio" rows="4" required></textarea>
  </div>

  <button type="submit">S'inscrire</button>
</form>

