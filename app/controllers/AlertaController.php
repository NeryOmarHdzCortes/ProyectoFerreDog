<?php
/**
 * Controlador de alertas de stock mínimo (HU-8).
 */

require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/app/models/Producto.php';

class AlertaController {
    private $modeloProducto;

    public function __construct() {
        global $pdo;
        $this->modeloProducto = new Producto($pdo);

        requerirRol(['Administrador']);
    }

    /**
     * Muestra los productos activos que alcanzaron su stock mínimo.
     */
    public function lista() {
        $error = '';
        $alertas = [];
        try {
            $alertas = $this->modeloProducto->listarStockBajo();
        } catch (Throwable $exception) {
            error_log('No se pudieron consultar las alertas de stock: ' . $exception->getMessage());
            $error = 'No se pudieron cargar las alertas de stock. Intenta de nuevo.';
        }

        $totalAlertas = count($alertas);
        $titulo = 'Alertas de stock bajo - Ferredog';

        require_once BASE_PATH . '/app/views/layout/header.php';
        require_once BASE_PATH . '/app/views/layout/sidebar.php';
        require_once BASE_PATH . '/app/views/alertas/lista.php';
        require_once BASE_PATH . '/app/views/layout/footer.php';
    }

    /**
     * Devuelve el contador actual para actualizar el encabezado.
     */
    public function contar() {
        header('Content-Type: application/json; charset=UTF-8');
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            echo json_encode(['error' => 'Método de solicitud no permitido.']);
            return;
        }

        try {
            echo json_encode([
                'total' => (int) $this->modeloProducto->contarEnStockMinimo()
            ]);
        } catch (Throwable $exception) {
            error_log('No se pudo actualizar el contador de alertas: ' . $exception->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'No se pudo consultar el contador de alertas.']);
        }
    }
}
