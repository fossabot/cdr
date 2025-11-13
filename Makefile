.PHONY: help docker-build start restart stop status cli logs composer laminas clear-config-cache clear-redis-cache clear-all-cache

# Include .env file if it exists
ifneq (,$(wildcard ./.env))
    include .env
    export
endif

# Default values
CONTAINER_PHP ?= ${APP_NAME}_web
CONTAINER_REDIS ?= ${APP_NAME}_redis_cache
DOCKER_COMPOSE = docker-compose

help: ## Display this help message
	@grep -E '^[a-zA-Z_-]+:.*?## .*$$' $(MAKEFILE_LIST) | sort | awk 'BEGIN {FS = ":.*?## "}; {printf "\033[36m%-30s\033[0m %s\n", $$1, $$2}'

docker-build: ## Build docker services
	@echo "Building docker services..."
	@$(DOCKER_COMPOSE) build

start: ## Start docker services
	@echo "Starting docker services..."
	@$(DOCKER_COMPOSE) up -d

restart: ## Restart docker services
	@echo "Restarting docker services..."
	@$(DOCKER_COMPOSE) restart

stop: ## Stop docker services
	@echo "Stopping docker services..."
	@$(DOCKER_COMPOSE) down

status: ## Show status of docker services
	@$(DOCKER_COMPOSE) ps

cli: ## Enter PHP container shell
	@echo "Entering PHP container..."
	@docker exec -it $(CONTAINER_PHP) sh

logs: ## Show logs of all services
	@$(DOCKER_COMPOSE) logs

composer: ## Run Composer command in PHP container
	@docker exec -it $(CONTAINER_PHP) composer $(filter-out $@,$(MAKECMDGOALS))

laminas: ## Run Laminas command in PHP container
	@docker exec -it $(CONTAINER_PHP) php vendor/bin/laminas $(filter-out $@,$(MAKECMDGOALS))

clear-config-cache: ## Clear Laminas config cache
	@echo "Clearing Laminas config cache..."
	@docker exec -it $(CONTAINER_PHP) composer clear-config-cache
	@echo "Config cache cleared"

clear-redis-cache: ## Clear Redis cache
	@echo "Clearing Redis cache..."
	@docker exec -it $(CONTAINER_REDIS) redis-cli FLUSHALL
	@echo "Redis cache cleared"

clear-all-cache: clear-config-cache clear-redis-cache ## Clear all caches (Laminas config and Redis)
	@echo "All caches cleared"

nginx-config: ## View Nginx configuration
	@echo "Viewing Nginx configuration..."
	@docker exec -it $(CONTAINER_PHP) cat /etc/nginx/nginx.conf
	@docker exec -it $(CONTAINER_PHP) cat /etc/nginx/conf.d/default.conf
.DEFAULT_GOAL := help

# Catch-all target to allow passing arguments to docker commands
%:
	@: