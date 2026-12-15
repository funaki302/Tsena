# API REST de Tsena — commandes

Cette API donne accès aux commandes de la supérette Tsena en JSON. Elle utilise les mêmes données et les mêmes règles que le site : une commande créée par l'API apparaît dans l'espace gestion, et inversement.

Deux versions existent :

| Version | Adresse | État |
|---|---|---|
| v2 | `/api/v2` | **Stable** — à utiliser pour tout nouveau développement |
| v1 | `/api/v1` | **Dépréciée** — retrait le 30 juin 2027 (voir le [calendrier](#calendrier)) |

---

## 1. Démarrer

```bash
php DATA-BASE/init.php            # crée la base avec les données de démonstration
php -S localhost:8000 -t public   # lance le serveur
curl http://localhost:8000/api/v2/commandes
```

Toutes les adresses de ce document commencent par `http://localhost:8000`.

**Sous Windows PowerShell**, `curl` n'est pas le vrai curl : tapez `curl.exe`, ou utilisez Git Bash. Les exemples avec un corps JSON sont écrits pour Git Bash.

**Accès** : l'API est ouverte, sans clé ni connexion. C'est le choix du TP ; en production, les écritures devraient être réservées au personnel (clé d'API ou jeton).

### Conventions

- Corps des requêtes et des réponses : JSON en UTF-8. Envoyez l'en-tête `Content-Type: application/json`.
- Montants : en **Ariary**, nombres entiers (jamais de virgule).
- Dates : jour local, format `AAAA-MM-JJ`.
- Les commandes sont triées de la plus ancienne à la plus récente.

### Données de démonstration utiles

| Clients (`client_id`) | Produits (`produit_id`) |
|---|---|
| 1 Hery Randria · 2 Fanja Rabe · 3 Tojo Andrianina · 4 Mialy Razafy · 5 Jean Rakotobe · 6 Lalao Ravao | 1 Riz blanc 1 kg (3 500 Ar) · 2 Riz makalioka 1 kg (4 200 Ar) · 3 Huile de soja 1 L (9 500 Ar) · 4 Sucre 1 kg (5 000 Ar) · 5 Farine 1 kg (4 000 Ar) |

---

## 2. Règles de gestion (communes aux deux versions)

**Statuts d'une commande** et changements permis (une étape à la fois) :

```
en_attente → confirmee → en_preparation → prete → livree
```

Tant qu'elle n'est pas livrée, une commande peut aussi passer à `annulee`. `livree` et `annulee` sont définitifs. Passer à `annulee` remet les produits en stock.

**Création** : on n'envoie pas de montant. Le serveur le calcule avec les prix du jour, ajoute 3 000 Ar de frais pour une livraison, et retire les produits du stock. Il refuse :

- un panier sous le minimum de **5 000 Ar** ;
- plus de **50** unités d'un même produit ;
- un produit absent, retiré de la vente ou en stock insuffisant ;
- une livraison sans adresse.

**Modification** : seul le statut peut changer. Le client, le montant et la date d'une commande passée ne se modifient pas.

**Suppression** : seulement pour une commande `livree` ou `annulee`. Une commande en cours garde du stock réservé : il faut d'abord l'annuler. La suppression masque la commande, et son historique reste en base.

**Anti-doublon** : à la création, vous pouvez envoyer `jeton_envoi` (64 caractères hexadécimaux en minuscules, tirés au hasard). Si la même requête est renvoyée avec le même jeton (par exemple après une coupure réseau), la commande n'est pas créée deux fois. La réponse donne la commande déjà créée.

---

## 3. Version 2 (stable)

### Format d'une commande

```json
{
  "id": 17,
  "numero": "CMD-2026-000017",
  "client": "Fanja Rabe",
  "montant": { "valeur": 11000, "devise": "MGA" },
  "statut": "en_attente",
  "date_commande": "2026-12-15"
}
```

Chaque réponse réussie est entourée d'un objet `data`. La liste ajoute aussi `meta`.

### Routes

| Verbe | Adresse | Description | Succès | Erreurs |
|---|---|---|---|---|
| GET | `/api/v2/commandes` | Liste paginée, filtrable | 200 | 400 |
| GET | `/api/v2/commandes/{id}` | Une commande | 200 | 404 |
| POST | `/api/v2/commandes` | Créer une commande | 201 + `Location` | 400, 409 |
| PUT | `/api/v2/commandes/{id}` | Changer le statut | 200 | 400, 404, 409 |
| DELETE | `/api/v2/commandes/{id}` | Supprimer une commande terminée | 204 (sans corps) | 404, 409 |

#### GET /api/v2/commandes

Paramètres facultatifs :

| Paramètre | Valeur | Par défaut |
|---|---|---|
| `page` | entier ≥ 1 | 1 |
| `limite` | entier de 1 à 100 | 10 |
| `statut` | un des statuts ci-dessus | tous |

Une page après la fin renvoie `"data": []`, avec le bon `total`.

```bash
curl "http://localhost:8000/api/v2/commandes?page=1&limite=2&statut=livree"
```
```json
HTTP/1.1 200 OK

{"data":[{"id":1,"numero":"CMD-2026-000001","client":"Hery Randria","montant":{"valeur":38500,"devise":"MGA"},"statut":"livree","date_commande":"2026-11-17"},
         {"id":2,"numero":"CMD-2026-000002","client":"Fanja Rabe","montant":{"valeur":30000,"devise":"MGA"},"statut":"livree","date_commande":"2026-11-20"}],
 "meta":{"page":1,"limite":2,"total":5}}
```

#### GET /api/v2/commandes/{id}

```bash
curl http://localhost:8000/api/v2/commandes/3
```
```json
HTTP/1.1 200 OK

{"data":{"id":3,"numero":"CMD-2026-000003","client":"Jean Rakotobe","montant":{"valeur":104000,"devise":"MGA"},"statut":"livree","date_commande":"2026-11-23"}}
```

#### POST /api/v2/commandes

| Champ | Obligatoire | Description |
|---|---|---|
| `client_id` | oui | identifiant de la fiche client |
| `lignes` | oui | liste non vide de `{"produit_id": entier, "quantite": entier}`, chaque produit une seule fois |
| `mode_reception` | oui | `"livraison"` ou `"retrait"` |
| `adresse_livraison` | pour une livraison | texte, 300 caractères au plus |
| `jeton_envoi` | non | anti-doublon (voir les règles) |

```bash
curl -i -X POST http://localhost:8000/api/v2/commandes \
  -H "Content-Type: application/json" \
  -d '{"client_id":2,"lignes":[{"produit_id":1,"quantite":2},{"produit_id":5,"quantite":1}],"mode_reception":"retrait"}'
```
```json
HTTP/1.1 201 Created
Location: /api/v2/commandes/17

{"data":{"id":17,"numero":"CMD-2026-000017","client":"Fanja Rabe","montant":{"valeur":11000,"devise":"MGA"},"statut":"en_attente","date_commande":"2026-12-15"}}
```

#### PUT /api/v2/commandes/{id}

Corps : `{"statut": "..."}`. Vous pouvez aussi renvoyer l'objet complet reçu : les autres champs doivent alors rester identiques.

```bash
curl -X PUT http://localhost:8000/api/v2/commandes/17 \
  -H "Content-Type: application/json" -d '{"statut":"confirmee"}'
```
```json
HTTP/1.1 200 OK

{"data":{"id":17,"numero":"CMD-2026-000017","client":"Fanja Rabe","montant":{"valeur":11000,"devise":"MGA"},"statut":"confirmee","date_commande":"2026-12-15"}}
```

Saut d'étape refusé :

```json
HTTP/1.1 409 Conflict

{"erreur":{"code":"CONFLIT","message":"Transition interdite : une commande « Confirmée » ne peut pas devenir « Livrée ».","champs":{}}}
```

#### DELETE /api/v2/commandes/{id}

```bash
curl -X PUT http://localhost:8000/api/v2/commandes/17 -H "Content-Type: application/json" -d '{"statut":"annulee"}'
curl -i -X DELETE http://localhost:8000/api/v2/commandes/17
```
```
HTTP/1.1 204 No Content
```

Ensuite, `GET /api/v2/commandes/17` répond `404`.

### Erreurs (v2)

Toutes les erreurs ont la même forme. `champs` est toujours présent ; il est vide quand l'erreur ne vient pas d'un champ précis.

```json
HTTP/1.1 400 Bad Request

{"erreur":{"code":"VALIDATION","message":"Données invalides","champs":{
  "client_id":"entier positif attendu",
  "lignes":"liste non vide attendue, par exemple [{\"produit_id\": 1, \"quantite\": 2}]",
  "mode_reception":"« livraison » ou « retrait » attendu"}}}
```

| Code HTTP | `code` | Quand |
|---|---|---|
| 400 | `VALIDATION` | Donnée ou paramètre refusé (tous les champs faux sont listés) |
| 400 | `CORPS_INVALIDE` | Le corps n'est pas un objet JSON |
| 404 | `INTROUVABLE` | La commande n'existe pas (ou a été supprimée) |
| 404 | `ROUTE_INTROUVABLE` | L'adresse n'existe pas (y compris une version inconnue comme `/api/v9`) |
| 405 | `METHODE_NON_AUTORISEE` | Verbe non prévu ; l'en-tête `Allow` donne les verbes acceptés |
| 409 | `CONFLIT` | Demande correcte mais impossible maintenant : stock insuffisant, saut d'étape, suppression d'une commande en cours |
| 500 | `ERREUR_INTERNE` | Erreur du serveur ; le message donne un code d'incident à transmettre |

---

## 4. Version 1 (dépréciée)

Même chemin et mêmes verbes qu'en v2, sous `/api/v1`, mais :

- la liste est un tableau simple, avec **toutes** les commandes, sans pagination ni filtre ;
- une commande seule est renvoyée sans `data` ;
- le montant est un nombre, et la date s'appelle `date_cmd` ;
- une erreur est un simple message : `{"erreur": "montant : entier positif attendu"}` (une seule erreur à la fois).

Chaque réponse de la v1 porte ces en-têtes :

```
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/commandes/3>; rel="successor-version"
```

`Link` donne l'adresse équivalente en v2.

| Verbe | Adresse | Succès | Erreurs |
|---|---|---|---|
| GET | `/api/v1/commandes` | 200 | — |
| GET | `/api/v1/commandes/{id}` | 200 | 404 |
| POST | `/api/v1/commandes` | 201 + `Location` | 400, 409 |
| PUT | `/api/v1/commandes/{id}` | 200 | 400, 404, 409 |
| DELETE | `/api/v1/commandes/{id}` | 204 | 404, 409 |

Les corps envoyés (POST, PUT) sont les mêmes qu'en v2.

```bash
curl -i http://localhost:8000/api/v1/commandes/3
```
```json
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/commandes/3>; rel="successor-version"

{"id":3,"numero":"CMD-2026-000003","client":"Jean Rakotobe","montant":104000,"statut":"livree","date_cmd":"2026-11-23"}
```

```bash
curl http://localhost:8000/api/v1/commandes
```
```json
HTTP/1.1 200 OK

[{"id":1,"numero":"CMD-2026-000001","client":"Hery Randria","montant":38500,"statut":"livree","date_cmd":"2026-11-17"},
 {"id":2,"numero":"CMD-2026-000002","client":"Fanja Rabe","montant":30000,"statut":"livree","date_cmd":"2026-11-20"}, ...]
```

```bash
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client_id":2,"lignes":[{"produit_id":1,"quantite":2},{"produit_id":5,"quantite":1}],"mode_reception":"livraison","adresse_livraison":"Lot II A 12, Antanimena"}'
```
```json
HTTP/1.1 201 Created
Location: /api/v1/commandes/16

{"id":16,"numero":"CMD-2026-000016","client":"Fanja Rabe","montant":14000,"statut":"en_attente","date_cmd":"2026-12-15"}
```
(11 000 Ar de produits + 3 000 Ar de livraison.)

```bash
curl -X PUT http://localhost:8000/api/v1/commandes/16 -H "Content-Type: application/json" -d '{"statut":"confirmee"}'
```
```json
HTTP/1.1 200 OK

{"id":16,"numero":"CMD-2026-000016","client":"Fanja Rabe","montant":14000,"statut":"confirmee","date_cmd":"2026-12-15"}
```

```bash
curl -X PUT http://localhost:8000/api/v1/commandes/16 -H "Content-Type: application/json" -d '{"statut":"annulee"}'
curl -i -X DELETE http://localhost:8000/api/v1/commandes/16
```
```
HTTP/1.1 204 No Content
```

```bash
curl -X POST http://localhost:8000/api/v1/commandes -H "Content-Type: application/json" -d '{"client":"","montant":-5}'
```
```json
HTTP/1.1 400 Bad Request

{"erreur":"montant : entier positif attendu"}
```

---

## 5. Différences entre la v1 et la v2

| # | Changement | v1 | v2 |
|---|---|---|---|
| 1 | Enveloppe de la réponse | `[ {...}, {...} ]` | `{ "data": [...], "meta": {...} }` |
| 2 | Nom du champ date | `date_cmd` | `date_commande` |
| 3 | Forme du montant | `15000` | `{ "valeur": 15000, "devise": "MGA" }` |
| 4 | Pagination | aucune | `?page=1&limite=10` + `meta` |
| 5 | Filtre | aucun | `?statut=livree` |
| 6 | Format d'erreur | `{ "erreur": "..." }` | `{ "erreur": { "code": "VALIDATION", "message": "...", "champs": {...} } }` |

Ce qui ne change pas : les adresses (à part `/v1` → `/v2`), les verbes, les codes HTTP, les corps envoyés et les règles de gestion.

---

## Calendrier

| Date | Étape |
|---|---|
| 15/12/2026 | Sortie de la v2. La v1 est **dépréciée** : elle marche toujours, mais chaque réponse porte les en-têtes `Deprecation`, `Sunset` et `Link`. |
| 30/06/2027, 23 h 59 (GMT) | **Retrait** de la v1 (date de l'en-tête `Sunset`). Ensuite, `/api/v1/...` répondra `404`. |

---

## Passer de la v1 à la v2

Remplacez `/api/v1` par `/api/v2` dans les adresses, puis lisez la commande dans `data`.
Pour une liste, parcourez `data` page par page (`?page=`) jusqu'à ce que `page × limite` dépasse `meta.total`.
Lisez le montant dans `montant.valeur`, et la date dans `date_commande` au lieu de `date_cmd`.
Pour les erreurs, affichez `erreur.message` et, si `erreur.champs` n'est pas vide, le message de chaque champ.
Les corps envoyés ne changent pas : seuls la lecture des réponses et les adresses sont à adapter.
