# Rapport de tests de sécurité — modèle à compléter

**Projet :** AutoBoutique (boutique d’accessoires automobiles)  
**Date des tests :** à renseigner  
**Testeurs :** à renseigner  
**Environnement isolé :** XAMPP / PHP / MySQL / navigateur / version ZAP à renseigner  
**Base :** données fictives seulement  
**Périmètre :** localhost uniquement; aucun service public ou tiers testé.

**Vérification statique effectuée :** `php -l` a été exécuté sur tous les fichiers PHP du projet; aucune erreur de syntaxe signalée. Ce contrôle ne remplace pas les tests fonctionnels ni les essais de sécurité ci-dessous.

## Résultats

Ne pas marquer un résultat comme Pass avant d’avoir exécuté le cas, enregistré le résultat observé et ajouté la capture correspondante dans `docs/evidence/`.

| Test | Méthode | Résultat attendu | Résultat réel | Pass/Fail | Capture / correction |
| --- | --- | --- | --- | --- | --- |
| SQL injection | ZAP / recherche, login et filtres contrôlés | L’entrée ne modifie pas la requête ni les données | À exécuter | — | À joindre |
| XSS | ZAP / chaîne de test dans champs nom, produit et recherche | La chaîne est affichée comme texte et ne s’exécute pas | À exécuter | — | À joindre |
| CSRF | Soumettre un formulaire factice avec jeton absent puis altéré | Les deux POST sont refusés; jeton valide accepté | À exécuter | — | À joindre |
| HTTP / HTTPS et cookie | `curl -k -I https://localhost:8443/Autoboutique/`, localhost | Réponse HTTPS 200; `PHPSESSID` porte `Secure`, `HttpOnly`, `SameSite=Lax`; certificat auto-signé avec SAN localhost | Réussi en vérification locale; capture navigateur encore à joindre | Pass (CLI) | Capture Chrome/DevTools à joindre |
| Accès admin non autorisé | Navigateur client/non connecté vers pages et actions admin | Refus, sans modification des données | À exécuter | — | À joindre |
| Propriété des commandes | Deux comptes clients factices et deux commandes | Le client A ne lit pas la commande de B | À exécuter | — | À joindre |
| Hash de mot de passe | Créer un compte factice puis vérifier la BD | Seul un hash est enregistré; mot de passe absent des journaux | À exécuter | — | À joindre |
| Politique de mot de passe | Inscription avec valeurs faibles et acceptables | Mot de passe faible refusé; mot de passe conforme accepté | À exécuter | — | À joindre |
| Gestion de session | DevTools; login puis logout et requête protégée | ID régénéré après login; logout invalide la session | À exécuter | — | À joindre |
| Manipulation du prix | Modifier le prix affiché/champ client avant checkout | Le montant est calculé depuis la BD | À exécuter | — | À joindre |
| Manipulation du stock | Modifier quantité au-delà du stock, puis achat simultané de test | Quantité refusée; stock jamais négatif | À exécuter | — | À joindre |
| Erreurs | Requête invalide et panne de dépendance en labo | Aucune trace SQL, chemin ou secret exposé | À exécuter | — | À joindre |
| Droits MySQL | `SHOW GRANTS FOR 'autoboutique_app'@'localhost'` | Seuls les droits opérationnels requis sont accordés | À exécuter après configuration DB | — | À joindre |
| Fichiers sensibles | Navigateur sur `config/`, `.sql` et README | Accès HTTP refusé; aucun listing de répertoire | À exécuter | — | À joindre |

## Conclusion

**État :** non validé dynamiquement. Le code contient les contrôles indiqués dans [la matrice](security-controls.md), mais ce document ne constitue pas une preuve de test. Remplir le tableau, joindre les captures et corriger puis retester chaque échec avant la présentation.

## Captures demandées

Utiliser des comptes/produits/commandes fictifs. Capturer les requêtes/réponses de test utiles, le refus d’accès, l’état du cookie et les privilèges MySQL. Ne pas inclure de vrais mots de passe, de données clients réelles ni de secrets locaux.
