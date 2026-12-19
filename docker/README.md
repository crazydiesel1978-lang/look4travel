# Docker для Look4travel

Стек: PHP 8.5 + Apache, MySQL 8.4, phpMyAdmin.

Корень сайта — `site/public`. Compose-файл лежит в `site/docker-compose.yml`.

## Запуск

```bash
cd /home/web/websites/look4travel/dev.look4travel.ru/site
docker compose --env-file docker/.env up -d --build
```

## Адреса

- Сайт: http://127.0.0.1:8080
- Админка: http://127.0.0.1:8080/admin
- phpMyAdmin: http://127.0.0.1:8081
- MySQL с хоста: `127.0.0.1:3306`

## Учётные данные

Смотрите `site/docker/.env` (MySQL) и `site/.env` (Laravel).

Админ после сида: `admin@look4travel.ru` / `Look4travel2026`

## Полезные команды

```bash
docker compose --env-file docker/.env logs -f php
docker compose --env-file docker/.env exec php php artisan migrate --force
docker compose --env-file docker/.env exec php php -v
docker compose --env-file docker/.env down
```
