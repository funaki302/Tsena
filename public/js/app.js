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
