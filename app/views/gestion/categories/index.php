<?php
/**
 * Vue : gestion/categories/index
 * Phase 10.1 du TO-DO — responsable : B — ETU004250
 */
use app\utils\Csrf;
?>
<div class="gestion">
	<div class="gestion-entete">
		<div class="titre-page">
			<?php include __DIR__ . '/../../layout/breadcrumb.php'; ?>
			<h1>Catégories</h1>
		</div>
		<a class="bouton-principal" href="/gestion/categories/nouveau"><span aria-hidden="true">+</span>Nouvelle catégorie</a>
	</div>
	<?php include __DIR__ . '/../../layout/flash.php'; ?>

	<section class="carte" aria-label="Liste des catégories">
		<?php if ($categories === []): ?>
			<div class="liste-vide">
				<p><strong>Aucune catégorie pour l'instant.</strong></p>
				<p><a href="/gestion/categories/nouveau">Créer la première catégorie</a></p>
			</div>
		<?php else: ?>
			<div class="defilement">
				<table class="tableau tableau-compact">
					<thead>
						<tr>
							<th scope="col">Catégorie</th>
							<th scope="col">Description</th>
							<th scope="col" class="nombre">Ordre</th>
							<th scope="col" class="nombre">Produits</th>
							<th scope="col"><span class="visuellement-cache">Action</span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($categories as $categorie): ?>
							<tr>
								<td class="fort"><?= e($categorie['nom']) ?></td>
								<td class="doux"><?= e($categorie['description'] ?: '—') ?></td>
								<td class="nombre"><?= (int) $categorie['ordre'] ?></td>
								<td class="nombre"><?= (int) $categorie['nb_produits'] ?></td>
								<td class="col-actions">
									<a class="bouton-ligne bouton-ligne-contour" href="/gestion/categories/<?= (int) $categorie['id'] ?>/modifier">
										Modifier<span class="visuellement-cache"> <?= e($categorie['nom']) ?></span>
									</a>
									<form method="post" data-anti-double="Suppression…" action="/gestion/categories/<?= (int) $categorie['id'] ?>/supprimer"
										data-confirmer="<?= e('Placer « ' . $categorie['nom'] . ' » dans la corbeille ?') ?>">
										<?= Csrf::champ() ?>
										<button type="submit" class="bouton-ligne bouton-ligne-contour"
											<?= (int) $categorie['nb_produits'] > 0 ? 'disabled title="Déplacez ou supprimez d’abord les produits actifs."' : '' ?>>
											Supprimer<span class="visuellement-cache"> <?= e($categorie['nom']) ?></span>
										</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>
</div>
