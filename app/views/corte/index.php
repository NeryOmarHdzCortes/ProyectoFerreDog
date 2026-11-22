<?php
$formatearImporte = static function ($importe) {
    return '$' . number_format((float) $importe, 2, '.', ',');
};
?>
<main class="contenido-principal pantalla-corte">
    <h1 class="titulo-pagina">Corte de caja</h1>
    <p class="subtitulo-pagina">
        <?php echo htmlspecialchars($nombreVendedor, ENT_QUOTES, 'UTF-8'); ?>
        · <?php echo htmlspecialchars($fechaLarga, ENT_QUOTES, 'UTF-8'); ?>
        · ventas completadas del día
    </p>

    <?php if ($errorCorte !== ''): ?>
        <div class="alerta-error" role="alert">
            <?php echo htmlspecialchars($errorCorte, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php endif; ?>

    <?php if ($datosCorteDisponible): ?>
    <section class="corte-tarjetas" aria-label="Resumen de ventas del día">
        <?php foreach (['Efectivo', 'Tarjeta', 'Transferencia'] as $metodo): ?>
            <article class="corte-tarjeta">
                <h2><?php echo htmlspecialchars($metodo, ENT_QUOTES, 'UTF-8'); ?></h2>
                <strong><?php echo $formatearImporte($resumenPorMetodo[$metodo]['total']); ?></strong>
                <span><?php echo (int) $resumenPorMetodo[$metodo]['ventas']; ?> ventas</span>
            </article>
        <?php endforeach; ?>
        <article class="corte-tarjeta corte-tarjeta-total">
            <h2>Total del día</h2>
            <strong><?php echo $formatearImporte($totalDia); ?></strong>
            <span><?php echo (int) $ventasDia; ?> ventas</span>
        </article>
    </section>

    <?php if ($ventasDia === 0): ?>
        <div class="corte-sin-ventas" role="status">
            Aún no tienes ventas completadas hoy.
        </div>
    <?php endif; ?>

    <p class="corte-canceladas">
        Ventas canceladas: <?php echo (int) $ventasCanceladas; ?> ·
        <?php echo $formatearImporte($totalCanceladas); ?> (no suman al total)
    </p>

    <section class="corte-calculo">
        <form
            id="formularioCorte"
            data-efectivo-esperado="<?php echo htmlspecialchars(number_format((float) $efectivoEsperado, 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?>"
            data-imprimir-url="/ProyectoFerredog/public/index.php?c=corte&amp;a=imprimir"
            novalidate
        >
            <label for="efectivoContado" class="form-label">Efectivo contado en caja</label>
            <div class="corte-campo-acciones">
                <input
                    type="text"
                    id="efectivoContado"
                    class="form-control"
                    inputmode="decimal"
                    autocomplete="off"
                    data-solo-decimales
                    aria-describedby="efectivoContado-error"
                >
                <button type="submit" class="btn corte-btn-calcular">Calcular diferencia</button>
            </div>
            <div id="efectivoContado-error" class="alerta-error corte-error" role="alert" hidden>
                Escribe el efectivo contado
            </div>
        </form>

        <div id="resultadoCorte" class="corte-resultado" role="status" hidden>
            <p>
                Esperado en efectivo:
                <strong id="efectivoEsperadoResultado"><?php echo $formatearImporte($efectivoEsperado); ?></strong>
                · Contado: <strong id="efectivoContadoResultado">$0.00</strong>
            </p>
            <strong id="diferenciaResultado"></strong>
            <a id="imprimirCorteEnlace" class="btn corte-btn-imprimir" href="#" hidden>
                🖨 Imprimir corte
            </a>
        </div>
    </section>

    <p class="corte-nota">
        Diferencia = contado − esperado · Positiva: <strong>Sobrante</strong> ·
        Negativa: <strong>Faltante</strong> · Cero: <strong>Cuadrado</strong>
    </p>
    <?php endif; ?>
</main>
<script
    src="/ProyectoFerredog/public/assets/js/reglas.js?v=<?php echo filemtime(BASE_PATH . '/public/assets/js/reglas.js'); ?>"
    defer
></script>
