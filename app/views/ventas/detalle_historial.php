<?php
$formatearImporte = static function ($importe) {
    return '$' . number_format((float) $importe, 2, '.', ',');
};
$textoEstado = (string) $venta['Estado'];
$clasesEstado = [
    'Completada' => 'historial-estado-completada',
    'Cancelada' => 'historial-estado-cancelada',
    'Pendiente' => 'historial-estado-pendiente'
];
$parametrosRegresoUrl = array_merge(
    ['c' => 'historial', 'a' => 'index'],
    $parametrosRegreso
);
$urlRegresar = '/ProyectoFerredog/public/index.php?'
    . htmlspecialchars(http_build_query($parametrosRegresoUrl), ENT_QUOTES, 'UTF-8');
?>
<main class="contenido-principal pantalla-historial">
    <a href="<?php echo $urlRegresar; ?>" class="historial-regresar">
        ‹ Regresar al historial
    </a>
    <div class="historial-detalle-encabezado">
        <div>
            <h1 class="titulo-pagina">
                Venta <?php echo htmlspecialchars($folio, ENT_QUOTES, 'UTF-8'); ?>
                <span class="historial-estado <?php echo $clasesEstado[$textoEstado] ?? 'historial-estado-pendiente'; ?>">
                    <?php echo htmlspecialchars($textoEstado, ENT_QUOTES, 'UTF-8'); ?>
                </span>
            </h1>
            <p class="subtitulo-pagina">Detalle de la venta · solo consulta</p>
        </div>
    </div>

    <div class="ticket-layout historial-detalle-layout">
        <section class="ticket-resumen seccion-card">
            <div class="historial-detalle-metadatos">
                <div>
                    <span>Fecha</span>
                    <strong><?php echo htmlspecialchars($fechaVenta, ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
                <div>
                    <span>Vendedor</span>
                    <strong><?php echo htmlspecialchars($venta['Vendedor'], ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
                <div>
                    <span>Método de pago</span>
                    <strong><?php echo htmlspecialchars($venta['Metodo'], ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
                <div>
                    <span>Cliente</span>
                    <strong><?php echo htmlspecialchars($venta['Cliente'], ENT_QUOTES, 'UTF-8'); ?></strong>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table historial-detalle-tabla">
                    <thead>
                        <tr>
                            <th scope="col">Producto</th>
                            <th scope="col">Cant.</th>
                            <th scope="col">P. unit.</th>
                            <th scope="col">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($detalles)): ?>
                            <tr>
                                <td colspan="4" class="text-center">Esta venta no tiene productos registrados.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($detalles as $detalle): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($detalle['Producto'] ?? 'Producto eliminado', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo (int) $detalle['Cantidad']; ?></td>
                                    <td><?php echo $formatearImporte($detalle['Precio_Unitario']); ?></td>
                                    <td><?php echo $formatearImporte($detalle['Subtotal']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" scope="row">Total</th>
                            <th><?php echo $formatearImporte($venta['Total']); ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="ticket-acciones">
                <a class="btn btn-outline-secondary" href="<?php echo $urlRegresar; ?>">Regresar</a>
                <button type="button" class="btn btn-secondary" id="imprimirTicket">▣ Imprimir ticket</button>
            </div>
        </section>

        <article class="ticket-impresion" aria-label="Copia del ticket de venta">
            <h2>FERREDOG</h2>
            <p class="ticket-subtitulo">Ticket de venta (copia)</p>
            <hr class="ticket-separador">
            <div class="ticket-dato">
                <span>Folio</span>
                <span><?php echo htmlspecialchars($folio, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="ticket-dato">
                <span>Fecha</span>
                <span><?php echo htmlspecialchars($fechaVenta, ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <div class="ticket-dato">
                <span>Vendedor</span>
                <span><?php echo htmlspecialchars($venta['Vendedor'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <hr class="ticket-separador">
            <?php foreach ($detalles as $detalle): ?>
                <div class="ticket-renglon">
                    <span class="ticket-renglon-nombre">
                        <?php echo (int) $detalle['Cantidad']; ?> ×
                        <?php echo htmlspecialchars($detalle['Producto'] ?? 'Producto eliminado', ENT_QUOTES, 'UTF-8'); ?>
                    </span>
                    <span><?php echo $formatearImporte($detalle['Subtotal']); ?></span>
                </div>
            <?php endforeach; ?>
            <hr class="ticket-separador">
            <div class="ticket-total">
                <span>TOTAL</span>
                <span><?php echo $formatearImporte($venta['Total']); ?></span>
            </div>
            <div class="ticket-pago">
                <span>Método</span>
                <span><?php echo htmlspecialchars($venta['Metodo'], ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
            <p class="ticket-agradecimiento">¡Gracias por su compra!</p>
        </article>
    </div>
</main>
