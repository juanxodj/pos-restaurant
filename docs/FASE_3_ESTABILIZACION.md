# Fase 3: Estabilizacion de Seguridad y Negocio

## Estado

Completada la primera iteracion de estabilizacion sobre Laravel 12.

## Cambios Aplicados

### Checkout

- Se validan metodos de pago permitidos: efectivo y tarjeta.
- Se valida el monto recibido.
- Se rechazan pagos en efectivo inferiores al total.
- Se valida cliente, tipo de documento y datos basicos del comprobante.
- Se recalcula el total desde los detalles antes de cobrar.
- Los tickets usan el estado SUNAT `NOT_APPLICABLE`.
- Las boletas y facturas conservan el estado `PENDING` hasta su envio.
- No se puede cobrar una orden sin detalles.

### Inventario

- Se bloquean los productos con `lockForUpdate()` durante el checkout.
- Se rechaza una venta cuando no hay stock suficiente.
- La transaccion completa se revierte si falla el control de stock.
- Los productos con stock ilimitado no se decrementan.
- Los logs de productos con stock ilimitado conservan `new_stock` como nulo.

### Autorizacion

- Se agrego `OrderPolicy`.
- Se agrego `OrderDetailPolicy`.
- Los usuarios solo pueden modificar sus ordenes, salvo administradores y
  cajeros con caja abierta.
- Cocina solo puede avanzar estados de platos con roles autorizados.
- Se protegio la modificacion de cantidades, notas, descuentos, eliminacion y
  movimiento de ordenes.
- Se protegio la consulta de ordenes ajenas.

### Middleware de Caja

Las operaciones POS de escritura ahora requieren el middleware
`cash_register`:

- Agregar productos.
- Agregar por codigo de barras.
- Modificar cantidades.
- Modificar notas.
- Aplicar descuentos.
- Mover mesas.
- Cobrar ordenes.

Los mozos siguen pudiendo operar sin caja propia porque la regla actual del
middleware solo exige caja abierta a administradores y cajeros.

## Pruebas

La suite actual cubre:

- Login.
- Invitados en rutas protegidas.
- Acceso administrativo por rol.
- Apertura de caja.
- Bloqueo del POS sin caja.
- Creacion de orden.
- Checkout exitoso.
- Estado SUNAT de tickets.
- Pago insuficiente.
- Stock insuficiente y rollback.
- Modificacion de orden ajena.
- Productos inactivos.

Resultado verificado:

```text
13 pruebas correctas
37 aserciones
```

## Pendientes Posteriores

- Revisar autorizacion de delivery, gastos, reservas y cocina con mayor
  granularidad.
- Definir si un cajero debe ver todas las ordenes o solo las de su caja.
- Agregar restriccion de base de datos para una sola orden pendiente por mesa.
- Completar division de cuentas.
- Añadir pruebas para SUNAT, notas de credito y cierre de caja.
- Ejecutar pruebas contra MySQL, ya que la suite usa SQLite en memoria.
