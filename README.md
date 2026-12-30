# Affinités

Université de Rennes - ISTIC - TP de PROGRAMMATION WEB 
Par Charles LOKONON 
charles-amen.lokonon@etudiant.univ-rennes.fr

## Démarrage avec Docker

Depuis la racine du dépôt :

```bash
docker compose up -d --build
docker compose exec -w /var/www/apptuteur app composer install
docker compose exec -w /var/www/apptuteur app php bin/console doctrine:database:create --if-not-exists
docker compose exec -w /var/www/apptuteur app php bin/console doctrine:migrations:migrate --no-interaction
docker compose exec -w /var/www/apptuteur app php bin/console app:charger-profils
```

L’application est accessible sur <http://localhost:8000> et phpMyAdmin sur <http://localhost:8081>. Le conteneur applicatif attend que MySQL soit prêt. La commande `app:charger-profils` ajoute douze profils actifs et peut être relancée sans créer de doublons.

Les paramètres personnels peuvent être définis dans `apptuteur/.env.local`. Ce fichier, `vendor/` et `var/` sont ignorés par Git. Les identifiants et le secret de `.env` et de Compose sont réservés au développement local : ne les réutilisez pas en production.

## Routes

Liste issue de `php bin/console debug:router` :

| Nom | Méthode | Chemin |
| --- | --- | --- |
| `_preview_error` | ANY | `/_error/{code}.{_format}` |
| `coeur_envoyer` | POST | `/profils/{id}/coeur` |
| `coeur_mes_coeurs` | GET | `/mes-coeurs` |
| `coeur_retirer` | POST | `/coeurs/{id}/retirer` |
| `etudiant_index` | GET | `/etudiants` |
| `tuteur_nouveau` | GET | `/tuteur/nouveau` |
| `rechercher_tuteur` | GET | `/search_tuteur` |
| `verify_tuteur` | GET | `/search_tuteur/verify` |
| `tuteur_enregistrer` | POST | `/tuteur/enregistrer` |
| `app_main_index` | ANY | `/index` |
| `bonjour` | ANY | `/bonjour/{nom}` |
| `profil_index` | GET | `/profils` |
| `profil_decouvrir` | GET | `/decouvrir` |
| `profil_show` | GET | `/profils/{id}` |
| `profil_nouveau` | GET\|POST | `/profils/nouveau` |
| `profil_modifier` | GET\|POST | `/profils/{id}/modifier` |
| `demo_connexion` | GET | `/demo/connexion` |
| `demo_choisir` | POST | `/demo/connexion/{id}` |
| `demo_deconnexion` | POST | `/demo/deconnexion` |
| `stats_index` | GET | `/statistiques` |
| `sujet_index` | GET | `/sujets` |
| `tuteur_index` | GET | `/tuteurs` |
| `tuteur_show` | GET | `/tuteurs/{id}` |
| `indexter` | GET | `/calcul/{number}` |

`_preview_error` est une route technique de Symfony.

## Choix et limites connus

- Le lien dirigeant vers la page "Mes coeurs" ne s'affiche que lorsqu'on utilise un profil.
- Le profil courant ne s'affiche pas dans la liste des profils à découvrir et on ne peut donc pas s'envoyer un coeur à soi-même
- Les données de tuteurs, étudiants et sujets sont fournies statiquement par l’application ; elles ne sont pas enregistrées en base. L’enregistrement d’un tuteur reste donc démonstratif.
- La connexion par choix d’un profil est une démonstration en session, pas une authentification avec comptes et mots de passe.
- Les identifiants Docker et le secret d’application ne sont pas adaptés à un déploiement en production.
