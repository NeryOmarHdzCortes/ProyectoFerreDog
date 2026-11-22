<main class="contenido-principal pantalla-alertas">
    <h1 class="titulo-pagina">Alertas de stock bajo</h1>
    <p class="subtitulo-pagina">
        Productos cuya existencia es igual o menor a su stock mínimo ·
        <?php echo (int) $totalAlertas; ?> alertas
    </p>

    <?php if ($error !== ''): ?>
        <div class="alerta-error" role="alert">
            <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
        </div>
    <?php elseif (empty($alertas)): ?>
        <section class="alertas-vacio" role="status">
            <span class="alertas-vacio-icono" aria-hidden="true">✓</span>
            <h2>No hay alertas de stock</h2>
            <p>Todos los productos están por encima de su stock mínimo.</p>
        </section>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table alertas-tabla">
                <thead>
                    <tr>
                        <th scope="col">Código</th>
                        <th scope="col">Producto</th>
                        <th scope="col">Existencia</th>
                        <th scope="col">Stock mínimo</th>
                        <th scope="col">Proveedor</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alertas as $alerta): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($alerta['Codigo_Barras'] ?? '—', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?php echo htmlspecialchars($alerta['Nombre'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="alertas-existencia"><?php echo (int) $alerta['Existencias']; ?></td>
                            <td><?php echo (int) $alerta['Stock_Minimo']; ?></td>
                            <td><?php echo htmlspecialchars($alerta['Proveedor'] ?? 'Sin proveedor', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="alertas-insignia">Stock mínimo</span></td>
                            <td>
                                <?php if (!empty($alerta['Id_Proveedor'])): ?>
                                    <a
                                        class="btn alertas-btn-pedido"
                                        href="/ProyectoFerredog/public/index.php?c=pedido&amp;a=nuevo&amp;proveedor=<?php echo (int) $alerta['Id_Proveedor']; ?>&amp;producto=<?php echo (int) $alerta['Id_Producto']; ?>"
                                    >Registrar pedido</a>
                                <?php else: ?>
                                    <button type="button" class="btn alertas-btn-sin-proveedor" disabled>
                                        Sin proveedor
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
