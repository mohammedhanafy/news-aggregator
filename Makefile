for-linux-env:
	echo "UID=$$(id -u)" >> .env
	echo "GID=$$(id -g)" >> .env

for-mac-env:
	echo "UID=1000" >> .env
	echo "GID=1000" >> .env

install:
	@make build
	@make up
	@make setup-laravel-project
	@make migrate
	@make seed
	@make setup-elasticsearch

build:
	docker compose build app web
	docker tag news_aggregator_app:latest news_aggregator_app:latest

up:
	docker compose up --detach

stop:
	docker compose stop

down:
	docker compose down --remove-orphans

down-v:
	docker compose down --remove-orphans --volumes

restart:
	@make down
	@make up

destroy:
	docker compose down --rmi all --volumes --remove-orphans

remake:
	@make destroy
	@make install

ps:
	docker compose ps

web:
	docker compose exec web bash

setup-laravel-project:
	docker compose exec app composer install
	docker compose exec app cp .env.example .env || true
	docker compose exec app php artisan key:generate
	docker compose exec app chmod -R 777 storage bootstrap/cache

app:
	docker compose exec app bash

tinker:
	docker compose exec app php artisan tinker

dump:
	docker compose exec app php artisan dump-server

test:
	docker compose exec app php artisan test

migrate:
	docker compose exec app php artisan migrate

fresh:
	docker compose exec app php artisan migrate:fresh --seed

seed:
	docker compose exec app php artisan db:seed

rollback:
	docker compose exec app php artisan migrate:rollback

optimize:
	docker compose exec app php artisan optimize

optimize-clear:
	docker compose exec app php artisan optimize:clear

cache:
	docker compose exec app composer dump-autoload --optimize
	@make optimize
	docker compose exec app php artisan config:cache
	docker compose exec app php artisan route:cache
	docker compose exec app php artisan view:cache

cache-clear:
	docker compose exec app composer clear-cache
	@make optimize-clear
	docker compose exec app php artisan config:clear
	docker compose exec app php artisan route:clear
	docker compose exec app php artisan view:clear

db:
	docker compose exec db bash

db-console:
	docker compose exec db psql -U laravel_user -d news_aggregator

redis:
	docker compose exec redis redis-cli

# Custom commands for this project
fetch-articles:
	docker compose exec app php artisan news:fetch

setup-elasticsearch:
	docker compose exec app php artisan elasticsearch:setup

swagger-generate:
	docker compose exec app php artisan l5-swagger:generate

cb-status:
	docker compose exec app php artisan circuit-breaker:status

cb-status-service:
	@echo "Usage: make cb-status-service SERVICE=newsapi|guardian|nyt"
	@bash -c 'if [ -z "$$SERVICE" ]; then echo "Please provide SERVICE variable"; exit 1; fi; docker compose exec app php artisan circuit-breaker:status "$$SERVICE"'

cb-reset:
	@echo "Usage: make cb-reset SERVICE=newsapi|guardian|nyt"
	@bash -c 'if [ -z "$$SERVICE" ]; then echo "Please provide SERVICE variable"; exit 1; fi; docker compose exec app php artisan circuit-breaker:reset "$$SERVICE"'

cb-reset-all:
	docker compose exec app php artisan circuit-breaker:reset --all

kafka-consume:
	docker compose exec kafka-consumer php artisan kafka:consume

logs-app:
	docker compose logs -f app

logs-web:
	docker compose logs -f web

logs-kafka:
	docker compose logs -f kafka

logs-worker:
	docker compose logs -f queue-worker-1 queue-worker-2

logs-all:
	docker compose logs -f
