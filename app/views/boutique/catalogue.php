<div class="page-boutique">
	<?php include __DIR__ . '/../layout/breadcrumb.php'; ?>
	<div class="catalogue-entete">
		<div>
			<h1><?= e($categorie['nom'] ?? 'Catalogue') ?></h1>
			<p class="catalogue-compte">
				<?php if ($pagination->total() === 0): ?>
					Aucun produit
				<?php else: ?>
					<?= $pagination->premier() ?>–<?= $pagination->dernier() ?> sur <?= $pagination->total() ?> produit<?= $pagination->total() === 1 ? '' : 's' ?>
				<?php endif; ?>
			</p>
		</div>
		<form class="catalogue-tri" method="get" action="/catalogue">
			<?php foreach (['q', 'categorie', 'prix_max', 'dispo'] as $nom): ?>
				<?php if ($filtres[$nom] !== ''): ?>
					<input type="hidden" name="<?= e($nom) ?>" value="<?= e($filtres[$nom]) ?>">
				<?php endif; ?>
			<?php endforeach; ?>
			<label for="tri">Trier par</label>
			<select id="tri" name="tri">
				<option value="nouveaute"<?= $tri === 'nouveaute' ? ' selected' : '' ?>>Nouveautés</option>
				<option value="prix_asc"<?= $tri === 'prix_asc' ? ' selected' : '' ?>>Prix croissant</option>
				<option value="prix_desc"<?= $tri === 'prix_desc' ? ' selected' : '' ?>>Prix décroissant</option>
				<option value="nom"<?= $tri === 'nom' ? ' selected' : '' ?>>Nom (A → Z)</option>
			</select>
			<button class="boutique-bouton-secondaire" type="submit">Trier</button>
		</form>
	</div>

	<div class="catalogue-corps">
		<form class="catalogue-filtres" method="get" action="/catalogue" aria-label="Filtres du catalogue">
			<input type="hidden" name="tri" value="<?= e($tri) ?>">
			<div class="catalogue-champ">
				<label for="catalogue-q">Rechercher</label>
				<input id="catalogue-q" name="q" type="search" maxlength="100" value="<?= e($filtres['q']) ?>" placeholder="Nom ou référence">
			</div>
			<div class="catalogue-champ">
				<label for="catalogue-categorie">Catégorie</label>
				<select id="catalogue-categorie" name="categorie">
					<option value="">Toutes les catégories</option>
					<?php foreach ($categories as $option): ?>
						<option value="<?= (int) $option['id'] ?>"<?= (string) $option['id'] === $filtres['categorie'] ? ' selected' : '' ?>>
							<?= e($option['nom']) ?>
						</option>
					<?php endforeach; ?>
				</select>
			</div>
			<div class="catalogue-champ">
				<label for="catalogue-prix">Prix maximum (Ar)</label>
				<input id="catalogue-prix" name="prix_max" type="number" min="0" step="500" value="<?= e($filtres['prix_max']) ?>" placeholder="Ex. 10 000">
			</div>
			<label class="catalogue-case">
				<input type="checkbox" name="dispo" value="1"<?= $filtres['dispo'] === '1' ? ' checked' : '' ?>>
				En stock uniquement
			</label>
			<div class="catalogue-actions">
				<button class="boutique-bouton" type="submit">Appliquer les filtres</button>
				<a href="/catalogue">Réinitialiser</a>
			</div>
		</form>

		<section class="catalogue-resultats" aria-label="Produits">
			<?php if ($produits === []): ?>
				<div class="boutique-liste-vide">
					<h2>Aucun produit ne correspond<?= $filtres['q'] !== '' ? ' à « ' . e($filtres['q']) . ' »' : ' à vos critères' ?>.</h2>
					<a class="boutique-bouton-secondaire" href="/catalogue">Voir tout le catalogue</a>
				</div>
			<?php else: ?>
				<div class="grille-produits">
					<?php foreach ($produits as $produit): ?>
						<?php require __DIR__ . '/_carte_produit.php'; ?>
					<?php endforeach; ?>
				</div>
				<?php if ($pagination->nbPages() > 1): ?>
					<nav class="pagination-boutique" aria-label="Pagination">
						<?php if ($pagination->aPrecedente()): ?>
							<a href="<?= e($pagination->lien($pagination->page() - 1, $query, '/catalogue')) ?>">← Précédent</a>
						<?php else: ?>
							<span aria-disabled="true">← Précédent</span>
						<?php endif; ?>
						<?php foreach ($pagination->pages() as $page): ?>
							<?php if ($page === null): ?>
								<span aria-hidden="true">…</span>
							<?php else: ?>
								<a href="<?= e($pagination->lien($page, $query, '/catalogue')) ?>"<?= $page === $pagination->page() ? ' aria-current="page"' : '' ?>><?= $page ?></a>
							<?php endif; ?>
						<?php endforeach; ?>
						<?php if ($pagination->aSuivante()): ?>
							<a href="<?= e($pagination->lien($pagination->page() + 1, $query, '/catalogue')) ?>">Suivant →</a>
						<?php else: ?>
							<span aria-disabled="true">Suivant →</span>
						<?php endif; ?>
					</nav>
				<?php endif; ?>
			<?php endif; ?>
		</section>
	</div>
</div>
