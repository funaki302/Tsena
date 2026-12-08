<?php
/**
 * Vue : admin/utilisateurs/index — maquette design/Comptes.dc.html
 * Phase 16 du TO-DO — responsable : A — ETU004169
 *
 * Variables : $comptes (+ derniere_connexion, verrou), $filtres, $query, $pagination, $roles,
 *             $retour (URL actuelle de la liste), $valeurs / $erreurs (formulaire « Créer un compte gestionnaire »)
 */
use app\utils\{Auth, Csrf};

$champ = function (string $nom, string $libelle, string $type = 'text') use ($valeurs, $erreurs) {
	$id = 'nouveau-' . $nom; $erreur = $erreurs[$nom] ?? null;
	?>
	<div class="champ-cadre<?= $erreur ? ' invalide' : '' ?>">
		<label for="<?= e($id) ?>"><?= e($libelle) ?> <span class="obligatoire" aria-hidden="true">*</span></label>
		<input id="<?= e($id) ?>" name="<?= e($nom) ?>" type="<?= e($type) ?>" value="<?= e($valeurs[$nom] ?? '') ?>" autocomplete="off" required maxlength="<?= $type === 'email' ? 190 : 100 ?>"
			<?= $erreur ? ' aria-invalid="true" aria-describedby="' . e($id) . '-erreur"' : '' ?>>
		<?php if ($erreur): ?><p class="erreur-champ" id="<?= e($id) ?>-erreur"><?= e($erreur) ?></p><?php endif; ?>
	</div>
	<?php
};
$filtresActifs = $query !== [];
?>
<div class="gestion">
	<div class="titre-page">
		<?php include __DIR__ . '/../../layout/breadcrumb.php'; ?>
		<h1>Comptes et rôles</h1>
	</div>
	<?php include __DIR__ . '/../../layout/flash.php'; ?>

	<div class="comptes-colonnes">
		<section class="comptes-liste" aria-label="Liste des comptes">
			<form class="filtres-nus" method="get" action="/admin/comptes" aria-label="Filtres">
				<div class="filtre filtre-large"><label for="q">Nom ou e-mail</label><input id="q" name="q" type="search" value="<?= e($filtres['q']) ?>" maxlength="100"></div>
				<div class="filtre filtre-moyen">
					<label for="role">Rôle</label>
					<select id="role" name="role">
						<?php foreach (['' => 'Tous', 'equipe' => 'Équipe (gestion + admin)', 'client' => 'Client', 'gestionnaire' => 'Gestionnaire', 'admin' => 'Administrateur'] as $v => $l): ?>
							<option value="<?= e($v) ?>"<?= $filtres['role'] === $v ? ' selected' : '' ?>><?= e($l) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="filtre">
					<label for="etat">État</label>
					<select id="etat" name="etat">
						<?php foreach (['' => 'Tous', 'actif' => 'Actif', 'desactive' => 'Désactivé'] as $v => $l): ?>
							<option value="<?= e($v) ?>"<?= $filtres['etat'] === $v ? ' selected' : '' ?>><?= e($l) ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="filtres-actions">
					<button type="submit" class="bouton-noir">Filtrer</button>
					<?php if ($filtresActifs): ?><a href="/admin/comptes">Réinitialiser</a><?php endif; ?>
				</div>
			</form>

			<div class="carte">
				<?php if ($comptes === []): ?>
					<div class="liste-vide">
						<p><strong>Aucun compte ne correspond à ces filtres.</strong></p>
						<p><a href="/admin/comptes">Réinitialiser les filtres</a></p>
					</div>
				<?php else: ?>
					<div class="defilement">
						<table class="tableau tableau-comptes">
							<thead>
								<tr>
									<th scope="col">Compte</th>
									<th scope="col">Rôle</th>
									<th scope="col">État</th>
									<th scope="col">Dernière connexion</th>
									<th scope="col" class="col-actions">Actions</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($comptes as $u): ?>
									<?php $nom = $u['prenom'] . ' ' . $u['nom'] . ((int) $u['id'] === Auth::id() ? ' (vous)' : ''); $actif = (int) $u['actif'] === 1; ?>
									<tr>
										<td>
											<span class="client-nom">
												<a class="fort" href="/admin/comptes/<?= (int) $u['id'] ?>"><?= e($nom) ?></a>
												<small><?= e($u['email']) ?></small>
											</span>
										</td>
										<td>
											<?php if ($u['verrou'] === null): ?>
												<form method="post" data-anti-double action="/admin/comptes/<?= (int) $u['id'] ?>/role" class="role-ligne">
													<?= Csrf::champ() ?>
													<input type="hidden" name="retour" value="<?= e($retour) ?>">
													<label class="visuellement-cache" for="role-<?= (int) $u['id'] ?>">Rôle de <?= e($nom) ?></label>
													<select id="role-<?= (int) $u['id'] ?>" name="role">
														<?php foreach ($roles as $code => $libelle): ?>
															<option value="<?= e($code) ?>"<?= $u['role'] === $code ? ' selected' : '' ?>><?= e($libelle) ?></option>
														<?php endforeach; ?>
													</select>
													<button type="submit" class="bouton-ligne bouton-ligne-contour">Changer<span class="visuellement-cache"> le rôle de <?= e($nom) ?></span></button>
												</form>
											<?php else: ?>
												<span class="role-verrouille">
													<svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="5" y="11" width="14" height="10" rx="2"></rect><path d="M8 11V8a4 4 0 0 1 8 0v3"></path></svg>
													<?= e($roles[$u['role']] ?? $u['role']) ?>
												</span>
												<small class="raison-verrou"><?= e(ucfirst($u['verrou'])) ?></small>
											<?php endif; ?>
										</td>
										<td><span class="badge-statut <?= $actif ? 'statut-livree' : 'statut-annulee' ?>"><svg aria-hidden="true" width="8" height="8" viewBox="0 0 8 8"><circle cx="4" cy="4" r="4" fill="currentColor"></circle></svg><?= $actif ? 'Actif' : 'Désactivé' ?></span></td>
										<td class="doux sans-retour"><?= $u['derniere_connexion'] ? e(date_fr($u['derniere_connexion'], true)) : 'Jamais' ?></td>
										<td class="col-actions">
											<?php if ($u['verrou'] === null || !$actif): ?>
												<form method="post" data-anti-double action="/admin/comptes/<?= (int) $u['id'] ?>/<?= $actif ? 'desactiver' : 'reactiver' ?>" class="en-ligne"
													<?= $actif ? 'data-confirmer="' . e("Désactiver le compte de $nom ? Il sera déconnecté.") . '"' : '' ?>>
													<?= Csrf::champ() ?>
													<input type="hidden" name="retour" value="<?= e($retour) ?>">
													<button type="submit" class="bouton-ligne bouton-ligne-contour"><?= $actif ? 'Désactiver' : 'Réactiver' ?><span class="visuellement-cache"> le compte de <?= e($nom) ?></span></button>
												</form>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
				<?php if ($pagination->total() > 0): ?>
					<div class="pied-liste">
						<span><?= $pagination->premier() ?>–<?= $pagination->dernier() ?> sur <?= $pagination->total() ?> compte<?= $pagination->total() > 1 ? 's' : '' ?></span>
						<?php if ($pagination->nbPages() > 1): ?>
							<nav class="pagination" aria-label="Pagination">
								<?php foreach ($pagination->pages() as $p): ?>
									<?php if ($p === null): ?><span aria-hidden="true">…</span>
									<?php else: ?><a href="<?= e($pagination->lien($p, $query, '/admin/comptes')) ?>"<?= $p === $pagination->page() ? ' aria-current="page"' : '' ?>><?= $p ?></a><?php endif; ?>
								<?php endforeach; ?>
							</nav>
						<?php endif; ?>
					</div>
				<?php endif; ?>
			</div>
		</section>

		<aside class="carte carte-interieur comptes-nouveau" aria-labelledby="t-nouveau">
			<h2 id="t-nouveau">Créer un compte gestionnaire</h2>
			<p class="doux">La personne reçoit un lien pour choisir son mot de passe, valable 7 jours. Vous ne voyez jamais son mot de passe.</p>
			<?php if ($erreurs !== []): ?>
				<div class="flash flash-erreur" role="alert"><?= icone_message('erreur') ?><span>Le compte n'a pas été créé : corrigez les champs indiqués.</span></div>
			<?php endif; ?>
			<form class="formulaire-gestion" method="post" data-anti-double="Création…" action="/admin/comptes" novalidate>
				<?= Csrf::champ() ?>
				<div class="grille-champs">
					<?php $champ('nom', 'Nom'); ?>
					<?php $champ('prenom', 'Prénom'); ?>
				</div>
				<?php $champ('email', 'E-mail professionnel', 'email'); ?>
				<button type="submit" class="bouton-principal">Créer et envoyer le lien</button>
			</form>
			<div class="regles">
				<strong>Règles de sécurité</strong>
				<span>· Vous ne pouvez pas changer votre propre rôle.</span>
				<span>· Le dernier administrateur ne peut être ni rétrogradé ni désactivé.</span>
				<span>· Chaque changement est inscrit au journal.</span>
			</div>
		</aside>
	</div>
</div>
