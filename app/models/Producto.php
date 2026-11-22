<?php
/**
 * Modelo Producto
 * Maneja las tablas productos e inventario
 */

class Producto {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public static function resolverPrecioCompra($rol, $valorEnviado, $productoActual) {
        $precioActual = is_array($productoActual)
            ? ($productoActual['Precio_Compra'] ?? null)
            : null;
        if ($rol !== 'Administrador') {
            return ['precio' => $precioActual, 'error' => null];
        }

        if (!is_scalar($valorEnviado)) {
            return [
                'precio' => null,
                'error' => 'El precio de compra debe ser un número válido con máximo dos decimales.'
            ];
        }

        $precioTexto = trim((string) $valorEnviado);
        if ($precioTexto === '') {
            return ['precio' => null, 'error' => null];
        }

        if (is_numeric($precioTexto) && is_finite((float) $precioTexto) && (float) $precioTexto < 0) {
            return ['precio' => null, 'error' => 'El precio de compra no puede ser negativo'];
        }
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $precioTexto)
            || !is_finite((float) $precioTexto)) {
            return [
                'precio' => null,
                'error' => 'El precio de compra debe ser un número válido con máximo dos decimales.'
            ];
        }

        return ['precio' => (float) $precioTexto, 'error' => null];
    }
    
    /**
     * Convertir estado numérico a texto
     */
    private function estadoATexto($estado) {
        return $estado == 1 ? 'Activo' : 'Inactivo';
    }
    
    /**
     * Convertir estado texto a numérico
     */
    private function estadoANumero($estado) {
        return $estado === 'Activo' ? 1 : 0;
    }
    
    private function construirFiltros($busqueda, $idCategoria, $idProveedor, $estado) {
        $condiciones = " WHERE p.Estado IN (0, 1)";
        $parametros = [];

        if ($busqueda !== '') {
            $condiciones .= " AND (p.Nombre LIKE :busqueda1 OR p.Codigo_Barras LIKE :busqueda2)";
            $parametros['busqueda1'] = "%{$busqueda}%";
            $parametros['busqueda2'] = "%{$busqueda}%";
        }

        if ($idCategoria > 0) {
            $condiciones .= " AND p.Id_Categoria = :categoria";
            $parametros['categoria'] = $idCategoria;
        }

        if ($idProveedor > 0) {
            $condiciones .= " AND p.Id_Proveedor = :proveedor";
            $parametros['proveedor'] = $idProveedor;
        }

        if ($estado === 'Activo' || $estado === 'Inactivo') {
            $condiciones .= " AND p.Estado = :estado";
            $parametros['estado'] = $this->estadoANumero($estado);
        }

        return [$condiciones, $parametros];
    }

    /**
     * Obtener una página de productos con filtros de búsqueda
     * @param string $busqueda Término de búsqueda (nombre o código)
     * @param int $idCategoria Filtro de categoría
     * @param int $idProveedor Filtro de proveedor
     * @param string $estado Filtro de estado
     * @param int $pagina Número de página
     * @param int $limite Productos por página
     * @return array Lista de productos con datos del JOIN
     */
    public function obtenerTodos($busqueda = '', $idCategoria = 0, $idProveedor = 0, $estado = 'Activo', $pagina = 1, $limite = 10) {
        $sql = "SELECT p.Id_Producto, p.Codigo_Barras, p.Nombre, p.Precio_Venta, p.Precio_Compra,
                       p.Stock_Minimo, p.Stock_Maximo,
                       m.Nombre AS Marca,
                       c.Nombre AS Categoria,
                       prov.Nombre AS Proveedor,
                       COALESCE(i.Existencias, 0) AS Existencias,
                       CASE p.Estado WHEN 1 THEN 'Activo' ELSE 'Inactivo' END AS Estado
                FROM productos p
                LEFT JOIN marcas m ON p.Id_Marca = m.Id_Marca
                LEFT JOIN categoria c ON p.Id_Categoria = c.Id_Categoria
                LEFT JOIN proveedor prov ON p.Id_Proveedor = prov.Id_Proveedor
                LEFT JOIN inventario i ON p.Id_Producto = i.Id_Producto";
        list($condiciones, $parametros) = $this->construirFiltros($busqueda, $idCategoria, $idProveedor, $estado);
        $pagina = max(1, (int) $pagina);
        $limite = max(1, (int) $limite);
        $sql .= $condiciones . " ORDER BY p.Nombre, p.Id_Producto LIMIT :limite OFFSET :desplazamiento";

        $stmt = $this->pdo->prepare($sql);
        foreach ($parametros as $nombre => $valor) {
            $tipo = is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue(':' . $nombre, $valor, $tipo);
        }
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':desplazamiento', ($pagina - 1) * $limite, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Contar productos que coinciden con los filtros de la lista
     */
    public function contarFiltrados($busqueda = '', $idCategoria = 0, $idProveedor = 0, $estado = 'Activo') {
        list($condiciones, $parametros) = $this->construirFiltros($busqueda, $idCategoria, $idProveedor, $estado);
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM productos p" . $condiciones);

        foreach ($parametros as $nombre => $valor) {
            $tipo = is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR;
            $stmt->bindValue(':' . $nombre, $valor, $tipo);
        }

        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }

    /**
     * Obtener un producto por ID con sus datos completos
     * @param int $idProducto
     * @return array|false Datos del producto o false si no existe
     */
    public function obtenerPorId($idProducto) {
        $sql = "SELECT p.Id_Producto, p.Codigo_Barras, p.Nombre, p.Precio_Venta, p.Precio_Compra,
                       p.Stock_Minimo, p.Stock_Maximo, p.Id_Categoria, p.Id_Unidad,
                       p.Id_Proveedor, p.Id_Marca,
                       COALESCE(i.Existencias, 0) AS Existencias,
                       CASE p.Estado WHEN 1 THEN 'Activo' ELSE 'Inactivo' END AS Estado
                FROM productos p
                LEFT JOIN inventario i ON p.Id_Producto = i.Id_Producto
                WHERE p.Id_Producto = :id AND p.Estado IN (0, 1)";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $idProducto]);
        
        return $stmt->fetch();
    }
    
    /**
     * Verificar si existe un código de barras (excluyendo opcionalmente un producto)
     */
    public function existeCodigo($codigoBarras, $idProductoExcluir = null) {
        $sql = "SELECT COUNT(*) FROM productos WHERE Codigo_Barras = :codigo";
        $params = ['codigo' => $codigoBarras];
        
        if ($idProductoExcluir) {
            $sql .= " AND Id_Producto != :id";
            $params['id'] = $idProductoExcluir;
        }
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchColumn() > 0;
    }
    
    /**
     * Crear producto (transacción: productos + inventario)
     */
    public function crear($codigoBarras, $nombre, $idMarca, $idCategoria, $idProveedor, 
                         $idUnidad, $precioVenta, $stockInicial, $stockMinimo, $precioCompra = null,
                         $stockMaximo = 100) {
        // 1. Insertar en productos
        $sql = "INSERT INTO productos (Codigo_Barras, Nombre, Precio_Venta, Precio_Compra, Stock_Minimo, Stock_Maximo,
                                       Fecha_Registro, Estado, Id_Categoria, 
                                       Id_Unidad, Id_Proveedor, Id_Marca)
                VALUES (:codigo, :nombre, :precio, :precio_compra, :stock_min, :stock_max, NOW(), 1,
                        :categoria, :unidad, :proveedor, :marca)";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'codigo' => $codigoBarras,
            'nombre' => $nombre,
            'precio' => $precioVenta, // NULL si no se proporciona
            'precio_compra' => $precioCompra,
            'stock_min' => $stockMinimo,
            'stock_max' => $stockMaximo,
            'categoria' => $idCategoria,
            'unidad' => $idUnidad,
            'proveedor' => $idProveedor,
            'marca' => $idMarca
        ]);
        
        $idProducto = $this->pdo->lastInsertId();
        
        // 2. Insertar en inventario
        $sql = "INSERT INTO inventario (Existencias, Fecha_Entrada, Id_Producto)
                VALUES (:existencias, NOW(), :id_producto)";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'existencias' => $stockInicial,
            'id_producto' => $idProducto
        ]);
    }
    
    /**
     * Editar producto (actualiza productos y límites de inventario)
     */
    public function editar($idProducto, $codigoBarras, $nombre, $idMarca, $idCategoria, 
                          $idProveedor, $idUnidad, $precioVenta, $stockMinimo, $precioCompra = null,
                          $stockMaximo = 100) {
        $sql = "UPDATE productos 
                SET Codigo_Barras = :codigo,
                    Nombre = :nombre,
                    Precio_Venta = :precio,
                    Precio_Compra = :precio_compra,
                    Stock_Minimo = :stock_min,
                    Stock_Maximo = :stock_max,
                    Id_Marca = :marca,
                    Id_Categoria = :categoria,
                    Id_Proveedor = :proveedor,
                    Id_Unidad = :unidad
                WHERE Id_Producto = :id";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'codigo' => $codigoBarras,
            'nombre' => $nombre,
            'precio' => $precioVenta,
            'precio_compra' => $precioCompra,
            'stock_min' => $stockMinimo,
            'stock_max' => $stockMaximo,
            'marca' => $idMarca,
            'categoria' => $idCategoria,
            'proveedor' => $idProveedor,
            'unidad' => $idUnidad,
            'id' => $idProducto
        ]);
    }
    
    /**
     * Cambiar estado de un producto
     */
    public function cambiarEstado($idProducto, $estado) {
        $estadoNumerico = $this->estadoANumero($estado);
        
        $sql = "UPDATE productos SET Estado = :estado WHERE Id_Producto = :id AND Estado IN (0, 1)";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'estado' => $estadoNumerico,
            'id' => $idProducto
        ]);
    }
    
    /**
     * Asignar precio de venta a un producto
     */
    public function asignarPrecio($idProducto, $precio) {
        $sql = "UPDATE productos SET Precio_Venta = :precio WHERE Id_Producto = :id";
        
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'precio' => $precio,
            'id' => $idProducto
        ]);
    }

    /**
     * Desactivar un producto conservando su registro
     */
    public function desactivar($idProducto) {
        $sql = "UPDATE productos SET Estado = 0 WHERE Id_Producto = :id AND Estado IN (0, 1)";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $idProducto]);
    }

    /**
     * Eliminar un producto inactivo y conservar sus nombres en los historiales relacionados.
     */
    public function eliminar(int $idProducto): array {
        $iniciaTransaccion = !$this->pdo->inTransaction();
        if ($iniciaTransaccion) {
            $this->pdo->beginTransaction();
        }

        try {
            $consulta = $this->pdo->prepare(
                'SELECT Estado FROM productos WHERE Id_Producto = :id FOR UPDATE'
            );
            $consulta->execute(['id' => $idProducto]);
            $estado = $consulta->fetchColumn();

            if ($estado === false) {
                if ($iniciaTransaccion) {
                    $this->pdo->rollBack();
                }
                return ['resultado' => 'no_encontrado'];
            }
            if ((int) $estado === 1) {
                if ($iniciaTransaccion) {
                    $this->pdo->rollBack();
                }
                return ['resultado' => 'activo'];
            }
            $eliminarProducto = $this->pdo->prepare(
                'DELETE FROM productos WHERE Id_Producto = :id'
            );
            $eliminarProducto->execute(['id' => $idProducto]);
            if ($eliminarProducto->rowCount() !== 1) {
                if ($iniciaTransaccion) {
                    $this->pdo->rollBack();
                }
                return ['resultado' => 'no_encontrado'];
            }

            if ($iniciaTransaccion) {
                $this->pdo->commit();
            }
            return ['resultado' => 'borrado'];
        } catch (Throwable $error) {
            if ($iniciaTransaccion && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $error;
        }
    }
    
    /**
     * Contar productos en stock mínimo
     */
    public function contarEnStockMinimo() {
        $sql = "SELECT COUNT(*) 
                FROM productos p
                LEFT JOIN inventario i ON p.Id_Producto = i.Id_Producto
                WHERE COALESCE(i.Existencias, 0) <= p.Stock_Minimo AND p.Estado = 1";
        
        $stmt = $this->pdo->query($sql);
        return $stmt->fetchColumn();
    }

    /**
     * Lista productos activos cuya existencia está en su stock mínimo o debajo.
     */
    public function listarStockBajo() {
        $sql = "SELECT p.Id_Producto, p.Codigo_Barras, p.Nombre,
                       COALESCE(i.Existencias, 0) AS Existencias,
                       p.Stock_Minimo, p.Id_Proveedor, pr.Nombre AS Proveedor
                FROM productos p
                LEFT JOIN inventario i ON i.Id_Producto = p.Id_Producto
                LEFT JOIN proveedor pr ON pr.Id_Proveedor = p.Id_Proveedor
                WHERE p.Estado = 1
                  AND COALESCE(i.Existencias, 0) <= p.Stock_Minimo
                ORDER BY (COALESCE(i.Existencias, 0) - p.Stock_Minimo), p.Nombre";
        $consulta = $this->pdo->query($sql);

        return $consulta->fetchAll();
    }

    /**
     * Busca productos disponibles para el módulo de ventas.
     */
    public function buscarParaVenta($busqueda) {
        $sql = "SELECT p.Id_Producto, p.Codigo_Barras, p.Nombre, p.Precio_Venta,
                       COALESCE(i.Existencias, 0) AS Existencias
                FROM productos p
                LEFT JOIN inventario i ON i.Id_Producto = p.Id_Producto
                WHERE p.Estado = 1
                  AND p.Precio_Venta IS NOT NULL
                  AND (p.Nombre LIKE ? OR p.Codigo_Barras LIKE ?)
                ORDER BY p.Nombre
                LIMIT 20";
        $consulta = $this->pdo->prepare($sql);
        $parametro = '%' . $busqueda . '%';
        $consulta->execute([$parametro, $parametro]);

        return $consulta->fetchAll();
    }
}
