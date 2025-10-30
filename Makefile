init: copy-env docker-down-clear docker-pull docker-build docker-up generate-key wait-for-db wait-for-redis composer-install clear-cache refresh
up: docker-up
down: docker-down
restart: down up
refresh: clear-cache migrate-fresh seed
life: refresh curl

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

curl: curl-get curl-store curl-idempotency curl-confirm curl-cancel

curl-get:
	@echo "Available slots"
	@echo "GET http://localhost:8080/slots/availability"
	@curl -X GET http://localhost:8080/slots/availability
	@echo "\n\n"

curl-store:
	@echo "Store"
	@echo "POST http://localhost:8080/slots/1/hold"
	@curl -X POST http://localhost:8080/slots/1/hold \
		-H "Idempotency-Key: 019a3462-de2f-7f81-a8d1-74a6073cfaeb"
	@echo "\n\n"

curl-idempotency:
	@echo "Idempotency"
	@curl -X POST http://localhost:8080/slots/1/hold \
		-H "Idempotency-Key: 019a3462-de2f-7f81-a8d1-74a6073cfaeb"
	@echo "\n\n"

curl-confirm:
	@echo "Confirm"
	@echo "POST http://localhost:8080/holds/2/confirm"
	@curl -X POST http://localhost:8080/holds/2/confirm
	@echo "\n\n"

curl-cancel:
	@echo "Cancel"
	@echo "DELETE http://localhost:8080/holds/3"
	@curl -X DELETE http://localhost:8080/holds/3
	@echo "\n\n"