<?php
/**
 * Vue : layout/flash — messages flash (après une redirection), d'après design/Comptes.dc.html.
 * Phase 6.4 du TO-DO — responsable : B — ETU004250 (écrit en avance par A — ETU004169).
 *
 * Flash::recuperer() VIDE les messages : une vue qui inclut ce fichier elle-même (pages de compte)
 * les affiche à sa place, et la mise en page n'en affiche plus.
 * Un message peut porter une action (ex. « Annuler » une suppression) : petit formulaire POST + jeton.
 */
use app\utils\{Csrf, Flash};

$messagesFlash = Flash::recuperer();
if ($messagesFlash === []) {
	return;
}
?>
<div class="messages">
	<?php foreach ($messagesFlash as $m): ?>
		<div class="flash flash-<?= e($m['type']) ?>" role="<?= $m['type'] === 'erreur' ? 'alert' : 'status' ?>">
			<?= icone_message($m['type']) ?>
			<span><?= e($m['message']) ?></span>
			<?php if (!empty($m['action']) && ($m['action']['methode'] ?? 'post') === 'get'): ?>
				<a class="flash-action lien-bouton" href="<?= e($m['action']['url']) ?>"><?= e($m['action']['libelle']) ?></a>
			<?php elseif (!empty($m['action'])): ?>
				<form method="post" data-anti-double action="<?= e($m['action']['url']) ?>" class="flash-action">
					<?= Csrf::champ() ?>
					<button type="submit" class="lien-bouton"><?= e($m['action']['libelle']) ?></button>
				</form>
			<?php endif; ?>
			<button type="button" class="flash-fermer" data-fermer-flash aria-label="Fermer le message">×</button>
		</div>
	<?php endforeach; ?>
</div>
