    </div> <!-- fin layout-contenido -->
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/ProyectoFerredog/public/assets/js/solo-numeros.js" defer></script>
    <?php if (isset($scriptExtra)): ?>
        <script src="/ProyectoFerredog/public/assets/js/<?php echo $scriptExtra; ?>" defer></script>
    <?php endif; ?>
    <?php if (($_SESSION['Rol'] ?? '') === 'Administrador'): ?>
        <script
            src="/ProyectoFerredog/public/assets/js/alertas-boton.js?v=<?php echo filemtime(BASE_PATH . '/public/assets/js/alertas-boton.js'); ?>"
            defer
        ></script>
    <?php endif; ?>
</body>
</html>
