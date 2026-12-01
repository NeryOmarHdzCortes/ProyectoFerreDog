# Pruebas integrales del Sprint 1

Fecha de ejecución: 2026-11-26 19:54:24

| ID | Prueba | OK/FALLA | Detalle |
|---|---|---|---|
| L-01 | Inicio de sesión por rol: cada usuario ve solo el menú de su rol | OK | Administrador, Almacenista y Vendedor entran y ven únicamente el menú de su rol. |
| L-02 | Contraseña incorrecta → "Usuario o contraseña incorrectos" y no inicia sesión | OK | Mostró el mensaje de credenciales incorrectas y no abrió sesión. |
| L-03 | Campos vacíos → "Por favor completa todos los campos." | OK | Con usuario y contraseña vacíos pidió completar los campos. |
| L-04 | Usuario inactivo → "Tu cuenta está inactiva" y no inicia sesión | OK | El usuario inactivo recibió "Tu cuenta está inactiva" y no abrió sesión. |
| L-05 | Cinco intentos fallidos bloquean la cuenta, aun con la contraseña correcta, y la base lo registra | OK | Tras 5 intentos fallidos la cuenta quedó bloqueada (Fecha_Bloqueo registrada) y rechazó la contraseña correcta. |
| L-06 | Cerrar sesión: después ya no se puede entrar a Inicio sin volver a iniciar sesión | OK | Tras cerrar sesión, Inicio redirige al formulario de login. |
| L-07 | Recuperación con correo no registrado → "Este correo no está registrado o la cuenta está inactiva" | OK | Mostró el aviso de correo no registrado. |
| L-08 | Recuperación completa: código en correos.log, contraseña nueva y acceso con ella (la anterior deja de servir) | OK | El código llegó a correos.log, la contraseña se cambió, entra con la nueva y la anterior ya no sirve. |
| L-09 | Recuperación con código incorrecto → "El código es incorrecto o ya expiró" | OK | El código incorrecto fue rechazado y la contraseña no cambió. |
| L-10 | Recuperación con contraseña insegura → "La contraseña no cumple con los requisitos de seguridad." | OK | La contraseña insegura fue rechazada. |
| U-01 | Crear usuario: se guarda con contraseña cifrada y el nuevo usuario puede iniciar sesión | OK | Usuario creado con contraseña cifrada (bcrypt) y ya puede iniciar sesión. |
| U-02 | Crear usuario con nombre de usuario o correo repetidos → rechazado | OK | Rechazó el nombre de usuario repetido y el correo repetido. |
| U-03 | Crear usuario con contraseña débil, contraseñas distintas, correo o rol inválidos → rechazado | OK | Rechazó contraseña débil, contraseñas distintas, correo inválido y rol inválido; no creó ningún usuario. |
| U-04 | Buscar usuario por texto en la lista | OK | La búsqueda encuentra al usuario y no devuelve los que no coinciden. |
| U-05 | Editar el rol de un usuario: al iniciar sesión tiene el menú y los accesos del nuevo rol | OK | Vendedor → Almacenista: ahora ve el menú de Almacenista, abre Entradas y no puede abrir Usuarios. |
| U-06 | Desactivar un usuario le impide iniciar sesión; al reactivarlo vuelve a entrar | OK | Desactivado: "Tu cuenta está inactiva". Reactivado: vuelve a entrar. |
| U-07 | El Administrador no puede desactivar ni eliminar su propia cuenta | OK | Rechazó desactivar y eliminar la propia cuenta; el Administrador sigue activo. |
| U-08 | Eliminar usuario: un activo se rechaza; uno inactivo se elimina | OK | Activo: rechazado. Inactivo: eliminado de la base de datos. |
| U-09 | Almacenista y Vendedor no pueden abrir el módulo de Usuarios | OK | Almacenista y Vendedor fueron redirigidos a Inicio. |
| S-01 | Crear proveedor válido: mensaje de éxito y registro en la base de datos | OK | Proveedor #351 creado y activo con los datos capturados. |
| S-02 | Proveedor sin correo, con teléfono inválido, tipo inválido, sin contacto o nombre repetido → rechazado | OK | Rechazó correo vacío, teléfono corto, tipo inválido, contacto vacío y nombre repetido. |
| S-03 | Editar proveedor: los cambios quedan guardados | OK | Contacto y tipo actualizados en la base de datos. |
| S-04 | Desactivar proveedor: deja de poder usarse en pedidos | OK | Activo: se puede usar en pedidos. Desactivado: Pedidos responde 400 "Selecciona un proveedor activo válido." |
| S-05 | Eliminar proveedor: uno activo se rechaza; uno inactivo se elimina | OK | Activo: rechazado. Inactivo: eliminado de la base de datos. |
| S-06 | Almacenista y Vendedor no pueden abrir el módulo de Proveedores | OK | Almacenista y Vendedor fueron redirigidos a Inicio. |
| P-01 | Crear producto (Administrador): se guarda con su inventario inicial y precio de compra | OK | Producto #898 creado con inventario inicial 10, precio de venta $50.00 y compra $30.00. |
| P-02 | Crear producto con código repetido → "Este código ya existe." | OK | Rechazó el código repetido; sigue existiendo un solo producto con ese código. |
| P-03 | Producto con stock mínimo 0, máximo menor al mínimo o inicial mayor al máximo → rechazado | OK | Rechazó stock mínimo 0, máximo menor al mínimo e inicial mayor al máximo. |
| P-04 | El Almacenista puede crear productos pero no fijar el precio de compra | OK | El Almacenista creó el producto, pero el precio de compra enviado se ignoró (quedó vacío). |
| P-05 | Editar producto: se actualizan los datos y el inventario no cambia | OK | Nombre actualizado; el inventario se mantuvo en 10. |
| P-06 | Asignar precio de venta (Almacenista): válido se guarda; precio 0 se rechaza | OK | Precio $75.50 guardado; el precio 0 fue rechazado y no cambió el precio. |
| P-07 | Integración Productos → Ventas: un producto sin precio no se vende; al asignarle precio aparece en la búsqueda de ventas | OK | Sin precio no aparece en la búsqueda de ventas; con precio $75.50 sí aparece. |
| P-08 | El Vendedor puede consultar y buscar productos en la lista | OK | El Vendedor consulta la lista y la búsqueda por código funciona. |
| P-09 | Desactivar producto: sale de la lista de activos, de la búsqueda de ventas y de los productos del proveedor | OK | Desactivado: sale de la lista de activos, de la búsqueda de ventas y de los productos del proveedor. |
| P-10 | Eliminar producto: uno activo se rechaza; uno inactivo se elimina | OK | Activo: rechazado. Inactivo: eliminado definitivamente. |
| P-11 | Vendedor no puede crear productos y Almacenista no puede desactivarlos | OK | El Vendedor no abre el formulario de producto y el Almacenista no puede desactivar. |

36 de 36 pruebas OK

Limpieza: OK
