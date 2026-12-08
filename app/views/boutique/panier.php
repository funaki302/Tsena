<?php
use app\models\ProductModel;
use app\utils\Csrf;
?>
<div class="page-boutique page-panier">
	<?php include __DIR__ . '/../layout/breadcrumb.php'; ?>
	<h1>Mon panier <span>(<?= (int) $nb_articles ?> article<?= $nb_articles === 1 ? '' : 's' ?>)</span></h1>

	<?php if ($lignes === []): ?>
		<section class="panier-vide">
			<h2>Votre panier est vide.</h2>
			<p>Parcourez le catalogue et ajoutez les produits dont vous avez besoin.</p>
			<a class="boutique-bouton" href="/catalogue">Découvrir le catalogue</a>
		</section>
	<?php else: ?>
		<div class="panier-corps">
			<section class="panier-articles" aria-label="Articles du panier">
				<div class="panier-table-defilement">
					<table class="panier-table">
						<thead>
							<tr>
								<th scope="col">Produit</th>
								<th scope="col">Prix unitaire</th>
								<th scope="col">Quantité</th>
								<th scope="col">Sous-total</th>
								<th scope="col"><span class="visuellement-cache">Retirer</span></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($lignes as $ligne): ?>
								<?php $unite = ProductModel::UNITES[$ligne['unite']] ?? $ligne['unite']; ?>
								<tr>
									<td>
										<div class="panier-produit">
											<?php if ($ligne['image_url'] !== null): ?>
												<img src="<?= e($ligne['image_url']) ?>" alt="">
											<?php else: ?>
												<span class="panier-image-defaut" aria-hidden="true">T</span>
											<?php endif; ?>
											<div>
												<a href="/produit/<?= (int) $ligne['id'] ?>"><?= e($ligne['nom']) ?></a>
												<small><?= e($ligne['categorie_nom']) ?></small>
											</div>
										</div>
									</td>
									<td><?= e(montant($ligne['prix'])) ?> <small>/ <?= e(mb_strtolower($unite)) ?></small></td>
									<td>
										<div class="panier-quantite-controles">
											<form method="post" action="/panier/modifier" data-anti-double>
												<?= Csrf::champ() ?>
												<input type="hidden" name="product_id" value="<?= (int) $ligne['id'] ?>">
												<input type="hidden" name="variation" value="-1">
												<button class="panier-quantite-bouton" type="submit" aria-label="Diminuer la quantité de <?= e($ligne['nom']) ?>">−</button>
											</form>
											<output class="panier-quantite-valeur" aria-label="Quantité de <?= e($ligne['nom']) ?>"><?= (int) $ligne['quantite'] ?></output>
											<form method="post" action="/panier/modifier" data-anti-double>
												<?= Csrf::champ() ?>
												<input type="hidden" name="product_id" value="<?= (int) $ligne['id'] ?>">
												<input type="hidden" name="variation" value="1">
												<button class="panier-quantite-bouton" type="submit"
													aria-label="Augmenter la quantité de <?= e($ligne['nom']) ?>"
													<?= (int) $ligne['quantite'] >= min($max_par_ligne, (int) $ligne['stock']) ? 'disabled' : '' ?>>+</button>
											</form>
										</div>
									</td>
									<td class="panier-sous-total"><?= e(montant($ligne['sous_total'])) ?></td>
									<td>
										<form method="post" action="/panier/retirer" data-anti-double>
											<?= Csrf::champ() ?>
											<input type="hidden" name="product_id" value="<?= (int) $ligne['id'] ?>">
											<button class="panier-retirer" type="submit" aria-label="Retirer <?= e($ligne['nom']) ?> du panier">×</button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<div class="panier-actions">
					<a class="boutique-bouton-secondaire" href="/catalogue">← Continuer mes achats</a>
					<form method="post" action="/panier/vider" data-confirmer="Voulez-vous vraiment vider le panier ?" data-anti-double>
						<?= Csrf::champ() ?>
						<button class="panier-vider" type="submit">Vider le panier</button>
					</form>
				</div>
			</section>

			<aside class="panier-resume" aria-labelledby="titre-total">
				<h2 id="titre-total">Total du panier</h2>
				<p><span>Sous-total</span><strong><?= e(montant($sous_total)) ?></strong></p>
				<p><span>Livraison</span><strong><?= e(montant($frais_livraison)) ?> ou retrait gratuit</strong></p>
				<p class="panier-total"><span>Total estimé</span><strong><?= e(montant($total_estime)) ?></strong></p>
				<?php if (!$commande_possible): ?>
					<button class="boutique-bouton" type="button" disabled>Commander</button>
					<p class="panier-message-minimum">Il manque <?= e(montant($reste_minimum)) ?> pour atteindre le minimum de commande de <?= e(montant($minimum_commande)) ?>.</p>
				<?php else: ?>
					<a class="boutique-bouton" href="/commander">Commander</a>
				<?php endif; ?>
				<p class="panier-note">Les prix affichés sont ceux du jour. Le montant de livraison définitif dépendra du mode de réception choisi.</p>
			</aside>
		</div>
	<?php endif; ?>
</div>
