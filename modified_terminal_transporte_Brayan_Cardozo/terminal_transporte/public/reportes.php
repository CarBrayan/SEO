<?php
// Sistema de reportes y exportación de datos
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/functions.php';

// Solo administradores pueden acceder
require_login();
if ($_SESSION['user_role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

// Manejar exportación
if (isset($_GET['export'])) {
    $tipo = $_GET['export'];
    $formato = $_GET['formato'] ?? 'csv';
    
    // Configurar headers para descarga
    if ($formato === 'csv') {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="reporte_' . $tipo . '_' . date('Y-m-d') . '.csv"');
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM para UTF-8
    }
    
    switch($tipo) {
        case 'ventas':
            $stmt = $pdo->query("SELECT c.id, c.fecha, c.hora_salida, c.cantidad_personas, c.total, c.metodo_pago, c.fecha_registro,
                                        u.nombre as cliente, u.email, r.origen, r.destino
                                 FROM compras c
                                 JOIN usuarios u ON c.usuario_id = u.id
                                 JOIN rutas r ON c.ruta_id = r.id
                                 ORDER BY c.fecha_registro DESC");
            $ventas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if ($formato === 'csv') {
                fputcsv($output, ['ID', 'Cliente', 'Email', 'Origen', 'Destino', 'Fecha Viaje', 'Hora', 'Personas', 'Total', 'Método Pago', 'Fecha Compra']);
                foreach ($ventas as $venta) {
                    fputcsv($output, [
                        $venta['id'],
                        $venta['cliente'],
                        $venta['email'],
                        $venta['origen'],
                        $venta['destino'],
                        $venta['fecha'],
                        $venta['hora_salida'],
                        $venta['cantidad_personas'],
                        $venta['total'],
                        $venta['metodo_pago'],
                        $venta['fecha_registro']
                    ]);
                }
                fclose($output);
            }
            exit;
            
        case 'rutas':
            $stmt = $pdo->query("SELECT r.id, r.origen, r.destino, r.precio,
                                        COUNT(c.id) as total_ventas,
                                        COALESCE(SUM(c.total), 0) as ingresos_totales
                                 FROM rutas r
                                 LEFT JOIN compras c ON r.id = c.ruta_id
                                 GROUP BY r.id
                                 ORDER BY total_ventas DESC");
            $rutas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if ($formato === 'csv') {
                fputcsv($output, ['ID', 'Origen', 'Destino', 'Precio', 'Total Ventas', 'Ingresos Totales']);
                foreach ($rutas as $ruta) {
                    fputcsv($output, [
                        $ruta['id'],
                        $ruta['origen'],
                        $ruta['destino'],
                        $ruta['precio'],
                        $ruta['total_ventas'],
                        $ruta['ingresos_totales']
                    ]);
                }
                fclose($output);
            }
            exit;
            
        case 'usuarios':
            $stmt = $pdo->query("SELECT u.id, u.nombre, u.email, u.rol,
                                        COUNT(c.id) as total_compras,
                                        COALESCE(SUM(c.total), 0) as total_gastado
                                 FROM usuarios u
                                 LEFT JOIN compras c ON u.id = c.usuario_id
                                 GROUP BY u.id
                                 ORDER BY total_compras DESC");
            $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if ($formato === 'csv') {
                fputcsv($output, ['ID', 'Nombre', 'Email', 'Rol', 'Total Compras', 'Total Gastado']);
                foreach ($usuarios as $usuario) {
                    fputcsv($output, [
                        $usuario['id'],
                        $usuario['nombre'],
                        $usuario['email'],
                        $usuario['rol'],
                        $usuario['total_compras'],
                        $usuario['total_gastado']
                    ]);
                }
                fclose($output);
            }
            exit;
    }
}

// Obtener estadísticas para reportes
$fechaInicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fechaFin = $_GET['fecha_fin'] ?? date('Y-m-d');

// Resumen de ventas por período
$stmt = $pdo->prepare("SELECT COUNT(*) as total_ventas, 
                              COALESCE(SUM(total), 0) as ingresos,
                              COALESCE(AVG(total), 0) as promedio
                       FROM compras
                       WHERE DATE(fecha_registro) BETWEEN ? AND ?");
$stmt->execute([$fechaInicio, $fechaFin]);
$resumenVentas = $stmt->fetch(PDO::FETCH_ASSOC);

// Ventas por día en el período
$stmt = $pdo->prepare("SELECT DATE(fecha_registro) as fecha, 
                              COUNT(*) as ventas,
                              SUM(total) as ingresos
                       FROM compras
                       WHERE DATE(fecha_registro) BETWEEN ? AND ?
                       GROUP BY DATE(fecha_registro)
                       ORDER BY fecha ASC");
$stmt->execute([$fechaInicio, $fechaFin]);
$ventasPorDia = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Top rutas del período
$stmt = $pdo->prepare("SELECT r.origen, r.destino, COUNT(c.id) as ventas, SUM(c.total) as ingresos
                       FROM compras c
                       JOIN rutas r ON c.ruta_id = r.id
                       WHERE DATE(c.fecha_registro) BETWEEN ? AND ?
                       GROUP BY c.ruta_id
                       ORDER BY ventas DESC
                       LIMIT 10");
$stmt->execute([$fechaInicio, $fechaFin]);
$topRutasPeriodo = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes y Exportación</title>
    <!-- Metadatos SEO (noindex para reportes internos) -->
    <meta name="description" content="Genera y exporta reportes de ventas, rutas, usuarios y vehículos en el Terminal de Transporte.">
    <meta name="keywords" content="reportes, exportación de datos, estadísticas, terminal de transporte">
    <meta name="author" content="Terminal de Transporte">
    <meta name="robots" content="noindex, nofollow">
    <link rel="canonical" href="reportes.php">
    <meta property="og:title" content="Reportes y exportación - Terminal de Transporte">
    <meta property="og:description" content="Herramienta administrativa para la generación y exportación de datos del sistema.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="reportes.php">
    <meta property="og:image" content="../assets/img/terminal_bus1.png">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <!-- Inclusión de metadatos SEO y seguridad -->
    <?php include __DIR__ . '/../core/meta.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../core/header.php'; ?>

<main class="page-content">
    <h1 class="page-title">Reportes y Exportación de Datos</h1>
    
    <!-- Filtros de fecha -->
    <div class="section-content">
        <h3>Filtrar por período</h3>
        <form method="get" action="reportes.php" class="search-form">
            <div class="form-row">
                <label for="fecha_inicio">Fecha inicio:</label>
                <input type="date" name="fecha_inicio" id="fecha_inicio" value="<?php echo esc($fechaInicio); ?>">
            </div>
            <div class="form-row">
                <label for="fecha_fin">Fecha fin:</label>
                <input type="date" name="fecha_fin" id="fecha_fin" value="<?php echo esc($fechaFin); ?>">
            </div>
            <button type="submit" class="btn">Filtrar</button>
        </form>
    </div>
    
    <!-- Resumen del período -->
    <div class="stats-grid">
        <div class="stat-card primary">
            <div class="stat-icon">💰</div>
            <div class="stat-content">
                <h3>Ingresos del Período</h3>
                <p class="stat-value">$<?php echo number_format($resumenVentas['ingresos'], 0, ',', '.'); ?></p>
                <span class="stat-label">COP</span>
            </div>
        </div>
        
        <div class="stat-card success">
            <div class="stat-icon">🎫</div>
            <div class="stat-content">
                <h3>Ventas del Período</h3>
                <p class="stat-value"><?php echo $resumenVentas['total_ventas']; ?></p>
                <span class="stat-label">tiquetes</span>
            </div>
        </div>
        
        <div class="stat-card info">
            <div class="stat-icon">📊</div>
            <div class="stat-content">
                <h3>Promedio por Venta</h3>
                <p class="stat-value">$<?php echo number_format($resumenVentas['promedio'], 0, ',', '.'); ?></p>
                <span class="stat-label">COP</span>
            </div>
        </div>
    </div>
    
    <!-- Opciones de exportación -->
    <div class="section-content">
        <h2 style="color: #C41E3A; margin-bottom: 20px;">Exportar Datos</h2>
        <div class="cards-grid">
            <div class="card">
                <h3>📊 Reporte de Ventas</h3>
                <p>Exportar todas las ventas registradas con detalles completos</p>
                <a href="reportes.php?export=ventas&formato=csv" class="btn">
                    📥 Descargar CSV
                </a>
            </div>
            
            <div class="card">
                <h3>🗺️ Reporte de Rutas</h3>
                <p>Exportar estadísticas de todas las rutas y su rendimiento</p>
                <a href="reportes.php?export=rutas&formato=csv" class="btn">
                    📥 Descargar CSV
                </a>
            </div>
            
            <div class="card">
                <h3>👥 Reporte de Usuarios</h3>
                <p>Exportar información de usuarios y su actividad</p>
                <a href="reportes.php?export=usuarios&formato=csv" class="btn">
                    📥 Descargar CSV
                </a>
            </div>
        </div>
    </div>
    
    <!-- Ventas por día -->
    <div class="section-content">
        <h3>Ventas por día (<?php echo $fechaInicio; ?> - <?php echo $fechaFin; ?>)</h3>
        <?php if (!empty($ventasPorDia)): ?>
            <div class="horarios-table">
                <table>
                    <thead>
                        <tr>
                            <th>Fecha</th>
                            <th>Ventas</th>
                            <th>Ingresos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ventasPorDia as $dia): ?>
                            <tr>
                                <td><?php echo date('d/m/Y', strtotime($dia['fecha'])); ?></td>
                                <td><?php echo $dia['ventas']; ?> tiquetes</td>
                                <td class="precio">$<?php echo number_format($dia['ingresos'], 0, ',', '.'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No hay ventas en este período.</p>
        <?php endif; ?>
    </div>
    
    <!-- Top rutas del período -->
    <div class="section-content">
        <h3>Top 10 Rutas del Período</h3>
        <?php if (!empty($topRutasPeriodo)): ?>
            <div class="horarios-table">
                <table>
                    <thead>
                        <tr>
                            <th>Ruta</th>
                            <th>Ventas</th>
                            <th>Ingresos</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topRutasPeriodo as $ruta): ?>
                            <tr>
                                <td><?php echo esc($ruta['origen']) . ' → ' . esc($ruta['destino']); ?></td>
                                <td><?php echo $ruta['ventas']; ?> tiquetes</td>
                                <td class="precio">$<?php echo number_format($ruta['ingresos'], 0, ',', '.'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No hay datos disponibles.</p>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/../core/footer.php'; ?>
</body>
</html>