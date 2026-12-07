<?php
use app\models\ProductModel;
use app\utils\Csrf;
$unite = ProductModel::UNITES[$produit['unite']] ?? $produit['unite'];
$stock = (int) $produit['stock'];
?>
<div class="page-boutique page-produit">
	<?php include __DIR__ . '/../layout/breadcrumb.php'; ?>
	<section class="fiche-produit">
		<div class="fiche-produit-image">
			<?php if ($produit['image_url'] !== null): ?>
				<img src="<?= e($produit['image_url']) ?>" alt="<?= e($produit['nom']) ?>">
			<?php else: ?>
				<svg aria-hidden="true" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
					<path d="M20 12h24l5 9v31a4 4 0 0 1-4 4H19a4 4 0 0 1-4-4V21z"></path>
					<path d="M15 21h34M25 34h14M25 41h14"></path>
				</svg>
			<?php endif; ?>
		</div>
		<div class="fiche-produit-infos">
			<p class="fiche-produit-categorie"><?= e($produit['categorie_nom']) ?> · Réf. <?= e($produit['reference']) ?></p>
			<h1><?= e($produit['nom']) ?></h1>
			<?php if ($stock > 0): ?>
				<p class="etat-stock etat-stock-disponible">
					<?= $stock <= (int) $produit['seuil_alerte'] ? 'Plus que ' . $stock . ' en stock' : $stock . ' disponibles' ?>
				</p>
			<?php else: ?>
				<p class="etat-stock etat-stock-rupture">Rupture de stock</p>
			<?php endif; ?>
			<p class="fiche-produit-prix"><?= e(montant($produit['prix'])) ?> <span>/ <?= e(mb_strtolower($unite)) ?></span></p>
			<p class="fiche-produit-description"><?= e($produit['description'] ?: 'Aucune description disponible.') ?></p>

			<?php if ($stock > 0): ?>
				<form class="ajout-panier-form" method="post" action="/panier/ajouter" data-anti-double>
					<?= Csrf::champ() ?>
					<input type="hidden" name="product_id" value="<?= (int) $produit['id'] ?>">
					<div class="catalogue-champ">
						<label for="quantite">Quantité</label>
						<input id="quantite" name="quantite" type="number" min="1" max="<?= (int) $max_quantite ?>" value="1" required>
					</div>
					<button class="boutique-bouton" type="submit">Ajouter au panier</button>
				</form>
				<p class="aide-quantite">Maximum <?= (int) min($stock, $max_quantite) ?> par commande pour ce produit.</p>
			<?php else: ?>
				<button class="boutique-bouton" type="button" disabled>Indisponible pour le moment</button>
			<?php endif; ?>

			<div class="infos-livraison">
				<p><strong>Livraison à domicile</strong><span><?= e(montant($frais_livraison)) ?> dans Antananarivo</span></p>
				<p><strong>Retrait en magasin</strong><span>Gratuit</span></p>
			</div>
		</div>
	</section>

	<?php if ($similaires !== []): ?>
		<section class="boutique-section" aria-labelledby="titre-similaires">
			<div class="boutique-section-titre">
				<p class="boutique-surtitre">À découvrir</p>
				<h2 id="titre-similaires">Dans le même rayon</h2>
			</div>
			<div class="grille-produits">
				<?php foreach ($similaires as $produit): ?>
					<?php require __DIR__ . '/_carte_produit.php'; ?>
				<?php endforeach; ?>
			</div>
		</section>
	<?php endif; ?>
</div>
