<?php
/**
 * Vue : gestion/produits/afficher
 * Phase 10.3 du TO-DO — responsable : B — ETU004250
 */
use app\models\ProductModel;
use app\utils\Csrf;

$stock = (int) $produit['stock'];
$seuil = (int) $produit['seuil_alerte'];
?>
<div class="gestion">
	<div class="gestion-entete">
		<div class="titre-page">
			<?php include __DIR__ . '/../../layout/breadcrumb.php'; ?>
			<h1><?= e($produit['nom']) ?></h1>
		</div>
		<div class="boutons">
			<a class="bouton-contour" href="<?= e($retour) ?>">Retour à la liste</a>
			<a class="bouton-principal" href="/gestion/produits/<?= (int) $produit['id'] ?>/modifier">Modifier le produit</a>
			<form method="post" data-anti-double="Suppression…" action="/gestion/produits/<?= (int) $produit['id'] ?>/supprimer"
				data-confirmer="<?= e('Placer « ' . $produit['nom'] . ' » dans la corbeille ?') ?>">
				<?= Csrf::champ() ?>
				<button type="submit" class="bouton-contour">Supprimer</button>
			</form>
		</div>
	</div>
	<?php include __DIR__ . '/../../layout/flash.php'; ?>

	<section class="fiche-colonnes" aria-label="Informations du produit">
		<div class="carte produit-visuel">
			<?php if ($imageUrl !== null): ?>
				<img src="<?= e($imageUrl) ?>" alt="Image de <?= e($produit['nom']) ?>">
			<?php else: ?>
				<div class="produit-sans-image" role="img" aria-label="Aucune image disponible">
					<svg aria-hidden="true" width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><path d="M21 15l-5-5L5 21"></path></svg>
					<span>Aucune image</span>
				</div>
			<?php endif; ?>
		</div>

		<div class="carte carte-interieur fiche-coordonnees">
			<h2>Détails du produit</h2>
			<dl class="coordonnees">
				<dt>Référence</dt><dd class="mono"><?= e($produit['reference']) ?></dd>
				<dt>Catégorie</dt><dd><?= e($produit['categorie_nom']) ?></dd>
				<dt>Prix</dt><dd class="fort"><?= e(montant($produit['prix'])) ?> / <?= e(ProductModel::UNITES[$produit['unite']] ?? $produit['unite']) ?></dd>
				<dt>Stock</dt>
				<dd>
					<?php if ($stock === 0): ?>
						<span class="badge-stock badge-stock-rupture">Rupture</span>
					<?php elseif ($stock <= $seuil): ?>
						<span class="badge-stock badge-stock-faible">Stock faible — <?= $stock ?></span>
					<?php else: ?>
						<span class="badge-stock badge-stock-disponible"><?= $stock ?> disponible<?= $stock > 1 ? 's' : '' ?></span>
					<?php endif; ?>
					<span class="doux"> (seuil : <?= $seuil ?>)</span>
				</dd>
				<dt>Vente</dt><dd><?= (int) $produit['en_vente'] === 1 ? 'En vente' : 'Hors vente' ?></dd>
				<dt>Créé le</dt><dd><?= e(date_fr($produit['created_at'] ?? null)) ?></dd>
				<?php if (!empty($produit['description'])): ?>
					<dt>Description</dt><dd class="produit-description"><?= nl2br(e($produit['description'])) ?></dd>
				<?php endif; ?>
			</dl>
		</div>
	</section>

	<section class="carte" aria-label="Historique des ventes">
		<div class="carte-titre">
			<h2>Historique des ventes</h2>
			<span class="doux">5 dernières commandes contenant ce produit</span>
		</div>
		<?php if ($ventes === []): ?>
			<div class="liste-vide"><p>Aucune vente enregistrée pour ce produit.</p></div>
		<?php else: ?>
			<div class="defilement">
				<table class="tableau tableau-compact">
					<thead>
						<tr>
							<th scope="col">Commande</th>
							<th scope="col">Date</th>
							<th scope="col">Client</th>
							<th scope="col">Quantité</th>
							<th scope="col">Statut</th>
							<th scope="col" class="nombre">Total</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($ventes as $vente): ?>
							<tr>
								<td class="mono"><?= e($vente['numero'] ?: '#' . $vente['commande_id']) ?></td>
								<td class="sans-retour"><?= e(date_fr($vente['created_at'] ?? null, true)) ?></td>
								<td><?= e($vente['client']) ?></td>
								<td><?= (int) $vente['quantite'] ?></td>
								<td><?= e(libelle_statut($vente['statut'])) ?></td>
								<td class="nombre sans-retour"><?= e(montant($vente['sous_total'])) ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</section>
</div>
