# Contrôles de sécurité

| Critère du sujet | Mise en œuvre dans AutoBoutique | Vérification à joindre |
| --- | --- | --- |
| Validation des entrées client et serveur | Validations côté serveur pour inscription, CRUD client, panier, livraison, prix, stock, URL d’image, rôle et statuts; contraintes HTML en complément; champs de type inattendu rejetés/ignorés; longueurs bornées | Essais de valeurs valides et invalides côté navigateur et HTTP |
| Prévention SQLi | PDO avec `ATTR_EMULATE_PREPARES=false`; paramètres pour les entrées; ordre du catalogue limité par liste blanche | OWASP ZAP et entrées de test dans recherche/login/filtres |
| Prévention XSS | Encodage HTML `e()`; descriptions encodées; JSON admin avec `JSON_HEX_*`; aucune donnée utilisateur concaténée en script exécutable | Essai de chaîne inoffensive `<script>alert(1)</script>` dans champs et catalogue |
| Prévention CSRF | Jeton aléatoire de 32 octets, session; jeton vérifié avant chaque action POST mutante (compte, panier, favoris, commande, catalogue, stock, livraison); les POST sans jeton ou avec jeton incorrect sont refusés | Retirer ou altérer un jeton sur un formulaire de test |
| Hash des mots de passe | `password_hash(..., PASSWORD_DEFAULT)` et `password_verify()`; champ `password_hash` | Contrôler une ligne de compte factice dans phpMyAdmin; aucune valeur en clair |
| Politique de mot de passe | Minimum 12 caractères, 3 classes de caractères et liste de mots de passe courants; confirmation à l’inscription | Inscrire un compte factice avec un mot de passe faible puis un mot de passe acceptable |
| Authentification et erreurs | E-mail/nom d’utilisateur, comparaison du hash, erreur générique | Essai d’identifiant absent et de mauvais mot de passe; vérifier le texte identique |
| Session | Mode strict, cookie de session navigateur HttpOnly/SameSite, Secure sous HTTPS, identifiant régénéré après login, déconnexion POST protégée qui invalide la session | DevTools/Application et essais après login/logout |
| Autorisation | `require_admin()`/`require_customer()` côté serveur; création client forcée au rôle customer; actions admin protègent leurs POST; opérations client filtrées par leur propre identifiant | Appeler une URL admin en client/non connecté et vérifier 403/redirection |
| Propriété des ressources | Détails et historique de commande requêtés avec `WHERE id=? AND user_id=?` | Deux clients factices; tenter un identifiant de commande appartenant à l’autre |
| Prix et quantité | Total relu en BD; stock verrouillé dans transaction; quantité validée et stock décrémenté sous condition | Modifier champs client/prix/quantité avec DevTools sur données factices |
| Journaux | Connexions réussies/échouées, commandes, actions articles, stock, livraison et CRUD client; aucun mot de passe | Contrôler `security_logs` après opérations factices |
| Gestion d’erreurs | Message générique au navigateur pour la panne PDO et erreur de commande; détails de connexion consignés côté serveur | Demander une ressource invalide et examiner réponse/log serveur |
| MySQL à privilèges minimaux | Configuration locale séparée; compte applicatif recommandé avec SELECT/INSERT/UPDATE/DELETE uniquement | Capture de `SHOW GRANTS` pour `autoboutique_app` |
| HTTPS et durcissement HTTP | Apache local sur `https://localhost:8443`; certificat auto-signé avec SAN localhost; cookies Secure/HttpOnly/SameSite observés; `.htaccess` désactive index et bloque configuration/SQL/docs | Captures URL HTTPS, cookies DevTools et refus d’accès aux fichiers protégés |

## Mesures dépendantes du poste

Le dépôt ne contient pas de secret MySQL. Le vhost TLS et le compte dédié configurés sur ce poste ne sont pas transportés avec le dépôt; refaire ces réglages sur une autre machine et joindre les captures correspondantes.
