<?php
$cantidadAlertasStock = 0;
if (($_SESSION['Rol'] ?? '') === 'Administrador') {
    try {
        global $pdo;
        require_once BASE_PATH . '/config/database.php';
        require_once BASE_PATH . '/app/models/Producto.php';
        $modeloProductoAlertas = new Producto($pdo);
        $cantidadAlertasStock = (int) $modeloProductoAlertas->contarEnStockMinimo();
    } catch (Throwable $error) {
        error_log('No se pudo contar las alertas de stock en el encabezado: ' . $error->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo ?? 'Ferredog'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/ProyectoFerredog/public/assets/css/estilos.css">
</head>
<body class="layout-interno<?php echo !empty($claseCuerpo)
    ? ' ' . htmlspecialchars($claseCuerpo, ENT_QUOTES, 'UTF-8')
    : ''; ?>">
    <!-- Encabezado -->
    <header class="header-interno">
        <div class="header-logo">
            <img class="logo-icono" src="/ProyectoFerredog/public/assets/img/logo.png" alt="Ferredog">
            <span class="logo-texto">FERREDOG</span>
        </div>
        <?php if (($_SESSION['Rol'] ?? '') === 'Administrador'): ?>
            <a
                href="/ProyectoFerredog/public/index.php?c=alerta&amp;a=lista"
                class="header-alertas-stock <?php echo $cantidadAlertasStock > 0 ? 'hay-alertas' : 'sin-alertas'; ?>"
                data-url="/ProyectoFerredog/public/index.php?c=alerta&amp;a=contar"
                aria-label="Ver alertas de stock bajo, <?php echo $cantidadAlertasStock; ?>"
            >
                <span>⚠ Ver alertas de stock bajo</span>
                <span class="header-alertas-stock-contador" data-total-alertas>
                    <?php echo $cantidadAlertasStock; ?>
                </span>
            </a>
        <?php endif; ?>
        <div class="header-usuario">
            <div class="usuario-info">
                <span class="usuario-nombre"><?php echo htmlspecialchars($_SESSION['Nombre']); ?></span>
                <span class="usuario-rol"><?php echo htmlspecialchars($_SESSION['Rol']); ?></span>
            </div>
            <form method="POST" action="/ProyectoFerredog/public/index.php?c=auth&a=logout" style="display: inline;">
                <button type="submit" class="btn btn-secondary btn-sm">Cerrar sesión</button>
            </form>
        </div>
    </header>
    
    <div class="layout-contenido">
