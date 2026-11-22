<?php
/**
 * Controlador del corte de caja del vendedor (HU-9).
 */

require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/config/database.php';

class CorteController {
    public function __construct() {
        requerirRol(['Vendedor']);
    }

    /**
     * Muestra la estructura del corte diario.
     */
    public function index() {
        $nombreVendedor = (string) ($_SESSION['Nombre'] ?? '');
        $fechaLarga = $this->obtenerFechaLarga();
        $resumenPorMetodo = [
            'Efectivo' => ['ventas' => 0, 'total' => 0],
            'Tarjeta' => ['ventas' => 0, 'total' => 0],
            'Transferencia' => ['ventas' => 0, 'total' => 0]
        ];
        $totalDia = 0;
        $ventasDia = 0;
        $ventasCanceladas = 0;
        $totalCanceladas = 0;
        $efectivoEsperado = 0;
        $errorCorte = (string) ($_SESSION['mensaje_error'] ?? '');
        unset($_SESSION['mensaje_error']);
        $titulo = 'Corte de caja - Ferredog';

        require_once BASE_PATH . '/app/views/layout/header.php';
        require_once BASE_PATH . '/app/views/layout/sidebar.php';
        require_once BASE_PATH . '/app/views/corte/index.php';
        require_once BASE_PATH . '/app/views/layout/footer.php';
    }

    private function obtenerFechaLarga() {
        $dias = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
        $meses = [
            1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
            'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'
        ];
        $fecha = new DateTimeImmutable('today');

        return ucfirst($dias[(int) $fecha->format('w')]) . ' '
            . $fecha->format('j') . ' de '
            . $meses[(int) $fecha->format('n')] . ' de '
            . $fecha->format('Y');
    }
}
