/*
 * Plugin PégaseLab pour WordPress : jeu d'un parcours du catalogue dans l'article.
 * Même script que le plugin SPIP PégaseLab.
 *
 * Bouton [data-pegaselab-jouer] de la carte (templates/carte.php) :
 * - article : l'iframe du jeu est créée au clic (le portail n'est contacté qu'à ce moment), sous la carte ; un second
 *   clic la ferme ;
 * - pleinecran : même iframe, affichée en plein écran ;
 * - onglet : lien simple, rien à faire ici. Sans script, chaque bouton reste un lien qui ouvre le jeu dans un onglet.
 *
 * Hauteur : le lecteur intégré envoie {type: 'pegaselab:hauteur', hauteur} ; seuls les messages venus d'une iframe de
 * jeu, et de l'origine de son adresse, sont pris en compte.
 */
(function () {
	'use strict';

	var MESSAGE_HAUTEUR = 'pegaselab:hauteur';

	function ouvrir(bouton, mode) {
		var carte = bouton.closest('[data-pegaselab-carte]');
		var zone = carte && carte.querySelector('[data-pegaselab-zone]');
		if (!zone) {
			return false;
		}
		var iframe = zone.querySelector('iframe');
		if (iframe && mode === 'article') {
			// second clic : fermer le jeu
			zone.hidden = true;
			zone.removeChild(iframe);
			bouton.textContent = bouton.getAttribute('data-pegaselab-libelle') || bouton.textContent;
			bouton.setAttribute('aria-expanded', 'false');
			return true;
		}
		if (!iframe) {
			iframe = document.createElement('iframe');
			iframe.src = bouton.href;
			iframe.title = bouton.getAttribute('data-pegaselab-titre') || '';
			iframe.height = bouton.getAttribute('data-pegaselab-hauteur') || '600';
			iframe.setAttribute('allow', 'fullscreen; geolocation; camera; autoplay');
			iframe.setAttribute('allowfullscreen', '');
			iframe.setAttribute('referrerpolicy', 'origin');
			iframe.setAttribute('data-pegaselab-iframe', '');
			zone.appendChild(iframe);
		}
		zone.hidden = false;
		if (mode === 'pleinecran' && zone.requestFullscreen) {
			zone.requestFullscreen().catch(function () { /* refusé : le jeu reste dans l'article */ });
		}
		if (mode === 'article') {
			bouton.setAttribute('data-pegaselab-libelle', bouton.textContent);
			bouton.textContent = bouton.getAttribute('data-pegaselab-fermer') || bouton.textContent;
			bouton.setAttribute('aria-expanded', 'true');
		}
		iframe.focus();
		return true;
	}

	document.addEventListener('click', function (evenement) {
		var bouton = evenement.target.closest && evenement.target.closest('[data-pegaselab-jouer]');
		if (!bouton || evenement.button !== 0 || evenement.ctrlKey || evenement.metaKey || evenement.shiftKey) {
			return;
		}
		var mode = bouton.getAttribute('data-pegaselab-jouer');
		if ((mode === 'article' || mode === 'pleinecran') && ouvrir(bouton, mode)) {
			evenement.preventDefault();
		}
	});

	window.addEventListener('message', function (evenement) {
		var donnees = evenement.data;
		if (!donnees || donnees.type !== MESSAGE_HAUTEUR || typeof donnees.hauteur !== 'number') {
			return;
		}
		var iframes = document.querySelectorAll('iframe[data-pegaselab-iframe]');
		for (var i = 0; i < iframes.length; i++) {
			var iframe = iframes[i];
			if (iframe.contentWindow === evenement.source && new URL(iframe.src, location.href).origin === evenement.origin) {
				var hauteur = Math.max(300, Math.min(4000, Math.round(donnees.hauteur)));
				if (!document.fullscreenElement) {
					iframe.style.height = hauteur + 'px';
				}
				return;
			}
		}
	});
})();
