# Plan de Estabilizacion y Actualizacion

Este documento define el plan para continuar el sistema POS para restaurantes,
estabilizar sus flujos principales y actualizar la plataforma a PHP 8.4 y
Laravel 13.

El proyecto actualmente usa Laravel 12, PHP `^8.2`, Blade, Vite, Bootstrap,
Tailwind, SQLite como configuracion inicial y Greenter para facturacion
electronica SUNAT.

## Objetivo

Convertir la base actual en un sistema confiable para operar un restaurante,
con controles de seguridad, flujos de negocio consistentes, pruebas
automatizadas y una plataforma actualizada.

La actualizacion de Laravel no debe hacerse como una reescritura. Se debe
conservar el dominio existente y migrarlo gradualmente.

## Cobertura Actual

El sistema ya incluye:

- Autenticacion y usuarios con roles.
- Apertura y cierre de caja.
- POS con mesas y ordenes.
- Productos, categorias, precios e imagenes.
- Codigo de barras.
- Inventario y kardex.
- Recetas o ingredientes asociados a productos.
- Descuentos y propinas.
- Monitor de cocina.
- Clientes.
- Reservas.
- Delivery y repartidores.
- Gastos asociados a caja.
- Historial de ventas y tickets.
- Dashboard y reportes.
- Configuracion del restaurante.
- Boletas y facturas electronicas SUNAT.
- XML, CDR, reintentos y notas de credito.
- Resumenes diarios SUNAT.
- Generacion de PDF y tickets.
- Datos demo y seeders.
- Backup, restauracion y reinicio del sistema.

## Fase 1: Base Segura

### Actividades

- Crear un repositorio Git si todavia no existe.
- Separar ambientes de desarrollo, pruebas y produccion.
- Respaldar base de datos, archivos SUNAT, certificados y configuracion.
- Definir el motor de base de datos de produccion.
- Usar MySQL 8 o MariaDB en produccion.
- Usar SQLite solamente para pruebas simples o desarrollo local.
- Eliminar credenciales demo del entorno productivo.
- Documentar instalacion, usuarios, roles y configuracion SUNAT.

### Resultado

Debe ser posible volver a una version estable ante cualquier problema.

## Fase 2: Linea Base Funcional

Antes de cambiar Laravel o PHP, se deben crear pruebas para los flujos
existentes:

- Login y logout.
- Permisos por rol.
- Apertura y cierre de caja.
- Creacion de orden.
- Agregar, modificar y eliminar productos.
- Mover una orden de mesa.
- Checkout en efectivo, tarjeta y otros metodos.
- Descuentos y propinas.
- Descuento de inventario.
- Flujo de cocina.
- Flujo de delivery.
- Facturacion SUNAT.
- Notas de credito.
- Backup y restauracion.

Tambien se deben documentar los errores actuales conocidos para distinguir
fallos previos de problemas introducidos por la actualizacion.

## Fase 3: Estabilizacion de Seguridad y Negocio

Esta fase debe completarse antes de actualizar Laravel.

### Autorizacion

- Crear Policies para ordenes, detalles, mesas, comprobantes y notas de
  credito.
- Verificar que cada operacion corresponda al usuario, rol y caja correctos.
- Proteger todas las rutas de modificacion del POS con el middleware de caja.
- Evitar que un usuario pueda modificar o cobrar una orden ajena solo con su
  identificador.

### Checkout

- Validar estrictamente los metodos de pago.
- Impedir pagos en efectivo inferiores al total.
- Validar monto recibido y vuelto.
- Validar existencia del cliente.
- Validar tipo de documento y datos fiscales.
- Impedir tipos de comprobante arbitrarios.
- Verificar que la orden siga pendiente antes de cobrarla.

### Ordenes e inventario

- Validar cantidades como enteros positivos y con limites razonables.
- Validar descuentos y propinas para impedir valores inconsistentes.
- Impedir agregar productos inactivos o no vendibles.
- Impedir stock negativo salvo que sea una regla explicita del negocio.
- Evitar dos ordenes pendientes para la misma mesa.
- Validar ingredientes y cantidades de recetas.
- Registrar auditoria para ajustes de inventario y operaciones sensibles.

### Backups

- Hacer backup y restore compatibles con el driver configurado.
- Eliminar comandos shell inseguros o protegerlos con argumentos escapados.
- Validar tamano y tipo real de los archivos de restauracion.
- Probar periodicamente que los backups puedan restaurarse.

## Fase 4: Actualizacion a PHP 8.4

Se debe actualizar PHP manteniendo temporalmente Laravel 12.

### Actividades

- Configurar PHP 8.4 en desarrollo.
- Verificar extensiones necesarias:
  - `pdo_mysql` o `pdo_sqlite`.
  - `openssl`.
  - `mbstring`.
  - `fileinfo`.
  - `xml`.
  - `zip`.
  - `gd`.
- Ejecutar Composer usando PHP 8.4.
- Actualizar dependencias compatibles.
- Revisar `greenter/lite`, `greenter/ws`, `greenter/xml` y
  `endroid/qr-code`.
- Ejecutar las pruebas automatizadas.
- Validar manualmente SUNAT, PDFs, imagenes y archivos descargables.

### Criterio de salida

La aplicacion debe funcionar con PHP 8.4 sin cambiar todavia la version
principal de Laravel.

## Fase 5: Actualizacion de Laravel 12 a Laravel 13

Laravel 13 es la version objetivo. PHP 8.4 es compatible con esta estrategia.

### Dependencias principales

- `laravel/framework` a `^13.0`.
- `laravel/tinker` a `^3.0`.
- PHPUnit a `^12.0`.
- Revisar todas las dependencias de Greenter y PDF.

### Puntos a revisar

- Cambios del middleware de proteccion contra falsificacion de peticiones.
- `bootstrap/app.php` y registro de middleware.
- `config/session.php` y serializacion de sesiones.
- `config/cache.php` y prefijos de cache.
- `config/filesystems.php` y ruta del disco local.
- Vistas de paginacion Bootstrap.
- Pruebas que desactiven middleware.
- Integracion con comandos Artisan.
- Generacion de PDFs y tickets.
- Envio y reintento de comprobantes SUNAT.

No se debe copiar toda la estructura de un proyecto Laravel nuevo encima de
esta aplicacion. Las diferencias deben revisarse archivo por archivo para no
perder configuracion propia.

## Fase 6: Completar Funcionalidades Pendientes

- Implementar completamente la division de cuentas.
- Completar edicion y cancelacion de ordenes.
- Mejorar los estados y tiempos de cocina.
- Definir el comportamiento de multiples cajas y turnos.
- Anadir arqueos y diferencias de caja.
- Mejorar el flujo de delivery y su trazabilidad.
- Agregar devoluciones y ajustes de inventario.
- Definir permisos mas detallados que los tres roles actuales.
- Crear auditoria de cambios criticos.
- Mejorar reportes financieros.
- Integrar impresion real de tickets si el negocio lo requiere.
- Definir reglas completas para anulaciones y notas de credito SUNAT.

## Fase 7: Rendimiento y Operacion

- Agregar indices para ordenes, ventas, fechas, productos y documentos SUNAT.
- Revisar consultas N+1.
- Mover envios SUNAT a jobs en cola.
- Configurar reintentos automaticos.
- Configurar logs rotativos.
- Crear backups automaticos.
- Configurar monitoreo de errores.
- Usar HTTPS y cookies seguras en produccion.

## Fase 8: Pruebas de Aceptacion

Probar el sistema en un ambiente similar a produccion:

- Operacion completa de un dia.
- Varios usuarios simultaneos.
- Varias cajas abiertas.
- Ordenes concurrentes en distintas mesas.
- Cierre de caja.
- Fallo temporal de SUNAT.
- Reintento de comprobantes.
- Emision de nota de credito.
- Restauracion del sistema.
- Migracion de datos existentes.

## Orden Recomendado

1. Git, respaldos y ambientes.
2. Definir MySQL o MariaDB como base de produccion.
3. Crear pruebas de los flujos actuales.
4. Corregir autorizacion y validaciones.
5. Actualizar a PHP 8.4.
6. Actualizar dependencias.
7. Migrar Laravel 12 a Laravel 13.
8. Completar division de cuentas y funciones pendientes.
9. Optimizar y preparar produccion.

## Criterio de Exito

El proyecto se considerara estabilizado cuando:

- Todas las rutas sensibles tengan autorizacion por recurso.
- Los flujos de venta y caja tengan pruebas automatizadas.
- No sea posible completar cobros inconsistentes.
- El inventario mantenga trazabilidad.
- Los backups puedan restaurarse.
- La facturacion SUNAT pueda reintentarse sin duplicar documentos.
- El sistema pase las pruebas en PHP 8.4 y Laravel 13.
- Exista documentacion de despliegue y operacion.
