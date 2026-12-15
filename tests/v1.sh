#!/bin/bash
# Test de non-régression de l'API v1 (partie 7 du TP webservices).
#
# 1. Lancer le serveur dans un autre terminal :   php -S localhost:8000 -t public
# 2. Depuis la racine du projet (Git Bash) :
#      bash tests/v1.sh --reference   enregistre les réponses de référence (AVANT la v2)
#      bash tests/v1.sh               compare les réponses actuelles à la référence
#
# Seuls le code de statut et le corps sont comparés : les en-têtes de dépréciation (partie 8) peuvent s'ajouter.
# ATTENTION : la base de démonstration est recréée au début (php DATA-BASE/init.php).
#
# Les dates du seed dépendent du jour (« il y a 20 jours ») : une date au bon format AAAA-MM-JJ est remplacée
# par le texte AAAA-MM-JJ avant la comparaison. Une date au mauvais format resterait visible dans le diff.

cd "$(dirname "$0")/.." || exit 1

BASE="${BASE:-http://localhost:8000}/api/v1"
REFERENCE="tests/v1/reference"
ACTUEL="tests/v1/actuel"
H='Content-Type: application/json'

if ! curl -s -o /dev/null "$BASE/commandes"; then
	echo "Le serveur ne répond pas sur $BASE. Lancez : php -S localhost:8000 -t public"
	exit 1
fi

DOSSIER="$ACTUEL"
[ "$1" = "--reference" ] && DOSSIER="$REFERENCE"
rm -rf "$DOSSIER"
mkdir -p "$DOSSIER"
php DATA-BASE/init.php >/dev/null || exit 1

# appel <nom> <arguments curl…> : enregistre « HTTP <code> » puis le corps dans <nom>.txt
appel() {
	local nom=$1; shift
	local corps="$DOSSIER/$nom.corps"
	local code
	code=$(curl -s -o "$corps" -w "%{http_code}" "$@")
	{
		echo "HTTP $code"
		sed -E 's/"date_cmd":"[0-9]{4}-[0-9]{2}-[0-9]{2}"/"date_cmd":"AAAA-MM-JJ"/g' "$corps"
		echo
	} > "$DOSSIER/$nom.txt"
	rm -f "$corps"
}

appel 01_liste              "$BASE/commandes"
appel 02_une                "$BASE/commandes/1"
appel 03_inexistante        "$BASE/commandes/99999"
appel 04_route_inconnue     "$BASE/inconnu"
appel 05_creation           -X POST "$BASE/commandes" -H "$H" -d '{"client_id":1,"lignes":[{"produit_id":1,"quantite":2},{"produit_id":2,"quantite":3}],"mode_reception":"retrait"}'
appel 06_validation         -X POST "$BASE/commandes" -H "$H" -d '{"client":"","montant":-5}'
appel 07_corps_invalide     -X POST "$BASE/commandes" -H "$H" -d '{client:'
appel 08_statut_confirmee   -X PUT "$BASE/commandes/16" -H "$H" -d '{"statut":"confirmee"}'
appel 09_transition_interdite -X PUT "$BASE/commandes/16" -H "$H" -d '{"statut":"livree"}'
appel 10_suppression_refusee -X DELETE "$BASE/commandes/16"
appel 11_annulation         -X PUT "$BASE/commandes/16" -H "$H" -d '{"statut":"annulee"}'
appel 12_suppression        -X DELETE "$BASE/commandes/16"
appel 13_lue_apres_suppression "$BASE/commandes/16"
appel 14_verbe_non_prevu    -X PATCH "$BASE/commandes/1"

php DATA-BASE/init.php >/dev/null

# Partie 8 : les en-têtes de dépréciation doivent être sur la v1, et seulement sur elle.
entetes() { curl -s -i "$1" | tr -d '\r' | grep -ciE '^(Deprecation|Sunset|Link):'; }
echo "En-têtes de dépréciation (Deprecation, Sunset, Link) :"
echo "  v1 : $(entetes "$BASE/commandes")/3   v1 route inconnue : $(entetes "$BASE/inconnu")/3   v2 : $(entetes "${BASE%/v1}/v2/commandes")/0"

if [ "$DOSSIER" = "$REFERENCE" ]; then
	echo "Référence enregistrée dans $REFERENCE ($(ls "$REFERENCE" | wc -l) réponses)."
	exit 0
fi

if [ ! -d "$REFERENCE" ]; then
	echo "Pas de référence : lancez d'abord bash tests/v1.sh --reference"
	exit 1
fi

DIFFERENCES=0
for fichier in "$REFERENCE"/*.txt; do
	nom=$(basename "$fichier")
	if diff -q "$fichier" "$ACTUEL/$nom" >/dev/null 2>&1; then
		echo "  [identique] ${nom%.txt}"
	else
		DIFFERENCES=$((DIFFERENCES + 1))
		echo "  [CHANGÉ]    ${nom%.txt}"
		diff "$fichier" "$ACTUEL/$nom" | sed 's/^/      /'
	fi
done
echo
if [ "$DIFFERENCES" -eq 0 ]; then
	echo "La v1 n'a pas changé : toutes les réponses sont identiques à la référence."
else
	echo "$DIFFERENCES réponse(s) de la v1 ont changé."
fi
[ "$DIFFERENCES" -eq 0 ]
