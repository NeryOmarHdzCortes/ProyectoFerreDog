<?php
/**
 * Consulta administrativa del historial de ventas.
 */

require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/app/models/Venta.php';

class HistorialController {
    private $modeloVenta;

    private const VENTAS_POR_PAGINA = 20;
    private const URL_HISTORIAL = '/ProyectoFerredog/public/index.php?c=historial&a=index';

    public function __construct() {
        global $pdo;
        $this->modeloVenta = new Venta($pdo);

        requerirRol(['Administrador']);
    }

    /**
     * Muestra las ventas filtradas y paginadas.
     */
    public function index() {
        $errores = [];
        $fechaHastaPredeterminada = date('Y-m-d');
        $fechaDesdePredeterminada = date('Y-m-01');
        $folio = $this->obtenerTexto($_GET['folio'] ?? '');
        $idVenta = null;
        if ($folio !== '') {
            if (preg_match('/^(?:V-)?([0-9]{1,10})$/i', $folio, $coincidencias) !== 1) {
                $errores[] = 'El folio debe tener el formato V-0000.';
                $folio = '';
            } else {
                $idVenta = filter_var(
                    ltrim($coincidencias[1], '0') ?: '0',
                    FILTER_VALIDATE_INT
                );
                if ($idVenta === false || $idVenta <= 0) {
                    $errores[] = 'El folio debe ser un número mayor a 0.';
                    $folio = '';
                    $idVenta = null;
                }
            }
        }

        $desde = $this->validarFecha($this->obtenerTexto($_GET['desde'] ?? ''));
        $hasta = $this->validarFecha($this->obtenerTexto($_GET['hasta'] ?? ''));
        if (array_key_exists('desde', $_GET) && $desde === null) {
            $errores[] = 'La fecha Desde no es válida.';
        }
        if (array_key_exists('hasta', $_GET) && $hasta === null) {
            $errores[] = 'La fecha Hasta no es válida.';
        }
        $desde = $desde ?? $fechaDesdePredeterminada;
        $hasta = $hasta ?? $fechaHastaPredeterminada;
        if ($desde > $hasta) {
            $errores[] = 'La fecha Desde no puede ser posterior a Hasta.';
            $desde = $fechaDesdePredeterminada;
            $hasta = $fechaHastaPredeterminada;
        }

        $vendedores = $this->modeloVenta->listarVendedoresHistorial();
        $metodosPago = $this->modeloVenta->listarMetodosPago();
        $idEmpleado = $this->validarOpcion(
            $_GET['vendedor'] ?? 'Todos',
            array_column($vendedores, 'Id_Empleado')
        );
        if ($idEmpleado === null) {
            $errores[] = 'El vendedor seleccionado no es válido.';
        }
        $idMetodoPago = $this->validarOpcion(
            $_GET['metodo'] ?? 'Todos',
            array_column($metodosPago, 'Id_Metodo_Pago')
        );
        if ($idMetodoPago === null) {
            $errores[] = 'El método de pago seleccionado no es válido.';
        }

        $estadosValidos = ['Todos', 'Completada', 'Cancelada', 'Pendiente'];
        $estado = $this->obtenerTexto($_GET['estado'] ?? 'Todos');
        if (!in_array($estado, $estadosValidos, true)) {
            $errores[] = 'El estado seleccionado no es válido.';
            $estado = 'Todos';
        }

        $filtros = [
            'idVenta' => $idVenta,
            'desde' => $desde,
            'hasta' => $hasta,
            'idEmpleado' => $idEmpleado,
            'idMetodoPago' => $idMetodoPago,
            'estado' => $estado
        ];
        $totalVentas = $this->modeloVenta->contarVentasHistorial($filtros);
        $totalPaginas = max(1, (int) ceil($totalVentas / self::VENTAS_POR_PAGINA));
        $pagina = $this->obtenerEntero($_GET['pagina'] ?? 1);
        if ($pagina === null || $pagina < 1) {
            $errores[] = 'El número de página no es válido.';
            $pagina = 1;
        }
        $pagina = min($pagina, $totalPaginas);

        $ventas = $this->modeloVenta->listarVentasHistorial(
            $filtros,
            self::VENTAS_POR_PAGINA,
            ($pagina - 1) * self::VENTAS_POR_PAGINA
        );
        $resumen = $this->modeloVenta->obtenerResumenHistorialVentas($filtros);
        $parametrosFiltros = [
            'folio' => $folio,
            'desde' => $desde,
            'hasta' => $hasta,
            'vendedor' => $idEmpleado === null ? 'Todos' : (string) $idEmpleado,
            'metodo' => $idMetodoPago === null ? 'Todos' : (string) $idMetodoPago,
            'estado' => $estado
        ];
        $parametrosPaginacion = array_merge(
            ['c' => 'historial', 'a' => 'index'],
            $parametrosFiltros
        );
        $mensajeError = implode(' ', array_unique($errores));
        $titulo = 'Historial de ventas - Ferredog';
        $scriptExtra = 'historial.js?v=' . filemtime(BASE_PATH . '/public/assets/js/historial.js');

        require_once BASE_PATH . '/app/views/layout/header.php';
        require_once BASE_PATH . '/app/views/layout/sidebar.php';
        require BASE_PATH . '/app/views/ventas/historial.php';
        require_once BASE_PATH . '/app/views/layout/footer.php';
    }

    private function validarFecha($fecha) {
        if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $fecha)) {
            return null;
        }
        $fechaValidada = DateTime::createFromFormat('!Y-m-d', $fecha);
        $erroresFecha = DateTime::getLastErrors();
        if ($fechaValidada === false
            || ($erroresFecha !== false
                && ($erroresFecha['warning_count'] > 0 || $erroresFecha['error_count'] > 0))
            || $fechaValidada->format('Y-m-d') !== $fecha) {
            return null;
        }

        return $fecha;
    }

    private function validarOpcion($valor, array $opciones) {
        if (!is_scalar($valor)) {
            return null;
        }
        $texto = trim((string) $valor);
        if ($texto === 'Todos') {
            return 'Todos';
        }
        $id = $this->obtenerEntero($texto);
        if ($id === null || $id <= 0) {
            return null;
        }
        foreach ($opciones as $opcion) {
            if ((int) $opcion === $id) {
                return $id;
            }
        }

        return null;
    }

    private function obtenerTexto($valor) {
        return is_scalar($valor) ? trim((string) $valor) : '';
    }

    private function obtenerEntero($valor) {
        if (!is_scalar($valor) || !preg_match('/^[0-9]+$/', (string) $valor)) {
            return null;
        }
        $entero = filter_var((string) $valor, FILTER_VALIDATE_INT);

        return $entero === false ? null : $entero;
    }
}
