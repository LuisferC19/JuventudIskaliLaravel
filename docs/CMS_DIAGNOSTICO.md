# Diagnostico del CMS

Comprueba los limites de subida y memoria de PHP:

```powershell
php -i | findstr /i "upload_max_filesize post_max_size memory_limit"
```

Valores recomendados para este proyecto:

- `upload_max_filesize=8M`
- `post_max_size=10M`
- `memory_limit=256M`

Verifica que el almacenamiento publico sea un enlace simbolico:

```powershell
php artisan storage:link
php artisan optimize:clear
```

Si `public/storage` es una carpeta real, elimina esa carpeta antes de crear el enlace. No borres archivos del directorio `storage/app/public`.

Comprueba el almacen de cache:

```powershell
php artisan config:show cache.default
```

Si devuelve `database`, crea la tabla de cache y ejecuta las migraciones:

```powershell
php artisan cache:table
php artisan migrate
```

Como alternativa, define `CACHE_STORE=file` en `.env` y ejecuta `php artisan optimize:clear`.
