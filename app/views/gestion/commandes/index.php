<?php
use app\models\OrderModel;

$sensParDefaut = ['date' => 'desc', 'total' => 'desc'];
$entete = function (string $cle, string $libelle) use ($tri, $sens, $query, $pagination, $sensParDefaut) {
	$actif = $tri === $cle;
	$nouveauSens = $actif ? ($sens === 'asc' ? 'desc' : 'asc') : ($sensParDefaut[$cle] ?? 'asc');
	$lien = $pagination->lien(1, ['tri' => $cle, 'sens' => $nouveauSens] + $query, '/gestion/commandes');
	$ariaSort = $actif ? ($sens === 'asc' ? 'ascending' : 'descending') : null;
	?>
	<th scope="col"<?= $ariaSort ? ' aria-sort="' . $ariaSort . '"' : '' ?>>
		<a class="tri<?= $actif ? ' tri-actif' : '' ?>" href="<?= e($lien) ?>">
			<?= e($libelle) ?><span aria-hidden="true"><?= $actif ? ($sens === 'asc' ? '▲' : '▼') : '▲▼' ?></span>
		</a>
	</th>
	<?php
};
?>
<div class="gestion">
	<div class="gestion-entete">
		<div class="titre-page">
			<?php include __DIR__ . '/../../layout/breadcrumb.php'; ?>
			<h1>Commandes</h1>
		</div>
	</div>

	<?php if ($erreurs !== []): ?>
		<div class="flash flash-erreur" role="alert">
			<?php foreach ($erreurs as $erreur): ?><p><?= e($erreur) ?></p><?php endforeach; ?>
		</div>
	<?php endif; ?>

	<form class="filtres" method="get" action="/gestion/commandes" aria-label="Filtres des commandes">
		<div class="filtre filtre-large">
			<label for="q">N° de commande ou nom du client</label>
			<input id="q" name="q" type="search" value="<?= e($filtres['q']) ?>" maxlength="100" placeholder="Ex. CMD-2026-000042 ou Rakoto">
		</div>
		<div class="filtre">
			<label for="statut">Statut</label>
			<select id="statut" name="statut">
				<option value="">Tous</option>
				<option value="a_traiter"<?= $filtres['statut'] === 'a_traiter' ? ' selected' : '' ?>>À traiter</option>
				<option value="en_retard"<?= $filtres['statut'] === 'en_retard' ? ' selected' : '' ?>>En retard (en attente depuis plus de 24 h)</option>
				<?php foreach (OrderModel::STATUTS as $statut): ?>
					<option value="<?= e($statut) ?>"<?= $filtres['statut'] === $statut ? ' selected' : '' ?>><?= e(OrderModel::LIBELLES_STATUTS[$statut]) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="filtre">
			<label for="mode_reception">Réception</label>
			<select id="mode_reception" name="mode_reception">
				<option value="">Toutes</option>
				<option value="livraison"<?= $filtres['mode_reception'] === 'livraison' ? ' selected' : '' ?>>Livraison</option>
				<option value="retrait"<?= $filtres['mode_reception'] === 'retrait' ? ' selected' : '' ?>>Retrait</option>
			</select>
		</div>
		<div class="filtre">
			<label for="date_debut">Du</label>
			<input id="date_debut" name="date_debut" type="date" value="<?= e($filtres['date_debut']) ?>">
		</div>
		<div class="filtre">
			<label for="date_fin">Au</label>
			<input id="date_fin" name="date_fin" type="date" value="<?= e($filtres['date_fin']) ?>">
		</div>
		<?php if ($tri !== OrderModel::TRI_DEFAUT || $sens !== 'desc'): ?>
			<input type="hidden" name="tri" value="<?= e($tri) ?>">
			<input type="hidden" name="sens" value="<?= e($sens) ?>">
		<?php endif; ?>
		<div class="filtres-actions">
			<button class="bouton-noir" type="submit">Filtrer</button>
			<a href="/gestion/commandes">Réinitialiser</a>
		</div>
	</form>

	<section class="carte" aria-label="Liste des commandes">
		<?php if ($commandes === []): ?>
			<div class="liste-vide">
				<p><strong>Aucune commande ne correspond à ces filtres.</strong></p>
				<p><a href="/gestion/commandes">Réinitialiser les filtres</a></p>
			</div>
		<?php else: ?>
			<div class="defilement">
				<table class="tableau commandes-gestion-table">
					<thead>
						<tr>
							<?php $entete('numero', 'N°'); ?>
							<?php $entete('date', 'Date'); ?>
							<?php $entete('client', 'Client'); ?>
							<th scope="col">Réception</th>
							<th scope="col" class="nombre">Articles</th>
							<?php $entete('total', 'Total'); ?>
							<?php $entete('statut', 'Statut'); ?>
							<th scope="col"><span class="visuellement-cache">Action</span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($commandes as $commande): ?>
							<?php [$libelle, $classe] = statut_commande((string) $commande['statut']); ?>
							<tr>
								<td class="mono sans-retour"><?= e($commande['numero']) ?></td>
								<td class="sans-retour"><?= e(date_fr((string) $commande['created_at'], true)) ?></td>
								<td><?= e($commande['client_prenom'] . ' ' . $commande['client_nom']) ?></td>
								<td><?= $commande['mode_reception'] === 'livraison' ? 'Livraison' : 'Retrait' ?></td>
								<td class="nombre"><?= (int) $commande['nb_articles'] ?></td>
								<td class="nombre sans-retour"><?= e(montant($commande['total'])) ?></td>
								<td><span class="badge-statut <?= e($classe) ?>"><?= e($libelle) ?></span></td>
								<td class="nombre"><a class="lien-fort" href="/gestion/commandes/<?= (int) $commande['id'] ?>">Ouvrir</a></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
					<tfoot>
						<tr>
							<th scope="row" colspan="5">Total correspondant aux filtres, hors commandes annulées</th>
							<td class="nombre fort"><?= e(montant($total)) ?></td>
							<td colspan="2"></td>
						</tr>
					</tfoot>
				</table>
			</div>
		<?php endif; ?>

		<?php if ($pagination->total() > 0): ?>
			<div class="pied-liste">
				<span><?= $pagination->premier() ?>–<?= $pagination->dernier() ?> sur <?= $pagination->total() ?> commande<?= $pagination->total() === 1 ? '' : 's' ?></span>
				<?php if ($pagination->nbPages() > 1): ?>
					<nav class="pagination" aria-label="Pagination">
						<?php if ($pagination->aPrecedente()): ?>
							<a href="<?= e($pagination->lien($pagination->page() - 1, $query, '/gestion/commandes')) ?>">← Précédent</a>
						<?php endif; ?>
						<?php foreach ($pagination->pages() as $page): ?>
							<?php if ($page === null): ?>
								<span class="pagination-ellipsis" aria-hidden="true">…</span>
							<?php else: ?>
								<a href="<?= e($pagination->lien($page, $query, '/gestion/commandes')) ?>"<?= $page === $pagination->page() ? ' aria-current="page"' : '' ?>><?= $page ?></a>
							<?php endif; ?>
						<?php endforeach; ?>
						<?php if ($pagination->aSuivante()): ?>
							<a href="<?= e($pagination->lien($pagination->page() + 1, $query, '/gestion/commandes')) ?>">Suivant →</a>
						<?php endif; ?>
					</nav>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</section>
</div>
