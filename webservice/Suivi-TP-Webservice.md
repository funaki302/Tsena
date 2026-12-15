# Suivi — TP Webservices REST avec versions

**Binôme** : funaki302(ETU004169), Coralie(ETU004250)
**Classe / promotion** : Prom 18
**Dépôt Git** : (https://github.com/funaki302/Tsena.git)

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 5 | les todo |
| 1 | Isoler le modèle | Fait | | deja adapter a notre structure de depart |
| 2 | Première route API v1 | Fait | 55 | feat(api): GET /api/v1/commandes |
| 3 | Codes HTTP et erreurs JSON | Fait | 20 | feat(api): réponses d'erreur JSON |
| 4 | POST, PUT, DELETE | À faire | | |
| 5 | Validation et format d'erreur v1 | À faire | | |
| 6 | Pourquoi versionner (exercice) | À faire | | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
(commande + réponse)
curl.exe -i http://localhost:8000/api/v1/commandes :
[{"id":1,"numero":"CMD-2026-000001","client":"Hery Randria","montant":38500,"statut":"livree","date_cmd":"2026-11-17"},{"id":2,"numero":"CMD-2026-000002","client":"Fanja Rabe","montant":30000,"statut":"livree","date_cmd":"2026-11-20"},{"id":3,"numero":"CMD-2026-000003","client":"Jean Rakotobe","montant":104000,"statut":"livree","date_cmd":"2026-11-23"},{"id":4,"numero":"CMD-2026-000004","client":"Tojo Andrianina","montant":51000,"statut":"livree","date_cmd":"2026-11-27"},{"id":5,"numero":"CMD-2026-000005","client":"Hery Randria","montant":50200,"statut":"livree","date_cmd":"2026-12-01"},{"id":6,"numero":"CMD-2026-000006","client":"Mialy Razafy","montant":26000,"statut":"annulee","date_cmd":"2026-12-03"},{"id":7,"numero":"CMD-2026-000007","client":"Fanja Rabe","montant":23600,"statut":"prete","date_cmd":"2026-12-10"},{"id":8,"numero":"CMD-2026-000008","client":"Lalao Ravao","montant":30500,"statut":"prete","date_cmd":"2026-12-11"},{"id":9,"numero":"CMD-2026-000009","client":"Tojo Andrianina","montant":38500,"statut":"en_preparation","date_cmd":"2026-12-12"},{"id":10,"numero":"CMD-2026-000010","client":"Hery Randria","montant":32200,"statut":"en_preparation","date_cmd":"2026-12-13"},{"id":11,"numero":"CMD-2026-000011","client":"Mialy Razafy","montant":35000,"statut":"confirmee","date_cmd":"2026-12-13"},{"id":12,"numero":"CMD-2026-000012","client":"Jean Rakotobe","montant":22500,"statut":"confirmee","date_cmd":"2026-12-14"},{"id":13,"numero":"CMD-2026-000013","client":"Fanja Rabe","montant":18000,"statut":"en_attente","date_cmd":"2026-12-14"},{"id":14,"numero":"CMD-2026-000014","client":"Tojo Andrianina","montant":13500,"statut":"en_attente","date_cmd":"2026-12-15"},{"id":15,"numero":"CMD-2026-000015","client":"Lalao Ravao","montant":42000,"statut":"en_attente","date_cmd":"2026-12-15"},{"id":16,"numero":"CMD-2026-000016","client":"Funaki Live","montant":12000,"statut":"en_attente","date_cmd":"2026-12-15"}]


curl.exe -i http://localhost:8000/api/v1/commandes/2
HTTP/1.1 200 OK
Host: localhost:8000
Date: Tue, 15 Dec 2026 07:09:57 GMT
Connection: close
X-Powered-By: PHP/8.2.12
Set-Cookie: tracy-session=ab5ce38888; expires=Wed, 15 Dec 2027 13:09:57 GMT; Max-Age=31557600; path=/; HttpOnly
Set-Cookie: tsena_session=5ffuh2cfe3ns0ettv8o1p3163s; path=/; HttpOnly; SameSite=Lax
Expires: Thu, 19 Nov 1981 08:52:00 GMT
Cache-Control: no-store, no-cache, must-revalidate
Pragma: no-cache
Content-Type: application/json

{"id":2,"numero":"CMD-2026-000002","client":"Fanja Rabe","montant":30000,"statut":"livree","date_cmd":"2026-11-20"}
```

### Partie 3 — 404 JSON

```
(commande + réponse)
curl -i http://localhost:8000/api/v1/commandes/99999
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Tue, 15 Dec 2026 07:24:06 GMT
Connection: close
X-Powered-By: PHP/8.3.32
Set-Cookie: tracy-session=8eabf54779; expires=Wed, 15 Dec 2027 13:24:06 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: tsena_session=bdd8h8q02bp4d79khfu738doi3; path=/; HttpOnly; SameSite=Lax
X-Frame-Options: SAMEORIGIN
Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-13c81b5a4fbd782d310ea0d4b955bc09' 'strict-dynamic'; style-src 'self'  'unsafe-inline'; img-src 'self' data:;
X-XSS-Protection: 1; mode=block
X-Content-Type-Options: nosniff
Referrer-Policy: no-referrer-when-downgrade
Strict-Transport-Security: max-age=31536000; includeSubDomains; preload
Permissions-Policy: geolocation=()
Expires: Mon, 26 Jul 1997 05:00:00 GMT
Cache-Control: no-store, no-cache, must-revalidate, max-age=0
Pragma: no-cache
Content-Type: application/json
{"erreur":"Route introuvable"}


curl -i http://localhost:8000/api/v1/inconnu
HTTP/1.1 404 Not Found
Host: localhost:8000
Date: Tue, 15 Dec 2026 07:24:52 GMT
Connection: close
X-Powered-By: PHP/8.3.32
Set-Cookie: tracy-session=e19ef58306; expires=Wed, 15 Dec 2027 13:24:52 GMT; Max-Age=31557600; path=/; HttpOnly; SameSite=Lax
Set-Cookie: tsena_session=kqbp7j7lu8cn6ha8v5rap0dg6o; path=/; HttpOnly; SameSite=Lax
X-Frame-Options: SAMEORIGIN
Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-3e259b132d5a7d400e73e67131e30b04' 'strict-dynamic'; style-src 'self'  'unsafe-inline'; img-src 'self' data:;
X-XSS-Protection: 1; mode=block
X-Content-Type-Options: nosniff
Referrer-Policy: no-referrer-when-downgrade
Strict-Transport-Security: max-age=31536000; includeSubDomains; preload
Permissions-Policy: geolocation=()
Expires: Mon, 26 Jul 1997 05:00:00 GMT
Cache-Control: no-store, no-cache, must-revalidate, max-age=0
Pragma: no-cache
Content-Type: application/json
{"erreur":"Route introuvable"}
```

### Partie 4 — POST / PUT / DELETE

```
(commandes + codes de statut obtenus)
```

### Partie 5 — Validation (400)

```
(commande + réponse)
```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | | |
| 2 | Renommer `date_cmd` en `date_commande` | | |
| 3 | Passer `montant` à un objet `{valeur, devise}` | | |
| 4 | Ajouter le paramètre facultatif `?statut=` | | |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | | |
| 6 | Renvoyer 404 au lieu d'une liste vide | | |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

…

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

…

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

…

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

…

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | | |
| Un élément | | |
| Élément inexistant (404) | | |
| Création | | |
| Validation (400) | | |
| Suppression | | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| | | |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| | | | | |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| | | |
| | | |

---

## 9. Bilan

**Trois notions retenues :**

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


