#!/bin/bash
# Tests de l'API v2 (partie 7 du TP webservices) : chaque point du cahier des changements est vérifié.
#
# 1. Lancer le serveur dans un autre terminal :   php -S localhost:8000 -t public
# 2. Depuis la racine du projet (Git Bash) :      bash tests/v2.sh
#
# ATTENTION : la base de démonstration est recréée au début et à la fin (php DATA-BASE/init.php).

cd "$(dirname "$0")/.." || exit 1

BASE="${BASE:-http://localhost:8000}/api/v2"
H='Content-Type: application/json'
CORPS="tests/v2_corps.tmp"
OK=0
KO=0

if ! curl -s -o /dev/null "$BASE/commandes"; then
	echo "Le serveur ne répond pas sur $BASE. Lancez : php -S localhost:8000 -t public"
	exit 1
fi
php DATA-BASE/init.php >/dev/null || exit 1

# verifier "<description>" <code HTTP attendu> '<condition PHP sur $j (JSON décodé en tableau)>' <arguments curl…>
verifier() {
	local description=$1 attendu=$2 condition=$3; shift 3
	local code resultat
	code=$(curl -s -o "$CORPS" -w "%{http_code}" "$@")
	resultat=$(php -r '$j = json_decode(file_get_contents($argv[1]), true); echo eval("return " . $argv[2] . ";") ? "oui" : "non";' "$CORPS" "$condition" 2>&1)
	if [ "$code" = "$attendu" ] && [ "$resultat" = "oui" ]; then
		OK=$((OK + 1)); echo "  [OK]    $description"
	else
		KO=$((KO + 1)); echo "  [ÉCHEC] $description (code $code, attendu $attendu ; condition : $resultat)"
		echo "          $(head -c 300 "$CORPS")"
	fi
}

echo "1. Enveloppe, champs renommés, montant en objet"
verifier "liste : {data, meta}" 200 'is_array($j["data"]) && isset($j["meta"]["page"], $j["meta"]["limite"], $j["meta"]["total"])' "$BASE/commandes"
verifier "date_commande présent, date_cmd absent" 200 'isset($j["data"][0]["date_commande"]) && !isset($j["data"][0]["date_cmd"]) && preg_match("/^\d{4}-\d{2}-\d{2}$/", $j["data"][0]["date_commande"])' "$BASE/commandes"
verifier "montant = {valeur, devise MGA}" 200 'is_int($j["data"][0]["montant"]["valeur"]) && $j["data"][0]["montant"]["devise"] === "MGA"' "$BASE/commandes"
verifier "une commande : {data: {...}}" 200 '$j["data"]["id"] === 1 && $j["data"]["montant"]["valeur"] === 38500' "$BASE/commandes/1"

echo "2. Pagination"
verifier "par défaut : page 1, limite 10, 10 commandes" 200 '$j["meta"]["page"] === 1 && $j["meta"]["limite"] === 10 && count($j["data"]) === 10 && $j["meta"]["total"] === 15' "$BASE/commandes"
verifier "page 2, limite 5 : commandes 6 à 10" 200 'count($j["data"]) === 5 && $j["data"][0]["id"] === 6 && $j["meta"]["page"] === 2' "$BASE/commandes?page=2&limite=5"
verifier "page après la fin : liste vide, total conservé" 200 '$j["data"] === [] && $j["meta"]["total"] === 15' "$BASE/commandes?page=99"
verifier "limite 0 refusée" 400 '$j["erreur"]["code"] === "VALIDATION" && isset($j["erreur"]["champs"]["limite"])' "$BASE/commandes?limite=0"
verifier "limite 500 refusée (maximum 100)" 400 'isset($j["erreur"]["champs"]["limite"])' "$BASE/commandes?limite=500"
verifier "page « abc » refusée" 400 'isset($j["erreur"]["champs"]["page"])' "$BASE/commandes?page=abc"

echo "3. Filtre par statut"
verifier "?statut=livree : seulement des commandes livrées" 200 '$j["data"] !== [] && count(array_filter($j["data"], fn($c) => $c["statut"] !== "livree")) === 0 && $j["meta"]["total"] === count($j["data"])' "$BASE/commandes?statut=livree"
verifier "filtre + pagination ensemble" 200 'count($j["data"]) <= 2 && $j["meta"]["limite"] === 2' "$BASE/commandes?statut=livree&page=1&limite=2"
verifier "statut inconnu refusé" 400 '$j["erreur"]["champs"]["statut"] === "statut invalide"' "$BASE/commandes?statut=payee"

echo "4. Format d'erreur v2"
verifier "commande inexistante : INTROUVABLE" 404 '$j["erreur"]["code"] === "INTROUVABLE" && $j["erreur"]["champs"] === []' "$BASE/commandes/99999"
verifier "route inconnue sous /api/v2" 404 '$j["erreur"]["code"] === "ROUTE_INTROUVABLE"' "$BASE/inconnu"
verifier "version inexistante /api/v9" 404 '$j["erreur"]["code"] === "ROUTE_INTROUVABLE"' "${BASE%/v2}/v9/commandes"
verifier "corps JSON cassé : CORPS_INVALIDE" 400 '$j["erreur"]["code"] === "CORPS_INVALIDE"' -X POST "$BASE/commandes" -H "$H" -d '{client:'
verifier "plusieurs champs faux : tous listés" 400 '$j["erreur"]["code"] === "VALIDATION" && isset($j["erreur"]["champs"]["client_id"], $j["erreur"]["champs"]["lignes"], $j["erreur"]["champs"]["mode_reception"])' -X POST "$BASE/commandes" -H "$H" -d '{"client_id":0}'
verifier "verbe non prévu : METHODE_NON_AUTORISEE" 405 '$j["erreur"]["code"] === "METHODE_NON_AUTORISEE"' -X PATCH "$BASE/commandes/1"

echo "5. Écriture"
verifier "création : 201 et {data}" 201 '$j["data"]["id"] === 16 && $j["data"]["montant"] === ["valeur" => 19600, "devise" => "MGA"] && $j["data"]["statut"] === "en_attente"' -X POST "$BASE/commandes" -H "$H" -d '{"client_id":1,"lignes":[{"produit_id":1,"quantite":2},{"produit_id":2,"quantite":3}],"mode_reception":"retrait"}'
verifier "en-tête Location vers /api/v2" 201 'true' -X POST "$BASE/commandes" -H "$H" -d '{"client_id":1,"lignes":[{"produit_id":3,"quantite":2},{"produit_id":2,"quantite":3}],"mode_reception":"retrait"}'
LOCATION=$(curl -s -i -X POST "$BASE/commandes" -H "$H" -d '{"client_id":2,"lignes":[{"produit_id":3,"quantite":2},{"produit_id":2,"quantite":3}],"mode_reception":"retrait"}' | tr -d '\r' | grep -i '^Location:' | cut -d' ' -f2)
if [ "$LOCATION" = "/api/v2/commandes/18" ]; then OK=$((OK + 1)); echo "  [OK]    Location = $LOCATION"; else KO=$((KO + 1)); echo "  [ÉCHEC] Location = $LOCATION"; fi
verifier "stock insuffisant : CONFLIT" 409 '$j["erreur"]["code"] === "CONFLIT"' -X POST "$BASE/commandes" -H "$H" -d '{"client_id":1,"lignes":[{"produit_id":29,"quantite":5},{"produit_id":2,"quantite":3}],"mode_reception":"retrait"}'
verifier "PUT statut confirmee" 200 '$j["data"]["statut"] === "confirmee"' -X PUT "$BASE/commandes/16" -H "$H" -d '{"statut":"confirmee"}'
verifier "PUT objet v2 renvoyé tel quel (montant dans un autre ordre)" 200 '$j["data"]["statut"] === "en_preparation"' -X PUT "$BASE/commandes/16" -H "$H" -d '{"id":16,"montant":{"devise":"MGA","valeur":19600},"statut":"en_preparation"}'
verifier "PUT montant changé : refusé" 400 'isset($j["erreur"]["champs"]["montant"])' -X PUT "$BASE/commandes/16" -H "$H" -d '{"montant":{"valeur":1,"devise":"MGA"},"statut":"prete"}'
verifier "PUT saut d'étape : CONFLIT" 409 '$j["erreur"]["code"] === "CONFLIT"' -X PUT "$BASE/commandes/16" -H "$H" -d '{"statut":"livree"}'
verifier "DELETE commande en cours : CONFLIT" 409 '$j["erreur"]["code"] === "CONFLIT"' -X DELETE "$BASE/commandes/16"
verifier "annulation" 200 '$j["data"]["statut"] === "annulee"' -X PUT "$BASE/commandes/16" -H "$H" -d '{"statut":"annulee"}'
verifier "DELETE : 204 sans corps" 204 'file_get_contents($argv[1]) === ""' -X DELETE "$BASE/commandes/16"
verifier "lue après suppression : INTROUVABLE" 404 '$j["erreur"]["code"] === "INTROUVABLE"' "$BASE/commandes/16"

echo "6. Même modèle que la v1"
verifier "la commande 17 créée en v2 est lue en v1" 200 '$j["id"] === 17 && $j["date_cmd"] !== null && !isset($j["data"])' "${BASE%/v2}/v1/commandes/17"

rm -f "$CORPS"
php DATA-BASE/init.php >/dev/null
echo
echo "Résultat : $OK réussi(s), $KO échec(s)."
[ "$KO" -eq 0 ]
