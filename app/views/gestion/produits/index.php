<?php
/**
 * Vue : gestion/produits/index
 * Phase 10.3 du TO-DO — responsable : B — ETU004250
 */
use app\models\ProductModel;
use app\utils\Csrf;

$sensParDefaut = ['prix' => 'asc', 'stock' => 'desc', 'en_vente' => 'desc'];
$entete = function (string $cle, string $libelle, string $classe = '') use ($tri, $sens, $query, $pagination, $sensParDefaut) {
	$actif = $tri === $cle;
	$nouveau = $actif ? ($sens === 'asc' ? 'desc' : 'asc') : ($sensParDefaut[$cle] ?? 'asc');
	$lien = $pagination->lien(1, ['tri' => $cle, 'sens' => $nouveau] + $query, '/gestion/produits');
	$ariaSort = $actif ? ($sens === 'asc' ? 'ascending' : 'descending') : null;
	?>
	<th scope="col"<?= $classe !== '' ? ' class="' . e($classe) . '"' : '' ?><?= $ariaSort ? ' aria-sort="' . $ariaSort . '"' : '' ?>>
		<a class="tri<?= $actif ? ' tri-actif' : '' ?>" href="<?= e($lien) ?>">
			<?= e($libelle) ?>
			<span aria-hidden="true"><?= $actif ? ($sens === 'asc' ? '▲' : '▼') : '▲▼' ?></span>
			<span class="visuellement-cache"><?= $actif ? '(tri actif, cliquer pour inverser)' : '(cliquer pour trier)' ?></span>
		</a>
	</th>
	<?php
};
$filtresActifs = count(array_filter($filtres, static fn ($valeur) => $valeur !== '')) > 0;
?>
<div class="gestion">
	<div class="gestion-entete">
		<div class="titre-page">
			<?php include __DIR__ . '/../../layout/breadcrumb.php'; ?>
			<h1>Produits</h1>
		</div>
		<a class="bouton-principal" href="/gestion/produits/nouveau"><span aria-hidden="true">+</span>Nouveau produit</a>
	</div>
	<?php include __DIR__ . '/../../layout/flash.php'; ?>

	<form class="filtres" method="get" action="/gestion/produits" aria-label="Filtres" data-debounce="300">
		<div class="filtre filtre-large">
			<label for="q">Nom ou référence</label>
			<input id="q" name="q" type="search" value="<?= e($filtres['q']) ?>" placeholder="Ex. EPI-0001 ou riz" maxlength="100">
		</div>
		<div class="filtre">
			<label for="categorie">Catégorie</label>
			<select id="categorie" name="categorie">
				<option value="">Toutes</option>
				<?php foreach ($categories as $categorie): ?>
					<option value="<?= (int) $categorie['id'] ?>"<?= $filtres['categorie'] === (string) $categorie['id'] ? ' selected' : '' ?>><?= e($categorie['nom']) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="filtre filtre-prix">
			<label for="prix_min">Prix min. (Ar)</label>
			<input id="prix_min" name="prix_min" type="number" min="0" step="1" value="<?= e($filtres['prix_min']) ?>">
		</div>
		<div class="filtre filtre-prix">
			<label for="prix_max">Prix max. (Ar)</label>
			<input id="prix_max" name="prix_max" type="number" min="0" step="1" value="<?= e($filtres['prix_max']) ?>">
		</div>
		<div class="filtre">
			<label for="stock">Stock</label>
			<select id="stock" name="stock">
				<option value="">Tous</option>
				<option value="disponible"<?= $filtres['stock'] === 'disponible' ? ' selected' : '' ?>>Disponible</option>
				<option value="faible"<?= $filtres['stock'] === 'faible' ? ' selected' : '' ?>>Stock faible</option>
				<option value="rupture"<?= $filtres['stock'] === 'rupture' ? ' selected' : '' ?>>Rupture</option>
			</select>
		</div>
		<div class="filtre">
			<label for="en_vente">Disponibilité à la vente</label>
			<select id="en_vente" name="en_vente">
				<option value="">Tous</option>
				<option value="1"<?= $filtres['en_vente'] === '1' ? ' selected' : '' ?>>En vente</option>
				<option value="0"<?= $filtres['en_vente'] === '0' ? ' selected' : '' ?>>Hors vente</option>
			</select>
		</div>
		<?php if ($tri !== ProductModel::TRI_DEFAUT || $sens !== 'asc'): ?>
			<input type="hidden" name="tri" value="<?= e($tri) ?>">
			<input type="hidden" name="sens" value="<?= e($sens) ?>">
		<?php endif; ?>
		<div class="filtres-actions">
			<button type="submit" class="bouton-noir">Filtrer</button>
			<a href="/gestion/produits">Réinitialiser</a>
		</div>
	</form>

	<section class="carte" aria-label="Liste des produits">
		<?php if ($produits === []): ?>
			<div class="liste-vide">
				<?php if ($filtresActifs): ?>
					<p><strong>Aucun produit ne correspond à ces filtres.</strong></p>
					<p><a href="/gestion/produits">Réinitialiser les filtres</a></p>
				<?php else: ?>
					<p><strong>Aucun produit pour l'instant.</strong></p>
					<p><a href="/gestion/produits/nouveau">Créer le premier produit</a></p>
				<?php endif; ?>
			</div>
		<?php else: ?>
			<div class="defilement">
				<table class="tableau">
					<thead>
						<tr>
							<?php $entete('reference', 'Référence'); ?>
							<?php $entete('nom', 'Produit'); ?>
							<?php $entete('categorie', 'Catégorie'); ?>
							<?php $entete('prix', 'Prix', 'nombre'); ?>
							<?php $entete('stock', 'Stock', 'nombre'); ?>
							<?php $entete('en_vente', 'Vente'); ?>
							<th scope="col"><span class="visuellement-cache">Actions</span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($produits as $produit): ?>
							<?php
							$stock = (int) $produit['stock'];
							$seuil = (int) $produit['seuil_alerte'];
							?>
							<tr>
								<td class="mono"><?= e($produit['reference']) ?></td>
								<td class="fort"><?= e($produit['nom']) ?></td>
								<td><?= e($produit['categorie_nom']) ?></td>
								<td class="nombre sans-retour"><?= e(montant($produit['prix'])) ?></td>
								<td class="nombre">
									<?php if ($stock === 0): ?>
										<span class="badge-stock badge-stock-rupture">
											<svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="9"></circle><path d="M8 8l8 8M16 8l-8 8"></path></svg>
											Rupture <span class="visuellement-cache">de stock</span>
										</span>
									<?php elseif ($stock <= $seuil): ?>
										<span class="badge-stock badge-stock-faible">
											<svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l10 18H2z"></path><path d="M12 9v5M12 17h.01"></path></svg>
											Stock faible
										</span>
									<?php else: ?>
										<span class="badge-stock badge-stock-disponible">
											<svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12l4 4L19 6"></path></svg>
											<?= $stock ?> disponible<?= $stock > 1 ? 's' : '' ?>
										</span>
									<?php endif; ?>
								</td>
								<td><?= (int) $produit['en_vente'] === 1 ? 'En vente' : 'Hors vente' ?></td>
								<td class="col-actions">
									<a class="lien-fort" href="/gestion/produits/<?= (int) $produit['id'] ?>">Voir<span class="visuellement-cache"> <?= e($produit['nom']) ?></span></a>
									<form method="post" data-anti-double="Suppression…" action="/gestion/produits/<?= (int) $produit['id'] ?>/supprimer"
										data-confirmer="<?= e('Placer « ' . $produit['nom'] . ' » dans la corbeille ?') ?>">
										<?= Csrf::champ() ?>
										<button type="submit" class="bouton-ligne bouton-ligne-contour">
											Supprimer<span class="visuellement-cache"> <?= e($produit['nom']) ?></span>
										</button>
									</form>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
		<?php
		$chemin = '/gestion/produits';
		$libelle = 'produit';
		include __DIR__ . '/../../layout/pagination.php';
		?>
	</section>
</div>
