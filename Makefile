init: copy-env docker-down-clear docker-pull docker-build docker-up generate-key wait-for-db wait-for-redis composer-install clear-cache refresh
up: docker-up
down: docker-down
restart: down up
refresh: clear-cache migrate-fresh seed

docker-up:
	docker compose up -d

docker-down:
	docker compose down --remove-orphans

docker-down-clear:
	docker compose down -v --remove-orphans

docker-pull:
	docker compose pull

docker-build:
	docker compose build --pull

wait-for-db:
	@echo "Waiting for MySQL to be ready..."
	@until docker compose exec mysql mysql -u user -ppassword -e "SELECT 1;" > /dev/null 2>&1; do \
		echo "MySQL is unavailable - sleeping"; \
		sleep 5; \
	done
	@echo "MySQL is ready!"

wait-for-redis:
	@echo "Waiting for Redis to be ready..."
	@until docker compose exec redis redis-cli ping > /dev/null 2>&1; do \
		echo "Redis is unavailable - sleeping"; \
		sleep 3; \
	done
	@echo "Redis is ready!"

composer-install:
	docker compose exec php-cli composer install

copy-env:
	cp .env.example .env

generate-key:
	docker compose exec php-cli php artisan key:generate

clear-cache:
	docker compose exec php-cli php artisan config:clear
	docker compose exec php-cli php artisan cache:clear
	docker compose exec php-cli php artisan route:clear

cli:
	docker compose exec php-cli bash

migrate-fresh:
	docker compose exec php-cli php artisan migrate:fresh

seed:
	docker compose exec php-cli php artisan db:seed

test:
	docker compose exec php-cli php artisan test

generate-phpdoc:
	docker compose exec php-cli php artisan ide-helper:generate
	docker compose exec php-cli php artisan ide-helper:models -RW