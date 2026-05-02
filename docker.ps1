param(
    [Parameter(Position = 0)]
    [ValidateSet('up', 'down', 'rebuild', 'ps', 'logs', 'migrate', 'seed', 'fresh', 'test', 'shell')]
    [string]$Command = 'ps',

    [Parameter(Position = 1)]
    [string]$Service = 'app'
)

switch ($Command) {
    'up' { docker compose up -d --build }
    'down' { docker compose down }
    'rebuild' { docker compose up -d --build --remove-orphans }
    'ps' { docker compose ps }
    'logs' { docker compose logs --tail=120 $Service }
    'migrate' { docker compose exec app php artisan migrate --force }
    'seed' { docker compose exec app php artisan db:seed --force }
    'fresh' { docker compose exec app php artisan migrate:fresh --seed --force }
    'test' { docker compose exec app php artisan test }
    'shell' { docker compose exec app sh }
}