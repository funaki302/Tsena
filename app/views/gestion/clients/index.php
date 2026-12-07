<?php
/**
 * Vue : gestion/clients/index — maquette design/Clients.dc.html
 * Phase 9.3 du TO-DO — responsable : A — ETU004169
 *
 * Variables : $clients, $filtres (q, ville, compte), $tri, $sens, $query (paramètres actuels de l'URL),
 *             $pagination (app\utils\Pagination), $villes
 */
use app\models\CustomerModel;

/** Colonnes numériques et dates : premier clic = du plus grand au plus petit. */
$sensParDefaut = ['nb_commandes' => 'desc', 'total_achats' => 'desc', 'created_at' => 'desc'];

/** En-tête triable : lien qui garde les filtres, inverse le sens si la colonne est déjà triée, revient en page 1. */
$entete = function (string $cle, string $libelle, string $classe = '') use ($tri, $sens, $query, $pagination, $sensParDefaut) {
	$actif   = $tri === $cle;
	$nouveau = $actif ? ($sens === 'asc' ? 'desc' : 'asc') : ($sensParDefaut[$cle] ?? 'asc');
	$lien    = $pagination->lien(1, ['tri' => $cle, 'sens' => $nouveau] + $query, '/gestion/clients');
	$ariaSort = $actif ? ($sens === 'asc' ? 'ascending' : 'descending') : null;
	?>
	<th scope="col"<?= $classe ? ' class="' . e($classe) . '"' : '' ?><?= $ariaSort ? ' aria-sort="' . $ariaSort . '"' : '' ?>>
		<a class="tri<?= $actif ? ' tri-actif' : '' ?>" href="<?= e($lien) ?>">
			<?= e($libelle) ?>
			<span aria-hidden="true"><?= $actif ? ($sens === 'asc' ? '▲' : '▼') : '▲▼' ?></span>
			<span class="visuellement-cache"><?= $actif ? ($sens === 'asc' ? '(tri croissant, cliquer pour inverser)' : '(tri décroissant, cliquer pour inverser)') : '(cliquer pour trier)' ?></span>
		</a>
	</th>
	<?php
};

$iconeWeb = 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18';
$iconeTel = 'M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z';
$filtresActifs = $filtres['q'] !== '' || $filtres['ville'] !== '' || $filtres['compte'] !== '';
?>
<div class="gestion">
	<div class="gestion-entete">
		<div class="titre-page">
			<?php include __DIR__ . '/../../layout/breadcrumb.php'; ?>
			<h1>Clients</h1>
		</div>
		<a class="bouton-principal" href="/gestion/clients/nouveau"><span aria-hidden="true">+</span>Nouveau client</a>
	</div>
	<?php include __DIR__ . '/../../layout/flash.php'; ?>

	<!-- Filtres en GET : ils sont dans l'URL (F5, favori, lien partagé, bouton Retour gardent tout). -->
	<form class="filtres" method="get" action="/gestion/clients" aria-label="Filtres">
		<div class="filtre filtre-large">
			<label for="q">Nom, téléphone ou e-mail</label>
			<input id="q" name="q" type="search" value="<?= e($filtres['q']) ?>" placeholder="Ex. Rakoto ou 034…" maxlength="100">
		</div>
		<div class="filtre">
			<label for="ville">Ville</label>
			<select id="ville" name="ville">
				<option value="">Toutes</option>
				<?php foreach ($villes as $ville): ?>
					<option value="<?= e($ville) ?>"<?= $filtres['ville'] === $ville ? ' selected' : '' ?>><?= e($ville) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<fieldset class="filtre">
			<legend>Compte en ligne</legend>
			<div class="segments">
				<?php foreach (['' => 'Tous', 'avec' => 'Avec', 'sans' => 'Sans'] as $valeur => $libelle): ?>
					<label><input type="radio" name="compte" value="<?= e($valeur) ?>"<?= $filtres['compte'] === $valeur ? ' checked' : '' ?>><?= e($libelle) ?></label>
				<?php endforeach; ?>
			</div>
		</fieldset>
		<?php if ($tri !== CustomerModel::TRI_DEFAUT || $sens !== 'asc'): ?>
			<input type="hidden" name="tri" value="<?= e($tri) ?>">
			<input type="hidden" name="sens" value="<?= e($sens) ?>">
		<?php endif; ?>
		<div class="filtres-actions">
			<button type="submit" class="bouton-noir">Filtrer</button>
			<a href="/gestion/clients">Réinitialiser</a>
		</div>
	</form>

	<section class="carte" aria-label="Liste des clients">
		<?php if ($clients === []): ?>
			<div class="liste-vide">
				<?php if ($filtresActifs): ?>
					<p><strong>Aucun client ne correspond à ces filtres.</strong></p>
					<p><a href="/gestion/clients">Réinitialiser les filtres</a></p>
				<?php else: ?>
					<p><strong>Aucun client pour l'instant.</strong></p>
					<p><a href="/gestion/clients/nouveau">Créer la première fiche client</a></p>
				<?php endif; ?>
			</div>
		<?php else: ?>
			<div class="defilement">
				<table class="tableau">
					<thead>
						<tr>
							<?php $entete('nom', 'Client'); ?>
							<th scope="col">Téléphone</th>
							<th scope="col">Quartier</th>
							<th scope="col">Compte</th>
							<?php $entete('nb_commandes', 'Commandes', 'nombre'); ?>
							<?php $entete('total_achats', 'Total des achats', 'nombre'); ?>
							<th scope="col"><span class="visuellement-cache">Action</span></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($clients as $c): ?>
							<?php $nom = $c['prenom'] . ' ' . $c['nom']; ?>
							<tr>
								<td>
									<span class="client">
										<span class="initiales" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($c['prenom'], 0, 1) . mb_substr($c['nom'], 0, 1))) ?></span>
										<span class="client-nom">
											<span><?= e($nom) ?></span>
											<small><?= e($c['email'] ?: '—') ?></small>
										</span>
									</span>
								</td>
								<td class="sans-retour"><?= e($c['telephone']) ?></td>
								<td class="doux"><?= e($c['quartier'] ?: '—') ?></td>
								<td>
									<?php $avecCompte = $c['user_id'] !== null; ?>
									<span class="badge-compte <?= $avecCompte ? 'badge-web' : 'badge-tel' ?>">
										<svg aria-hidden="true" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="<?= $avecCompte ? $iconeWeb : $iconeTel ?>"></path></svg>
										<?= $avecCompte ? 'Compte en ligne' : 'Sans compte (téléphone)' ?>
									</span>
								</td>
								<td class="nombre"><?= (int) $c['nb_commandes'] ?></td>
								<td class="nombre fort sans-retour"><?= (int) $c['nb_commandes'] > 0 ? e(montant($c['total_achats'])) : '—' ?></td>
								<td class="nombre">
									<a class="lien-fort" href="/gestion/clients/<?= (int) $c['id'] ?>">Voir la fiche<span class="visuellement-cache"> de <?= e($nom) ?></span></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>

		<?php if ($pagination->total() > 0): ?>
			<div class="pied-liste">
				<span><?= $pagination->premier() ?>–<?= $pagination->dernier() ?> sur <?= $pagination->total() ?> client<?= $pagination->total() > 1 ? 's' : '' ?></span>
				<?php if ($pagination->nbPages() > 1): ?>
					<nav class="pagination" aria-label="Pagination">
						<?php if ($pagination->aPrecedente()): ?>
							<a href="<?= e($pagination->lien($pagination->page() - 1, $query, '/gestion/clients')) ?>">← Précédent</a>
						<?php endif; ?>
						<?php foreach ($pagination->pages() as $p): ?>
							<?php if ($p === null): ?>
								<span aria-hidden="true">…</span>
							<?php elseif ($p === $pagination->page()): ?>
								<a href="<?= e($pagination->lien($p, $query, '/gestion/clients')) ?>" aria-current="page"><?= $p ?></a>
							<?php else: ?>
								<a href="<?= e($pagination->lien($p, $query, '/gestion/clients')) ?>"><span class="visuellement-cache">Page </span><?= $p ?></a>
							<?php endif; ?>
						<?php endforeach; ?>
						<?php if ($pagination->aSuivante()): ?>
							<a href="<?= e($pagination->lien($pagination->page() + 1, $query, '/gestion/clients')) ?>">Suivant →</a>
						<?php endif; ?>
					</nav>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</section>
</div>
