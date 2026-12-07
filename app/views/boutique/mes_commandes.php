<div class="page-boutique page-commandes-client">
	<?php include __DIR__ . '/../layout/breadcrumb.php'; ?>
	<header class="commande-titre">
		<div>
			<p class="catalogue-compte">Suivez l’avancement de vos achats</p>
			<h1>Mes commandes</h1>
		</div>
		<a class="boutique-bouton-secondaire" href="/catalogue">Découvrir le catalogue</a>
	</header>

	<nav class="commande-filtres" aria-label="Filtrer par statut">
		<?php
		$filtresStatut = [
			''         => 'Toutes',
			'en_cours' => 'En cours',
			'livree'   => 'Livrées',
			'annulee'  => 'Annulées',
		];
		?>
		<?php foreach ($filtresStatut as $valeur => $libelle): ?>
			<a href="<?= $valeur === '' ? '/mes-commandes' : '/mes-commandes?' . e(http_build_query(['statut' => $valeur])) ?>"<?= $statut === $valeur ? ' aria-current="page"' : '' ?>><?= e($libelle) ?></a>
		<?php endforeach; ?>
	</nav>

	<?php if ($commandes === []): ?>
		<section class="panier-vide">
			<h2>Aucune commande ne correspond à ce filtre.</h2>
			<p>Vos commandes apparaîtront ici après validation de votre panier.</p>
			<a class="boutique-bouton" href="/catalogue">Découvrir le catalogue</a>
		</section>
	<?php else: ?>
		<div class="panier-table-defilement commandes-table-defilement">
			<table class="commandes-table">
				<thead>
					<tr>
						<th scope="col">N° de commande</th>
						<th scope="col">Date</th>
						<th scope="col">Réception</th>
						<th scope="col" class="nombre">Total</th>
						<th scope="col">Statut</th>
						<th scope="col"><span class="visuellement-cache">Action</span></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($commandes as $commande): ?>
						<?php [$libelle, $classe] = statut_commande((string) $commande['statut']); ?>
						<tr>
							<td><a class="commande-numero" href="/mes-commandes/<?= (int) $commande['id'] ?>"><?= e($commande['numero']) ?></a></td>
							<td><?= e(date_fr((string) $commande['created_at'])) ?></td>
							<td><?= $commande['mode_reception'] === 'livraison' ? 'Livraison' : 'Retrait en magasin' ?></td>
							<td class="nombre"><?= e(montant($commande['total'])) ?></td>
							<td><span class="badge-statut <?= e($classe) ?>"><?= e($libelle) ?></span></td>
							<td><a class="lien-fort" href="/mes-commandes/<?= (int) $commande['id'] ?>">Voir le détail</a></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>

	<?php if ($pagination->total() > 0 && $pagination->nbPages() > 1): ?>
		<div class="pied-liste">
			<span><?= $pagination->premier() ?>–<?= $pagination->dernier() ?> sur <?= $pagination->total() ?> commande<?= $pagination->total() === 1 ? '' : 's' ?></span>
			<nav class="pagination" aria-label="Pagination">
				<?php if ($pagination->aPrecedente()): ?>
					<a href="<?= e($pagination->lien($pagination->page() - 1, $query, '/mes-commandes')) ?>">← Précédent</a>
				<?php endif; ?>
				<?php foreach ($pagination->pages() as $page): ?>
					<?php if ($page === null): ?>
						<span class="pagination-ellipsis" aria-hidden="true">…</span>
					<?php else: ?>
						<a href="<?= e($pagination->lien($page, $query, '/mes-commandes')) ?>"<?= $page === $pagination->page() ? ' aria-current="page"' : '' ?>><?= $page ?></a>
					<?php endif; ?>
				<?php endforeach; ?>
				<?php if ($pagination->aSuivante()): ?>
					<a href="<?= e($pagination->lien($pagination->page() + 1, $query, '/mes-commandes')) ?>">Suivant →</a>
				<?php endif; ?>
			</nav>
		</div>
	<?php endif; ?>
</div>
