<?php
/**
 * Vue : admin/journal/index — maquette design/Journal.dc.html (lecture seule)
 * Phase 15.3 du TO-DO — responsable : A — ETU004169
 *
 * Variables : $lignes, $auteurs (id => nom), $query (filtres actuels), $pagination
 */
use app\models\AuditLogModel;
?>
<div class="gestion">
	<div class="titre-page">
		<?php include __DIR__ . '/../../layout/breadcrumb.php'; ?>
		<h1>Journal des actions</h1>
		<p class="chapo-page">Qui a fait quoi, et quand : suppressions, restaurations, annulations, changements de rôle et ajustements de stock. Lecture seule.</p>
	</div>

<?php include __DIR__ . '/../../layout/flash.php'; ?>

	<form class="filtres" method="get" action="/admin/journal" aria-label="Filtres">
		<div class="filtre">
			<label for="user">Utilisateur</label>
			<select id="user" name="user">
				<option value="">Tous</option>
				<?php foreach ($auteurs as $id => $nom): ?>
					<option value="<?= (int) $id ?>"<?= ($query['user'] ?? null) === $id ? ' selected' : '' ?>><?= e($nom) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="filtre">
			<label for="action">Action</label>
			<select id="action" name="action">
				<option value="">Toutes</option>
				<?php foreach (AuditLogModel::ACTIONS as $cle => [$libelle]): ?>
					<option value="<?= e($cle) ?>"<?= ($query['action'] ?? '') === $cle ? ' selected' : '' ?>><?= e($libelle) ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div class="filtre filtre-date"><label for="du">Du</label><input id="du" name="du" type="date" value="<?= e($query['du'] ?? '') ?>"></div>
		<div class="filtre filtre-date"><label for="au">Au</label><input id="au" name="au" type="date" value="<?= e($query['au'] ?? '') ?>"></div>
		<div class="filtres-actions">
			<button type="submit" class="bouton-noir">Filtrer</button>
			<a href="/admin/journal">Réinitialiser</a>
		</div>
	</form>

	<section class="carte" aria-label="Entrées du journal">
		<?php if ($lignes === []): ?>
			<div class="liste-vide">
				<?php if ($query !== []): ?>
					<p><strong>Aucune action ne correspond à ces filtres.</strong></p>
					<p><a href="/admin/journal">Réinitialiser les filtres</a></p>
				<?php else: ?>
					<p><strong>Le journal est vide.</strong></p>
					<p>Les suppressions, restaurations et changements de rôle apparaîtront ici.</p>
				<?php endif; ?>
			</div>
		<?php else: ?>
			<div class="defilement">
				<table class="tableau tableau-journal tableau-haut">
					<thead>
						<tr>
							<th scope="col" aria-sort="descending">Date <span aria-hidden="true">▼</span></th>
							<th scope="col">Utilisateur</th>
							<th scope="col">Action</th>
							<th scope="col">Élément</th>
							<th scope="col">Détails</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($lignes as $l): ?>
							<?php [$libelle, $classe] = AuditLogModel::ACTIONS[$l['action']] ?? [$l['action'], 'action-desactivation']; ?>
							<tr>
								<td class="sans-retour doux"><?= e(date_fr($l['created_at'], true)) ?></td>
								<td class="sans-retour"><?= e($l['auteur']) ?></td>
								<td><span class="badge-statut <?= e($classe) ?>"><svg aria-hidden="true" width="8" height="8" viewBox="0 0 8 8"><circle cx="4" cy="4" r="4" fill="currentColor"></circle></svg><?= e($libelle) ?></span></td>
								<td>
									<?php $typeCible = AuditLogModel::TABLES[$l['table_cible']] ?? $l['table_cible']; ?>
									<?php if ($l['cible_id'] === null): ?>
										<span class="client-nom"><span>E-mail sans compte</span><small>Aucun <?= e(mb_strtolower($typeCible)) ?> visé</small></span>
									<?php else: ?>
									<span class="client-nom">
										<span><?= e($l['cible_nom'] ?? ($typeCible . ' supprimé')) ?></span>
										<small><?= e($typeCible) ?> <?= $l['cible_ref'] !== null ? e($l['cible_ref']) : 'n° ' . (int) $l['cible_id'] ?></small>
									</span>
									<?php endif; ?>
								</td>
								<td class="doux"><?= e($l['details'] ?? '') ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>

		<?php if ($pagination->total() > 0): ?>
			<div class="pied-liste">
				<span><?= $pagination->premier() ?>–<?= $pagination->dernier() ?> sur <?= $pagination->total() ?> action<?= $pagination->total() > 1 ? 's' : '' ?></span>
				<?php if ($pagination->nbPages() > 1): ?>
					<nav class="pagination" aria-label="Pagination">
						<?php if ($pagination->aPrecedente()): ?><a href="<?= e($pagination->lien($pagination->page() - 1, $query, '/admin/journal')) ?>">← Précédent</a><?php endif; ?>
						<?php foreach ($pagination->pages() as $p): ?>
							<?php if ($p === null): ?>
								<span aria-hidden="true">…</span>
							<?php else: ?>
								<a href="<?= e($pagination->lien($p, $query, '/admin/journal')) ?>"<?= $p === $pagination->page() ? ' aria-current="page"' : '' ?>><?= $p ?></a>
							<?php endif; ?>
						<?php endforeach; ?>
						<?php if ($pagination->aSuivante()): ?><a href="<?= e($pagination->lien($pagination->page() + 1, $query, '/admin/journal')) ?>">Suivant →</a><?php endif; ?>
					</nav>
				<?php endif; ?>
			</div>
		<?php endif; ?>
	</section>
</div>
