# Сервис бронирования слотов

## Требования
* Docker Compose

## Стек
* PHP8.4 + Laravel 12
* Nginx
* MySQL
* Redis

## Дополнительные пакеты
* `barryvdh/laravel-ide-helper`
* `laravel/telescope`

## Быстрый старт
Инициализация проекта (поднятие контейнеров, .env, миграции, сид)
```bash
make init
```
Выполнение запросов через консоль
```bash
make life
```

## API Endpoints

### URL
`http://localhost:8080/`

### Получение активных слотов
`GET /slots/availability`

cURL
```bash
curl -X GET http://localhost:8080/slots/availability
```

Пример ответа
```json
[
  { "slot_id": 1, "capacity": 5, "remaining": 4 },
  { "slot_id": 2, "capacity": 5, "remaining": 3 }
]
```

### Создание брони
`POST /slots/{id}/hold`

cURL
```bash
curl -X POST http://localhost:8080/slots/1/hold \
-H "Idempotency-Key: 019a3462-de2f-7f81-a8d1-74a6073cfaeb"
```

Пример ответа
```json
{
  "status": "held",
  "hold_id": 4
}
```

### Подтверждение брони
`POST /holds/{id}/confirm`

cURL
```bash
curl -X POST http://localhost:8080/holds/2/confirm
```

Пример ответа
```json
{
  "status": "confirmed",
  "hold_id": 2
}
```

### Отмена брони
`DELETE /holds/{id}`

cURL
```bash
curl -X DELETE http://localhost:8080/holds/3
```

Пример ответа
```json
{
  "status": "cancelled",
  "hold_id": 3
}
```

## Доступные команды Make

```bash
make init               # Полная инициализация проекта
make up                 # Запуск контейнеров
make down               # Остановка контейнеров
make restart            # Перезапуск контейнеров
make refresh            # Сброс БД и миграции
make life               # Обновление и тестовые запросы
make test               # Запуск тестов
make cli                # Вход в PHP CLI контейнер
make clear-cache        # Очистка кэша Laravel
make migrate-fresh      # Свежие миграции БД
make seed               # Заполнение БД данными
make composer-install   # Установка зависимостей
make generate-key       # Генерация APP_KEY
make copy-env           # Копирование .env файла
make docker-up          # Запуск Docker контейнеров
make docker-down        # Остановка Docker контейнеров
make docker-down-clear  # Остановка с удалением volumes
make docker-pull        # Загрузка Docker образов
make docker-build       # Сборка Docker образов
make wait-for-db        # Ожидание MySQL готовности
make wait-for-redis     # Ожидание Redis готовности
make generate-phpdoc    # Генерация PHPDoc
make curl               # Все тестовые HTTP запросы
make curl-get           # Получение доступных слотов
make curl-store         # Создание удержания слота
make curl-idempotency   # Проверка идемпотентности
make curl-confirm       # Подтверждение удержания
make curl-cancel        # Отмена удержания
```