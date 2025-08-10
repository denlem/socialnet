include .env.local

# Executables
DOCKER_COMP  = docker compose --env-file .env --env-file .env.$(APP_ENV) --env-file .env.local -f compose.yml -f compose.$(APP_ENV).yml

# Docker containers
PHP_CONT = $(DOCKER_COMP) exec php-cli

# Executables
PHP      = $(PHP_CONT) php
COMPOSER = $(PHP_CONT) composer
SYMFONY  = $(PHP) bin/console

sh: ## Enter to php console
	@$(DOCKER_COMP) exec php-fpm bash

sh-cli: ## Enter to nginx console
	@$(DOCKER_COMP) exec php-cli bash

shr: ## Enter to php console from root
	@$(DOCKER_COMP) exec -u root php-fpm bash

sh-n: ## Enter to nginx console
	@$(DOCKER_COMP) exec nginx bash

sh-db: ## Enter to nginx console
	@$(DOCKER_COMP) exec db bash

sh-dbr: ## Enter to nginx console
	@$(DOCKER_COMP) exec -u root db bash

sh-sw: ## Enter to swagger console
	@$(DOCKER_COMP) exec swagger sh

echo-test: ## Start project
	echo @$(DOCKER_COMP)

test: ## Enter to nginx console
	@$(DOCKER_COMP) exec php-cli composer test

#echo-test: ## Start project
#	echo @$(DOCKER_COMP)

up: ## Start project
	@$(DOCKER_COMP) up -d

down: ## Down containers
	@$(DOCKER_COMP) down

restart: ## Restart the docker hub
	@$(DOCKER_COMP) restart

restart-swagger: ## Restart the docker hub
	@$(DOCKER_COMP) restart swagger

ccd: ## Clear Docker cache for rebuild
	yes | docker container prune ; yes | docker image prune ; yes | docker system prune --volumes ; yes | docker builder prune

build b: ## Build project with cache
	@$(DOCKER_COMP) build

build-nc bnc: ## Build project with no-cache
	@$(DOCKER_COMP) build --no-cache

ps: ## ps
	@$(DOCKER_COMP) ps

logs: ## Show live logs
	@$(DOCKER_COMP) logs --tail=0 --follow

swagger-doc: ## Update swagger file
	@$(DOCKER_COMP) exec php-fpm ./vendor/bin/openapi -o config/docker/swagger/apidoc.json src/Api/

create-dump-db: ## Create dump DB file
	bin/db.sh create-dump-db

download-db:
	bin/db.sh download-db
	bin/db.sh copyToContainer

recreate-db-stage: ## Create dump DB file
	bin/db.sh recreate-db stage

recreate-db-dev: ## Create dump DB file
	bin/db.sh recreate-db dev

load-db-dev:
	bin/db.sh load-db dev

load-db-stage:
	bin/db.sh load-db stage

load-db-prod:
	bin/db.sh load-db prod

download-db-prod:
	bin/db.sh download-db prod

echoinfo: ## Restart the docker hub
	echo $(DOCKER_COMP)

stop-php-fpm: ## Stop cron container
	@$(DOCKER_COMP) stop php-fpm

stop-php-cli: ## Stop cron container
	@$(DOCKER_COMP) stop php-cli

stop-cron: ## Stop cron container
	@$(DOCKER_COMP) stop cron

start-cron: ## Start cron container
	@$(DOCKER_COMP) start cron

migrate: ## Run migration
	@$(DOCKER_COMP) exec php-cli bash -c "bin/console doctrine:migrations:migrate --no-interaction"

## —— Composer 🧙 ——————————————————————————————————————————————————————————————
composer: ## Run composer, pass the parameter "c=" to run a given command, example: make composer c='req symfony/orm-pack'
	@$(eval c ?=)
	@$(COMPOSER) $(c)

vendor: ## Install vendors (for dev)
vendor: c=install --no-interaction
vendor: composer
vendor: fix-write-access

vendor-prod: ## Install vendors according to the current composer.lock file
vendor-prod: c=install --no-dev --no-interaction
vendor-prod: composer
vendor-prod: fix-write-access

fix-write-access: ## Chown inside container
	@$(DOCKER_COMP) exec -u root php-cli chown -R $(shell id -u):$(shell id -g) .

## —— Symfony 🎵 ———————————————————————————————————————————————————————————————
sf: ## List all Symfony commands or pass the parameter "c=" to run a given command, example: make sf c=about
	@$(eval c ?=)
	@$(SYMFONY) $(c)

cc: c=c:c ## Clear the cache
cc: sf

clear-pool: ## Clear pool
	@$(DOCKER_COMP) exec php-cli bash -c "bin/console cache:pool:clear --all"

cli-cmd: ## Run cli command, pass the parameter "c=" to run a given command, example: make cli-cmd c='clear:cache'
	@$(eval c ?=)
	@$(PHP_CONT) sh -c "php -d memory_limit=-1 bin/console $(c)"