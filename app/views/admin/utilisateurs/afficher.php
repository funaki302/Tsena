<?php
/**
 * Vue : admin/utilisateurs/afficher — fiche d'un compte (composants de design/Comptes.dc.html et ClientFiche.dc.html)
 * Phase 16 du TO-DO — responsable : A — ETU004169
 *
 * Variables : $compte (+ derniere_connexion, customer_id), $roles, $verrou (raison ou null)
 */
use app\utils\Csrf;

$nom   = $compte['prenom'] . ' ' . $compte['nom'];
$actif = (int) $compte['actif'] === 1;
$ici   = '/admin/comptes/' . (int) $compte['id'];
?>
<div class="gestion profil">
	<a class="retour" href="/admin/comptes">← Retour aux comptes</a>

	<div class="gestion-entete">
		<div class="fiche-identite">
			<span class="initiales initiales-grandes" aria-hidden="true"><?= e(initiales($compte['prenom'], $compte['nom'])) ?></span>
			<div>
				<h1><?= e($nom) ?></h1>
				<span class="badge-statut <?= $actif ? 'statut-livree' : 'statut-annulee' ?>"><?= e($roles[$compte['role']] ?? $compte['role']) ?> · <?= $actif ? 'Actif' : 'Désactivé' ?></span>
			</div>
		</div>
	</div>

<?php include __DIR__ . '/../../layout/flash.php'; ?>

	<section class="carte carte-interieur" aria-labelledby="t-infos">
		<h2 id="t-infos">Informations</h2>
		<dl class="coordonnees">
			<dt>E-mail</dt><dd><?= e($compte['email']) ?> <?= $compte['email_verifie_at'] ? '(vérifié)' : '(non vérifié)' ?></dd>
			<dt>Créé le</dt><dd><?= e(date_fr($compte['created_at'])) ?></dd>
			<dt>Connexion</dt><dd><?= $compte['derniere_connexion'] ? e(date_fr($compte['derniere_connexion'], true)) : 'Jamais connecté' ?></dd>
			<?php if ($compte['customer_id'] !== null): ?>
				<dt>Fiche client</dt><dd><a href="/gestion/clients/<?= (int) $compte['customer_id'] ?>">Voir la fiche client</a></dd>
			<?php endif; ?>
		</dl>
	</section>

	<section class="carte carte-interieur" aria-labelledby="t-droits">
		<h2 id="t-droits">Rôle et accès</h2>
		<?php if ($verrou !== null): ?>
			<p class="role-verrouille">🔒 Rôle, désactivation et suppression verrouillés : <?= e($verrou) ?></p>
		<?php else: ?>
			<form method="post" data-anti-double action="<?= e($ici) ?>/role" class="role-ligne">
				<?= Csrf::champ() ?>
				<input type="hidden" name="retour" value="<?= e($ici) ?>">
				<label for="role">Rôle</label>
				<select id="role" name="role">
					<?php foreach ($roles as $code => $libelle): ?>
						<option value="<?= e($code) ?>"<?= $compte['role'] === $code ? ' selected' : '' ?>><?= e($libelle) ?></option>
					<?php endforeach; ?>
				</select>
				<button type="submit" class="bouton-contour">Changer le rôle</button>
			</form>
		<?php endif; ?>
		<div class="boutons">
			<?php if ($verrou === null || !$actif): ?>
				<form method="post" data-anti-double action="<?= e($ici) ?>/<?= $actif ? 'desactiver' : 'reactiver' ?>" class="en-ligne">
					<?= Csrf::champ() ?>
					<input type="hidden" name="retour" value="<?= e($ici) ?>">
					<button type="submit" class="<?= $actif ? 'bouton-danger' : 'bouton-contour' ?>"><?= $actif ? 'Désactiver le compte' : 'Réactiver le compte' ?></button>
				</form>
			<?php endif; ?>
			<?php if ($verrou === null): ?>
				<form method="post" data-anti-double="Suppression…" action="<?= e($ici) ?>/supprimer" class="en-ligne" data-confirmer="<?= e("Supprimer le compte de $nom ? Il ira dans la corbeille.") ?>">
					<?= Csrf::champ() ?>
					<button type="submit" class="bouton-danger">Supprimer le compte</button>
				</form>
			<?php endif; ?>
		</div>
		<p class="doux">Un compte désactivé ou supprimé est déconnecté dès sa page suivante. Chaque changement est inscrit au journal.</p>
	</section>
</div>
