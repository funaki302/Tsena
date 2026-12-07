<?php
use app\models\ProductModel;
?>
<div class="accueil-boutique">
	<section class="accueil-hero" aria-label="Bienvenue">
		<nav class="accueil-rayons" aria-label="Rayons">
			<?php foreach ($categories as $categorie): ?>
				<a href="/catalogue?categorie=<?= (int) $categorie['id'] ?>">
					<?= e($categorie['nom']) ?>
					<span><?= (int) $categorie['nb_produits'] ?></span>
				</a>
			<?php endforeach; ?>
		</nav>
		<div class="accueil-banniere">
			<p class="accueil-surtitre">Votre supérette de quartier, à Antananarivo</p>
			<h1>Vos courses du quotidien, livrées ou prêtes à retirer</h1>
			<p>Riz, huile, produits frais, hygiène : remplissez votre panier en quelques minutes, on prépare tout en magasin.</p>
			<a class="boutique-bouton" href="/catalogue">Découvrir le catalogue</a>
		</div>
	</section>

	<section class="boutique-section" aria-labelledby="titre-rayons">
		<div class="boutique-section-titre">
			<p class="boutique-surtitre">Rayons</p>
			<h2 id="titre-rayons">Parcourir par catégorie</h2>
		</div>
		<div class="grille-categories">
			<?php foreach ($categories as $categorie): ?>
				<a class="carte-categorie" href="/catalogue?categorie=<?= (int) $categorie['id'] ?>">
					<span aria-hidden="true"><?= e(mb_strtoupper(mb_substr($categorie['nom'], 0, 1))) ?></span>
					<strong><?= e($categorie['nom']) ?></strong>
					<small><?= (int) $categorie['nb_produits'] ?> produit<?= (int) $categorie['nb_produits'] === 1 ? '' : 's' ?></small>
				</a>
			<?php endforeach; ?>
		</div>
	</section>

	<section class="boutique-section" aria-labelledby="titre-nouveautes">
		<div class="boutique-section-entete">
			<div class="boutique-section-titre">
				<p class="boutique-surtitre">Nouveautés</p>
				<h2 id="titre-nouveautes">Arrivés récemment</h2>
			</div>
			<a class="boutique-lien" href="/catalogue">Voir tout le catalogue</a>
		</div>
		<?php if ($produits === []): ?>
			<p class="boutique-liste-vide">Aucun produit n’est disponible pour le moment.</p>
		<?php else: ?>
			<div class="grille-produits">
				<?php foreach ($produits as $produit): ?>
					<?php require __DIR__ . '/_carte_produit.php'; ?>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</section>

	<section class="boutique-services" aria-label="Nos services">
		<div><strong>Livraison à domicile</strong><span>Dans Antananarivo</span></div>
		<div><strong>Retrait en magasin</strong><span>Gratuit</span></div>
		<div><strong>Panier visiteur</strong><span>Retrouvez votre panier à votre prochaine visite</span></div>
	</section>
</div>
