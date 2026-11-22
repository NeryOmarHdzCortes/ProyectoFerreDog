<?php
$formatearImporte = static function ($importe) {
    return '$' . number_format((float) $importe, 2, '.', ',');
};
?>
<main class="contenido-principal pantalla-corte-impresion">
    <h1 class="titulo-pagina">Imprimir corte</h1>
    <article class="corte-impresion" aria-label="Formato de corte de caja">
        <h2>FERREDOG</h2>
        <p class="corte-impresion-subtitulo">CORTE DE CAJA</p>
        <hr>
        <p><span>Vendedor</span><strong><?php echo htmlspecialchars($nombreVendedor, ENT_QUOTES, 'UTF-8'); ?></strong></p>
        <p><span>Fecha</span><strong><?php echo htmlspecialchars($fechaLarga, ENT_QUOTES, 'UTF-8'); ?></strong></p>
        <hr>

        <?php foreach (['Efectivo', 'Tarjeta', 'Transferencia'] as $metodo): ?>
            <p>
                <span><?php echo htmlspecialchars($metodo, ENT_QUOTES, 'UTF-8'); ?>
                    (<?php echo (int) $resumenPorMetodo[$metodo]['ventas']; ?>)</span>
                <strong><?php echo $formatearImporte($resumenPorMetodo[$metodo]['total']); ?></strong>
            </p>
        <?php endforeach; ?>
        <hr>
        <p class="corte-impresion-total">
            <span>TOTAL (<?php echo (int) $ventasDia; ?>)</span>
            <strong><?php echo $formatearImporte($totalDia); ?></strong>
        </p>
        <p>
            <span>Canceladas (<?php echo (int) $ventasCanceladas; ?>)</span>
            <strong><?php echo $formatearImporte($totalCanceladas); ?></strong>
        </p>
        <hr>
        <p><span>Efectivo esperado</span><strong><?php echo $formatearImporte($efectivoEsperado); ?></strong></p>
        <p><span>Efectivo contado</span><strong><?php echo $formatearImporte($efectivoContado); ?></strong></p>
        <p class="corte-impresion-diferencia corte-impresion-diferencia-<?php echo strtolower($tipoDiferencia); ?>">
            <span><?php echo htmlspecialchars(strtoupper($tipoDiferencia), ENT_QUOTES, 'UTF-8'); ?></span>
            <strong><?php echo htmlspecialchars($signoDiferencia, ENT_QUOTES, 'UTF-8'); ?><?php echo $formatearImporte($montoDiferencia); ?></strong>
        </p>
        <hr>
        <p class="corte-firma">Firma: ____________________</p>
    </article>

    <div class="corte-impresion-acciones">
        <a class="btn corte-btn-cancelar" href="/ProyectoFerredog/public/index.php?c=corte&amp;a=index">Cancelar</a>
        <button type="button" class="btn corte-btn-calcular" id="imprimirCorte">Imprimir</button>
    </div>
</main>
