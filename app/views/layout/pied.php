<?php
/**
 * Vue : layout/pied — pied de page de la boutique, copie de design/ShopFooter.dc.html.
 * Écrit par A — ETU004169 ; B le réutilise tel quel.
 * TODO (B, phase 11) : faire pointer Épicerie, Boissons, Produits frais vers le filtre de catégorie du catalogue.
 * TODO (B) : remplacer les [CROCHETS] du magasin par les vraies informations (adresse, horaires, téléphone).
 */
use app\utils\Auth;

$connecte = Auth::estConnecte();
?>
<footer class="pied">
	<div class="pied-grille">
		<div class="pied-marque">
			<span class="pied-logo">Tsena<span>.</span></span>
			<p>La supérette du quartier, en ligne. Commandez, puis faites-vous livrer ou passez retirer vos courses.</p>
		</div>
		<nav class="pied-col" aria-label="Boutique">
			<span class="pied-titre">Boutique</span>
			<a href="/catalogue">Catalogue</a>
			<a href="/catalogue">Épicerie</a>
			<a href="/catalogue">Boissons</a>
			<a href="/catalogue">Produits frais</a>
		</nav>
		<nav class="pied-col" aria-label="Mon compte">
			<span class="pied-titre">Mon compte</span>
			<?php if (!$connecte): ?><a href="/connexion">Connexion / Inscription</a><?php endif; ?>
			<a href="/panier">Mon panier</a>
			<a href="/mes-commandes">Mes commandes</a>
			<a href="/profil">Mon profil</a>
		</nav>
		<div class="pied-col">
			<span class="pied-titre">Le magasin</span>
			<span>[ADRESSE DU MAGASIN], Antananarivo</span>
			<span>[HORAIRES D'OUVERTURE]</span>
			<span>[TÉLÉPHONE]</span>
		</div>
	</div>
	<div class="pied-bas">© 2026 Tsena — projet Flight PHP · ETU004169 &amp; ETU004250</div>
</footer>
