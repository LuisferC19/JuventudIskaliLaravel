# Juventud Iskali Laravel

Sistema integral de gestión comunitaria desarrollado con Laravel 12.

## Requisitos

- PHP 8.2 o superior
- Composer
- Node.js y npm
- SQLite, MySQL o MariaDB

## Instalación local

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan storage:link
php artisan optimize:clear
php artisan serve
```

Si `public/storage` ya existe como carpeta real, elimina esa carpeta antes de ejecutar `php artisan storage:link`:

```powershell
Remove-Item -Recurse -Force public\storage
php artisan storage:link
```

No ejecutes esa eliminación si contiene datos que todavía no hayan sido respaldados.

## Configuración recomendada de PHP

Revisa los límites actuales:

```powershell
php -i | findstr /i "upload_max_filesize post_max_size memory_limit"
```

Valores recomendados:

- `upload_max_filesize=8M`
- `post_max_size=10M`
- `memory_limit=256M`

## Caché

Comprueba el almacén configurado:

```powershell
php artisan config:show cache.default
```

Si se usa `database`, crea la tabla y ejecuta las migraciones:

```powershell
php artisan cache:table
php artisan migrate
```

También puedes usar `CACHE_STORE=file` en `.env`.

## Pruebas

```powershell
php artisan optimize:clear
php artisan test
npm run build
```

Consulta la documentación operativa en [docs/CMS_DIAGNOSTICO.md](docs/CMS_DIAGNOSTICO.md), [docs/CMS.md](docs/CMS.md) y [docs/SISTEMA_FORMULARIOS.md](docs/SISTEMA_FORMULARIOS.md).
