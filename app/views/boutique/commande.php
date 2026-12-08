<?php
use app\models\OrderModel;
use app\utils\Csrf;
?>
<div class="page-boutique page-commande-detail">
	<?php include __DIR__ . '/../layout/breadcrumb.php'; ?>
	<?php [$libelle, $classe] = statut_commande((string) $commande['statut']); ?>
	<header class="commande-titre commande-detail-titre">
		<div>
			<p class="catalogue-compte">Commande passée le <?= e(date_fr((string) $commande['created_at'], true)) ?></p>
			<h1><?= e($commande['numero']) ?></h1>
		</div>
		<span class="badge-statut <?= e($classe) ?>"><?= e($libelle) ?></span>
	</header>

	<?php if ($commande['mode_reception'] === 'livraison'): ?>
		<p class="commande-adresse-copie"><strong>Adresse de livraison :</strong> <?= e($commande['adresse_livraison']) ?></p>
	<?php else: ?>
		<p class="commande-adresse-copie">Retrait en magasin · Aucun frais de livraison</p>
	<?php endif; ?>

	<section class="commande-suivi" aria-labelledby="titre-suivi">
		<h2 id="titre-suivi">Suivi de la commande</h2>
		<ol>
			<?php foreach ($etapes as $etape): ?>
				<li class="<?= $etape['actif'] ? 'etape-active' : '' ?>"<?= $etape['courant'] ? ' aria-current="step"' : '' ?>>
					<span class="commande-etape-barre" aria-hidden="true"></span>
					<strong><?= e($etape['libelle']) ?></strong>
					<small>
						<?php if ($etape['date'] !== null): ?>
							<?= e($etape['date']) ?> · <?= e($etape['auteur']) ?>
						<?php else: ?>
							À venir
						<?php endif; ?>
					</small>
				</li>
			<?php endforeach; ?>
		</ol>
		<?php if ($commande['statut'] === 'annulee'): ?>
			<p class="commande-annulee">Cette commande a été annulée.</p>
		<?php endif; ?>
	</section>

	<section class="commande-detail-lignes" aria-labelledby="titre-articles">
		<h2 id="titre-articles">Articles commandés</h2>
		<?php if ($lignes === []): ?>
			<p>Aucun article n’est associé à cette commande.</p>
		<?php else: ?>
			<div class="panier-table-defilement">
				<table class="commandes-table">
					<thead>
						<tr>
							<th scope="col">Produit</th>
							<th scope="col" class="nombre">Prix à la commande</th>
							<th scope="col" class="nombre">Quantité</th>
							<th scope="col" class="nombre">Sous-total</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($lignes as $ligne): ?>
							<tr>
								<td><?= e($ligne['libelle']) ?><?php if (!empty($ligne['reference'])): ?> <small>· <?= e($ligne['reference']) ?></small><?php endif; ?></td>
								<td class="nombre"><?= e(montant($ligne['prix_unitaire'])) ?></td>
								<td class="nombre"><?= (int) $ligne['quantite'] ?></td>
								<td class="nombre"><?= e(montant($ligne['sous_total'])) ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
					<tfoot>
						<tr><th scope="row" colspan="3">Frais de livraison</th><td class="nombre"><?= e(montant($commande['frais_livraison'])) ?></td></tr>
						<tr><th scope="row" colspan="3">Total</th><td class="nombre"><?= e(montant($commande['total'])) ?></td></tr>
					</tfoot>
				</table>
			</div>
		<?php endif; ?>
	</section>

	<section class="commande-historique" aria-labelledby="titre-historique">
		<h2 id="titre-historique">Historique</h2>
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

	<div class="commande-detail-actions">
		<a class="boutique-bouton-secondaire" href="/mes-commandes">Retour à mes commandes</a>
		<?php if ($peut_annuler): ?>
			<form method="post" data-anti-double="Annulation…" action="/mes-commandes/<?= (int) $commande['id'] ?>/annuler" data-confirmer="Annuler cette commande ? Le stock sera remis à disposition.">
				<?= Csrf::champ() ?>
				<button class="boutique-bouton-secondaire commande-annuler" type="submit">Annuler la commande</button>
			</form>
		<?php endif; ?>
	</div>
</div>
