'use strict';

const recherchesEnAttente = new WeakMap();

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

	if (form.dataset.confirmer && !window.confirm(form.dataset.confirmer)) {
		event.preventDefault();
		return;
	}

	if (!form.hasAttribute('data-anti-double')) {
		return;
	}

	let bouton = event.submitter;
	if (!(bouton instanceof HTMLButtonElement) && !(bouton instanceof HTMLInputElement)) {
		bouton = form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]');
	}
	if (bouton) {
		bouton.disabled = true;
		if (bouton instanceof HTMLInputElement) {
			bouton.value = 'Enregistrement…';
		} else {
			bouton.textContent = 'Enregistrement…';
		}
	}
	form.setAttribute('aria-busy', 'true');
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
