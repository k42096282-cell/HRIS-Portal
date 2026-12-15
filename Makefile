##############################################################
# Portal HRIS — Makefile
# Easy deployment & management commands
#
# Usage:
#   make build     → Build all Docker images
#   make up        → Start all services
#   make down      → Stop all services
#   make restart   → Restart all services
#   make logs      → Follow logs
#   make shell     → Open shell in backend container
#   make migrate   → Run migrations inside container
#   make seed      → Run seeders inside container
#   make fresh     → Drop & re-migrate (DESTRUCTIVE)
#   make key       → Generate a new APP_KEY
##############################################################

ENV_FILE ?= .env.docker.local
COMPOSE  := docker compose --env-file $(ENV_FILE)
BACKEND  := $(COMPOSE) exec backend php artisan

.PHONY: build up down restart logs shell migrate seed fresh key ps clean

## Build all images
build:
	$(COMPOSE) build --no-cache --parallel

## Start all services (detached)
up:
	$(COMPOSE) up -d

## Build & start
deploy: build up
	@echo "✅ Portal HRIS deployed!"

## Stop all services
down:
	$(COMPOSE) down

## Restart all services
restart:
	$(COMPOSE) restart

## Follow logs
logs:
	$(COMPOSE) logs -f --tail=100

## Follow logs for one service: make log SERVICE=backend
log:
	$(COMPOSE) logs -f --tail=100 $(SERVICE)

## Open bash shell in backend container
shell:
	$(COMPOSE) exec backend bash

## Open MySQL CLI
db:
	$(COMPOSE) exec mysql mysql -u $${DB_USERNAME} -p$${DB_PASSWORD} $${DB_DATABASE}

## Run pending migrations
migrate:
	$(BACKEND) migrate --force

## Run seeders
seed:
	$(BACKEND) db:seed --force

## ⚠️  DROP all tables and re-migrate + re-seed (DESTRUCTIVE)
fresh:
	@echo "⚠️  WARNING: This will DESTROY all data! Press Ctrl+C to cancel."
	@sleep 5
	$(BACKEND) migrate:fresh --seed --force

## Generate a new APP_KEY
key:
	$(BACKEND) key:generate --show

## Clear all caches
clear:
	$(BACKEND) config:clear
	$(BACKEND) route:clear
	$(BACKEND) view:clear
	$(BACKEND) cache:clear

## Re-cache everything
cache:
	$(BACKEND) config:cache
	$(BACKEND) route:cache
	$(BACKEND) view:cache

## Show running containers
ps:
	$(COMPOSE) ps

## Remove all containers, volumes, images
clean:
	$(COMPOSE) down -v --rmi all --remove-orphans
