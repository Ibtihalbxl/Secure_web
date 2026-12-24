# Architecture du système

## Vue des composants

```mermaid
flowchart LR
  V[Visiteur / client] -->|HTTPS en déploiement| A[Apache XAMPP]
  AD[Administrateur] -->|HTTPS en déploiement| A
  A --> W[Pages PHP publiques]
  A --> M[Pages PHP administration]
  W --> S[Sessions PHP et jetons CSRF]
  M --> S
  W --> F[Validation, autorisation et logique métier]
  M --> F
  F --> P[PDO et requêtes préparées]
  P --> DB[(MySQL / MariaDB)]
  DB --> U[Utilisateurs et rôles]
  DB --> C[Catalogue, panier et favoris]
  DB --> O[Commandes et mouvements de stock]
  DB --> L[Journal de sécurité]
```

## Flux principaux

1. Le navigateur envoie une requête à Apache. PHP démarre une session avec un cookie HttpOnly, SameSite=Lax et Secure sous HTTPS.
2. Les pages valident les données côté serveur. Toute mutation POST vérifie un jeton CSRF.
3. La couche PHP applique les rôles et la propriété des ressources avant les requêtes PDO préparées.
4. À la validation de commande, les lignes produits sont verrouillées dans une transaction; prix, stock et total sont lus depuis MySQL. Les articles, la commande, le décrément de stock et la suppression du panier sont commités ensemble.
5. Les sorties dynamiques sont encodées avant affichage. Les erreurs internes sont envoyées au journal serveur, pas au navigateur.

## Menaces et frontières de confiance

| Menace | Frontière exposée | Mesure |
| --- | --- | --- |
| Injection SQL | Entrées navigateur vers MySQL | PDO préparé; tri limité à des choix codés en dur |
| XSS | Données utilisateur ou catalogue vers HTML | `htmlspecialchars` via `e()` et encodage JSON |
| CSRF | Navigateur authentifié vers action POST | Jeton aléatoire lié à la session et comparaison constante |
| Accès horizontal | Client vers commande d’un autre client | Toutes les lectures client de commande filtrent par `user_id` |
| Accès admin | Client vers endpoints d’administration | `require_admin()` vérifié côté serveur |
| Prix/stock falsifiés | Champs cachés ou quantité modifiée | Prix et stock recalculés/verrouillés côté serveur |
| Vol de session | Cookie navigateur vers réseau | HTTPS requis pour Secure; HttpOnly, SameSite, session stricte, rotation à la connexion |
| Fuite de configuration | Fichiers et secrets sous le document root | Identifiants locaux ignorés; accès HTTP à `config` refusé; SQL et docs refusés |

## Déploiement du laboratoire

Le code détecte HTTPS pour ajouter `Secure` au cookie. XAMPP doit encore être configuré avec un virtual host SSL de laboratoire pour satisfaire le test de transport TLS. Ne pas exposer le serveur de test sur un réseau public ou partagé. Les paiements restent simulés.
