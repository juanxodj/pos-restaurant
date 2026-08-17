# Fase 1: Base Segura

## Estado

- PHP local verificado: 8.4.23.
- Laravel local verificado: 12.44.0.
- Base de datos local detectada: MySQL.
- Plantilla local corregida para usar MySQL.
- Plantilla de produccion creada en `.env.production.example`.
- `.env` permanece fuera de Git.
- Artefactos generados quedan fuera de Git.

## Ambientes

### Desarrollo local

Usar `.env` con:

- `APP_ENV=local`.
- `APP_DEBUG=true`.
- Base de datos local de desarrollo.
- Credenciales que no se reutilicen en produccion.

La plantilla de referencia es `.env.example`.

### Pruebas

Crear un `.env.testing` local cuando se implemente la suite de pruebas.
No debe compartirse ni contener credenciales reales. Se recomienda una base
de datos aislada para evitar que las pruebas modifiquen datos operativos.

### Produccion

La plantilla de referencia es `.env.production.example`. El archivo real
`.env.production` nunca debe agregarse al repositorio.

Requisitos minimos:

- `APP_DEBUG=false`.
- `APP_KEY` generado con una clave unica.
- HTTPS activo.
- Usuario de base de datos dedicado, no `root`.
- Contraseñas y credenciales SUNAT configuradas fuera de Git.
- `SESSION_SECURE_COOKIE=true`.
- Backups almacenados fuera del directorio publico.

## Control de Versiones

El proyecto ya contiene un repositorio Git con una rama `main`. Antes de
continuar el desarrollo se debe revisar el historial y establecer una
politica de ramas y commits.

Archivos que no deben versionarse:

- `.env` y archivos de entorno reales.
- Backups de base de datos.
- `vendor` y `node_modules`.
- Builds generados.
- Certificados SUNAT y claves privadas.
- XML, CDR y PDFs generados.
- Archivos subidos por usuarios.

Los backups manuales deben guardarse en `backups/`, que esta excluido por
`.gitignore`.

## Backups

Los backups no forman parte de esta fase porque el sistema esta siendo
revisado como una instalacion nueva. La politica de backups se definira antes
de un despliegue productivo.

## Credenciales Demo

El seeder actual crea un administrador demo con credenciales conocidas. Esas
credenciales solo deben utilizarse en desarrollo local. Antes de produccion:

- No ejecutar seeders demo sobre la base productiva.
- Crear un administrador con una contraseña unica.
- Eliminar o cambiar cualquier usuario demo.
- Cambiar las credenciales SOL demo por las credenciales reales de SUNAT.
- Mantener el ambiente SUNAT en beta hasta completar las pruebas fiscales.

## Pendientes Para Cerrar Esta Fase

1. Confirmar si la base de produccion sera MySQL 8 o MariaDB.
2. Crear una base aislada para pruebas.
3. Revisar el historial del repositorio y definir la estrategia de ramas.
4. Sustituir credenciales demo antes de cualquier despliegue.
5. Documentar el procedimiento de restauracion antes de produccion.
