'use strict';

const recherchesEnAttente = new WeakMap();

/* ── Perte de connexion (niveau 3, partie 2 — A, ETU004169) ─────────────────────────────────────
 * Avant d'envoyer un formulaire POST, on vérifie que le serveur répond (/ping).
 * - Pas de réponse : RIEN n'est envoyé, la saisie reste dans la page, un message propose « Réessayer ».
 * - Réponse : le formulaire part normalement, UNE seule fois (le bouton est ensuite bloqué, voir plus bas).
 * Un bandeau signale aussi quand le navigateur passe hors ligne, puis quand le réseau revient.
 */
const boutonsEnvoi = new WeakMap(); // formulaire → bouton cliqué (pour « Réessayer »)

const serveurJoignable = async () => {
	if (!navigator.onLine) {
		return false;
	}
	const arret = new AbortController();
	const minuterie = window.setTimeout(() => arret.abort(), 5000);
	try {
		const reponse = await fetch('/ping', { cache: 'no-store', credentials: 'same-origin', signal: arret.signal });
		return reponse.ok;
	} catch {
		return false; // réseau coupé, serveur arrêté ou délai dépassé
	} finally {
		window.clearTimeout(minuterie);
	}
};

const retirerErreurReseau = (form) => {
	const ancienne = form.querySelector(':scope > .erreur-reseau');
	if (ancienne) {
		ancienne.remove();
	}
};

const afficherErreurReseau = (form) => {
	retirerErreurReseau(form);
	const message = document.createElement('div');
	message.className = 'flash flash-erreur erreur-reseau';
	message.setAttribute('role', 'alert');

	const icone = document.createElement('span');
	icone.className = 'erreur-reseau-icone';
	icone.setAttribute('aria-hidden', 'true');
	icone.textContent = '⚠';

	const texte = document.createElement('span');
	texte.textContent = "Pas de connexion : rien n'a été envoyé. Vos saisies sont gardées. Vérifiez votre réseau puis réessayez.";

	const bouton = document.createElement('button');
	bouton.type = 'button';
	bouton.className = 'lien-bouton';
	bouton.textContent = 'Réessayer';
	bouton.addEventListener('click', () => {
		const envoi = boutonsEnvoi.get(form);
		form.requestSubmit(envoi && envoi.form === form ? envoi : undefined);
	});

	message.append(icone, texte, bouton);
	form.prepend(message);
	bouton.focus();
};

const bandeauHorsLigne = document.createElement('div');
bandeauHorsLigne.className = 'bandeau-hors-ligne';
bandeauHorsLigne.setAttribute('role', 'status');
bandeauHorsLigne.hidden = true;
document.body.prepend(bandeauHorsLigne);

const majBandeau = () => {
	if (navigator.onLine) {
		bandeauHorsLigne.hidden = true;
	} else {
		bandeauHorsLigne.textContent = '⚠ Vous êtes hors ligne. Vos saisies restent dans la page : envoyez-les quand le réseau revient.';
		bandeauHorsLigne.hidden = false;
	}
};
window.addEventListener('offline', majBandeau);
window.addEventListener('online', majBandeau);
majBandeau();

document.addEventListener('submit', (event) => {
	const form = event.target;
	if (!(form instanceof HTMLFormElement)) {
		return;
	}

	const rechercheEnAttente = recherchesEnAttente.get(form);
	if (rechercheEnAttente) {
		window.clearTimeout(rechercheEnAttente);
		recherchesEnAttente.delete(form);
	}

	// 2e passage, après la vérification du réseau : la confirmation a déjà été demandée.
	const reseauVerifie = form.dataset.reseauOk === '1';
	delete form.dataset.reseauOk;

	if (!reseauVerifie && form.dataset.confirmer && !window.confirm(form.dataset.confirmer)) {
		event.preventDefault();
		return;
	}

	// 1er passage d'un formulaire POST : on vérifie d'abord que le serveur répond.
	if (!reseauVerifie && form.method.toLowerCase() === 'post') {
		event.preventDefault();
		if (form.dataset.verificationReseau === '1') {
			return; // déjà en cours (double clic) : un seul envoi
		}
		form.dataset.verificationReseau = '1';
		const envoi = event.submitter;
		boutonsEnvoi.set(form, envoi);
		serveurJoignable().then((joignable) => {
			delete form.dataset.verificationReseau;
			if (!joignable) {
				afficherErreurReseau(form);
				return;
			}
			retirerErreurReseau(form);
			form.dataset.reseauOk = '1';
			form.requestSubmit(envoi && envoi.form === form ? envoi : undefined);
		});
		return;
	}

	if (!form.hasAttribute('data-anti-double')) {
		return;
	}

	let bouton = event.submitter;
	if (!(bouton instanceof HTMLButtonElement) && !(bouton instanceof HTMLInputElement)) {
		bouton = form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]');
	}
	// data-anti-double="Connexion…" : texte affiché pendant l'envoi (par défaut « Enregistrement… »).
	const texte = form.dataset.antiDouble || 'Enregistrement…';
	if (bouton) {
		bouton.disabled = true;
		if (bouton instanceof HTMLInputElement) {
			bouton.dataset.texteInitial = bouton.value;
			bouton.value = texte;
		} else {
			// On garde le contenu d'origine (icônes, texte caché) pour le remettre au retour arrière.
			bouton.dataset.htmlInitial = bouton.innerHTML;
			bouton.textContent = texte;
		}
	}
	form.setAttribute('aria-busy', 'true');
});

// Retour arrière : le navigateur peut réafficher la page telle quelle (cache « bfcache »),
// avec ses boutons encore désactivés. On les réactive pour que le formulaire reste utilisable.
window.addEventListener('pageshow', (event) => {
	if (!event.persisted) {
		return;
	}
	document.querySelectorAll('form[data-anti-double][aria-busy="true"]').forEach((form) => {
		form.removeAttribute('aria-busy');
		form.querySelectorAll('button:disabled, input[type="submit"]:disabled').forEach((bouton) => {
			if (bouton instanceof HTMLInputElement && bouton.dataset.texteInitial !== undefined) {
				bouton.value = bouton.dataset.texteInitial;
			} else if (bouton.dataset.htmlInitial !== undefined) {
				bouton.innerHTML = bouton.dataset.htmlInitial;
			}
			bouton.disabled = false;
		});
	});
});

document.addEventListener('input', (event) => {
	const champ = event.target;
	if (!(champ instanceof HTMLInputElement) || champ.name !== 'q' || !champ.form) {
		return;
	}

	const formulaire = champ.form;
	const delai = Number(formulaire.dataset.debounce);
	if (!formulaire.hasAttribute('data-debounce') || !Number.isInteger(delai) || delai < 0) {
		return;
	}

	const precedent = recherchesEnAttente.get(formulaire);
	if (precedent) {
		window.clearTimeout(precedent);
	}
	recherchesEnAttente.set(formulaire, window.setTimeout(() => {
		recherchesEnAttente.delete(formulaire);
		formulaire.requestSubmit();
	}, delai));
});

const actualiserModeCommande = (form) => {
	const mode = form.querySelector('input[name="mode_reception"]:checked');
	if (!mode) {
		return;
	}
	const livraison = mode.value === 'livraison';
	const frais = form.querySelector('[data-commande-frais]');
	const total = form.querySelector('[data-commande-total]');
	const adresse = form.querySelector('#adresse');
	if (frais) {
		frais.textContent = livraison ? frais.dataset.livraison : frais.dataset.retrait;
	}
	if (total) {
		total.textContent = livraison ? total.dataset.livraison : total.dataset.retrait;
	}
	if (adresse) {
		adresse.required = livraison;
	}
};

document.querySelectorAll('form[data-commande-mode]').forEach(actualiserModeCommande);
document.addEventListener('change', (event) => {
	const mode = event.target;
	if (!(mode instanceof HTMLInputElement) || mode.name !== 'mode_reception'
		|| !mode.form || !mode.form.hasAttribute('data-commande-mode')) {
		return;
	}
	actualiserModeCommande(mode.form);
});

document.addEventListener('click', (event) => {
	if (!(event.target instanceof Element)) {
		return;
	}

	const button = event.target.closest('[data-fermer-flash]');
	if (!button) {
		return;
	}

	const flash = button.closest('.flash');
	if (flash) {
		flash.remove();
	}
});
