<?php
$formatearImporte = static function ($importe) {
    return '$' . number_format((float) $importe, 2, '.', ',');
};
$textoEstadoHistorial = [
    'Completada' => 'Completada',
    'Cancelada' => 'Cancelada',
    'Pendiente' => 'Pendiente'
];
$claseEstadoHistorial = [
    'Completada' => 'historial-estado-completada',
    'Cancelada' => 'historial-estado-cancelada',
    'Pendiente' => 'historial-estado-pendiente'
];
$inicioRango = $totalVentas === 0 ? 0 : (($pagina - 1) * 20) + 1;
$finRango = min($pagina * 20, $totalVentas);
?>
<main class="contenido-principal pantalla-historial">
    <div class="encabezado-pagina">
        <div>
            <h1 class="titulo-pagina">Historial de ventas</h1>
            <p class="subtitulo-pagina">Ventas registradas por todos los vendedores · solo consulta</p>
        </div>
    </div>

    <?php if ($mensajeError !== ''): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo htmlspecialchars($mensajeError, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <section class="seccion-card historial-filtros">
        <form method="GET" action="/ProyectoFerredog/public/index.php" id="formularioHistorial">
            <input type="hidden" name="c" value="historial">
            <input type="hidden" name="a" value="index">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-lg">
                    <label class="form-label" for="filtroFolio">Folio</label>
                    <input
                        class="form-control"
                        type="text"
                        id="filtroFolio"
                        name="folio"
                        maxlength="12"
                        placeholder="V-0000"
                        value="<?php echo htmlspecialchars($parametrosFiltros['folio'], ENT_QUOTES, 'UTF-8'); ?>"
                        aria-describedby="historialValidacion"
                    >
                </div>
                <div class="col-12 col-sm-6 col-lg">
                    <label class="form-label" for="filtroDesde">Desde</label>
                    <input
                        class="form-control"
                        type="date"
                        id="filtroDesde"
                        name="desde"
                        value="<?php echo htmlspecialchars($desde, ENT_QUOTES, 'UTF-8'); ?>"
                        aria-describedby="historialValidacion"
                    >
                </div>
                <div class="col-12 col-sm-6 col-lg">
                    <label class="form-label" for="filtroHasta">Hasta</label>
                    <input
                        class="form-control"
                        type="date"
                        id="filtroHasta"
                        name="hasta"
                        value="<?php echo htmlspecialchars($hasta, ENT_QUOTES, 'UTF-8'); ?>"
                        aria-describedby="historialValidacion"
                    >
                </div>
                <div class="col-12 col-sm-6 col-lg">
                    <label class="form-label" for="filtroVendedor">Vendedor</label>
                    <select class="form-select" id="filtroVendedor" name="vendedor">
                        <option value="Todos" <?php echo $parametrosFiltros['vendedor'] === 'Todos' ? 'selected' : ''; ?>>Todos</option>
                        <?php foreach ($vendedores as $vendedor): ?>
                            <?php $idOpcionVendedor = (string) $vendedor['Id_Empleado']; ?>
                            <option
                                value="<?php echo (int) $vendedor['Id_Empleado']; ?>"
                                <?php echo $parametrosFiltros['vendedor'] === $idOpcionVendedor ? 'selected' : ''; ?>
                            >
                                <?php echo htmlspecialchars($vendedor['Vendedor'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg">
                    <label class="form-label" for="filtroMetodo">Método de pago</label>
                    <select class="form-select" id="filtroMetodo" name="metodo">
                        <option value="Todos" <?php echo $parametrosFiltros['metodo'] === 'Todos' ? 'selected' : ''; ?>>Todos</option>
                        <?php foreach ($metodosPago as $metodo): ?>
                            <?php $idOpcionMetodo = (string) $metodo['Id_Metodo_Pago']; ?>
                            <option
                                value="<?php echo (int) $metodo['Id_Metodo_Pago']; ?>"
                                <?php echo $parametrosFiltros['metodo'] === $idOpcionMetodo ? 'selected' : ''; ?>
                            >
                                <?php echo htmlspecialchars($metodo['Nombre'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg">
                    <label class="form-label" for="filtroEstado">Estado</label>
                    <select class="form-select" id="filtroEstado" name="estado">
                        <?php foreach (['Todos', 'Completada', 'Cancelada', 'Pendiente'] as $estadoOpcion): ?>
                            <option
                                value="<?php echo htmlspecialchars($estadoOpcion, ENT_QUOTES, 'UTF-8'); ?>"
                                <?php echo $estado === $estadoOpcion ? 'selected' : ''; ?>
                            >
                                <?php echo htmlspecialchars($estadoOpcion, ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-sm-auto">
                    <button class="btn btn-primary" type="submit">Buscar</button>
                </div>
                <div class="col-12 col-sm-auto">
                    <a class="btn btn-outline-secondary" href="/ProyectoFerredog/public/index.php?c=historial&amp;a=index">Limpiar</a>
                </div>
            </div>
            <div class="invalid-feedback historial-validacion" id="historialValidacion" hidden></div>
        </form>
    </section>

    <section class="historial-resumen" aria-label="Resumen de ventas filtradas">
        <article class="seccion-card historial-resumen-tarjeta">
            <span>Total vendido</span>
            <strong><?php echo $formatearImporte($resumen['TotalVendido'] ?? 0); ?></strong>
            <small>solo ventas completadas</small>
        </article>
        <article class="seccion-card historial-resumen-tarjeta">
            <span>Ventas completadas</span>
            <strong><?php echo (int) ($resumen['VentasCompletadas'] ?? 0); ?></strong>
            <small>en el periodo</small>
        </article>
        <article class="seccion-card historial-resumen-tarjeta historial-resumen-canceladas">
            <span>Ventas canceladas</span>
            <strong><?php echo (int) ($resumen['VentasCanceladas'] ?? 0); ?></strong>
            <small><?php echo $formatearImporte($resumen['TotalCancelado'] ?? 0); ?> · no suman al total</small>
        </article>
    </section>

    <section class="seccion-card historial-tabla">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col">Folio</th>
                        <th scope="col">Fecha</th>
                        <th scope="col">Vendedor</th>
                        <th scope="col">Método de pago</th>
                        <th scope="col">Productos</th>
                        <th scope="col">Total</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ventas)): ?>
                        <tr>
                            <td colspan="8" class="text-center">No se encontraron ventas con esos filtros.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ventas as $venta): ?>
                            <?php
                            $idVentaFila = (int) $venta['Id_Ventas'];
                            $folioVenta = 'V-' . str_pad((string) $idVentaFila, 4, '0', STR_PAD_LEFT);
                            $fechaVenta = (new DateTime($venta['Fecha']))->format('d/m/Y');
                            $parametrosDetalle = array_merge(
                                ['c' => 'historial', 'a' => 'ver', 'id' => $idVentaFila],
                                $parametrosFiltros,
                                ['pagina' => $pagina]
                            );
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($folioVenta, ENT_QUOTES, 'UTF-8'); ?></strong></td>
                                <td><?php echo htmlspecialchars($fechaVenta, ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($venta['Vendedor'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($venta['Metodo'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo (int) $venta['Productos']; ?></td>
                                <td><strong><?php echo $formatearImporte($venta['Total']); ?></strong></td>
                                <td>
                                    <span class="historial-estado <?php echo $claseEstadoHistorial[$venta['Estado']] ?? 'historial-estado-pendiente'; ?>">
                                        <?php echo htmlspecialchars($textoEstadoHistorial[$venta['Estado']] ?? $venta['Estado'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                </td>
                                <td>
                                    <a
                                        class="btn btn-sm btn-outline-primary"
                                        href="/ProyectoFerredog/public/index.php?<?php echo htmlspecialchars(http_build_query($parametrosDetalle), ENT_QUOTES, 'UTF-8'); ?>"
                                    >Ver</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="historial-pie">
            <span>Mostrando <?php echo $inicioRango; ?>–<?php echo $finRango; ?> de <?php echo $totalVentas; ?> ventas</span>
            <?php if ($totalPaginas > 1): ?>
                <nav aria-label="Paginación del historial de ventas">
                    <ul class="pagination mb-0">
                        <?php foreach (['Anterior' => $pagina - 1, 'Siguiente' => $pagina + 1] as $etiqueta => $numeroPagina): ?>
                            <?php $deshabilitado = $numeroPagina < 1 || $numeroPagina > $totalPaginas; ?>
                            <li class="page-item <?php echo $deshabilitado ? 'disabled' : ''; ?>">
                                <?php if ($deshabilitado): ?>
                                    <span class="page-link"><?php echo htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8'); ?></span>
                                <?php else: ?>
                                    <a
                                        class="page-link"
                                        href="/ProyectoFerredog/public/index.php?<?php
                                            echo htmlspecialchars(
                                                http_build_query(array_merge(
                                                    $parametrosPaginacion,
                                                    ['pagina' => $numeroPagina]
                                                )),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            );
                                        ?>"
                                    ><?php echo htmlspecialchars($etiqueta, ENT_QUOTES, 'UTF-8'); ?></a>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </nav>
                <span>Página <?php echo $pagina; ?> de <?php echo $totalPaginas; ?></span>
            <?php endif; ?>
        </div>
    </section>
</main>
