<?php
use app\models\ProductModel;
use app\utils\Csrf;
$uniteCarte = ProductModel::UNITES[$produit['unite']] ?? $produit['unite'];
$stockCarte = (int) $produit['stock'];
$seuilCarte = (int) $produit['seuil_alerte'];
?>
<article class="carte-produit">
	<div class="carte-produit-visuel">
		<?php if ($stockCarte === 0): ?>
			<span class="carte-produit-badge badge-rupture">Rupture de stock</span>
		<?php elseif ($stockCarte <= $seuilCarte): ?>
			<span class="carte-produit-badge badge-stock-faible">Plus que <?= $stockCarte ?> en stock</span>
		<?php endif; ?>
		<a class="carte-produit-image" href="/produit/<?= (int) $produit['id'] ?>" aria-label="Voir <?= e($produit['nom']) ?>">
			<?php if ($produit['image_url'] !== null): ?>
				<img src="<?= e($produit['image_url']) ?>" alt="">
			<?php else: ?>
				<svg aria-hidden="true" viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
					<path d="M20 12h24l5 9v31a4 4 0 0 1-4 4H19a4 4 0 0 1-4-4V21z"></path>
					<path d="M15 21h34M25 34h14M25 41h14"></path>
				</svg>
			<?php endif; ?>
		</a>
		<?php if ($stockCarte > 0): ?>
			<form class="carte-produit-ajout" method="post" action="/panier/ajouter" data-anti-double>
				<?= Csrf::champ() ?>
				<input type="hidden" name="product_id" value="<?= (int) $produit['id'] ?>">
				<input type="hidden" name="quantite" value="1">
				<button type="submit">
					<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6.2"></path><circle cx="10" cy="20.5" r="1.2"></circle><circle cx="17" cy="20.5" r="1.2"></circle></svg>
					Ajouter au panier
				</button>
			</form>
		<?php else: ?>
			<button class="carte-produit-indisponible" type="button" disabled>Indisponible pour le moment</button>
		<?php endif; ?>
	</div>
	<div class="carte-produit-infos">
		<span class="carte-produit-categorie"><?= e($produit['categorie_nom'] ?? '') ?></span>
		<a class="carte-produit-nom" href="/produit/<?= (int) $produit['id'] ?>"><?= e($produit['nom']) ?></a>
		<p class="carte-produit-prix"><strong><?= e(montant($produit['prix'])) ?></strong><span>/ <?= e(mb_strtolower($uniteCarte)) ?></span></p>
	</div>
</article>
