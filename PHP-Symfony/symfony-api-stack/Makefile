# =============================================================================
# Makefile — Commandes Docker pour Symfony 7 / API Platform
#
# Usage :
#   make up         → démarrer la stack
#   make down       → arrêter la stack
#   make bash       → shell dans le container PHP
#   make logs       → suivre tous les logs
#   make migrate    → exécuter les migrations Doctrine
# =============================================================================

# Interpréteur shell
SHELL := /bin/bash

# Couleurs pour les messages
GREEN  := \033[0;32m
YELLOW := \033[0;33m
RESET  := \033[0m

# Commande Docker Compose de base
DC      := docker compose
PHP_SVC := php

# ── Aide ──────────────────────────────────────────────────────────────────────
.PHONY: help
help: ## Afficher cette aide
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) \
		| sort \
		| awk 'BEGIN {FS = ":.*?## "}; {printf "$(GREEN)%-20s$(RESET) %s\n", $$1, $$2}'

# ── Stack ─────────────────────────────────────────────────────────────────────
.PHONY: up
up: ## Démarrer tous les services en arrière-plan
	@echo -e "$(GREEN)→ Démarrage de la stack...$(RESET)"
	$(DC) up -d --build

.PHONY: up-logs
up-logs: ## Démarrer la stack et afficher les logs
	$(DC) up --build

.PHONY: down
down: ## Arrêter et supprimer les containers (volumes conservés)
	$(DC) down

.PHONY: down-v
down-v: ## Arrêter et supprimer containers + volumes (⚠ données perdues)
	@echo -e "$(YELLOW)⚠ Suppression des volumes persistants !$(RESET)"
	$(DC) down -v

.PHONY: restart
restart: ## Redémarrer tous les services
	$(DC) restart

.PHONY: restart-php
restart-php: ## Redémarrer uniquement le container PHP
	$(DC) restart $(PHP_SVC)

.PHONY: ps
ps: ## Afficher l'état des containers
	$(DC) ps

.PHONY: build
build: ## Reconstruire les images sans cache
	$(DC) build --no-cache

# ── Logs ──────────────────────────────────────────────────────────────────────
.PHONY: logs
logs: ## Suivre les logs de tous les services
	$(DC) logs -f

.PHONY: logs-php
logs-php: ## Logs du container PHP
	$(DC) logs -f $(PHP_SVC)

.PHONY: logs-nginx
logs-nginx: ## Logs du container Nginx
	$(DC) logs -f nginx

.PHONY: logs-consumer
logs-consumer: ## Logs du consumer Messenger
	$(DC) logs -f consumer

.PHONY: logs-rabbitmq
logs-rabbitmq: ## Logs de RabbitMQ
	$(DC) logs -f rabbitmq

# ── Shell ─────────────────────────────────────────────────────────────────────
.PHONY: bash
bash: ## Ouvrir un shell dans le container PHP
	$(DC) exec $(PHP_SVC) sh

.PHONY: bash-postgres
bash-postgres: ## Ouvrir psql dans le container PostgreSQL
	$(DC) exec postgres psql -U $${POSTGRES_USER:-app} $${POSTGRES_DB:-app}

.PHONY: bash-redis
bash-redis: ## Ouvrir redis-cli dans le container Redis
	$(DC) exec redis redis-cli

# ── Symfony ───────────────────────────────────────────────────────────────────
.PHONY: console
console: ## Exécuter une commande Symfony (ex: make console CMD="cache:clear")
	$(DC) exec $(PHP_SVC) php bin/console $(CMD)

.PHONY: cache-clear
cache-clear: ## Vider le cache Symfony
	$(DC) exec $(PHP_SVC) php bin/console cache:clear

.PHONY: migrate
migrate: ## Créer et exécuter les migrations Doctrine
	$(DC) exec $(PHP_SVC) php bin/console doctrine:migrations:diff --no-interaction
	$(DC) exec $(PHP_SVC) php bin/console doctrine:migrations:migrate --no-interaction

.PHONY: migrate-run
migrate-run: ## Exécuter les migrations existantes (sans génération)
	$(DC) exec $(PHP_SVC) php bin/console doctrine:migrations:migrate --no-interaction

.PHONY: schema-validate
schema-validate: ## Valider le schéma Doctrine
	$(DC) exec $(PHP_SVC) php bin/console doctrine:schema:validate

.PHONY: fixtures
fixtures: ## Charger les fixtures (⚠ reset de la BDD)
	$(DC) exec $(PHP_SVC) php bin/console doctrine:fixtures:load --no-interaction

# ── Composer ──────────────────────────────────────────────────────────────────
.PHONY: composer-install
composer-install: ## Installer les dépendances Composer
	$(DC) exec $(PHP_SVC) composer install

.PHONY: composer-update
composer-update: ## Mettre à jour les dépendances Composer
	$(DC) exec $(PHP_SVC) composer update

# ── Tests ─────────────────────────────────────────────────────────────────────
.PHONY: test
test: ## Lancer la suite de tests PHPUnit
	$(DC) exec $(PHP_SVC) php bin/phpunit

.PHONY: test-coverage
test-coverage: ## Tests avec rapport de couverture HTML (dans var/coverage/)
	$(DC) exec $(PHP_SVC) php bin/phpunit --coverage-html var/coverage

# ── Qualité ───────────────────────────────────────────────────────────────────
.PHONY: lint
lint: ## Vérifier le code PHP (php-cs-fixer, si installé)
	$(DC) exec $(PHP_SVC) composer lint

.PHONY: analyse
analyse: ## Analyse statique PHPStan (si installé)
	$(DC) exec $(PHP_SVC) composer analyse

# ── Messenger ─────────────────────────────────────────────────────────────────
.PHONY: consume
consume: ## Démarrer le consumer Messenger manuellement (foreground)
	$(DC) exec $(PHP_SVC) php bin/console messenger:consume async -vv

.PHONY: messenger-stats
messenger-stats: ## Statistiques des queues Messenger
	$(DC) exec $(PHP_SVC) php bin/console messenger:stats

# ── Initialisation projet ─────────────────────────────────────────────────────
.PHONY: init
init: ## Initialisation complète : build → up → migrate → cache-clear
	@echo -e "$(GREEN)→ Initialisation du projet...$(RESET)"
	cp -n .env.docker .env 2>/dev/null || true
	$(DC) up -d --build
	@echo -e "$(YELLOW)→ Attente que PostgreSQL soit prêt...$(RESET)"
	$(DC) exec postgres sh -c 'until pg_isready -U $$POSTGRES_USER; do sleep 1; done'
	$(DC) exec $(PHP_SVC) php bin/console doctrine:migrations:migrate --no-interaction
	$(DC) exec $(PHP_SVC) php bin/console cache:clear
	@echo -e "$(GREEN)✓ Stack prête sur http://localhost:$${NGINX_HTTP_PORT:-80}$(RESET)"

.DEFAULT_GOAL := help
