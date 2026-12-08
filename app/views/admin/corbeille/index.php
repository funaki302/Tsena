<?php
/**
 * Vue : admin/corbeille/index — maquette design/Corbeille.dc.html
 * Phase 15.2 du TO-DO — responsable : A — ETU004169
 *
 * Variables : $onglets (clé => libellé), $compteurs (clé => nombre), $onglet (actif),
 *             $elements (id, libelle, detail, deleted_at, info, par, refusDefinitif)
 */
use app\utils\Csrf;
?>
<div class="gestion">
	<div class="titre-page">
		<?php include __DIR__ . '/../../layout/breadcrumb.php'; ?>
		<h1>Corbeille</h1>
		<p class="chapo-page">Les éléments supprimés restent ici : vous pouvez les restaurer à tout moment. Les commandes ne se suppriment pas, elles s'annulent.</p>
	</div>

<?php include __DIR__ . '/../../layout/flash.php'; ?>

	<nav class="onglets-admin" aria-label="Type d'élément">
		<?php foreach ($onglets as $cle => $libelle): ?>
			<a href="/admin/corbeille?onglet=<?= e($cle) ?>"<?= $cle === $onglet ? ' aria-current="page"' : '' ?>><?= e($libelle) ?> <span class="compteur"><?= (int) $compteurs[$cle] ?></span></a>
		<?php endforeach; ?>
	</nav>

	<section class="carte" aria-label="<?= e($onglets[$onglet]) ?> supprimés">
		<?php if ($elements === []): ?>
			<div class="liste-vide">
				<p><strong>La corbeille est vide pour cet onglet.</strong></p>
				<p>Rien n'a été supprimé ici. <a href="/gestion">Retour à la gestion</a></p>
			</div>
		<?php else: ?>
			<div class="defilement">
				<table class="tableau tableau-corbeille">
					<thead>
						<tr>
							<th scope="col"><?= e(rtrim($onglets[$onglet], 's')) ?></th>
							<th scope="col">Supprimé le</th>
							<th scope="col">Par</th>
							<th scope="col"><?= $onglet === 'comptes' ? 'Rôle' : 'Utilisation' ?></th>
							<th scope="col" class="col-actions">Actions</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($elements as $el): ?>
							<tr>
								<td>
									<span class="client-nom">
										<span><?= e($el['libelle']) ?></span>
										<?php if (!empty($el['detail'])): ?><small<?= $onglet === 'produits' ? ' class="mono"' : '' ?>><?= e($el['detail']) ?></small><?php endif; ?>
									</span>
								</td>
								<td class="sans-retour doux"><?= e(date_fr($el['deleted_at'], true)) ?></td>
								<td class="doux"><?= e($el['par']) ?></td>
								<td class="doux"><?= e($el['info']) ?></td>
								<td class="col-actions">
									<span class="actions-ligne">
										<form method="post" data-anti-double="Restauration…" action="/admin/corbeille/<?= e($onglet) ?>/<?= (int) $el['id'] ?>/restaurer" class="en-ligne">
											<?= Csrf::champ() ?>
											<button type="submit" class="bouton-ligne bouton-ligne-noir">
												<svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12a8 8 0 1 0 3-6.2"></path><path d="M4 4v5h5"></path></svg>
												Restaurer<span class="visuellement-cache"> « <?= e($el['libelle']) ?> »</span>
											</button>
										</form>
										<?php if ($el['refusDefinitif'] === null): ?>
											<a class="bouton-ligne bouton-ligne-danger" href="/admin/corbeille/<?= e($onglet) ?>/<?= (int) $el['id'] ?>/supprimer">Supprimer définitivement<span class="visuellement-cache"> « <?= e($el['libelle']) ?> »</span></a>
										<?php else: ?>
											<small><?= e($el['refusDefinitif']) ?></small>
										<?php endif; ?>
									</span>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>
</div>
