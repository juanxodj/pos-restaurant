# Fases 4 y 5: PHP 8.4 y Laravel 13

## Estado

Completadas sobre el entorno local de Laravel Herd.

## Versiones Verificadas

- PHP: `8.4.23`.
- Laravel: `13.25.0`.
- Laravel Tinker: `3.0.2`.
- PHPUnit: `12.5.33`.
- Composer: `2.10.2`.
- Base de datos local: MySQL.
- URL local: `https://pos-rest.test`.

## Cambios de Dependencias

Se actualizaron las restricciones principales de `composer.json`:

- PHP `^8.4`.
- Laravel Framework `^13.0`.
- Laravel Tinker `^3.0`.
- PHPUnit `^12.0`.

El archivo `composer.lock` fue regenerado y las dependencias se instalaron
correctamente.

También se actualizaron dependencias transitivas, Symfony, Collision, Carbon,
Pail, Pint y Sail según las restricciones de Laravel 13.

Greenter y Endroid QR Code se mantuvieron en sus versiones mayores actuales
para no mezclar esta actualización con una migración del flujo fiscal SUNAT.

## Compatibilidad Revisada

- `bootstrap/app.php` continúa registrando correctamente middleware y aliases.
- No existen referencias directas al middleware CSRF antiguo.
- El disco local de archivos ya usa `storage/app/private`.
- Se agregó configuración explícita de serialización JSON para sesiones.
- Las sesiones locales y de producción tienen plantillas separadas.
- El descubrimiento de paquetes Laravel termina correctamente.
- Los parches de Greenter continúan aplicados.

## Verificación

```text
13 pruebas correctas
37 aserciones
Composer check-platform-reqs: correcto
composer install: correcto
php artisan route:list: correcto
```

## Observaciones

Composer todavía muestra una advertencia porque `greenter/lite` usa la
restricción exacta `2.0.x-dev`. No se cambió en esta fase porque actualizar
Greenter puede requerir revisar builders, XML, firma digital y comunicación
con SUNAT.

La suite usa SQLite en memoria. Antes de producción se debe ejecutar también
contra MySQL 8 o MariaDB, especialmente los flujos de transacciones,
numeración SUNAT y bloqueo de inventario.
