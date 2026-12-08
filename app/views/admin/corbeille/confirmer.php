<?php
/**
 * Vue : admin/corbeille/confirmer — page de confirmation de la suppression DÉFINITIVE (design/Corbeille.dc.html, bas de page)
 * Phase 15.2 du TO-DO — responsable : A — ETU004169
 *
 * Variables : $onglet, $type (« Clients »…), $element (id, libelle, detail, info), $refus (null = autorisé)
 */
use app\utils\Csrf;
?>
<div class="gestion">
	<div class="titre-page">
		<?php include __DIR__ . '/../../layout/breadcrumb.php'; ?>
	</div>
	<section class="confirmation-danger" aria-labelledby="t-confirm">
		<span class="avertissement">
			<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l10 18H2z"></path><path d="M12 10v5M12 18h.01"></path></svg>
			Cette action est irréversible
		</span>
		<h1 id="t-confirm">Supprimer définitivement « <?= e($element['libelle']) ?> » ?</h1>
		<?php if ($refus !== null): ?>
			<p><?= e($refus) ?></p>
			<div class="boutons">
				<a class="bouton-contour" href="/admin/corbeille?onglet=<?= e($onglet) ?>">Retour à la corbeille</a>
			</div>
		<?php else: ?>
			<p>Cet élément (<?= e(mb_strtolower(rtrim($type, 's'))) ?><?= !empty($element['detail']) ? ' · ' . e($element['detail']) : '' ?>) sera effacé de la base. <?= e($element['info']) ?> : aucune commande n'est concernée.</p>
			<div class="boutons">
				<form method="post" data-anti-double="Suppression…" action="/admin/corbeille/<?= e($onglet) ?>/<?= (int) $element['id'] ?>/supprimer" class="en-ligne">
					<?= Csrf::champ() ?>
					<button type="submit" class="bouton-danger-plein">Oui, supprimer définitivement</button>
				</form>
				<a class="bouton-contour" href="/admin/corbeille?onglet=<?= e($onglet) ?>">Non, garder dans la corbeille</a>
			</div>
		<?php endif; ?>
	</section>
</div>
