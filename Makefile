.DEFAULT_GOAL := up

.PHONY: up down restart ps logs shell \
        artisan composer test fresh db pint help

help: ## Show available commands
	@awk 'BEGIN {FS = ":.*##"; printf "\nUsage:\n  make \033[36m<target>\033[0m\n\nTargets:\n"} /^[a-zA-Z0-9_.-]+:[^#]*##/ { printf "  \033[36m%-16s\033[0m %s\n", $$1, $$2 }' $(MAKEFILE_LIST)

up: .env src/.env bruno/environments/local.bru ## Build/start containers and initialize Laravel app (default)
	docker compose up -d --build
	docker compose exec -T php composer install --no-interaction --prefer-dist
	@if grep -q '^APP_KEY=$$' src/.env; then \
		docker compose exec -T php php artisan key:generate --ansi; \
	fi
	@if [ ! -L src/public/storage ]; then \
		docker compose exec -T php php artisan storage:link --ansi; \
	fi
	@if docker compose exec -T php php artisan migrate:status >/dev/null 2>&1; then \
		docker compose exec -T php php artisan migrate --force --ansi; \
	else \
		docker compose exec -T php php artisan migrate --force --seed --ansi; \
	fi

down: ## Stop and remove containers
	docker compose down

restart: ## Restart containers
	docker compose restart

ps: ## Show container status
	docker compose ps

logs: ## Tail container logs (optional: make logs svc=php)
	docker compose logs -f $(svc)

shell: ## Open a bash shell inside the PHP container
	docker compose exec php bash

artisan: ## Run an Artisan command (e.g. make artisan cmd="route:list")
	docker compose exec php php artisan $(cmd)

composer: ## Run a Composer command (e.g. make composer cmd="require pkg")
	docker compose exec php composer $(cmd)

test: ## Run the Laravel test suite
	docker compose exec -T php php artisan test

fresh: ## Drop all tables, re-run migrations, and seed
	docker compose exec -T php php artisan migrate:fresh --seed --ansi

db: ## Open PostgreSQL CLI (psql)
	docker compose exec database sh -c 'psql -U "$$POSTGRES_USER" -d "$$POSTGRES_DB"'

pint: ## Format PHP code with Laravel Pint
	docker compose exec -T php ./vendor/bin/pint

.env:
	@if [ "$$(uname -s)" = "Linux" ]; then \
		sed -e "s/^USER_ID=.*/USER_ID=$$(id -u)/" -e "s/^GROUP_ID=.*/GROUP_ID=$$(id -g)/" .env.example > .env.tmp && mv .env.tmp .env; \
	else \
		cp .env.example .env; \
	fi

src/.env: | .env
	@db=$$(grep -E '^POSTGRES_DB=' .env | head -n1 | cut -d= -f2-); \
	user=$$(grep -E '^POSTGRES_USER=' .env | head -n1 | cut -d= -f2-); \
	pass=$$(grep -E '^POSTGRES_PASSWORD=' .env | head -n1 | cut -d= -f2-); \
	sed -e "s|^DB_CONNECTION=.*|DB_CONNECTION=pgsql|" \
	    -e "s|^DB_HOST=.*|DB_HOST=database|" \
	    -e "s|^DB_PORT=.*|DB_PORT=5432|" \
	    -e "s|^DB_DATABASE=.*|DB_DATABASE=$$db|" \
	    -e "s|^DB_USERNAME=.*|DB_USERNAME=$$user|" \
	    -e "s|^DB_PASSWORD=.*|DB_PASSWORD=$$pass|" \
	    src/.env.example > src/.env.tmp && mv src/.env.tmp src/.env

bruno/environments/local.bru:
	@if [ ! -f "$@" ]; then \
		mkdir -p "$(@D)"; \
		if [ "$$(uname -s)" = "Linux" ]; then \
			sed -e "s/^USER_ID=.*/USER_ID=$$(id -u)/" \
			    -e "s/^GROUP_ID=.*/GROUP_ID=$$(id -g)/" \
			    bruno/environments/local.bru.example > "$@.tmp" && \
			mv "$@.tmp" "$@"; \
		else \
			cp bruno/environments/local.bru.example "$@"; \
		fi; \
		echo "Created $@"; \
	else \
		echo "$@ already exists, skipping"; \
	fi