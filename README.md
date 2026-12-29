# App Tuteur

Application Symfony de gestion de profils, tuteurs, étudiants et sujets de stage.

## Démarrage local avec Docker

Depuis la racine du dépôt :

```bash
docker compose up -d --build
docker compose exec app sh -lc 'cd /var/www/apptuteur && composer install'
docker compose exec app sh -lc 'cd /var/www/apptuteur && php bin/console doctrine:database:create --if-not-exists'
docker compose exec app sh -lc 'cd /var/www/apptuteur && php bin/console doctrine:migrations:migrate'
```

L’application est accessible sur <http://localhost:8000>. Le projet utilise le service MySQL `db` du fichier `docker-compose.yml`. Les valeurs présentes dans `.env` et Compose sont destinées au développement local uniquement ; ne les réutilisez pas en production.

Les paramètres personnels peuvent être définis dans `apptuteur/.env.local`. Ce fichier est ignoré par Git. Ne versionnez jamais de mot de passe, clé privée ou secret réel.

## Tests et commandes Symfony

Les commandes `php bin/console` doivent être exécutées dans le conteneur PHP, depuis `/var/www/apptuteur`, afin que le nom DNS `db` soit résolu sur le réseau Docker.
