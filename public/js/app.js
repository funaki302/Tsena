'use strict';

document.addEventListener('submit', (event) => {
	const form = event.target;
	if (!(form instanceof HTMLFormElement) || !form.dataset.confirmer) {
		return;
	}

	if (!window.confirm(form.dataset.confirmer)) {
		event.preventDefault();
	}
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
