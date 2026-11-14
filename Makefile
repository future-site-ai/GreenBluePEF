# GreenBluePEF shortcuts. Run `make` for the list.
DC      = docker compose
CONSOLE = $(DC) exec app php bin/console

.DEFAULT_GOAL := help
.PHONY: help up down logs build console migrate demo admin factors-export test lint qa

help: ## Show this help
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-16s\033[0m %s\n", $$1, $$2}'

up: ## Build and start everything (http://localhost:8080, emails at http://localhost:8025)
	$(DC) up -d --build

down: ## Stop the stack (data is kept)
	$(DC) down

logs: ## Follow the app logs
	$(DC) logs -f app

build: ## Rebuild the application image
	$(DC) build app

console: ## Open a shell in the app container
	$(DC) exec app bash

migrate: ## Run database migrations
	$(CONSOLE) doctrine:migrations:migrate --no-interaction

demo: ## Create the fictional demo data (if not there yet)
	$(CONSOLE) app:seed --demo --force

admin: ## Create an administrator: make admin EMAIL=you@example.org
	$(DC) exec app php bin/console app:create-admin $(EMAIL)

factors-export: ## Export the active emission factors to factors.csv
	$(CONSOLE) app:factors:export > factors.csv

test: ## Run the PHPUnit suite locally (needs PHP 8.2+ and the test database, see CONTRIBUTING.md)
	php bin/phpunit

lint: ## Lint Twig, YAML and the service container
	php bin/console lint:twig templates && php bin/console lint:yaml config && php bin/console lint:container

qa: lint test ## Lint + tests
