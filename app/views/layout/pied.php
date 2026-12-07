<?php
/**
 * Vue : layout/pied — pied de page de la boutique, copie de design/ShopFooter.dc.html.
 * Écrit par A — ETU004169 ; B le réutilise tel quel.
 * Les liens de catégorie utilisent le filtre `categorie` prévu pour la phase 11.
 * L'adresse reste à renseigner ; les horaires et le téléphone sont fournis pour la boutique.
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
			<a href="/catalogue?categorie=1">Épicerie</a>
			<a href="/catalogue?categorie=2">Boissons</a>
			<a href="/catalogue?categorie=3">Produits frais</a>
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
			<span>Andoharanofotsy, Antananarivo</span>
			<span>7 jours sur 7, de 7 h à 19 h</span>
			<span>034 12 345 67</span>
		</div>
	</div>
	<div class="pied-bas">© 2026 Tsena — projet Flight PHP · ETU004169 &amp; ETU004250</div>
</footer>
