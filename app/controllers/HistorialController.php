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
        $folioRecibidoRaw = $_GET['folio'] ?? '';
        $hayBusquedaFolio = array_key_exists('folio', $_GET) && $folioRecibidoRaw !== '';
        $folioRecibido = is_scalar($folioRecibidoRaw) ? (string) $folioRecibidoRaw : '';
        $folio = $this->normalizarFolio($folioRecibido);
        $idVenta = null;
        if ($hayBusquedaFolio) {
            if (!is_scalar($folioRecibidoRaw) || !ctype_digit($folioRecibido)) {
                $errores[] = 'El folio debe contener solo números.';
                $folio = '';
            } else {
                $folioSinCeros = ltrim($folioRecibido, '0');
                if ($folioSinCeros === '') {
                    $errores[] = 'Escribe un folio mayor a 0.';
                    $folio = '';
                } else {
                    $idVenta = filter_var($folioSinCeros, FILTER_VALIDATE_INT);
                    if ($idVenta === false || $idVenta <= 0) {
                        $errores[] = 'El folio debe ser un número entero positivo válido.';
                        $folio = '';
                        $idVenta = null;
                    } else {
                        $folio = (string) $idVenta;
                    }
                }
            }
        }

        $desde = $this->validarFecha($this->obtenerTexto($_GET['desde'] ?? ''));
        $hasta = $this->validarFecha($this->obtenerTexto($_GET['hasta'] ?? ''));
        if (!$hayBusquedaFolio && array_key_exists('desde', $_GET) && $desde === null) {
            $errores[] = 'La fecha Desde no es válida.';
        }
        if (!$hayBusquedaFolio && array_key_exists('hasta', $_GET) && $hasta === null) {
            $errores[] = 'La fecha Hasta no es válida.';
        }
        $desde = $desde ?? $fechaDesdePredeterminada;
        $hasta = $hasta ?? $fechaHastaPredeterminada;
        if (!$hayBusquedaFolio && $desde > $hasta) {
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
        if (!$hayBusquedaFolio && $idEmpleado === null) {
            $errores[] = 'El vendedor seleccionado no es válido.';
        }
        $idMetodoPago = $this->validarOpcion(
            $_GET['metodo'] ?? 'Todos',
            array_column($metodosPago, 'Id_Metodo_Pago')
        );
        if (!$hayBusquedaFolio && $idMetodoPago === null) {
            $errores[] = 'El método de pago seleccionado no es válido.';
        }

        $filtros = $hayBusquedaFolio && $idVenta !== null
            ? ['idVenta' => $idVenta]
            : [
                'desde' => $desde,
                'hasta' => $hasta,
                'idEmpleado' => $idEmpleado,
                'idMetodoPago' => $idMetodoPago
            ];
        $folioInvalido = $hayBusquedaFolio && $idVenta === null;
        $totalVentas = $folioInvalido
            ? 0
            : $this->modeloVenta->contarVentasHistorial($filtros);
        $totalPaginas = max(1, (int) ceil($totalVentas / self::VENTAS_POR_PAGINA));
        $pagina = $this->obtenerEntero($_GET['pagina'] ?? 1);
        if ($pagina === null || $pagina < 1) {
            $errores[] = 'El número de página no es válido.';
            $pagina = 1;
        }
        $pagina = min($pagina, $totalPaginas);

        $ventas = $folioInvalido
            ? []
            : $this->modeloVenta->listarVentasHistorial(
                $filtros,
                self::VENTAS_POR_PAGINA,
                ($pagina - 1) * self::VENTAS_POR_PAGINA
            );
        $resumen = $folioInvalido
            ? ['TotalVendido' => 0, 'NumeroVentas' => 0]
            : $this->modeloVenta->obtenerResumenHistorialVentas($filtros);
        $parametrosFiltros = [
            'folio' => $folio,
            'desde' => $desde,
            'hasta' => $hasta,
            'vendedor' => $idEmpleado === null ? 'Todos' : (string) $idEmpleado,
            'metodo' => $idMetodoPago === null ? 'Todos' : (string) $idMetodoPago
        ];
        $parametrosPaginacion = array_merge(
            ['c' => 'historial', 'a' => 'index'],
            $parametrosFiltros
        );
        $mensajeSesion = $this->obtenerTexto($_SESSION['mensaje_error'] ?? '');
        unset($_SESSION['mensaje_error']);
        $mensajeError = implode(' ', array_unique(array_filter(
            array_merge($errores, [$mensajeSesion])
        )));
        $titulo = 'Historial de ventas - Ferredog';
        $scriptExtra = 'historial.js?v=' . filemtime(BASE_PATH . '/public/assets/js/historial.js');

        require_once BASE_PATH . '/app/views/layout/header.php';
        require_once BASE_PATH . '/app/views/layout/sidebar.php';
        require BASE_PATH . '/app/views/ventas/historial.php';
        require_once BASE_PATH . '/app/views/layout/footer.php';
    }

    /**
     * Muestra los datos y el ticket de una venta sin acciones de modificación.
     */
    public function ver() {
        $idVenta = $this->obtenerEntero($_GET['id'] ?? null);
        $parametrosRegreso = $this->obtenerParametrosRegreso();
        if ($idVenta === null || $idVenta <= 0) {
            $this->redirigirAlHistorial('El folio de la venta no es válido.', $parametrosRegreso);
        }

        try {
            $venta = $this->modeloVenta->obtenerVentaHistorial($idVenta);
            if (!$venta) {
                $this->redirigirAlHistorial('No se encontró la venta solicitada.', $parametrosRegreso);
            }

            $detalles = $this->modeloVenta->listarDetallesTicket($idVenta);
            $folio = (string) $idVenta;
            $fechaVenta = (new DateTime($venta['Fecha']))->format('d/m/Y');
            $titulo = 'Venta ' . $folio . ' - Ferredog';
            $claseCuerpo = 'pantalla-ticket pantalla-historial';
            $scriptExtra = 'imprimir.js?v=' . filemtime(BASE_PATH . '/public/assets/js/imprimir.js');

            require_once BASE_PATH . '/app/views/layout/header.php';
            require_once BASE_PATH . '/app/views/layout/sidebar.php';
            require BASE_PATH . '/app/views/ventas/detalle_historial.php';
            require_once BASE_PATH . '/app/views/layout/footer.php';
        } catch (Throwable $error) {
            error_log('Error al consultar el historial de la venta #' . $idVenta . ': ' . $error->getMessage());
            $this->redirigirAlHistorial(
                'No se pudo consultar el detalle de la venta. Intenta de nuevo.',
                $parametrosRegreso
            );
        }
    }

    private function obtenerParametrosRegreso() {
        $folio = $this->normalizarFolio($this->obtenerTexto($_GET['folio'] ?? ''));
        if ($folio !== '') {
            $idVenta = preg_match('/^[0-9]+$/', $folio) === 1
                ? filter_var($folio, FILTER_VALIDATE_INT)
                : false;
            $folio = $idVenta !== false && $idVenta > 0
                ? (string) $idVenta
                : '';
        }
        $desde = $this->validarFecha($this->obtenerTexto($_GET['desde'] ?? ''))
            ?? date('Y-m-01');
        $hasta = $this->validarFecha($this->obtenerTexto($_GET['hasta'] ?? ''))
            ?? date('Y-m-d');
        if ($desde > $hasta) {
            $desde = date('Y-m-01');
            $hasta = date('Y-m-d');
        }
        $vendedor = $this->obtenerTexto($_GET['vendedor'] ?? 'Todos');
        if ($vendedor !== 'Todos') {
            $idVendedor = $this->obtenerEntero($vendedor);
            $vendedor = $idVendedor !== null && $idVendedor > 0
                ? (string) $idVendedor
                : 'Todos';
        }
        $metodo = $this->obtenerTexto($_GET['metodo'] ?? 'Todos');
        if ($metodo !== 'Todos') {
            $idMetodo = $this->obtenerEntero($metodo);
            $metodo = $idMetodo !== null && $idMetodo > 0
                ? (string) $idMetodo
                : 'Todos';
        }
        $pagina = $this->obtenerEntero($_GET['pagina'] ?? 1);
        if ($pagina === null || $pagina < 1) {
            $pagina = 1;
        }

        return [
            'folio' => $folio,
            'desde' => $desde,
            'hasta' => $hasta,
            'vendedor' => $vendedor,
            'metodo' => $metodo,
            'pagina' => $pagina
        ];
    }

    private function redirigirAlHistorial($mensaje, array $parametros) {
        $_SESSION['mensaje_error'] = $mensaje;
        header('Location: ' . self::URL_HISTORIAL . '&' . http_build_query($parametros));
        exit;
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

    private function normalizarFolio($folio) {
        return ltrim($folio, '0');
    }

    private function obtenerEntero($valor) {
        if (!is_scalar($valor) || !preg_match('/^[0-9]+$/', (string) $valor)) {
            return null;
        }
        $entero = filter_var((string) $valor, FILTER_VALIDATE_INT);

        return $entero === false ? null : $entero;
    }
}
