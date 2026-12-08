<?php
use app\models\OrderModel;
use app\utils\Csrf;
?>
<div class="gestion">
	<div class="gestion-entete">
		<div class="titre-page">
			<?php include __DIR__ . '/../../layout/breadcrumb.php'; ?>
			<h1><?= e($commande['numero']) ?></h1>
		</div>
		<a class="bouton-secondaire" href="<?= e($retour) ?>">← Retour aux commandes</a>
	</div>

	<?php [$libelle, $classe] = statut_commande((string) $commande['statut']); ?>
	<div class="commande-gestion-titre">
		<span class="badge-statut <?= e($classe) ?>"><?= e($libelle) ?></span>
		<span>Passée le <?= e(date_fr((string) $commande['created_at'], true)) ?></span>
		<span>Saisie par <?= e($commande['saisie_par_nom']) ?></span>
	</div>

	<?php if ($transitions !== [] || $peut_annuler): ?>
		<section class="commande-gestion-actions" aria-label="Actions sur la commande">
			<?php foreach ($transitions as $transition): ?>
				<?php if ($transition === 'annulee') { continue; } ?>
				<form method="post" data-anti-double action="/gestion/commandes/<?= (int) $commande['id'] ?>/statut">
					<?= Csrf::champ() ?>
					<input type="hidden" name="statut" value="<?= e($transition) ?>">
					<button class="bouton-principal" type="submit">
						Passer à « <?= e(OrderModel::LIBELLES_STATUTS[$transition] ?? $transition) ?> »
					</button>
				</form>
			<?php endforeach; ?>
			<?php if ($peut_annuler): ?>
				<a class="bouton-danger-secondaire" href="#annulation">Annuler la commande…</a>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<div class="commande-gestion-cartes">
		<section class="carte commande-gestion-carte" aria-labelledby="titre-client">
			<h2 id="titre-client">Client</h2>
			<strong><?= e($commande['client_prenom'] . ' ' . $commande['client_nom']) ?></strong>
			<span><?= e($commande['client_telephone']) ?></span>
			<span><?= e($commande['client_email'] ?: 'Aucune adresse e-mail') ?></span>
			<span><?= $commande['client_user_id'] === null ? 'Client sans compte en ligne' : 'Compte en ligne' ?></span>
			<a href="/gestion/clients/<?= (int) $commande['customer_id'] ?>">Voir la fiche client</a>
		</section>
		<section class="carte commande-gestion-carte" aria-labelledby="titre-reception">
			<h2 id="titre-reception">Réception</h2>
			<strong><?= $commande['mode_reception'] === 'livraison' ? 'Livraison à domicile' : 'Retrait en magasin' ?></strong>
			<?php if ($commande['mode_reception'] === 'livraison'): ?>
				<span><?= e($commande['adresse_livraison']) ?></span>
			<?php endif; ?>
		</section>
		<section class="carte commande-gestion-carte" aria-labelledby="titre-total">
			<h2 id="titre-total">Montant</h2>
			<span>Sous-total des articles</span>
			<strong><?= e(montant((int) $commande['total'] - (int) $commande['frais_livraison'])) ?></strong>
			<span>Frais de livraison : <?= e(montant($commande['frais_livraison'])) ?></span>
			<strong class="commande-total"><?= e(montant($commande['total'])) ?></strong>
		</section>
	</div>

	<section class="carte commande-gestion-articles" aria-labelledby="titre-articles">
		<h2 id="titre-articles">Articles commandés</h2>
		<?php if ($lignes === []): ?>
			<p>Cette commande ne contient aucune ligne.</p>
		<?php else: ?>
			<div class="defilement">
				<table class="tableau">
					<thead>
						<tr><th scope="col">Produit</th><th scope="col" class="nombre">Prix à la commande</th><th scope="col" class="nombre">Quantité</th><th scope="col" class="nombre">Sous-total</th></tr>
					</thead>
					<tbody>
						<?php foreach ($lignes as $ligne): ?>
							<tr>
								<td><?= e($ligne['libelle']) ?><?php if (!empty($ligne['reference'])): ?> <small class="doux">· <?= e($ligne['reference']) ?></small><?php endif; ?></td>
								<td class="nombre"><?= e(montant($ligne['prix_unitaire'])) ?></td>
								<td class="nombre"><?= (int) $ligne['quantite'] ?></td>
								<td class="nombre"><?= e(montant($ligne['sous_total'])) ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
					<tfoot>
						<tr><th scope="row" colspan="3">Frais de livraison</th><td class="nombre"><?= e(montant($commande['frais_livraison'])) ?></td></tr>
						<tr><th scope="row" colspan="3">Total</th><td class="nombre fort"><?= e(montant($commande['total'])) ?></td></tr>
					</tfoot>
				</table>
			</div>
		<?php endif; ?>
	</section>

	<section class="carte commande-gestion-historique" aria-labelledby="titre-historique">
		<h2 id="titre-historique">Historique des statuts</h2>
		<ol>
			<?php foreach ($historique as $evenement): ?>
				<li>
					<strong><?= e(OrderModel::LIBELLES_STATUTS[$evenement['nouveau_statut']] ?? $evenement['nouveau_statut']) ?></strong>
					<time datetime="<?= e($evenement['created_at']) ?>"><?= e(date_fr((string) $evenement['created_at'], true)) ?></time>
					<span>Par <?= e(trim($evenement['auteur_prenom'] . ' ' . $evenement['auteur_nom'])) ?></span>
					<?php if ($evenement['commentaire'] !== null && $evenement['commentaire'] !== ''): ?>
						<p><?= e($evenement['commentaire']) ?></p>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</section>

	<?php if ($peut_annuler): ?>
		<section id="annulation" class="carte commande-annulation-gestion" aria-labelledby="titre-annulation">
			<h2 id="titre-annulation">Annuler cette commande</h2>
			<p>Le stock des articles sera remis à disposition. Cette action est inscrite au journal.</p>
			<form method="post" data-anti-double="Annulation…" action="/gestion/commandes/<?= (int) $commande['id'] ?>/annuler" data-confirmer="Confirmer l’annulation de cette commande ?">
				<?= Csrf::champ() ?>
				<label for="motif">Motif obligatoire</label>
				<textarea id="motif" name="motif" rows="3" maxlength="500" required></textarea>
				<button class="bouton-danger" type="submit">Confirmer l’annulation</button>
			</form>
		</section>
	<?php endif; ?>
</div>
