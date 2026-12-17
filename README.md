# Toogether

Application web de gestion d'événements : créer, consulter et rejoindre des événements par ville
et par catégorie. Projet Symfony en cours de développement (voir `PROJECT_SPECS.md`).

## Prérequis

- PHP 8.4 et [Composer](https://getcomposer.org/)
- [Symfony CLI](https://symfony.com/download)
- Docker avec Docker Compose (pour PostgreSQL et Mailpit)
- `make` (facultatif : chaque cible du `Makefile` correspond à une commande listée dans `make help`)

Pas besoin de Node.js : les assets passent par AssetMapper.

## Installation

```bash
git clone https://github.com/BenjaminGleitz/Toogether.git toogether && cd toogether

# Dépendances PHP
composer install

# URL utilisée dans les liens des emails (vérification, mot de passe oublié)
echo 'DEFAULT_URI=https://127.0.0.1:8000' > .env.local

# Démarre PostgreSQL + Mailpit (Docker) et le serveur web
make start

# Crée le schéma de la base de dev
symfony console doctrine:migrations:migrate -n
```

L'application est ensuite disponible sur <https://127.0.0.1:8000> (`make url` affiche l'adresse exacte).
Si `DEFAULT_URI` ne correspond pas à cette adresse, mets-la à jour dans `.env.local`.

> Passe toujours par `symfony console` / `symfony php` plutôt que `php bin/console` : la Symfony CLI
> injecte `DATABASE_URL` et `MAILER_DSN` à partir des conteneurs Docker.

## Tester l'application

1. **Créer un compte** sur `/register`.
2. **Confirmer l'email** : les emails ne partent pas vraiment, ils arrivent dans Mailpit.
   Ouvre-le avec `symfony open:local:webmail` et clique sur le lien de confirmation.
   Le worker Messenger qui envoie les emails est lancé automatiquement par `symfony serve`
   (voir `.symfony.local.yaml`).
3. **Devenir administrateur** (accès à `/admin`) :

   ```bash
   symfony console app:user:promote ton.email@example.com
   ```

   Déconnecte-toi puis reconnecte-toi pour que le nouveau rôle soit pris en compte.

Il n'y a pas encore de données de démo : les fixtures arriveront dans une prochaine étape.

## Lancer les tests

```bash
# Une seule fois : créer et migrer la base de test
symfony console doctrine:database:create --env=test
symfony console doctrine:migrations:migrate -n --env=test

make test     # tests PHPUnit
make check    # lint + PHPStan + validation du schéma + tests
```

## Arrêter

```bash
make stop     # arrête le serveur et les conteneurs (les données sont conservées)
```

D'autres commandes utiles sont listées dans `docs/COMMANDS.md`.
