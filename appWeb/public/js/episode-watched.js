const checkboxes = document.querySelectorAll('.episode-watched');

checkboxes.forEach((checkbox) => {
    checkbox.addEventListener('change', async () => {
        const watched = checkbox.checked;
        const previousState = !watched;
        const status = checkbox.parentElement.querySelector('.watch-status');

        const body = new URLSearchParams({
            id: checkbox.dataset.seasonId,
            episode: checkbox.dataset.episodeNumber,
            watched: watched ? '1' : '0',
            csrf_token: checkbox.dataset.csrfToken,
        });

        // Empêcher un deuxième changement pendant l'enregistrement.
        checkbox.disabled = true;
        status.textContent = 'Enregistrement…';

        try {
            const response = await fetch(
                'index.php?module=library&route=setEpisodeWatched',
                {
                    method: 'POST',
                    body: body,
                }
            );

            // Le contrôleur renvoie ses erreurs en texte.
            if (!response.ok) {
                const message = await response.text();
                throw new Error(message || 'Enregistrement refusé.');
            }

            // Après réussite, le contrôleur renvoie du JSON.
            const result = await response.json();

            if (
                result.success !== true ||
                typeof result.watched !== 'boolean'
            ) {
                throw new Error('Réponse du serveur invalide.');
            }

            checkbox.checked = result.watched;
            status.textContent = 'Enregistré';
        } catch (error) {
            // Restaurer l'état précédent si l'enregistrement échoue.
            checkbox.checked = previousState;
            status.textContent = 'Échec de l’enregistrement. Réessaie.';
            console.error(error);
        } finally {
            // Réactiver la case après réussite ou échec.
            checkbox.disabled = false;
        }
    });
});