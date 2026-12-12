# Gestion Stock API

API REST de gestion de stock multi-magasins développée avec Laravel 13 et PHP 8.4.

L'application permet de gérer plusieurs magasins, leurs vendeurs, un catalogue commun d'articles, les quantités disponibles et l'historique des mouvements de stock.

## 1. Technologies utilisées

- PHP 8.4+
- Laravel 13
- SQLite
- Laravel Sanctum
- Composer
- PHPUnit / Pest
- Postman ou Bruno
- Git

## 2. Fonctionnalités

### Gestion des magasins

- Créer un magasin.
- Consulter la liste des magasins.
- Consulter un magasin.
- Modifier un magasin.
- Supprimer un magasin lorsque ses dépendances le permettent.

### Gestion des vendeurs

- Créer un vendeur associé à un magasin.
- Consulter les vendeurs.
- Modifier un vendeur.
- Gérer l'état actif ou inactif d'un vendeur.
- Authentifier un vendeur avec son email et son mot de passe.

### Gestion des articles

- Créer un article.
- Consulter les articles.
- Modifier un article.
- Supprimer un article lorsque ses dépendances le permettent.

Chaque article possède un SKU unique.

Le prix est enregistré en centimes USD afin d'éviter les imprécisions liées aux nombres décimaux.

### Gestion des stocks

- Consulter les stocks par magasin et par article.
- Définir un seuil d'alerte par couple magasin/article.
- Identifier les stocks faibles.
- Consulter l'historique des mouvements.

### Opérations de stock

Trois types d'opérations sont disponibles :

- **Approvisionnement** : augmente le stock d'un magasin.
- **Vente** : diminue le stock d'un magasin.
- **Transfert** : retire une quantité du magasin source et l'ajoute au magasin destinataire.

Chaque opération génère un historique des mouvements.

## 3. Règles métier

- Une quantité d'opération doit être strictement positive.
- Une vente ne peut pas dépasser le stock disponible.
- Un transfert ne peut pas dépasser le stock disponible du magasin source.
- Un vendeur doit appartenir au magasin dans lequel il effectue une vente.
- Un vendeur inactif ne peut pas se connecter.
- Les transferts doivent concerner deux magasins différents.
- Les opérations de stock sont exécutées dans une transaction de base de données.
- Les mouvements conservent la quantité après chaque modification.
- Les opérations refusées ne doivent pas modifier les stocks.
- Un transfert produit deux mouvements : une sortie du magasin source et une entrée dans le magasin destinataire.

## 4. Installation

### Prérequis

Installer :

- PHP 8.4 ou supérieur.
- Composer.
- Git.

Les extensions PHP nécessaires à Laravel et SQLite doivent être activées.

### Cloner le projet

```bash
git clone https://github.com/Maelys008/Gestion-stock-api.git
cd Gestion-stock-api
```

### Installer les dépendances

```bash
composer install
```

### Configurer l'environnement

```bash
cp .env.example .env
php artisan key:generate
```

Sous Windows PowerShell, si la commande `cp` n'est pas disponible :

```powershell
Copy-Item .env.example .env
```

### Configurer SQLite

Dans le fichier `.env`, vérifier la configuration suivante :

```env
DB_CONNECTION=sqlite
```

Créer le fichier de base de données si nécessaire :

```powershell
New-Item database/database.sqlite -ItemType File -Force
```

Vérifier que les paramètres de connexion MySQL éventuellement présents dans `.env` ne remplacent pas la configuration SQLite.

### Exécuter les migrations et les données de démonstration

```bash
php artisan migrate --seed
```

Le seeder crée des magasins, des vendeurs, des articles et des stocks de démonstration.

**Attention :** le seeder de démonstration initialise les quantités de stock. Le relancer peut remettre les quantités aux valeurs initiales. Ne le relancez pas sur une base contenant des opérations que vous souhaitez conserver.

Pour repartir d'une base propre :

```bash
php artisan migrate:fresh --seed
```

Cette commande supprime les tables existantes avant de les recréer. Elle doit donc être utilisée uniquement lorsque la perte des données présentes est acceptable.

### Démarrer le serveur

```bash
php artisan serve
```

L'API est alors accessible à l'adresse :

```text
http://127.0.0.1:8000/api
```

## 5. Authentification

L'authentification utilise Laravel Sanctum avec des tokens Bearer.

### Connexion

`POST /api/login`

Exemple de requête :

```json
{
  "email": "vendeur1@example.com",
  "password": "password"
}
```

La réponse contient un token d'accès à utiliser dans l'en-tête `Authorization`.

### Consulter son profil

`GET /api/me`

En-têtes :

```http
Accept: application/json
Authorization: Bearer VOTRE_TOKEN
```

### Déconnexion

`POST /api/logout`

En-têtes :

```http
Accept: application/json
Authorization: Bearer VOTRE_TOKEN
```

La déconnexion révoque le token utilisé pour la requête.

### Vendeur de démonstration

Les identifiants attendus par la collection Postman sont :

```text
Email : vendeur1@example.com
Mot de passe : password
```

**Important :** pour que ces identifiants fonctionnent après une installation fraîche, le mot de passe doit être défini dans `DemoSeeder`. Une modification manuelle effectuée avec Tinker sur une base existante n'est pas automatiquement reproduite par le seeder.

Ces identifiants sont réservés au développement local et ne doivent pas être utilisés dans un environnement réel.

## 6. Principales routes API

Toutes les routes sont préfixées par `/api`.

### Authentification

| Méthode | Route | Description |
|---|---|---|
| POST | `/login` | Connexion |
| POST | `/logout` | Déconnexion |
| GET | `/me` | Profil du vendeur connecté |

### Magasins

| Méthode | Route | Description |
|---|---|---|
| GET | `/stores` | Liste des magasins |
| POST | `/stores` | Créer un magasin |
| GET | `/stores/{store}` | Consulter un magasin |
| PUT/PATCH | `/stores/{store}` | Modifier un magasin |
| DELETE | `/stores/{store}` | Supprimer un magasin |

### Vendeurs

| Méthode | Route | Description |
|---|---|---|
| GET | `/sellers` | Liste des vendeurs |
| POST | `/sellers` | Créer un vendeur |
| GET | `/sellers/{seller}` | Consulter un vendeur |
| PUT/PATCH | `/sellers/{seller}` | Modifier un vendeur |
| DELETE | `/sellers/{seller}` | Supprimer un vendeur |

### Articles

| Méthode | Route | Description |
|---|---|---|
| GET | `/articles` | Liste des articles |
| POST | `/articles` | Créer un article |
| GET | `/articles/{article}` | Consulter un article |
| PUT/PATCH | `/articles/{article}` | Modifier un article |
| DELETE | `/articles/{article}` | Supprimer un article |

### Stocks et opérations

| Méthode | Route | Description |
|---|---|---|
| GET | `/stocks` | Liste des stocks |
| GET | `/stocks/low` | Stocks faibles |
| GET | `/stores/{store}/articles/{article}/movements` | Historique des mouvements |
| GET | `/stock-operations` | Liste des opérations |
| POST | `/stock-operations/supply` | Approvisionnement |
| POST | `/stock-operations/sale` | Vente |
| POST | `/stock-operations/transfer` | Transfert |
| GET | `/stock-operations/{stockOperation}` | Consulter une opération |

Les paramètres de pagination et de filtrage sont disponibles sur les endpoints de liste concernés.

Exemples :

```text
GET /api/stocks?store_id=1&article_id=1
GET /api/stocks/low?store_id=1
GET /api/stock-operations?type=sale&per_page=10
```

## 7. Exemples d'opérations

### Approvisionnement

`POST /api/stock-operations/supply`

```json
{
  "store_id": 1,
  "article_id": 1,
  "quantity": 10,
  "reason": "Réception de marchandises"
}
```

### Vente

`POST /api/stock-operations/sale`

```json
{
  "store_id": 1,
  "article_id": 1,
  "seller_id": 1,
  "quantity": 2,
  "reason": "Vente au comptoir"
}
```

### Transfert

`POST /api/stock-operations/transfer`

```json
{
  "from_store_id": 1,
  "to_store_id": 2,
  "article_id": 1,
  "quantity": 5,
  "reason": "Rééquilibrage du stock"
}
```

## 8. Collection Postman

Une collection de requêtes est disponible dans le dépôt :

```text
docs/Gestion-Stock-API.postman_collection.json
```

Elle permet de tester les principaux scénarios métier de l'application.

La collection utilise des variables pour mémoriser automatiquement :

- L'URL de base de l'API.
- Le token d'authentification.
- Les identifiants des magasins.
- Les identifiants des articles.
- Les identifiants des vendeurs.
- Les quantités de stock avant et après certaines opérations.

### Exécution des 9 scénarios métier

La collection couvre les neuf scénarios suivants :

1. Créer deux magasins, un article et deux vendeurs.
2. Approvisionner le magasin principal.
3. Consulter le stock après approvisionnement.
4. Enregistrer une vente normale.
5. Refuser une vente supérieure au stock disponible et vérifier que le stock reste inchangé.
6. Refuser une vente effectuée par un vendeur d'un autre magasin et vérifier que le stock reste inchangé.
7. Transférer du stock entre deux magasins.
8. Refuser un transfert impossible et vérifier que les stocks source et destination restent inchangés.
9. Consulter l'historique des mouvements.

Ces scénarios sont exécutés à travers **22 requêtes Postman**, connexion comprise.

### Procédure d'exécution

Pour exécuter correctement tous les scénarios :

1. Préparer une base de données de test propre.
2. Vérifier que le seeder de démonstration définit bien le mot de passe `password` pour `vendeur1@example.com`.
3. Exécuter les migrations et les seeders :

```bash
php artisan migrate:fresh --seed
```

4. Démarrer le serveur :

```bash
php artisan serve
```

5. Ouvrir Postman.
6. Importer `docs/Gestion-Stock-API.postman_collection.json`.
7. Sélectionner la collection **Gestion Stock API - Scénarios de validation**.
8. Ouvrir le Collection Runner.
9. Lancer l'exécution de la collection dans l'ordre.

Les identifiants des ressources créées sont enregistrés automatiquement dans les variables de collection et réutilisés par les requêtes suivantes.

**Important :** la collection utilise des codes de magasins, un SKU et des adresses email fixes. Pour la rejouer, il faut repartir d'une base fraîche ou modifier ces valeurs afin d'éviter les conflits d'unicité.

La collection peut également être adaptée pour être utilisée dans Bruno.

## 9. Tests automatisés

Exécuter toute la suite de tests :

```bash
php artisan test
```

Exécuter uniquement les tests d'authentification :

```bash
php artisan test tests/Feature/Api/AuthApiTest.php
```

Exécuter les tests des opérations de stock :

```bash
php artisan test tests/Feature/StockOperationServiceTest.php
```

Les tests couvrent notamment :

- Les ressources API.
- Les validations des requêtes.
- Les opérations de stock.
- Les ventes et transferts refusés.
- Les erreurs JSON.
- Les endpoints HTTP.
- L'authentification et la révocation des tokens.

## 10. Organisation du code

```text
app/
├── Enums/
├── Exceptions/
├── Http/
│   ├── Controllers/
│   │   ├── Api/
│   │   │   └── AuthController.php
│   │   ├── ArticleController.php
│   │   ├── SellerController.php
│   │   ├── StockController.php
│   │   ├── StockOperationController.php
│   │   └── StoreController.php
│   ├── Requests/
│   └── Resources/
├── Models/
└── Services/
    └── StockOperationService.php

database/
├── factories/
├── migrations/
└── seeders/

routes/
└── api.php

tests/
├── Feature/
│   ├── Api/
│   ├── ResourcesAndValidationsTest.php
│   └── StockOperationServiceTest.php
└── Unit/

docs/
└── Gestion-Stock-API.postman_collection.json
```

Les responsabilités sont séparées :

- Les **Form Requests** valident les données reçues.
- Les **Controllers** reçoivent les requêtes et orchestrent les actions.
- Les **Services** contiennent les règles métier des opérations de stock.
- Les **Models** représentent les entités et leurs relations.
- Les **Resources** contrôlent la représentation JSON des données.
- Les **Exceptions** représentent les erreurs métier.
- Les **Tests** vérifient les comportements attendus.

## 11. Gestion des erreurs

L'API retourne des réponses JSON pour les requêtes API.

Principaux codes HTTP utilisés :

| Code | Signification |
|---|---|
| 200 | Requête réussie |
| 201 | Ressource créée |
| 204 | Suppression réussie sans contenu |
| 401 | Authentification absente ou invalide |
| 404 | Ressource introuvable |
| 422 | Erreur de validation ou règle métier non respectée |

Les erreurs métier sont identifiées par une propriété `code` dans le JSON de réponse.

| Code métier | Signification |
|---|---|
| `insufficient_stock` | Stock insuffisant pour réaliser l'opération |
| `seller_store_mismatch` | Le vendeur n'appartient pas au magasin concerné |
| `invalid_stock_operation` | Opération de stock invalide |

Exemple de réponse en cas de stock insuffisant :

```json
{
  "message": "Insufficient stock.",
  "code": "insufficient_stock",
  "details": {
    "requested": 999999,
    "available": 10
  }
}
```

## 12. Mes choix de conception

### Séparation entre `stock_operations` et `stock_movements`

Une opération (`supply`, `sale` ou `transfer`) représente un événement métier identifié par un UUID et un type.

Chaque opération génère un ou plusieurs mouvements qui détaillent son impact sur les stocks des magasins.

**Pourquoi ?**

Un transfert entre deux magasins génère deux mouvements :

- Une sortie du magasin source.
- Une entrée dans le magasin destinataire.

Ces deux mouvements appartiennent à une seule opération. Cette organisation permet de conserver une trace complète de l'opération et de retrouver son historique.

### Décrémentation conditionnelle plutôt que `lockForUpdate()`

La diminution du stock utilise une mise à jour conditionnelle de la forme :

```sql
UPDATE stocks
SET quantity = quantity - ?
WHERE id = ?
AND quantity >= ?
```

Le résultat de cette mise à jour est vérifié pour détecter un stock insuffisant.

**Pourquoi ?**

Cette approche évite de diminuer une quantité lorsque le stock disponible est inférieur à la quantité demandée.

SQLite ne fournit pas le même mécanisme de verrouillage de lignes que MySQL ou PostgreSQL. Une mise à jour conditionnelle permet donc de vérifier et de modifier la quantité dans une seule instruction SQL.

### Transactions pour les opérations de stock

Chaque opération métier est encapsulée dans une transaction de base de données avec plusieurs tentatives configurées.

**Pourquoi ?**

Une vente ou un transfert peut nécessiter plusieurs modifications :

- Modifier les quantités en stock.
- Créer l'opération métier.
- Enregistrer les mouvements correspondants.

La transaction permet de valider l'ensemble des modifications ou de les annuler en cas d'échec. Elle évite ainsi de conserver un stock modifié sans son historique correspondant.


### Seuil d'alerte défini par magasin et par article

Le seuil d'alerte est défini pour chaque couple magasin/article.

**Pourquoi ?**

Les besoins en stock peuvent varier d'un magasin à l'autre. Un seuil propre à chaque couple permet d'adapter les alertes aux besoins de chaque point de vente.

### Authentification avec Laravel Sanctum

L'authentification repose sur Laravel Sanctum et des tokens Bearer associés aux vendeurs.

**Pourquoi ?**

Sanctum fournit une solution intégrée à Laravel pour gérer les tokens d'accès API sans dépendre d'un service externe.

## 13. Limites et améliorations possibles

Certaines améliorations restent à apporter :

- Protéger toutes les routes métier avec `auth:sanctum`.
- Utiliser systématiquement le vendeur authentifié pour les ventes au lieu d'accepter librement un `seller_id`.
- Restreindre l'accès aux données selon le magasin du vendeur.
- Révoquer ou invalider les tokens des vendeurs désactivés.
- Ajouter des tests de concurrence adaptés au moteur de base de données utilisé.
- Ajouter Docker et une configuration de déploiement.
- Ajouter une documentation OpenAPI/Swagger.

### Protection des routes

Dans la version actuelle, les routes `/api/me` et `/api/logout` sont protégées par `auth:sanctum`.

Les routes métier, notamment celles concernant les magasins, les vendeurs, les articles, les stocks et les opérations de stock, ne sont pas toutes protégées par ce middleware.

La protection globale des routes métier et la gestion des autorisations par magasin constituent donc une amélioration importante à prévoir avant toute utilisation en production.

### Concurrence et base de données

SQLite est utilisé pour faciliter l'installation et les tests locaux.

La mise à jour conditionnelle du stock et les transactions contribuent à protéger la cohérence des opérations. Toutefois, le comportement de concurrence et les mécanismes de verrouillage devront être réévalués et testés si l'application passe à un moteur de base de données tel que MySQL ou PostgreSQL.

## 14. Licence

Projet réalisé dans un cadre de développement. La licence peut être définie selon les conditions de distribution souhaitées.