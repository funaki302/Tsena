<?php

declare(strict_types=1);

namespace app\api;

/**
 * Lecture du corps JSON d'une requête de commande, commune à la v1 et à la v2.
 * Seule la forme de la réponse d'erreur change d'une version à l'autre : elle reste dans les contrôleurs.
 * Les règles de gestion (statuts, montant, client…) restent dans OrderModel::valider() et CommandeService.
 */
final class CorpsCommande
{
	/** Corps JSON décodé en objet (tableau associatif), ou null s'il est absent ou invalide. */
	public static function decoder(string $corps): ?array
	{
		$data = json_decode($corps, true);
		if (!is_array($data) || array_is_list($data) && $data !== []) {
			return null;
		}
		return $data;
	}

	/**
	 * [{"produit_id": 3, "quantite": 2}, …] → [3 => 2, …], ou un message « champ : erreur ».
	 *
	 * @return array<int, int>|string
	 */
	public static function lignes(mixed $lignes): array|string
	{
		if (!is_array($lignes) || $lignes === [] || !array_is_list($lignes)) {
			return 'lignes : liste non vide attendue, par exemple [{"produit_id": 1, "quantite": 2}]';
		}
		$resultat = [];
		foreach ($lignes as $i => $ligne) {
			if (!is_array($ligne) || !is_int($ligne['produit_id'] ?? null) || !is_int($ligne['quantite'] ?? null)) {
				return "lignes[$i] : produit_id et quantite entiers obligatoires";
			}
			if (isset($resultat[$ligne['produit_id']])) {
				return "lignes[$i] : le produit {$ligne['produit_id']} est déjà dans la commande";
			}
			$resultat[$ligne['produit_id']] = $ligne['quantite'];
		}
		return $resultat;
	}
}
