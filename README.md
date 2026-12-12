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

Le prix est enregistré en centimes USD afin d'éviter les imprécisions des nombres décimaux.

### Gestion des stocks

- Consulter les stocks par magasin et par article.
- Définir un seuil d'alerte par couple magasin/article.
- Identifier les stocks faibles.
- Consulter l'historique des mouvements.

### Opérations de stock

Trois types d'opérations sont disponibles :

- **Approvisionnement** : augmente le stock d'un magasin.
- **Vente** : diminue le stock d'un magasin.
- **Transfert** : retire une quantité d'un magasin source et l'ajoute à un magasin destinataire.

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
cd gestion-stock-api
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

Dans `.env` :

```env
DB_CONNECTION=sqlite
```

Créer le fichier de base de données si nécessaire :

```powershell
New-Item database/database.sqlite -ItemType File -Force
```

Vérifier que les paramètres SQLite de `.env` ne contiennent pas une configuration MySQL résiduelle.

### Exécuter les migrations et les données de démonstration

```bash
php artisan migrate --seed
```

Le seeder crée des magasins, des vendeurs, des articles et des stocks de démonstration.

**Attention :** le seeder de démonstration initialise les quantités de stock. Le relancer peut remettre les quantités aux valeurs initiales. Ne le relancez pas sur une base contenant des opérations que vous souhaitez conserver.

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

Exemple :

```json
{
  "email": "vendeur1@example.com",
  "password": "password"
}
```

La réponse contient un token d'accès.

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

### Vendeurs de démonstration

Si le seeder attribue le mot de passe de démonstration :

```text
Email : vendeur1@example.com
Mot de passe : password
```

Ces identifiants sont réservés au développement local. Ils doivent être remplacés dans tout environnement réel.

## 6. Principales routes API

Toutes les routes sont préfixées par `/api`.

| Méthode | Route | Description |
|---|---|---|
| POST | `/login` | Connexion |
| POST | `/logout` | Déconnexion |
| GET | `/me` | Profil du vendeur connecté |
| GET | `/stores` | Liste des magasins |
| POST | `/stores` | Créer un magasin |
| GET | `/stores/{store}` | Consulter un magasin |
| PUT/PATCH | `/stores/{store}` | Modifier un magasin |
| DELETE | `/stores/{store}` | Supprimer un magasin |
| GET | `/sellers` | Liste des vendeurs |
| POST | `/sellers` | Créer un vendeur |
| PUT/PATCH | `/sellers/{seller}` | Modifier un vendeur |
| GET | `/articles` | Liste des articles |
| POST | `/articles` | Créer un article |
| GET | `/articles/{article}` | Consulter un article |
| PUT/PATCH | `/articles/{article}` | Modifier un article |
| DELETE | `/articles/{article}` | Supprimer un article |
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

Une collection de requêtes est disponible ici :

```text
docs/Gestion-Stock-API.postman_collection.json
```

Pour l'utiliser :

1. Démarrer le serveur Laravel.
2. Ouvrir Postman.
3. Importer le fichier JSON.
4. Exécuter la requête Login.
5. Utiliser les autres requêtes de la collection.

La collection utilise des variables pour l'URL de base, le token, les identifiants des magasins, des articles et des vendeurs.

Elle peut également être importée dans Bruno.

## 9. Tests automatisés

Exécuter toute la suite :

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
│   │   └── Api/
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

- Les **Form Requests** valident les entrées.
- Les **Controllers** reçoivent les requêtes et orchestrent les actions.
- Les **Services** contiennent les règles métier des opérations de stock.
- Les **Models** représentent les entités et leurs relations.
- Les **Resources** contrôlent la représentation JSON.
- Les **Exceptions** représentent les erreurs métier.
- Les **Tests** vérifient les comportements attendus.

## 11. Gestion des erreurs

L'API retourne des réponses JSON pour les requêtes API.

Principaux codes HTTP utilisés :

| Code | Signification |
|---|---|
| 200 | Requête réussie |
| 201 | Ressource créée, si configuré sur l'endpoint |
| 204 | Suppression réussie sans contenu |
| 401 | Authentification absente ou invalide |
| 404 | Ressource introuvable |
| 422 | Erreur de validation ou règle métier non respectée |

Les erreurs métier de stock sont notamment identifiées par des codes comme `insufficient_stock`, `seller_store_mismatch` et `invalid_stock_operation`.

## 12. Limites et améliorations possibles

- Protéger toutes les routes métier avec `auth:sanctum`.
- Utiliser systématiquement le vendeur authentifié pour les ventes au lieu d'accepter librement un `seller_id`.
- Restreindre l'accès aux données selon le magasin du vendeur.
- Révoquer ou invalider les tokens des vendeurs désactivés.
- Ajouter des tests de concurrence adaptés au moteur de base de données utilisé.
- Ajouter Docker et une configuration de déploiement.
- Ajouter une documentation OpenAPI/Swagger.

SQLite est utilisé pour faciliter l'installation et les tests locaux. Le comportement de concurrence et les mécanismes de verrouillage devront être réévalués si l'application passe à un autre moteur de base de données.

## 13. Licence

Projet réalisé dans un cadre de développement et d'apprentissage. La licence peut être définie selon les conditions de distribution souhaitées.
