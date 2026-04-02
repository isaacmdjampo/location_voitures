# PHP Backend - LocationVoitures

## Setup

```bash
# Copier .env.example vers .env
cp .env.example .env

# Démarrer le serveur PHP
php -S localhost:3000 -t public
```

## Structure

- `/src` - Code source (PSR-4)
- `/config` - Configuration
- `/database` - Schéma SQL
- `/public` - Point d'entrée API
- `/tests` - Tests

## Endpoints

Voir `/src/routes/api.php`

## Base de Données

Importer `/database/schema.sql` dans MySQL
