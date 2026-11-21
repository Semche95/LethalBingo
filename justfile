set shell := ["bash", "-eu", "-o", "pipefail", "-c"]

# Host UID/GID, passed to the dev image build (compose.override.yaml)
export HOST_UID := `id -u`
export HOST_GID := `id -g`

# ==============================
# LethalBingo justfile (development)
# ------------------------------
# Shortcuts for the local workflow described in the guidelines.
# Tip: `just` with no argument lists all commands.
# ==============================

# Default target: show the list of commands
# Lets `just` (with no argument) list all available recipes
default: help

# Start the Docker containers in the background
up *args:
    @docker compose up -d {{args}}

# Stop and remove the containers, networks…
down *args:
    @docker compose down {{args}}

# Show the service logs (add -f to follow)
logs *args:
    @docker compose logs {{args}}

# Build / rebuild the Docker images
build *args:
    @docker compose build {{args}}

# List the state of the services
ps *args:
    @docker compose ps {{args}}

# Restart one or more services
restart *args:
    @docker compose restart {{args}}

# Install the pnpm dependencies
install:
    @pnpm install --frozen-lockfile

# Proxy to run Composer commands, e.g. `just composer install`
composer +args:
    @composer {{args}}

# Open a shell in the PHP container (busybox/ash or sh)
sh:
    @docker compose exec php sh

# Open a bash shell in the PHP container (if available)
bash:
    @docker compose exec php bash

# Proxy to run Symfony commands, e.g. `just sf cache:clear`
sf *args:
    @docker compose exec php bin/console {{args}}

# Clear the Symfony cache
cc:
    @just sf cache:clear --no-warmup

# Run the PHPUnit test suite in the PHP container
test *args:
    @docker compose exec php ./bin/phpunit {{args}}

# Static analysis of the code with PHPStan in the PHP container
phpstan *args:
    @docker compose exec php ./vendor/bin/phpstan analyse {{args}}

# Check the code style with PHP-CS-Fixer (no changes, shows the diff)
cs *args:
    @docker compose exec php ./vendor/bin/php-cs-fixer fix --dry-run --diff {{args}}

# Fix the code style with PHP-CS-Fixer
cs-fix *args:
    @docker compose exec php ./vendor/bin/php-cs-fixer fix {{args}}

# Check the code with Rector (no changes, shows the diff)
rector *args:
    @docker compose exec php ./vendor/bin/rector process --dry-run {{args}}

# Apply the Rector fixes (modern syntax, deprecations)
rector-fix *args:
    @docker compose exec php ./vendor/bin/rector process {{args}}

# Run the database migrations
migrate:
    @just sf doctrine:migrations:migrate --no-interaction

# Generate a migration from the entities
diff:
    @just sf doctrine:migrations:diff

# Reload the fixtures (if the fixtures bundle is installed), in English (en) or French (fr)
fixtures lang='en':
    @{{ if lang =~ '^(en|fr)$' { "just sf doctrine:fixtures:load --no-interaction --purge-with-truncate --group=default-" + lang } else { error("Unknown language '" + lang + "': en or fr") } }}

# Reload the demo data set instead of the usual fixtures (demo instance, DEMO_MODE=true), in English (en) or French (fr)
demo-fixtures lang='en':
    @{{ if lang =~ '^(en|fr)$' { "just sf doctrine:fixtures:load --no-interaction --purge-with-truncate --group=demo-" + lang } else { error("Unknown language '" + lang + "': en or fr") } }}

# Run a raw SQL query, e.g. `just sql "SELECT * FROM game"`
sql sql:
    @just sf dbal:run-sql -- "{{quote(sql)}}"

# Start the Docker containers then the frontend dev server (Vite)
dev: up
    @pnpm run dev

# Build the assets for production
build-assets:
    @pnpm run build

# Show this justfile's help
help:
    @just --list
