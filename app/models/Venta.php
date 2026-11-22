<?php
/**
 * Modelo de ventas
 */
class Venta {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function listarMetodosPago() {
        return $this->pdo->query(
            'SELECT Id_Metodo_Pago, Nombre FROM metodo_pago ORDER BY Id_Metodo_Pago'
        )->fetchAll();
    }

    public function obtenerSiguienteFolio() {
        return (int) $this->pdo->query(
            'SELECT COALESCE(MAX(Id_Ventas), 0) + 1 FROM ventas'
        )->fetchColumn();
    }

    public function obtenerMetodoPago($idMetodoPago) {
        $consulta = $this->pdo->prepare(
            'SELECT Id_Metodo_Pago, Nombre FROM metodo_pago WHERE Id_Metodo_Pago = ?'
        );
        $consulta->execute([$idMetodoPago]);

        return $consulta->fetch();
    }

    public function obtenerIdEmpleado($idUsuario) {
        $consulta = $this->pdo->prepare(
            'SELECT Id_Empleado FROM usuario WHERE Id_Usuario = ?'
        );
        $consulta->execute([$idUsuario]);

        return $consulta->fetchColumn();
    }

    /**
     * Consulta y bloquea los productos y existencias que se van a registrar.
     */
    public function obtenerProductosParaVenta(array $idsProducto) {
        if (empty($idsProducto)) {
            return [];
        }

        $marcadores = implode(',', array_fill(0, count($idsProducto), '?'));
        $sql = "SELECT p.Id_Producto, p.Nombre, p.Precio_Venta, p.Estado,
                       COALESCE(i.Existencias, 0) AS Existencias
                FROM productos p
                LEFT JOIN inventario i ON i.Id_Producto = p.Id_Producto
                WHERE p.Id_Producto IN ($marcadores)
                ORDER BY p.Id_Producto
                FOR UPDATE";
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute(array_values($idsProducto));

        return $consulta->fetchAll();
    }

    public function insertarVenta($total, $idMetodoPago, $idEmpleado) {
        $consulta = $this->pdo->prepare(
            "INSERT INTO ventas
                (Fecha, Descripcion, Total, Estado, Id_Metodo_Pago, Id_Cliente, Id_Empleado)
             VALUES (CURDATE(), 'Venta de mostrador', ?, 'Completada', ?, NULL, ?)"
        );
        $consulta->execute([$total, $idMetodoPago, $idEmpleado]);

        return (int) $this->pdo->lastInsertId();
    }

    public function insertarDetalleVenta($cantidad, $precioUnitario, $subtotal, $idVenta, $idProducto) {
        $consulta = $this->pdo->prepare(
            'INSERT INTO detalle_ventas
                (Cantidad, Precio_Unitario, Descuento, Subtotal, Id_Ventas, Id_Producto)
             VALUES (?, ?, 0, ?, ?, ?)'
        );
        $consulta->execute([
            $cantidad,
            $precioUnitario,
            $subtotal,
            $idVenta,
            $idProducto
        ]);
    }

    public function obtenerTicket($idVenta, $idEmpleado) {
        $consulta = $this->pdo->prepare(
            'SELECT v.Id_Ventas, v.Fecha, v.Total, v.Estado, mp.Nombre AS Metodo
             FROM ventas v
             INNER JOIN metodo_pago mp ON mp.Id_Metodo_Pago = v.Id_Metodo_Pago
             WHERE v.Id_Ventas = ? AND v.Id_Empleado = ?'
        );
        $consulta->execute([$idVenta, $idEmpleado]);

        return $consulta->fetch();
    }

    public function listarDetallesTicket($idVenta) {
        $consulta = $this->pdo->prepare(
            'SELECT d.Cantidad, d.Precio_Unitario, d.Subtotal,
                    COALESCE(p.Nombre, d.Nombre_Producto) AS Producto
             FROM detalle_ventas d
             LEFT JOIN productos p ON p.Id_Producto = d.Id_Producto
             WHERE d.Id_Ventas = ?
             ORDER BY d.Id_Detalle'
        );
        $consulta->execute([$idVenta]);

        return $consulta->fetchAll();
    }

    public function listarExistenciasActualizadas($idVenta) {
        $consulta = $this->pdo->prepare(
            "SELECT Nombre_Producto, Stock_Antes, Stock_Despues
             FROM movimiento_inventario
             WHERE Tipo = 'Salida' AND Motivo = CONCAT('Venta #', ?)
             ORDER BY Id_Movimiento"
        );
        $consulta->execute([$idVenta]);

        return $consulta->fetchAll();
    }

    /**
     * Resume las ventas completadas de hoy por método para un empleado.
     */
    public function listarResumenVentasHoyPorMetodo($idEmpleado) {
        $consulta = $this->pdo->prepare(
            "SELECT mp.Id_Metodo_Pago, mp.Nombre,
                    COUNT(v.Id_Ventas) AS Ventas,
                    COALESCE(SUM(v.Total), 0) AS Total
             FROM metodo_pago mp
             LEFT JOIN ventas v ON v.Id_Metodo_Pago = mp.Id_Metodo_Pago
                  AND v.Fecha = CURDATE()
                  AND v.Id_Empleado = ?
                  AND v.Estado = 'Completada'
             GROUP BY mp.Id_Metodo_Pago, mp.Nombre
             ORDER BY mp.Id_Metodo_Pago"
        );
        $consulta->execute([$idEmpleado]);

        return $consulta->fetchAll();
    }

    /**
     * Cuenta y suma por separado las ventas canceladas de hoy del empleado.
     */
    public function obtenerResumenVentasCanceladasHoy($idEmpleado) {
        $consulta = $this->pdo->prepare(
            "SELECT COUNT(*) AS Ventas, COALESCE(SUM(Total), 0) AS Total
             FROM ventas
             WHERE Fecha = CURDATE()
               AND Id_Empleado = ?
               AND Estado = 'Cancelada'"
        );
        $consulta->execute([$idEmpleado]);

        return $consulta->fetch();
    }

    /**
     * Lista vendedores con ventas para los filtros del historial.
     */
    public function listarVendedoresHistorial() {
        $consulta = $this->pdo->query(
            "SELECT DISTINCT e.Id_Empleado, CONCAT(e.Nombre, ' ', e.Apellidos) AS Vendedor
             FROM ventas v
             INNER JOIN empleados e ON e.Id_Empleado = v.Id_Empleado
             ORDER BY Vendedor"
        );

        return $consulta->fetchAll();
    }

    /**
     * Cuenta las ventas que coinciden con los filtros del historial.
     */
    public function contarVentasHistorial(array $filtros) {
        list($condiciones, $parametros) = $this->construirFiltrosHistorial($filtros);
        $consulta = $this->pdo->prepare(
            'SELECT COUNT(*) FROM ventas v' . $condiciones
        );
        $consulta->execute($parametros);

        return (int) $consulta->fetchColumn();
    }

    /**
     * Resume las ventas filtradas; los importes cancelados no suman al vendido.
     */
    public function obtenerResumenHistorialVentas(array $filtros) {
        list($condiciones, $parametros) = $this->construirFiltrosHistorial($filtros);
        $consulta = $this->pdo->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN v.Estado = 'Completada' THEN v.Total ELSE 0 END), 0) AS TotalVendido,
                COALESCE(SUM(CASE WHEN v.Estado = 'Completada' THEN 1 ELSE 0 END), 0) AS VentasCompletadas,
                COALESCE(SUM(CASE WHEN v.Estado = 'Cancelada' THEN 1 ELSE 0 END), 0) AS VentasCanceladas,
                COALESCE(SUM(CASE WHEN v.Estado = 'Cancelada' THEN v.Total ELSE 0 END), 0) AS TotalCancelado
             FROM ventas v" . $condiciones
        );
        $consulta->execute($parametros);

        return $consulta->fetch();
    }

    /**
     * Lista ventas históricas con vendedor, método y cantidad de productos.
     */
    public function listarVentasHistorial(array $filtros, $limite, $desplazamiento) {
        list($condiciones, $parametros) = $this->construirFiltrosHistorial($filtros);
        $sql = "SELECT v.Id_Ventas, v.Fecha, v.Total, v.Estado,
                       CONCAT(e.Nombre, ' ', e.Apellidos) AS Vendedor,
                       mp.Nombre AS Metodo,
                       COUNT(d.Id_Detalle) AS Productos
                FROM ventas v
                INNER JOIN empleados e ON e.Id_Empleado = v.Id_Empleado
                INNER JOIN metodo_pago mp ON mp.Id_Metodo_Pago = v.Id_Metodo_Pago
                LEFT JOIN detalle_ventas d ON d.Id_Ventas = v.Id_Ventas"
            . $condiciones
            . " GROUP BY v.Id_Ventas, v.Fecha, v.Total, v.Estado,
                         e.Nombre, e.Apellidos, mp.Nombre
                ORDER BY v.Fecha DESC, v.Id_Ventas DESC
                LIMIT ? OFFSET ?";
        $consulta = $this->pdo->prepare($sql);
        $indice = 1;
        foreach ($parametros as $parametro) {
            $consulta->bindValue(
                $indice++,
                $parametro,
                is_int($parametro) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
        $consulta->bindValue($indice++, (int) $limite, PDO::PARAM_INT);
        $consulta->bindValue($indice, (int) $desplazamiento, PDO::PARAM_INT);
        $consulta->execute();

        return $consulta->fetchAll();
    }

    /**
     * Obtiene los datos de cabecera de una venta para la vista de solo consulta.
     */
    public function obtenerVentaHistorial($idVenta) {
        $consulta = $this->pdo->prepare(
            "SELECT v.Id_Ventas, v.Fecha, v.Total, v.Estado,
                    mp.Nombre AS Metodo,
                    CONCAT(e.Nombre, ' ', e.Apellidos) AS Vendedor,
                    COALESCE(
                        NULLIF(TRIM(CONCAT(c.Nombre, ' ', c.Apellidos)), ''),
                        'Venta de mostrador'
                    ) AS Cliente
             FROM ventas v
             INNER JOIN metodo_pago mp ON mp.Id_Metodo_Pago = v.Id_Metodo_Pago
             INNER JOIN empleados e ON e.Id_Empleado = v.Id_Empleado
             LEFT JOIN cliente c ON c.Id_Cliente = v.Id_Cliente
             WHERE v.Id_Ventas = ?"
        );
        $consulta->execute([$idVenta]);

        return $consulta->fetch();
    }

    private function construirFiltrosHistorial(array $filtros) {
        $condiciones = [];
        $parametros = [];

        if (!empty($filtros['idVenta'])) {
            $condiciones[] = 'v.Id_Ventas = ?';
            $parametros[] = (int) $filtros['idVenta'];
        }
        if (!empty($filtros['desde'])) {
            $condiciones[] = 'v.Fecha >= ?';
            $parametros[] = $filtros['desde'];
        }
        if (!empty($filtros['hasta'])) {
            $condiciones[] = 'v.Fecha <= ?';
            $parametros[] = $filtros['hasta'];
        }
        if (isset($filtros['idEmpleado']) && $filtros['idEmpleado'] !== 'Todos'
            && $filtros['idEmpleado'] !== null) {
            $condiciones[] = 'v.Id_Empleado = ?';
            $parametros[] = (int) $filtros['idEmpleado'];
        }
        if (isset($filtros['idMetodoPago']) && $filtros['idMetodoPago'] !== 'Todos'
            && $filtros['idMetodoPago'] !== null) {
            $condiciones[] = 'v.Id_Metodo_Pago = ?';
            $parametros[] = (int) $filtros['idMetodoPago'];
        }
        if (($filtros['estado'] ?? 'Todos') !== 'Todos') {
            $condiciones[] = 'v.Estado = ?';
            $parametros[] = $filtros['estado'];
        }

        return [
            empty($condiciones) ? '' : ' WHERE ' . implode(' AND ', $condiciones),
            $parametros
        ];
    }
}
