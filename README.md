# AutoBoutique — e-commerce sécurisé

Application PHP/MySQL de démonstration pour une boutique d’accessoires automobiles. Le paiement est simulé à la livraison; aucune donnée de carte bancaire n’est demandée.

## Environnement

- PHP 8.1 ou supérieur avec PDO MySQL et `mbstring`.
- MySQL/MariaDB et phpMyAdmin via XAMPP.
- Apache 2.4 avec `mod_rewrite` non requis; les fichiers `.htaccess` nécessitent `AllowOverride All`.
- OWASP ZAP, les outils développeur du navigateur et Wireshark pour la validation autorisée en laboratoire.

## Installation neuve sous XAMPP

1. Placer le dossier dans `C:\xampp\htdocs\Autoboutique`, démarrer Apache et MySQL, puis ouvrir phpMyAdmin.
2. Importer `database.sql`. Cette version crée le schéma complet et les catégories et produits de démonstration.
3. Dans phpMyAdmin, créer un compte d’application dédié. Remplacer le secret ci-dessous par une valeur unique, forte et locale :

   ```sql
   CREATE USER 'autoboutique_app'@'localhost' IDENTIFIED BY 'REMPLACER_PAR_UN_SECRET_LOCAL';
   GRANT SELECT, INSERT, UPDATE, DELETE ON autoboutique_db.* TO 'autoboutique_app'@'localhost';
   ```

   Les droits DDL ne sont nécessaires que pour importer ou migrer le schéma; l’application n’en a pas besoin en fonctionnement normal.
4. Copier `config/database.local.php.example` vers `config/database.local.php`, puis renseigner le même secret. Ce fichier local est ignoré par Git et son dossier est bloqué par Apache.
5. Dans cette configuration XAMPP locale, ouvrir `http://localhost:8081/Autoboutique/` ou `https://localhost:8443/Autoboutique/`. Le port 8080 reste réservé au proxy OWASP ZAP. Le certificat TLS est auto-signé et peut déclencher un avertissement du navigateur; il ne convient qu’au développement local. Les cookies de session prennent automatiquement l’attribut `Secure` quand PHP voit HTTPS.
6. Créer le compte administrateur par l’inscription normale, puis attribuer le rôle admin dans phpMyAdmin :

   ```sql
   UPDATE users SET role='admin' WHERE email='ADRESSE_LOCALE_DU_COMPTE';
   ```

   L’inscription publique crée exclusivement des clients. Aucun identifiant admin ou mot de passe n’est livré par défaut.

## Mise à niveau d’une base existante

Ne pas réimporter `database.sql` sur une base qui contient des données. Exécuter une fois, dans cet ordre :

1. `database_upgrade_admin.sql`
2. `database_upgrade_client.sql`
3. `database_upgrade_security.sql`

La dernière migration ajoute un nom d’utilisateur aux anciens comptes, renomme le champ de hash du mot de passe et crée la table du panier. Les anciens noms d’utilisateur sont remplis par `user<ID>`.

## Fonctionnalités

- Catalogue, catégories, recherche, détails, favoris et panier.
- Panier en session pour les visiteurs; panier lié au compte en base après connexion.
- Commande authentifiée avec vérification serveur du prix, du stock et du total, puis historique personnel.
- Administration des articles, archivage et suppression contrôlée, stocks avec historique, commandes/livraisons et CRUD des comptes clients. Les rôles admin restent non modifiables depuis cette interface; la suppression d’un client ayant des commandes est bloquée pour préserver l’historique.
- Interface responsive, thèmes sombre et clair.
- Photos des articles : images locales fournies en priorité, photos Pexels pour les autres produits. Réapplication possible avec [`database_web_photos.sql`](database_web_photos.sql); sources et crédits dans [`docs/image-sources.md`](docs/image-sources.md).

## Sécurité mise en œuvre

- Requêtes SQL PDO préparées; recherche et filtres paramétrés, tri par liste blanche.
- Échappement HTML contextuel via `e()`; contenu de description également échappé avant `nl2br()`.
- Jetons CSRF sur les mutations; jeton manquant, mal formé ou invalide refusé.
- Mots de passe hachés avec `password_hash()` et vérifiés avec `password_verify()`; règles et confirmation à l’inscription.
- Régénération d’identifiant après connexion, mode strict, cookies HttpOnly/SameSite et Secure sous HTTPS; déconnexion détruit la session.
- Contrôles de rôle côté serveur et commandes filtrées par identifiant du client connecté.
- Validation serveur et transactions avec verrouillage des produits à la commande.
- Journal des connexions et opérations admin sans enregistrer de mot de passe; messages de panne BD génériques côté navigateur.
- Compte MySQL dédié à configurer, liste des répertoires désactivée, fichiers SQL/docs/config protégés de l’accès HTTP.

Apache écoute localement sur les ports 8081 (HTTP) et 8443 (HTTPS), car les ports 80 et 443 étaient indisponibles sur ce poste; le port 8080 est utilisé par OWASP ZAP. Voir [la matrice de sécurité](docs/security-controls.md) et [le rapport de tests](docs/security-test-report.md).

## Livrables du cours

- Architecture et frontières de confiance : [docs/architecture.md](docs/architecture.md)
- Modèle relationnel : [docs/er-diagram.md](docs/er-diagram.md)
- Contrôles de sécurité : [docs/security-controls.md](docs/security-controls.md)
- Rapport regroupé des contrôles, tests et livrables : [docs/rapport-securite-complet.md](docs/rapport-securite-complet.md)
- Modèle de tableau de résultats : [docs/security-test-report.md](docs/security-test-report.md)
- Plan des diapositives et contributions individuelles : [docs/presentation-outline.md](docs/presentation-outline.md)

Les tests dynamiques et les captures ne sont pas préremplis avec des résultats fictifs. Ils doivent être réalisés sur l’installation locale autorisée et documentés avant la remise.
