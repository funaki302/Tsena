<?php
/**
 * Vue : gestion/clients/afficher — maquette design/ClientFiche.dc.html
 * Phase 9.3 du TO-DO — responsable : A — ETU004169
 *
 * Variables : $client (avec nb_commandes, nb_annulees, nb_en_cours, total_achats, email_compte),
 *             $commandes (5 dernières), $retour (URL de la liste avec ses filtres)
 */
$nom          = $client['prenom'] . ' ' . $client['nom'];
$nbValides    = (int) $client['nb_commandes'] - (int) $client['nb_annulees'];
$panierMoyen  = $nbValides > 0 ? intdiv((int) $client['total_achats'], $nbValides) : 0;
$avecCompte   = $client['user_id'] !== null;
$pluriel      = static fn (int $n, string $mot) => $n . ' ' . $mot . ($n > 1 ? 's' : '');
?>
<div class="gestion">
	<a class="retour" href="<?= e($retour) ?>">← Retour à la liste (tri et filtres conservés)</a>

	<div class="gestion-entete">
		<div class="fiche-identite">
			<span class="initiales initiales-grandes" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($client['prenom'], 0, 1) . mb_substr($client['nom'], 0, 1))) ?></span>
			<div>
				<h1><?= e($nom) ?></h1>
				<span class="badge-compte <?= $avecCompte ? 'badge-web' : 'badge-tel' ?>">
					<?= $avecCompte ? 'Compte en ligne' : 'Sans compte (téléphone)' ?> · client depuis le <?= e(date_fr($client['created_at'])) ?>
				</span>
			</div>
		</div>
		<div class="boutons">
			<a class="bouton-principal" href="/gestion/commandes/nouvelle?client=<?= (int) $client['id'] ?>"><span aria-hidden="true">+</span>Saisir une commande</a>
			<a class="bouton-contour" href="/gestion/clients/<?= (int) $client['id'] ?>/modifier">Modifier</a>
			<!-- Suppression LOGIQUE (corbeille, annulable) : POST + jeton ; data-confirmer est géré par app.js (B). -->
			<form method="post" data-anti-double="Suppression…" action="/gestion/clients/<?= (int) $client['id'] ?>/supprimer" class="en-ligne"
				data-confirmer="<?= e('Supprimer la fiche de « ' . $nom . ' » ? Elle ira dans la corbeille.') ?>">
				<?= \app\utils\Csrf::champ() ?>
				<button type="submit" class="bouton-danger">Supprimer</button>
			</form>
		</div>
	</div>

	<?php include __DIR__ . '/../../layout/flash.php'; ?>

	<div class="chiffres">
		<div class="chiffre chiffre-sombre">
			<span>Total des achats</span>
			<strong><?= e(montant($client['total_achats'])) ?></strong>
			<small>Hors commandes annulées</small>
		</div>
		<div class="chiffre">
			<span>Commandes</span>
			<strong><?= (int) $client['nb_commandes'] ?></strong>
			<small>
				<?php if ((int) $client['nb_commandes'] === 0): ?>
					Aucune commande pour l'instant
				<?php else: ?>
					dont <?= (int) $client['nb_en_cours'] ?> en cours et <?= $pluriel((int) $client['nb_annulees'], 'annulée') ?>
				<?php endif; ?>
			</small>
		</div>
		<div class="chiffre">
			<span>Panier moyen</span>
			<strong><?= $nbValides > 0 ? e(montant($panierMoyen)) : '—' ?></strong>
			<small>Total ÷ <?= $pluriel($nbValides, 'commande') ?> non annulée<?= $nbValides > 1 ? 's' : '' ?></small>
		</div>
	</div>

	<div class="fiche-colonnes">
		<section class="carte carte-interieur fiche-coordonnees" aria-labelledby="t-coord">
			<h2 id="t-coord">Coordonnées</h2>
			<dl class="coordonnees">
				<dt>Téléphone</dt><dd><?= e($client['telephone']) ?></dd>
				<dt>E-mail</dt><dd><?= e($client['email'] ?: '—') ?></dd>
				<?php if ($avecCompte && $client['email_compte'] !== $client['email']): ?>
					<dt>Connexion</dt><dd><?= e($client['email_compte']) ?></dd>
				<?php endif; ?>
				<dt>Adresse</dt><dd><?= e($client['adresse_livraison'] ?: '—') ?></dd>
				<dt>Quartier</dt><dd><?= e($client['quartier'] ?: '—') ?></dd>
				<dt>Ville</dt><dd><?= e($client['ville']) ?></dd>
			</dl>
		</section>

		<section class="carte fiche-commandes" aria-labelledby="t-cmds">
			<div class="carte-titre">
				<h2 id="t-cmds">Dernières commandes</h2>
				<?php if ($commandes !== []): ?>
					<a class="lien-fort" href="/gestion/commandes?client=<?= (int) $client['id'] ?>">Toutes ses commandes →</a>
				<?php endif; ?>
			</div>
			<?php if ($commandes === []): ?>
				<p class="liste-vide">Ce client n'a encore passé aucune commande.</p>
			<?php else: ?>
				<div class="defilement">
					<table class="tableau tableau-compact">
						<thead>
							<tr><th scope="col">N°</th><th scope="col">Date</th><th scope="col" class="nombre">Total</th><th scope="col">Statut</th></tr>
						</thead>
						<tbody>
							<?php foreach ($commandes as $cmd): ?>
								<?php [$libelle, $classe] = statut_commande($cmd['statut']); ?>
								<tr>
									<td><a class="lien-fort" href="/gestion/commandes/<?= (int) $cmd['id'] ?>"><?= e($cmd['numero'] ?? ('#' . $cmd['id'])) ?></a></td>
									<td class="doux"><?= e(date_fr($cmd['created_at'])) ?></td>
									<td class="nombre sans-retour"><?= e(montant($cmd['total'])) ?></td>
									<td><span class="badge-statut <?= e($classe) ?>"><svg aria-hidden="true" width="8" height="8" viewBox="0 0 8 8"><circle cx="4" cy="4" r="4" fill="currentColor"></circle></svg><?= e($libelle) ?></span></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</section>
	</div>
</div>
