# Docker Usage Guide (Laravel 13 API)

This project supports both Docker and non-Docker development.

## 1. Current Docker Services and Ports

- Backend container: `laravel_13_app` (`laravel-13-api` image)
- MySQL container: `laravel_13_mysql_db` (`mysql:8.0`)
- phpMyAdmin container: `laravel_13_phpmyadmin` (`phpmyadmin/phpmyadmin`)

Default host ports:
- Backend: `http://localhost:8013` (container port `8000`)
- MySQL: `localhost:3313` (container port `3306`)
- phpMyAdmin: `http://localhost:8083`

## 2. Start Docker Stack

Run from project root (`Laravel-13`):

```bash
docker compose up -d --build
```

Check status:

```bash
docker compose ps
docker compose logs -f app
```

## 3. PowerShell Helper

A helper script is available at `docker.ps1`.

Examples:

```powershell
.\docker.ps1 up
.\docker.ps1 ps
.\docker.ps1 logs app
.\docker.ps1 migrate
.\docker.ps1 seed
.\docker.ps1 test
.\docker.ps1 down
```

## 4. Stop / Restart

Stop services:

```bash
docker compose down
```

Restart services:

```bash
docker compose up -d --build
```

Recreate and clean orphan containers:

```bash
docker compose up -d --build --remove-orphans
```

## 5. Use Different Host Ports

The Docker host ports are configurable through env values.

PowerShell example:

```powershell
$env:DOCKER_APP_PORT="8014"
$env:DOCKER_DB_PORT="3314"
$env:DOCKER_PHPMYADMIN_PORT="8084"
docker compose up -d --build
```

## 6. Run Artisan / Composer Inside Container

```bash
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
docker compose exec app php artisan test
docker compose exec app composer require <package-name>
```

## 7. Run Without Docker (Local)

Use your local `.env` values:

```bash
composer install
php artisan optimize:clear
php artisan migrate --force
php artisan db:seed --force
php artisan serve
```

## 8. Docker DB Credentials

- Database: `laravel_13_api`
- Username: `root`
- Password: `1234`
- Docker DB host from app container: `db`
- Host machine DB port: `3313`

## 9. Troubleshooting

### Port already allocated

If Docker reports a bind failure, either free the port or start the stack with different `DOCKER_*_PORT` values.

### Database connection errors inside Docker

- Make sure containers are healthy:
  - `docker compose ps`
- Clear Laravel cache inside container:
  - `docker compose exec app php artisan optimize:clear`
- The app service already injects Docker DB values (`DB_HOST=db`, etc.), so local `.env` does not need manual edits for Docker runs.

## 10. Notes About This Setup

- The app waits for MySQL health before starting.
- Container entrypoint installs Composer dependencies when needed.
- `LARAVEL_OPTIMIZE=1` enables Laravel cache optimization on container startup.
- Apache `ServerName` is configured to suppress the startup warning in container logs.
- The image uses the current Composer 2 binary instead of the older `2.6` tag to avoid PHP 8.4 deprecation noise.