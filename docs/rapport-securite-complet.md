# Rapport de sécurité et de validation — AutoBoutique

**Projet :** AutoBoutique — boutique d’accessoires automobiles  
**Date de mise à jour :** 24 décembre 2026  
**Environnement :** XAMPP local, Apache 2.4.58, OpenSSL 3.1.3, PHP/MySQL locaux  
**Périmètre :** `localhost` uniquement, données de test uniquement  
**État général :** contrôles applicatifs présents; validation dynamique à compléter et documenter avec les captures demandées par le professeur.

## 1. Résumé

Le projet comprend des protections contre les injections SQL, le XSS et le CSRF, une politique de mot de passe, des contrôles de session et des vérifications d’accès côté serveur. Le site local répond en HTTPS à `https://localhost:8443/Autoboutique/`. Apache utilise le port HTTP 8081; le port 8080 est réservé au proxy OWASP ZAP. Le certificat TLS local est auto-signé et ne doit servir qu’au développement.

Une vérification HTTPS en ligne de commande a obtenu `HTTP 200 OK`; l’en-tête de session observé contient `Secure`, `HttpOnly` et `SameSite=Lax`. Les essais Wireshark HTTP/HTTPS et la majorité des essais applicatifs doivent encore être exécutés et accompagnés de captures. L’alerte ZAP « Session Management Response Identified » est informative et ne constitue pas une preuve de test SQLi ou XSS.

## 2. Résultats des tests

| Test | Méthode | Résultat attendu | Résultat actuel | Statut | Action / preuve à joindre |
|---|---|---|---|---|---|
| Injection SQL | ZAP ou saisie contrôlée dans recherche/connexion | L’entrée ne modifie pas la requête SQL et ne contourne pas la connexion | Non exécuté. La capture ZAP fournie montre seulement une alerte informative de gestion de session. | À tester | Tester `' OR '1'='1` dans la recherche et comme identifiant de connexion; joindre la requête ZAP et le résultat normal. |
| XSS | ZAP / article de test | Le texte HTML fourni n’est pas exécuté | Une capture utilisateur montre `<script>alert(1)</script>` affiché comme texte, sans fenêtre JavaScript. | Réussi, capture à classer | Ajouter la capture dans `docs/evidence/xss.png`; conserver l’article de test archivé ou le retirer. |
| CSRF | Formulaire contrôlé, jeton retiré puis modifié | Les POST avec jeton absent/invalide sont refusés | Non exécuté. | À tester | Avec un panier/favori de test, retirer puis invalider `csrf_token`; joindre les réponses 403 et l’état inchangé. |
| HTTP contre HTTPS | Wireshark sur Loopback/Npcap | Identifiants factices visibles en HTTP, chiffrés en HTTPS | HTTPS répond en 200 et le cookie est marqué Secure/HttpOnly/SameSite=Lax. Comparaison Wireshark non exécutée. | Partiel | Capturer `tcp.port == 8081` puis `tcp.port == 8443`; utiliser uniquement de faux identifiants et joindre les deux captures. |
| Accès non autorisé | Navigateur | Un client ne peut pas consulter l’administration | Non exécuté. | À tester | Connecté comme client, ouvrir `/Autoboutique/admin/index.php`; joindre refus/redirection. |
| Propriété des commandes | Navigateur / deux comptes de test | Le client A ne peut pas lire la commande du client B | Le code filtre les commandes par utilisateur, mais le test dynamique n’est pas exécuté. | À tester | Créer deux comptes et commandes factices; ouvrir l’identifiant de B depuis A et joindre le refus. |
| Stockage des mots de passe | phpMyAdmin | Seul un hash est stocké, jamais le mot de passe en clair | Le code utilise `password_hash()` et `password_verify()`; contrôle visuel de la ligne de test à faire. | Partiel | Créer un compte de test; montrer la colonne `password_hash` sans afficher le secret utilisé. |
| Gestion de session | DevTools | L’identifiant est régénéré au login; après logout, les pages protégées sont inaccessibles | Le code régénère l’identifiant et détruit la session à la déconnexion; test navigateur à faire. | Partiel | Comparer le cookie avant/après connexion, se déconnecter, puis tenter `/pages/account.php`; joindre les captures sans révéler la valeur du cookie. |
| Manipulation du prix | DevTools / commande factice | Modifier un prix affiché côté client ne change pas le total calculé par le serveur | Le checkout relit prix et stock en base et calcule le total côté serveur; test dynamique non exécuté. | À tester | Modifier seulement le texte du prix affiché, passer une commande factice, puis comparer le total enregistré. |
| Gestion des erreurs | Requête invalide | Aucune trace SQL, chemin de fichier ou secret n’est exposé | Le gestionnaire global affiche un message générique; essai contrôlé non exécuté. | À tester | Ouvrir un endpoint admin avec une méthode GET ou un identifiant d’article invalide; joindre le refus sans trace technique. |

### Consignes de sécurité pendant les essais

- Effectuer les essais uniquement sur `localhost` et avec des comptes, adresses et mots de passe factices.
- Ne jamais capturer ni joindre de vrai mot de passe, cookie de session, secret MySQL ou donnée personnelle.
- Ne lancer un scan actif ZAP que sur le site local de test; éviter les actions de suppression/commande sur des données réelles.
- Un certificat auto-signé peut déclencher un avertissement du navigateur. L’adresse HTTPS du projet est `https://localhost:8443/Autoboutique/`.
- Les captures peuvent être rangées dans `docs/evidence/` avec des noms explicites : `sqli-zap.png`, `xss.png`, `csrf-refuse.png`, `http-wireshark.png`, `https-wireshark.png`, etc.

## 3. Contrôles de sécurité implémentés

| Contrôle | Mise en œuvre |
|---|---|
| Validation | Validation serveur des entrées d’inscription, de client, panier, livraison, article, prix et stock; attributs HTML en complément. |
| SQLi | PDO, requêtes préparées et paramètres; listes blanches pour les tris et statuts. |
| XSS | Encodage de sortie par `e()`; données utilisateur non rendues comme HTML exécutable. |
| CSRF | Jeton aléatoire de session vérifié sur les actions POST mutantes. |
| Mots de passe | `password_hash()` / `password_verify()`; longueur minimale de 12 caractères, règles de diversité et mots de passe courants refusés. |
| Authentification | Vérification des identifiants et message d’échec générique. |
| Sessions | Mode strict, cookie HttpOnly/SameSite, Secure en HTTPS, nouvel identifiant après connexion et invalidation à la déconnexion. |
| Autorisations | Vérifications de rôle côté serveur et vérification de propriété des commandes. |
| Logique métier | Prix et stock relus côté serveur; stock verrouillé et décrémenté dans une transaction. |
| Journalisation | Échecs de connexion et actions importantes enregistrés sans mot de passe. |
| Configuration | `.htaccess` désactive l’indexation et bloque l’accès web aux fichiers de configuration, SQL et documentation. |
| MySQL | Compte applicatif dédié avec droits opérationnels limités configuré sur le poste local. |

Voir aussi la [matrice des contrôles](security-controls.md) et les [instructions d’installation](../README.md).

## 4. Livrables demandés par le professeur

| Livrable | Élément du projet | État |
|---|---|---|
| Code source complet HTML/CSS/JavaScript/PHP | Racine du projet (`assets/`, `pages/`, `admin/`, `includes/`) | Présent |
| Export de base MySQL `.sql` | `database.sql` et scripts de migration `database_upgrade_*.sql` | Présent; vérifier le fichier de données à remettre selon la consigne du cours. |
| Architecture système | `docs/architecture.md` | Présent |
| Documentation des contrôles de sécurité | `docs/security-controls.md` et ce rapport | Présent |
| Rapport de tests avec captures | Ce document et `docs/evidence/` | En cours; joindre les captures listées ci-dessus. |
| Installation et configuration (README) | `README.md` | Présent; inclut les ports XAMPP locaux actuels. |
| Présentation PowerPoint | `docs/presentation-outline.md` | Plan présent; fichier `.pptx` à produire si le professeur le demande comme fichier séparé. |
| Contributions individuelles | `docs/contributions-template.md` | Modèle présent; renseigner noms et tâches de chaque membre. |

## 5. Conclusion

Les protections principales sont implémentées dans le code et HTTPS est activé pour le poste local. Le rapport distingue les contrôles de code des tests réellement observés. Avant remise, exécuter chaque ligne marquée « À tester » ou « Partiel », ajouter les captures, renseigner les contributions du groupe et produire le PowerPoint si requis.
