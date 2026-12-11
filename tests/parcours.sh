#!/bin/bash
# Tests automatiques des parcours importants de Tsena.
#
# Lancement, depuis la racine du projet :   bash tests/parcours.sh
#
# ATTENTION : le script recrée la base de démonstration (php DATA-BASE/init.php)
# au début et à la fin. Les données ajoutées à la main seront perdues.
#
# Le script lance lui-même un petit serveur PHP sur le port 8765, puis l'arrête.
# Il faut PHP et curl.

export MSYS_NO_PATHCONV=1
cd "$(dirname "$0")/.." || exit 1

PORT=8765
B="http://127.0.0.1:$PORT"
TMP="tests/tmp"
DB="DATA-BASE/supermarche.sqlite"
OK=0
KO=0

# ---------- Outils ----------
sql() {
	php -r '$p = new PDO("sqlite:" . $argv[1]); foreach ($p->query($argv[2])->fetchAll(PDO::FETCH_NUM) as $l) echo implode("|", $l), "\n";' "$DB" "$1"
}
csrf() { curl -s -c "$1" -b "$1" "$B$2" | grep -o 'name="_csrf" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
post() {
	local j=$1 page=$2 url=$3; shift 3
	local t; t=$(csrf "$j" "$page")
	curl -s -c "$j" -b "$j" -o /dev/null -w "%{http_code}" --data-urlencode "_csrf=$t" "$@" "$B$url"
}
code() { curl -s -b "$1" -o /dev/null -w "%{http_code}" "$B$2"; }
connexion() { rm -f "$1"; post "$1" /connexion /connexion --data-urlencode "email=$2" --data-urlencode "mot_de_passe=$3" >/dev/null; }
dernier_lien() { grep -o "/reinitialiser/[a-f0-9]*" app/log/mails.log 2>/dev/null | tail -1; }

verifier() { # verifier "description" "attendu" "obtenu"
	if [ "$2" = "$3" ]; then
		OK=$((OK + 1)); echo "  [OK]    $1"
	else
		KO=$((KO + 1)); echo "  [ÉCHEC] $1 (attendu : $2, obtenu : $3)"
	fi
}

nettoyer() {
	[ -n "$SERVEUR" ] && kill "$SERVEUR" 2>/dev/null
	php DATA-BASE/init.php >/dev/null
	rm -rf "$TMP"
	find app/log -type f ! -name .gitkeep -delete
}
trap nettoyer EXIT

# ---------- Préparation ----------
php DATA-BASE/init.php >/dev/null || { echo "Impossible de créer la base."; exit 1; }
find app/log -type f ! -name .gitkeep -delete
mkdir -p "$TMP"
php -S 127.0.0.1:$PORT -t public >/dev/null 2>&1 &
SERVEUR=$!
for _ in $(seq 1 20); do curl -s -o /dev/null "$B/ping" && break; sleep 0.3; done

V="$TMP/visiteur.txt"; touch "$V"
C="$TMP/client.txt";   connexion "$C" client1@supermarche.test 'Client123!'
G="$TMP/gestion.txt";  connexion "$G" gestion@supermarche.test 'Gestion123!'
A="$TMP/admin.txt";    connexion "$A" admin@supermarche.test 'Admin123!'

# ---------- 1. Connexion ----------
echo "1. Connexion"
verifier "le client connecté ouvre son profil" 200 "$(code "$C" /profil)"
avant=$(sql "SELECT COUNT(*) FROM audit_logs WHERE action = 'connexion_echouee'")
connexion "$TMP/mauvais.txt" client1@supermarche.test 'Faux123!'
verifier "un mauvais mot de passe ne connecte pas" 303 "$(code "$TMP/mauvais.txt" /profil)"
apres=$(sql "SELECT COUNT(*) FROM audit_logs WHERE action = 'connexion_echouee'")
verifier "l'échec est noté dans le journal" $((avant + 1)) "$apres"

# ---------- 2. Droits sur les pages ----------
echo "2. Droits"
verifier "journal : visiteur renvoyé vers la connexion" 303 "$(code "$V" /admin/journal)"
verifier "journal : client refusé"                      403 "$(code "$C" /admin/journal)"
verifier "journal : gestionnaire refusé"                403 "$(code "$G" /admin/journal)"
verifier "journal : administrateur accepté"             200 "$(code "$A" /admin/journal)"
verifier "gestion : client refusé"                      403 "$(code "$C" /gestion)"
verifier "gestion : gestionnaire accepté"               200 "$(code "$G" /gestion)"
verifier "corbeille : gestionnaire refusé"              403 "$(code "$G" /admin/corbeille)"

# ---------- 3. Mot de passe oublié ----------
echo "3. Mot de passe oublié"
avant=$(sql "SELECT COUNT(*) FROM tokens")
post "$TMP/r0.txt" /mot-de-passe-oublie /mot-de-passe-oublie --data-urlencode "email=personne@exemple.test" >/dev/null
verifier "adresse inconnue : aucun lien créé" "$avant" "$(sql "SELECT COUNT(*) FROM tokens")"

post "$TMP/r1.txt" /mot-de-passe-oublie /mot-de-passe-oublie --data-urlencode "email=client2@supermarche.test" >/dev/null
L=$(dernier_lien)
verifier "adresse connue : un lien est envoyé" 1 "$([ -n "$L" ] && echo 1 || echo 0)"
verifier "le lien ouvre la page du nouveau mot de passe" 200 "$(code "$TMP/r1.txt" "$L")"
post "$TMP/r1.txt" "$L" "$L" --data-urlencode 'mot_de_passe=Nouveau123!' --data-urlencode 'confirmation=Nouveau123!' --data-urlencode 'mot_de_passe_confirmation=Nouveau123!' >/dev/null
connexion "$TMP/r2.txt" client2@supermarche.test 'Nouveau123!'
verifier "connexion avec le nouveau mot de passe" 200 "$(code "$TMP/r2.txt" /profil)"
verifier "le lien déjà utilisé est refusé" "303 $B/mot-de-passe-oublie" "$(curl -s -o /dev/null -w "%{http_code} %{redirect_url}" "$B$L")"

post "$TMP/r3.txt" /mot-de-passe-oublie /mot-de-passe-oublie --data-urlencode "email=client3@supermarche.test" >/dev/null
L=$(dernier_lien)
sql "UPDATE tokens SET expire_at = datetime('now', '-1 minute') WHERE type = 'reset_mdp' AND utilise_at IS NULL" >/dev/null
verifier "le lien expiré est refusé" "303 $B/mot-de-passe-oublie" "$(curl -s -o /dev/null -w "%{http_code} %{redirect_url}" "$B$L")"

# ---------- 4. Commandes ----------
echo "4. Commandes"
statut=$(sql "SELECT statut FROM orders WHERE id = 1")
hist=$(sql "SELECT COUNT(*) FROM order_status_history WHERE order_id = 1")
post "$G" /gestion/commandes/1 /gestion/commandes/1/statut --data-urlencode 'statut=en_attente' >/dev/null
verifier "changement de statut interdit : statut inchangé" "$statut" "$(sql "SELECT statut FROM orders WHERE id = 1")"
verifier "changement de statut interdit : historique inchangé" "$hist" "$(sql "SELECT COUNT(*) FROM order_status_history WHERE order_id = 1")"

hist=$(sql "SELECT COUNT(*) FROM order_status_history WHERE order_id = 13")
post "$G" /gestion/commandes/13 /gestion/commandes/13/statut --data-urlencode 'statut=confirmee' >/dev/null
verifier "changement autorisé : commande confirmée" confirmee "$(sql "SELECT statut FROM orders WHERE id = 13")"
verifier "changement autorisé : une ligne d'historique en plus" $((hist + 1)) "$(sql "SELECT COUNT(*) FROM order_status_history WHERE order_id = 13")"

verifier "client : route de gestion refusée" 403 "$(post "$C" / /gestion/commandes/13/statut --data-urlencode 'statut=livree')"

connexion "$TMP/c4.txt" client4@supermarche.test 'Client123!'
verifier "e-mail non vérifié : le client est bien connecté" 200 "$(code "$TMP/c4.txt" /profil)"
verifier "e-mail non vérifié : commande bloquée (renvoi vers le panier)" "303 $B/panier" "$(curl -s -b "$TMP/c4.txt" -o /dev/null -w "%{http_code} %{redirect_url}" "$B/commander")"

# ---------- 5. Divers ----------
echo "5. Divers"
verifier "/ping répond (sert à détecter la perte de connexion)" 204 "$(code "$V" /ping)"
verifier "adresse inexistante : page 404" 404 "$(code "$V" /page-qui-n-existe-pas)"

# ---------- Résultat ----------
echo
echo "Résultat : $OK réussi(s), $KO échec(s)."
[ "$KO" -eq 0 ]
