# Modèle relationnel

```mermaid
erDiagram
  USERS ||--o{ CART : owns
  PRODUCTS ||--o{ CART : appears_in
  USERS ||--o{ FAVORITES : saves
  PRODUCTS ||--o{ FAVORITES : is_saved
  CATEGORIES o|--o{ PRODUCTS : classifies
  USERS ||--o{ ORDERS : places
  ORDERS ||--|{ ORDER_ITEMS : contains
  PRODUCTS ||--o{ ORDER_ITEMS : purchased_as
  PRODUCTS ||--o{ STOCK_MOVEMENTS : changes
  USERS ||--o{ STOCK_MOVEMENTS : records
  USERS o|--o{ SECURITY_LOGS : generates

  USERS {
    int id PK
    varchar name
    varchar username UK
    varchar email UK
    varchar password_hash
    enum role
  }
  CATEGORIES {
    int id PK
    varchar name UK
  }
  PRODUCTS {
    int id PK
    int category_id FK
    varchar name
    text description
    decimal price
    int stock
    varchar image
    boolean active
  }
  CART {
    int cart_id PK
    int user_id FK
    int product_id FK
    int quantity
  }
  FAVORITES {
    int id PK
    int user_id FK
    int product_id FK
    timestamp created_at
  }
  ORDERS {
    int id PK
    int user_id FK
    decimal total
    enum status
    enum delivery_status
    varchar tracking_code
    varchar delivery_name
    varchar delivery_phone
    varchar delivery_address
    varchar delivery_city
    timestamp created_at
  }
  ORDER_ITEMS {
    int id PK
    int order_id FK
    int product_id FK
    int quantity
    decimal unit_price
  }
  STOCK_MOVEMENTS {
    int id PK
    int product_id FK
    int admin_id FK
    enum movement_type
    int quantity
    int stock_before
    int stock_after
    varchar note
    timestamp created_at
  }
  SECURITY_LOGS {
    int id PK
    int user_id FK
    varchar event
    varchar ip_address
    timestamp created_at
  }
```

## Contraintes et choix

- `users.username` et `users.email` sont uniques; le rôle est limité à `customer` ou `admin`.
- Une ligne `cart` est unique pour chaque paire utilisateur/produit. Le panier visiteur non connecté reste dans la session PHP; le panier connecté est synchronisé avec cette table.
- Un favori est unique pour chaque paire utilisateur/produit.
- Une suppression de catégorie conserve les produits en mettant `category_id` à `NULL`.
- Les commandes conservent une copie du prix unitaire dans `order_items`. Le nom du produit peut continuer d’être lu depuis le produit conservé; les articles liés à une commande ne peuvent pas être supprimés par l’interface admin.
- La suppression d’utilisateur entraîne le nettoyage du panier/favoris, mais la politique de suppression des commandes doit être définie avant toute suppression de compte en production.
- Un mouvement de stock enregistre l’administrateur et les quantités avant/après; il n’est pas effacé avec le produit.
