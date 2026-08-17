# Fase 2: Linea Base Funcional

## Entorno Local

La aplicacion se ejecuta mediante Laravel Herd en:

```text
https://pos-rest.test
```

Las pruebas automatizadas deben usar una base de datos aislada y nunca la
base de datos local de Herd.

## Objetivo

Registrar mediante pruebas automatizadas el comportamiento actual de los
flujos principales antes de aplicar cambios de seguridad o negocio.

## Cobertura Inicial

- Login exitoso y login rechazado.
- Regeneracion de sesion al iniciar sesion.
- Acceso sin autenticacion a rutas protegidas.
- Acceso administrativo por rol.
- Apertura de caja.
- Bloqueo del POS cuando corresponde una caja abierta.
- Creacion de una orden al agregar un producto.
- Recalculo del total de la orden.
- Checkout de una orden pendiente.
- Descuento de inventario al cobrar.

## Criterio de Salida

La fase termina cuando las pruebas se ejecutan de forma reproducible y cada
fallo queda clasificado como:

- Comportamiento esperado.
- Defecto conocido que se corregira en la fase 3.
- Problema de configuracion o datos de prueba.

Las pruebas de esta fase no deben ocultar defectos usando aserciones debiles.
Si una prueba detecta una vulnerabilidad conocida, debe documentarse y pasar
a la fase 3 para su correccion.

## Hallazgos Iniciales

### Checkout de Ticket devuelve 500

La prueba `test_cashier_can_checkout_a_ticket_and_decrement_stock` falla porque
el checkout asigna `sunat_status = null` para documentos no electronicos, pero
la columna `orders.sunat_status` es `NOT NULL`. Esto impide cerrar tickets
normales y debe corregirse en la fase 3 junto con la politica definitiva de
estados SUNAT.

## Resultado de la Primera Ejecucion

```text
7 pruebas correctas
1 prueba fallida
20 aserciones ejecutadas
```

Las pruebas correctas cubren autenticacion, acceso por rol, apertura de caja,
bloqueo del POS sin caja y creacion de orden con producto.
