<?php
use app\utils\Csrf;
?>
<div class="page-boutique page-commande">
	<?php include __DIR__ . '/../layout/breadcrumb.php'; ?>
	<header class="commande-titre">
		<div>
			<p class="catalogue-compte">Étape 2 sur 3 · Réception et confirmation</p>
			<h1>Valider ma commande</h1>
		</div>
		<a class="boutique-bouton-secondaire" href="/panier">← Modifier le panier</a>
	</header>

	<?php if ($erreur !== ''): ?>
		<div class="flash flash-erreur" role="alert"><span><?= e($erreur) ?></span></div>
	<?php endif; ?>

	<?php if ($lignes === []): ?>
		<section class="panier-vide">
			<h2>Aucun article disponible pour cette commande.</h2>
			<p>Vérifiez votre panier avant de réessayer.</p>
			<a class="boutique-bouton" href="/panier">Retourner au panier</a>
		</section>
	<?php else: ?>
		<form class="commande-corps" method="post" action="/commander" data-anti-double data-commande-mode>
			<?= Csrf::champ() ?>
			<input type="hidden" name="jeton_envoi" value="<?= e($jeton_envoi) ?>">
			<div class="commande-champs">
				<fieldset class="commande-mode">
					<legend>Mode de réception</legend>
					<label>
						<input type="radio" name="mode_reception" value="livraison"<?= $mode_reception === 'livraison' ? ' checked' : '' ?>>
						<span><strong>Livraison à domicile</strong><small>Frais : <?= e(montant($tarif_livraison)) ?></small></span>
					</label>
					<label>
						<input type="radio" name="mode_reception" value="retrait"<?= $mode_reception === 'retrait' ? ' checked' : '' ?>>
						<span><strong>Retrait en magasin</strong><small>Gratuit</small></span>
					</label>
				</fieldset>

				<div class="commande-adresse">
					<label for="adresse">Adresse de livraison <span aria-hidden="true">*</span></label>
					<textarea id="adresse" name="adresse" rows="3" maxlength="300" placeholder="Adresse, quartier et ville"><?= e($adresse) ?></textarea>
					<small>Préremplie depuis votre fiche client. La copie enregistrée concernera uniquement cette commande.</small>
				</div>
				<p class="commande-securite">Le total et la disponibilité sont revérifiés sur les prix et les stocks actuels au moment de la validation.</p>
			</div>

			<aside class="panier-resume commande-resume" aria-labelledby="titre-recap">
				<h2 id="titre-recap">Récapitulatif</h2>
				<ul class="commande-lignes">
					<?php foreach ($lignes as $ligne): ?>
						<li>
							<span><?= e($ligne['nom']) ?> <small>× <?= (int) $ligne['quantite'] ?></small></span>
							<strong><?= e(montant($ligne['sous_total'])) ?></strong>
						</li>
					<?php endforeach; ?>
				</ul>
				<p><span>Sous-total</span><strong><?= e(montant($sous_total)) ?></strong></p>
				<p><span>Livraison</span><strong data-commande-frais data-livraison="<?= e(montant($tarif_livraison)) ?>" data-retrait="Gratuit"><?= $mode_reception === 'livraison' ? e(montant($frais_livraison)) : 'Gratuit' ?></strong></p>
				<p class="panier-total"><span>Total</span><strong data-commande-total data-livraison="<?= e(montant($total_livraison)) ?>" data-retrait="<?= e(montant($sous_total)) ?>"><?= e(montant($total)) ?></strong></p>
				<?php if ($sous_total < $minimum): ?>
					<button class="boutique-bouton" type="submit" disabled>Valider la commande</button>
					<p class="panier-message-minimum">Le minimum de commande est de <?= e(montant($minimum)) ?>.</p>
				<?php else: ?>
					<button class="boutique-bouton" type="submit">Valider la commande</button>
				<?php endif; ?>
			</aside>
		</form>
	<?php endif; ?>
</div>
