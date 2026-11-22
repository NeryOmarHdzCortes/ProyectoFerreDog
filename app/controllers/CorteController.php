<?php
/**
 * Controlador del corte de caja del vendedor (HU-9).
 */

require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/app/models/Venta.php';

class CorteController {
    private $modeloVenta;

    public function __construct() {
        global $pdo;
        $this->modeloVenta = new Venta($pdo);

        requerirRol(['Vendedor']);
    }

    /**
     * Muestra el corte de ventas completadas del vendedor en el día actual.
     */
    public function index() {
        $nombreVendedor = (string) ($_SESSION['Nombre'] ?? '');
        $fechaLarga = $this->obtenerFechaLarga();
        $errorCorte = (string) ($_SESSION['mensaje_error'] ?? '');
        unset($_SESSION['mensaje_error']);
        $datosCorte = $this->crearResumenVacio();
        $datosCorteDisponible = true;
        try {
            $datosCorte = $this->obtenerDatosCorte();
        } catch (Throwable $error) {
            error_log('No se pudo consultar el corte de caja: ' . $error->getMessage());
            $errorCorte = 'No se pudo consultar el corte de caja. Intenta de nuevo.';
            $datosCorteDisponible = false;
        }
        extract($datosCorte, EXTR_SKIP);
        $titulo = 'Corte de caja - Ferredog';
        $scriptExtra = 'corte.js?v=' . filemtime(BASE_PATH . '/public/assets/js/corte.js');

        require_once BASE_PATH . '/app/views/layout/header.php';
        require_once BASE_PATH . '/app/views/layout/sidebar.php';
        require_once BASE_PATH . '/app/views/corte/index.php';
        require_once BASE_PATH . '/app/views/layout/footer.php';
    }

    /**
     * Valida el efectivo contado y genera la vista previa con un corte recalculado.
     */
    public function imprimir() {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $this->redirigir();
        }

        $centavosContados = $this->validarEfectivoContado($_GET['contado'] ?? null);
        if ($centavosContados === null) {
            $_SESSION['mensaje_error'] = 'Escribe el efectivo contado';
            $this->redirigir();
        }

        try {
            $datosCorte = $this->obtenerDatosCorte();
        } catch (Throwable $error) {
            error_log('No se pudo preparar la impresión del corte: ' . $error->getMessage());
            $_SESSION['mensaje_error'] = 'No se pudo preparar el corte de caja. Intenta de nuevo.';
            $this->redirigir();
        }

        extract($datosCorte, EXTR_SKIP);
        $efectivoContado = $centavosContados / 100;
        $diferenciaCentavos = $centavosContados - $this->importeACentavos($efectivoEsperado);
        if ($diferenciaCentavos > 0) {
            $tipoDiferencia = 'Sobrante';
        } elseif ($diferenciaCentavos < 0) {
            $tipoDiferencia = 'Faltante';
        } else {
            $tipoDiferencia = 'Cuadrado';
        }
        $montoDiferencia = abs($diferenciaCentavos) / 100;
        $signoDiferencia = $tipoDiferencia === 'Faltante'
            ? '−'
            : ($tipoDiferencia === 'Sobrante' ? '+' : '');
        $nombreVendedor = (string) ($_SESSION['Nombre'] ?? '');
        $fechaLarga = $this->obtenerFechaLarga();
        $titulo = 'Imprimir corte - Ferredog';
        $claseCuerpo = 'pantalla-corte-impresion';
        $scriptExtra = 'corte.js?v=' . filemtime(BASE_PATH . '/public/assets/js/corte.js');

        require_once BASE_PATH . '/app/views/layout/header.php';
        require_once BASE_PATH . '/app/views/layout/sidebar.php';
        require_once BASE_PATH . '/app/views/corte/imprimir.php';
        require_once BASE_PATH . '/app/views/layout/footer.php';
    }

    private function obtenerDatosCorte() {
        $idUsuario = filter_var($_SESSION['Id_Usuario'] ?? null, FILTER_VALIDATE_INT);
        if ($idUsuario === false || $idUsuario <= 0) {
            throw new RuntimeException('La sesión no contiene un usuario válido.');
        }
        $idEmpleado = $this->modeloVenta->obtenerIdEmpleado($idUsuario);
        if ($idEmpleado === false || $idEmpleado === null || (int) $idEmpleado <= 0) {
            throw new RuntimeException('No se encontró el empleado del vendedor.');
        }

        $datosCorte = $this->crearResumenVacio();
        foreach ($this->modeloVenta->listarResumenVentasHoyPorMetodo((int) $idEmpleado) as $resumen) {
            $metodo = (string) $resumen['Nombre'];
            if (!isset($datosCorte['resumenPorMetodo'][$metodo])) {
                continue;
            }
            $datosCorte['resumenPorMetodo'][$metodo] = [
                'ventas' => (int) $resumen['Ventas'],
                'total' => (float) $resumen['Total']
            ];
            $datosCorte['ventasDia'] += (int) $resumen['Ventas'];
            $datosCorte['totalDia'] += (float) $resumen['Total'];
        }

        $canceladas = $this->modeloVenta->obtenerResumenVentasCanceladasHoy((int) $idEmpleado);
        $datosCorte['ventasCanceladas'] = (int) $canceladas['Ventas'];
        $datosCorte['totalCanceladas'] = (float) $canceladas['Total'];
        $datosCorte['totalDia'] = round($datosCorte['totalDia'], 2);
        $datosCorte['efectivoEsperado'] = $datosCorte['resumenPorMetodo']['Efectivo']['total'];

        return $datosCorte;
    }

    private function crearResumenVacio() {
        return [
            'resumenPorMetodo' => [
                'Efectivo' => ['ventas' => 0, 'total' => 0],
                'Tarjeta' => ['ventas' => 0, 'total' => 0],
                'Transferencia' => ['ventas' => 0, 'total' => 0]
            ],
            'totalDia' => 0,
            'ventasDia' => 0,
            'ventasCanceladas' => 0,
            'totalCanceladas' => 0,
            'efectivoEsperado' => 0
        ];
    }

    private function validarEfectivoContado($valor) {
        if (!is_scalar($valor)) {
            return null;
        }
        $texto = trim((string) $valor);
        if (!preg_match('/^[0-9]+(?:\.[0-9]{1,2})?$/', $texto)) {
            return null;
        }

        $partes = explode('.', $texto, 2);
        $unidadesTexto = ltrim($partes[0], '0');
        if (strlen($unidadesTexto) > 13) {
            return null;
        }
        $unidades = $unidadesTexto === '' ? 0 : (int) $unidadesTexto;
        $centavos = $unidades * 100 + (int) str_pad($partes[1] ?? '', 2, '0');

        return $centavos <= 9007199254740991 ? $centavos : null;
    }

    private function importeACentavos($importe) {
        return (int) round((float) $importe * 100);
    }

    private function redirigir() {
        header('Location: /ProyectoFerredog/public/index.php?c=corte&a=index');
        exit;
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
