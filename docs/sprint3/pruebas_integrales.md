# Pruebas integrales del Sprint 3

Fecha de ejecución: 2026-11-26 19:54:59

| ID | Prueba | OK/FALLA | Detalle |
|---|---|---|---|
| R-01 | Sin sesión, ?c=venta&a=index → manda al login | OK | La sesión anónima terminó en el formulario de login. |
| R-02 | Administrador en ?c=venta&a=index → acceso negado | OK | La ruta redirigió a Inicio y no mostró Registrar venta. |
| R-03 | Almacenista en ?c=corte&a=index → acceso negado | OK | La ruta redirigió a Inicio y no mostró el corte de caja. |
| R-04 | Vendedor en ?c=alerta&a=lista → acceso negado | OK | La ruta redirigió a Inicio y no mostró las alertas. |
| V-01 | Pantalla Registrar venta: muestra folio y los métodos Efectivo, Tarjeta y Transferencia | OK | La pantalla muestra folio y los tres métodos de pago. |
| V-02 | Buscar producto: devuelve JSON solo con productos activos y con precio de venta | OK | JSON sin BOM con 2 productos; excluyó el inactivo y el que no tiene precio. |
| V-03 | Buscar producto sin texto → error 400 "Escribe un nombre o código." | OK | Respondió HTTP 400 con el mensaje esperado. |
| V-04 | Venta en efectivo: se guarda Completada, con el total calculado por el servidor (ignora precio y total falsos) y su detalle | OK | Venta #127 Completada con total $61.00; ignoró el total y los precios falsos del formulario. |
| V-05 | Venta en efectivo: el inventario baja y movimiento_inventario registra las salidas "Venta #N" | OK | Stock Uno 20→18, Dos 20→19; 2 movimientos "Venta #127". |
| V-06 | Ticket: muestra folio, total, pago recibido y cambio | OK | Ticket con folio, total $61.00, pago $100.00 y cambio $39.00. |
| V-07 | Venta con tarjeta: no pide pago y guarda el método Tarjeta | OK | Venta #128 con Tarjeta por $10.00. |
| V-08 | Pago en efectivo insuficiente → "Pago insuficiente" y no se crea la venta | OK | Mensaje "Pago insuficiente: faltan $5.50"; no se creó venta ni cambió el stock. |
| V-09 | Cantidad mayor a la existencia → "Existencia insuficiente" y el stock no cambia | OK | Rechazó vender 999 piezas; stock sin cambios. |
| V-10 | Cantidad 0 → "Las cantidades deben ser números enteros mayores a 0" | OK | Rechazó cantidad 0 y no creó venta. |
| V-11 | Venta sin productos → "Agrega al menos un producto a la venta" | OK | Rechazó la venta sin productos. |
| V-12 | Producto inactivo o sin precio → "ya no está disponible para venta" y no se crea la venta | OK | Rechazó el producto inactivo y el producto sin precio. |
| V-13 | Venta sin método de pago → "Selecciona un método de pago válido" | OK | Rechazó la venta sin método de pago. |
| V-14 | Un vendedor no puede abrir el ticket de otro vendedor → "Venta no encontrada" | OK | El segundo vendedor recibió "Venta no encontrada". |
| A-01 | Alertas: el Administrador ve el producto con existencia ≤ stock mínimo y no ve el que está por encima | OK | Aparece el producto Uno (existencia ≤ mínimo) y no el producto Dos. |
| A-02 | Alertas: un producto inactivo con stock bajo no aparece | OK | El producto inactivo con stock bajo no aparece en alertas. |
| A-03 | Alertas: el contador JSON coincide con la base de datos | OK | El contador JSON (48) coincide con la base de datos. |
| A-04 | Integración Ventas → Alertas: una venta que deja el stock en el mínimo genera la alerta y sube el contador | OK | Venta #129: el producto Dos quedó en el mínimo, apareció la alerta y el contador pasó de 48 a 49. |
| C-01 | Corte de caja: totales y número de ventas por método coinciden con las ventas del día en la base de datos | OK | Total del día $101.00 en 3 ventas; cada método coincide con la base de datos. |
| C-02 | Corte de caja: imprimir sin efectivo contado → "Escribe el efectivo contado" | OK | Sin efectivo contado regresó al corte con el aviso correspondiente. |
| C-03 | Corte de caja: efectivo igual al esperado → Cuadrado; menor → Faltante; mayor → Sobrante | OK | Esperado $91.00: contado igual → CUADRADO $0.00; −$5.00 → FALTANTE; +$5.00 → SOBRANTE. |
| X-01 | Cancelar una venta: el trigger devuelve el stock y registra "Devolucion" | OK | Venta #127 cancelada: el stock regresó (+2 y +1) y hay 2 movimientos "Devolucion". |
| X-02 | Una venta cancelada no se puede reactivar | OK | El trigger rechazó la reactivación: "Una venta cancelada no se puede reactivar". |
| C-04 | Corte de caja: la venta cancelada se cuenta aparte y no suma al total | OK | La venta cancelada ($61.00) aparece en "Ventas canceladas" y no suma al efectivo. |
| F-01 | Flujo completo: Administrador crea pedido → Almacenista recibe → Vendedor vende; stock final y movimientos coherentes | OK | Pedido #483 recibido (+10) y venta #130 (−4): stock 20 → 26; movimientos Entrada y Salida en orden. |

29 de 29 pruebas OK

Limpieza: OK
