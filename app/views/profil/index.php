<?php
/**
 * Vue : profil/index — UNE page, 4 sections (pas de maquette dédiée : composants de design/ProduitForm et ClientFiche)
 * Phase 14.1 du TO-DO — responsable : A — ETU004169
 *
 * Variables : $utilisateur (Auth::utilisateur()), $estClient, $infos (valeurs de la section infos),
 *             $nouvelEmail, $section (section refusée ou null), $erreurs, $langues
 */
use app\utils\Csrf;

/**
 * Fabrique de champs pour UNE section : seules les erreurs de la section envoyée s'affichent,
 * et les id sont préfixés par la section (« Mot de passe actuel » existe dans deux sections).
 */
$champsDe = function (string $nomSection) use ($section, $erreurs) {
	$erreursSection = $section === $nomSection ? $erreurs : [];
	return function (string $nom, string $libelle, array $o = []) use ($erreursSection, $nomSection) {
		$id     = $nomSection . '-' . $nom;
		$erreur = $erreursSection[$nom] ?? null;
		$type   = $o['type'] ?? 'text';
		?>
		<div class="champ-cadre<?= $erreur ? ' invalide' : '' ?><?= !empty($o['large']) ? ' champ-large' : '' ?>">
			<label for="<?= e($id) ?>"><?= e($libelle) ?><?php if (!empty($o['requis'])): ?> <span class="obligatoire" aria-hidden="true">*</span><?php endif; ?><?php if (!empty($o['aide'])): ?> <small>(<?= e($o['aide']) ?>)</small><?php endif; ?></label>
			<?php if ($type === 'textarea'): ?>
				<textarea id="<?= e($id) ?>" name="<?= e($nom) ?>" rows="2" maxlength="255"<?= $erreur ? ' aria-invalid="true" aria-describedby="' . e($id) . '-erreur"' : '' ?>><?= e($o['valeur'] ?? '') ?></textarea>
			<?php else: ?>
				<input id="<?= e($id) ?>" name="<?= e($nom) ?>" type="<?= e($type) ?>" value="<?= $type === 'password' ? '' : e($o['valeur'] ?? '') ?>"
					autocomplete="<?= e($o['autocomplete'] ?? 'off') ?>"<?= isset($o['max']) ? ' maxlength="' . (int) $o['max'] . '"' : '' ?>
					<?= isset($o['placeholder']) ? ' placeholder="' . e($o['placeholder']) . '"' : '' ?>
					<?= !empty($o['requis']) ? ' required' : '' ?><?= $erreur ? ' aria-invalid="true" aria-describedby="' . e($id) . '-erreur"' : '' ?>>
			<?php endif; ?>
			<?php if ($erreur): ?><p class="erreur-champ" id="<?= e($id) ?>-erreur"><?= e($erreur) ?></p><?php endif; ?>
		</div>
		<?php
	};
};

/** Bandeau d'erreur en tête de la section refusée. */
$bandeau = function (string $nomSection) use ($section, $erreurs) {
	if ($section !== $nomSection || $erreurs === []) {
		return;
	}
	$n = count($erreurs);
	?>
	<div class="flash flash-erreur" role="alert">
		<?= icone_message('erreur') ?>
		<span>Rien n'a été modifié : <?= $n ?> champ<?= $n > 1 ? 's sont' : ' est' ?> à corriger.</span>
	</div>
	<?php
};

$roles = ['client' => 'Client', 'gestionnaire' => 'Gestionnaire', 'admin' => 'Administrateur'];
$verifie = $utilisateur['email_verifie_at'] !== null;
?>
<div class="gestion profil">
	<div class="gestion-entete">
		<div class="fiche-identite">
			<span class="initiales initiales-grandes" aria-hidden="true"><?= e(initiales($utilisateur['prenom'], $utilisateur['nom'])) ?></span>
			<div>
				<h1>Mon profil</h1>
				<span class="doux"><?= e($utilisateur['prenom'] . ' ' . $utilisateur['nom']) ?> · <?= e($roles[$utilisateur['role']] ?? $utilisateur['role']) ?> · membre depuis le <?= e(date_fr($utilisateur['created_at'])) ?></span>
			</div>
		</div>
	</div>

<?php include __DIR__ . '/../layout/flash.php'; ?>

	<nav class="sommaire" aria-label="Sections du profil">
		<a href="#infos">Mes informations</a>
		<a href="#email">Adresse e-mail</a>
		<a href="#mot-de-passe">Mot de passe</a>
		<a href="#preferences">Préférences</a>
	</nav>

	<!-- 1. Informations -->
	<section id="infos" class="carte carte-interieur" aria-labelledby="t-infos">
		<h2 id="t-infos">Mes informations</h2>
		<?php $bandeau('infos'); $champ = $champsDe('infos'); ?>
		<form class="formulaire-gestion" method="post" data-anti-double action="/profil/infos" novalidate>
			<?= Csrf::champ() ?>
			<div class="grille-champs">
				<?php $champ('nom', 'Nom', ['requis' => true, 'max' => 100, 'valeur' => $infos['nom'], 'autocomplete' => 'family-name']); ?>
				<?php $champ('prenom', 'Prénom', ['requis' => true, 'max' => 100, 'valeur' => $infos['prenom'], 'autocomplete' => 'given-name']); ?>
				<?php if ($estClient): ?>
					<?php $champ('telephone', 'Téléphone', ['requis' => true, 'type' => 'tel', 'max' => 20, 'valeur' => $infos['telephone'], 'autocomplete' => 'tel', 'placeholder' => '034 12 345 67']); ?>
				<?php endif; ?>
			</div>
			<?php if ($estClient): ?>
				<fieldset class="grille-champs sous-groupe">
					<legend>Adresse de livraison par défaut</legend>
					<?php $champ('adresse_livraison', 'Adresse', ['type' => 'textarea', 'large' => true, 'valeur' => $infos['adresse_livraison']]); ?>
					<?php $champ('quartier', 'Quartier', ['max' => 100, 'valeur' => $infos['quartier']]); ?>
					<?php $champ('ville', 'Ville', ['requis' => true, 'max' => 100, 'valeur' => $infos['ville']]); ?>
				</fieldset>
			<?php endif; ?>
			<div class="boutons"><button type="submit" class="bouton-principal">Enregistrer mes informations</button></div>
		</form>
	</section>

	<!-- 2. E-mail -->
	<section id="email" class="carte carte-interieur" aria-labelledby="t-email">
		<h2 id="t-email">Adresse e-mail</h2>
		<p>
			Adresse actuelle : <strong><?= e($utilisateur['email']) ?></strong>
			<span class="badge-statut <?= $verifie ? 'statut-livree' : 'statut-attente' ?>"><?= $verifie ? '✔ Vérifiée' : '⚠ Non vérifiée' ?></span>
		</p>
		<?php if (!$verifie): ?>
			<form method="post" data-anti-double="Envoi…" action="/profil/verification" class="en-ligne">
				<?= Csrf::champ() ?>
				<button type="submit" class="bouton-contour">Renvoyer le lien de vérification</button>
			</form>
		<?php endif; ?>
		<?php if ($utilisateur['email_en_attente'] !== null): ?>
			<div class="flash flash-alerte" role="status">
				<?= icone_message('alerte') ?>
				<span>
					Changement en attente : <strong><?= e($utilisateur['email_en_attente']) ?></strong> remplacera votre adresse actuelle
					quand vous aurez cliqué sur le lien envoyé à cette nouvelle adresse (valable 24 heures).
					D'ici là, connectez-vous toujours avec <?= e($utilisateur['email']) ?>.
				</span>
			</div>
			<div class="boutons">
				<form method="post" data-anti-double="Envoi…" action="/profil/email/renvoyer" class="en-ligne">
					<?= Csrf::champ() ?>
					<button type="submit" class="bouton-contour">Renvoyer le lien à la nouvelle adresse</button>
				</form>
				<form method="post" data-anti-double="Annulation…" action="/profil/email/annuler" class="en-ligne">
					<?= Csrf::champ() ?>
					<button type="submit" class="bouton-contour">Annuler le changement</button>
				</form>
			</div>
		<?php endif; ?>
		<?php $bandeau('email'); $champ = $champsDe('email'); ?>
		<form class="formulaire-gestion" method="post" data-anti-double action="/profil/email" novalidate>
			<?= Csrf::champ() ?>
			<div class="grille-champs">
				<?php $champ('email', 'Nouvelle adresse e-mail', ['type' => 'email', 'requis' => true, 'max' => 190, 'valeur' => $nouvelEmail, 'autocomplete' => 'email']); ?>
				<?php $champ('mot_de_passe_actuel', 'Mot de passe actuel', ['type' => 'password', 'requis' => true, 'autocomplete' => 'current-password', 'aide' => 'pour confirmer que c\'est bien vous']); ?>
			</div>
			<p class="doux">Un lien de confirmation sera envoyé à la nouvelle adresse. Votre adresse actuelle reste valable jusqu'au clic sur ce lien, et elle est prévenue de la demande.</p>
			<div class="boutons"><button type="submit" class="bouton-principal">Changer d'adresse e-mail</button></div>
		</form>
	</section>

	<!-- 3. Mot de passe -->
	<section id="mot-de-passe" class="carte carte-interieur" aria-labelledby="t-mdp">
		<h2 id="t-mdp">Mot de passe</h2>
		<?php $bandeau('mot_de_passe'); $champ = $champsDe('mot_de_passe'); ?>
		<form class="formulaire-gestion" method="post" data-anti-double action="/profil/mot-de-passe" novalidate>
			<?= Csrf::champ() ?>
			<div class="grille-champs">
				<?php $champ('mot_de_passe_actuel', 'Mot de passe actuel', ['type' => 'password', 'requis' => true, 'autocomplete' => 'current-password']); ?>
				<?php $champ('nouveau_mot_de_passe', 'Nouveau mot de passe', ['type' => 'password', 'requis' => true, 'autocomplete' => 'new-password', 'aide' => '8 caractères minimum']); ?>
				<?php $champ('confirmation', 'Confirmer le nouveau mot de passe', ['type' => 'password', 'requis' => true, 'autocomplete' => 'new-password']); ?>
			</div>
			<div class="boutons"><button type="submit" class="bouton-principal">Changer mon mot de passe</button></div>
		</form>
	</section>

	<!-- 4. Préférences (enregistrées en base : elles suivent l'utilisateur sur tous ses appareils) -->
	<section id="preferences" class="carte carte-interieur" aria-labelledby="t-pref">
		<h2 id="t-pref">Préférences</h2>
		<?php $bandeau('preferences'); $erreurLangue = $section === 'preferences' ? ($erreurs['langue'] ?? null) : null; ?>
		<form class="formulaire-gestion" method="post" data-anti-double action="/profil/preferences" novalidate>
			<?= Csrf::champ() ?>
			<div class="grille-champs">
				<div class="champ-cadre<?= $erreurLangue ? ' invalide' : '' ?>">
					<label for="champ-langue">Langue</label>
					<select id="champ-langue" name="langue"<?= $erreurLangue ? ' aria-invalid="true" aria-describedby="champ-langue-erreur"' : '' ?>>
						<?php foreach ($langues as $code => $libelle): ?>
							<option value="<?= e($code) ?>"<?= $utilisateur['langue'] === $code ? ' selected' : '' ?>><?= e($libelle) ?></option>
						<?php endforeach; ?>
					</select>
					<?php if ($erreurLangue): ?><p class="erreur-champ" id="champ-langue-erreur"><?= e($erreurLangue) ?></p><?php endif; ?>
				</div>
				<div class="case">
					<input id="champ-notif" type="checkbox" name="notif_email" value="1"<?= (int) $utilisateur['notif_email'] === 1 ? ' checked' : '' ?>>
					<label for="champ-notif">Recevoir les notifications par e-mail<br><small class="doux"><?= $utilisateur['role'] === 'client' ? 'Suivi de mes commandes' : 'Nouvelles commandes, ruptures de stock' ?></small></label>
				</div>
			</div>
			<div class="boutons"><button type="submit" class="bouton-principal">Enregistrer mes préférences</button></div>
		</form>
	</section>
</div>
