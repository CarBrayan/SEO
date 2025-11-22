<?php
// Panel de administración profesional con reportes y gráficos
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/functions.php';

require_login();

// Obtener rol del usuario
$userRole = $_SESSION['user_role'] ?? 'cliente';
$isAdmin = ($userRole === 'admin');

// Calcular estadísticas generales
$stats = [];

// Total de empresas
$stmt = $pdo->query("SELECT COUNT(*) as total FROM empresas");
$stats['empresas'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total de rutas
$stmt = $pdo->query("SELECT COUNT(*) as total FROM rutas");
$stats['rutas'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total de vehículos
$stmt = $pdo->query("SELECT COUNT(*) as total FROM vehiculos");
$stats['vehiculos'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total de compras
$stmt = $pdo->query("SELECT COUNT(*) as total FROM compras");
$stats['compras'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Total de usuarios
$stmt = $pdo->query("SELECT COUNT(*) as total FROM usuarios");
$stats['usuarios'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// Ingresos totales
$stmt = $pdo->query("SELECT COALESCE(SUM(total), 0) as ingresos FROM compras");
$stats['ingresos'] = $stmt->fetch(PDO::FETCH_ASSOC)['ingresos'];

// Obtener ventas del mes actual
$mesActual = date('Y-m');
$stmt = $pdo->prepare("SELECT COUNT(*) as total, COALESCE(SUM(total), 0) as ingresos 
                       FROM compras 
                       WHERE DATE_FORMAT(fecha_registro, '%Y-%m') = ?");
$stmt->execute([$mesActual]);
$ventasMes = $stmt->fetch(PDO::FETCH_ASSOC);

// Obtener top 5 rutas más vendidas
$stmt = $pdo->query("SELECT r.origen, r.destino, COUNT(c.id) as ventas, SUM(c.total) as ingresos
                     FROM compras c
                     JOIN rutas r ON c.ruta_id = r.id
                     GROUP BY c.ruta_id
                     ORDER BY ventas DESC
                     LIMIT 5");
$topRutas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener ventas de los últimos 7 días
$stmt = $pdo->query("SELECT DATE(fecha_registro) as fecha, COUNT(*) as ventas, SUM(total) as ingresos
                     FROM compras
                     WHERE fecha_registro >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                     GROUP BY DATE(fecha_registro)
                     ORDER BY fecha ASC");
$ventasSemana = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener últimas 5 compras
$stmt = $pdo->query("SELECT c.id, c.fecha, c.total, c.fecha_registro, 
                            u.nombre as cliente, r.origen, r.destino
                     FROM compras c
                     JOIN usuarios u ON c.usuario_id = u.id
                     JOIN rutas r ON c.ruta_id = r.id
                     ORDER BY c.fecha_registro DESC
                     LIMIT 5");
$ultimasCompras = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Métodos de pago más usados
$stmt = $pdo->query("SELECT metodo_pago, COUNT(*) as cantidad
                     FROM compras
                     WHERE metodo_pago IS NOT NULL
                     GROUP BY metodo_pago
                     ORDER BY cantidad DESC");
$metodosPago = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Preparar datos para gráficos (formato JSON)
$ventasSemanaDates = array_column($ventasSemana, 'fecha');
$ventasSemanaValues = array_column($ventasSemana, 'ventas');
$ingresosSemanaDates = array_column($ventasSemana, 'fecha');
$ingresosSemanaValues = array_column($ventasSemana, 'ingresos');

$topRutasLabels = array_map(function($r) {
    return $r['origen'] . ' → ' . $r['destino'];
}, $topRutas);
$topRutasValues = array_column($topRutas, 'ventas');

$metodosPagoLabels = array_column($metodosPago, 'metodo_pago');
$metodosPagoValues = array_column($metodosPago, 'cantidad');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Terminal de Transporte</title>
    <!-- Metadatos SEO (noindex para secciones administrativas) -->
    <meta name="description" content="Panel de administración del Terminal de Transporte con estadísticas de ventas, rutas, vehículos y usuarios.">
    <meta name="keywords" content="panel de control, dashboard, estadísticas, administración, terminal de transporte">
    <meta name="author" content="Terminal de Transporte">
    <meta name="robots" content="noindex, nofollow">
    <link rel="canonical" href="dashboard.php">
    <meta property="og:title" content="Dashboard - Terminal de Transporte">
    <meta property="og:description" content="Panel de gestión con estadísticas en tiempo real de rutas, ventas y usuarios.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="dashboard.php">
    <meta property="og:image" content="../assets/img/terminal_bus1.png">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <!-- Inclusión de metadatos SEO y seguridad -->
    <?php include __DIR__ . '/../core/meta.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>
<?php include __DIR__ . '/../core/header.php'; ?>

<main class="dashboard-container">
    <div class="dashboard-header">
        <h1 class="page-title">Panel de Control</h1>
        <p class="dashboard-subtitle">Bienvenido, <strong><?php echo esc($_SESSION['user_role']); ?></strong></p>
    </div>

    <!-- Estadísticas principales -->
    <div class="stats-grid">
        <div class="stat-card primary">
            <div class="stat-icon">💰</div>
            <div class="stat-content">
                <h3>Ingresos Totales</h3>
                <p class="stat-value">$<?php echo number_format($stats['ingresos'], 0, ',', '.'); ?></p>
                <span class="stat-label">COP</span>
            </div>
        </div>

        <div class="stat-card success">
            <div class="stat-icon">🎫</div>
            <div class="stat-content">
                <h3>Total Ventas</h3>
                <p class="stat-value"><?php echo $stats['compras']; ?></p>
                <span class="stat-label">tiquetes vendidos</span>
            </div>
        </div>

        <div class="stat-card info">
            <div class="stat-icon">📊</div>
            <div class="stat-content">
                <h3>Ventas del Mes</h3>
                <p class="stat-value"><?php echo $ventasMes['total']; ?></p>
                <span class="stat-label">$<?php echo number_format($ventasMes['ingresos'], 0, ',', '.'); ?> COP</span>
            </div>
        </div>

        <div class="stat-card warning">
            <div class="stat-icon">👥</div>
            <div class="stat-content">
                <h3>Usuarios</h3>
                <p class="stat-value"><?php echo $stats['usuarios']; ?></p>
                <span class="stat-label">registrados</span>
            </div>
        </div>
    </div>

    <!-- Gráficos de análisis -->
    <div class="charts-grid">
        <!-- Gráfico de ventas semanales -->
        <div class="chart-card">
            <h3>Ventas de los últimos 7 días</h3>
            <canvas id="ventasChart"></canvas>
        </div>

        <!-- Gráfico de rutas más vendidas -->
        <div class="chart-card">
            <h3>Top 5 Rutas Más Vendidas</h3>
            <canvas id="rutasChart"></canvas>
        </div>
    </div>

    <div class="charts-grid">
        <!-- Gráfico de métodos de pago -->
        <div class="chart-card">
            <h3>Métodos de Pago Más Usados</h3>
            <canvas id="pagosChart"></canvas>
        </div>

        <!-- Gráfico de ingresos semanales -->
        <div class="chart-card">
            <h3>Ingresos de la Semana</h3>
            <canvas id="ingresosChart"></canvas>
        </div>
    </div>

    <!-- Últimas compras -->
    <div class="section-content">
        <h2 style="color: #C41E3A; margin-bottom: 20px;">Últimas Compras Registradas</h2>
        <?php if (!empty($ultimasCompras)): ?>
            <div class="horarios-table">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Cliente</th>
                            <th>Ruta</th>
                            <th>Fecha Viaje</th>
                            <th>Total</th>
                            <th>Fecha Compra</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ultimasCompras as $compra): ?>
                            <tr>
                                <td>#<?php echo $compra['id']; ?></td>
                                <td><?php echo esc($compra['cliente']); ?></td>
                                <td><?php echo esc($compra['origen']) . ' → ' . esc($compra['destino']); ?></td>
                                <td><?php echo date('d/m/Y', strtotime($compra['fecha'])); ?></td>
                                <td class="precio">$<?php echo number_format($compra['total'], 0, ',', '.'); ?></td>
                                <td><?php echo date('d/m/Y H:i', strtotime($compra['fecha_registro'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p>No hay compras registradas aún.</p>
        <?php endif; ?>
    </div>

    <!-- Accesos rápidos -->
    <div class="section-content">
        <h2 style="color: #C41E3A; margin-bottom: 20px;">Accesos Rápidos</h2>
        <div class="cards-grid">
            <?php if (in_array($userRole, ['admin','vendedor'])): ?>
                <div class="card">
                    <h3>🏢 Empresas</h3>
                    <p><?php echo $stats['empresas']; ?> registradas</p>
                    <a href="empresas.php" class="btn">Gestionar</a>
                </div>
                <div class="card">
                    <h3>🚌 Vehículos</h3>
                    <p><?php echo $stats['vehiculos']; ?> registrados</p>
                    <a href="vehiculos.php" class="btn">Gestionar</a>
                </div>
                <div class="card">
                    <h3>🗺️ Rutas</h3>
                    <p><?php echo $stats['rutas']; ?> disponibles</p>
                    <a href="rutas.php" class="btn">Gestionar</a>
                </div>
                <div class="card">
                    <h3>🎫 Nueva Venta</h3>
                    <p>Registrar compra</p>
                    <a href="comprar.php" class="btn">Ir</a>
                </div>
            <?php endif; ?>
            <?php if ($isAdmin): ?>
                <div class="card">
                    <h3>👥 Usuarios</h3>
                    <p><?php echo $stats['usuarios']; ?> registrados</p>
                    <a href="usuarios.php" class="btn">Gestionar</a>
                </div>
                <div class="card">
                    <h3>📊 Reportes</h3>
                    <p>Exportar datos</p>
                    <a href="reportes.php" class="btn">Ver</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../core/footer.php'; ?>

<script>
// Datos para los gráficos
const ventasSemanaDates = <?php echo json_encode($ventasSemanaDates); ?>;
const ventasSemanaValues = <?php echo json_encode($ventasSemanaValues); ?>;
const ingresosSemanaDates = <?php echo json_encode($ingresosSemanaDates); ?>;
const ingresosSemanaValues = <?php echo json_encode($ingresosSemanaValues); ?>;
const topRutasLabels = <?php echo json_encode($topRutasLabels); ?>;
const topRutasValues = <?php echo json_encode($topRutasValues); ?>;
const metodosPagoLabels = <?php echo json_encode($metodosPagoLabels); ?>;
const metodosPagoValues = <?php echo json_encode($metodosPagoValues); ?>;

// Configuración común para los gráficos
Chart.defaults.font.family = 'Arial, sans-serif';
Chart.defaults.font.size = 14;

// Gráfico de ventas semanales (línea)
const ctxVentas = document.getElementById('ventasChart').getContext('2d');
new Chart(ctxVentas, {
    type: 'line',
    data: {
        labels: ventasSemanaDates,
        datasets: [{
            label: 'Ventas',
            data: ventasSemanaValues,
            borderColor: '#C41E3A',
            backgroundColor: 'rgba(196, 30, 58, 0.1)',
            borderWidth: 3,
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                display: true,
                position: 'top'
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});

// Gráfico de rutas más vendidas (barra horizontal)
const ctxRutas = document.getElementById('rutasChart').getContext('2d');
new Chart(ctxRutas, {
    type: 'bar',
    data: {
        labels: topRutasLabels,
        datasets: [{
            label: 'Ventas',
            data: topRutasValues,
            backgroundColor: [
                'rgba(196, 30, 58, 0.8)',
                'rgba(255, 165, 0, 0.8)',
                'rgba(255, 215, 0, 0.8)',
                'rgba(139, 0, 0, 0.8)',
                'rgba(255, 69, 0, 0.8)'
            ],
            borderColor: [
                '#C41E3A',
                '#FFA500',
                '#FFD700',
                '#8B0000',
                '#FF4500'
            ],
            borderWidth: 2
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            x: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        }
    }
});

// Gráfico de métodos de pago (dona)
const ctxPagos = document.getElementById('pagosChart').getContext('2d');
new Chart(ctxPagos, {
    type: 'doughnut',
    data: {
        labels: metodosPagoLabels,
        datasets: [{
            data: metodosPagoValues,
            backgroundColor: [
                'rgba(196, 30, 58, 0.8)',
                'rgba(255, 165, 0, 0.8)',
                'rgba(255, 215, 0, 0.8)',
                'rgba(139, 0, 0, 0.8)'
            ],
            borderColor: '#fff',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Gráfico de ingresos semanales (área)
const ctxIngresos = document.getElementById('ingresosChart').getContext('2d');
new Chart(ctxIngresos, {
    type: 'line',
    data: {
        labels: ingresosSemanaDates,
        datasets: [{
            label: 'Ingresos (COP)',
            data: ingresosSemanaValues,
            borderColor: '#FFD700',
            backgroundColor: 'rgba(255, 215, 0, 0.2)',
            borderWidth: 3,
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                display: true,
                position: 'top'
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '$' + value.toLocaleString('es-CO');
                    }
                }
            }
        }
    }
});
</script>
</body>
</html>