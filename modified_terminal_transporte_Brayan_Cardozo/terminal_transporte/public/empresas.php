<?php
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/functions.php';

// Para modificar se requiere autenticación
// Mostrar listado a todos, pero solo admin/vendedor pueden crear, editar o eliminar
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Obtener rol del usuario
$userRole = $_SESSION['user_role'] ?? '';
$canEdit  = in_array($userRole, ['admin','vendedor']);

// Manejar acciones CRUD si el usuario tiene permiso
if ($canEdit) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
        $accion   = $_POST['accion'];
        $nombre   = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        if ($nombre === '') {
            $mensaje = 'El nombre de la empresa es obligatorio.';
        } else {
            if ($accion === 'crear') {
                $stmt = $pdo->prepare('INSERT INTO empresas (nombre, descripcion) VALUES (?, ?)');
                $stmt->execute([$nombre, $descripcion]);
            } elseif ($accion === 'actualizar') {
                $empresa_id = (int) ($_POST['empresa_id'] ?? 0);
                $stmt = $pdo->prepare('UPDATE empresas SET nombre = ?, descripcion = ? WHERE id = ?');
                $stmt->execute([$nombre, $descripcion, $empresa_id]);
            }
            header('Location: empresas.php');
            exit;
        }
    }
    if (isset($_GET['eliminar'])) {
        $emp_id = (int) $_GET['eliminar'];
        // Eliminar cascada (vehículos relacionados se eliminarán por clave foránea en MySQL)
        $stmt = $pdo->prepare('DELETE FROM empresas WHERE id = ?');
        $stmt->execute([$emp_id]);
        header('Location: empresas.php');
        exit;
    }
}

// Preparar datos para edición
$editar = false;
$empresaEditar = null;
if ($canEdit && isset($_GET['editar'])) {
    $idEdit = (int) $_GET['editar'];
    $stmt   = $pdo->prepare('SELECT * FROM empresas WHERE id = ?');
    $stmt->execute([$idEdit]);
    $empresaEditar = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($empresaEditar) {
        $editar = true;
    }
}

// Obtener lista de empresas para mostrar
$stmt = $pdo->query('SELECT id, nombre, descripcion FROM empresas ORDER BY nombre');
$empresas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Empresas de transporte</title>
    <!-- Metadatos SEO -->
    <meta name="description" content="Conoce las empresas aliadas del Terminal de Transporte, sus servicios y rutas disponibles.">
    <meta name="keywords" content="empresas de transporte, compañías de buses, rutas de transporte, terminal de transporte">
    <meta name="author" content="Terminal de Transporte">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="empresas.php">
    <meta property="og:title" content="Empresas de transporte - Terminal de Transporte">
    <meta property="og:description" content="Descubre nuestras empresas aliadas y los servicios que ofrecen a los viajeros.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="empresas.php">
    <meta property="og:image" content="../assets/img/logo_alianza.png">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Inclusión de metadatos SEO y seguridad -->
    <?php include __DIR__ . '/../core/meta.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../core/header.php'; ?>

<main class="container">
    <div class="page-content">
        <h1 class="page-title">Empresas Aliadas</h1>
        <?php if (!empty($mensaje ?? '')): ?>
            <div class="alert alert-error"><?php echo esc($mensaje); ?></div>
        <?php endif; ?>
        <!-- Sección de listado y logos de empresas -->
        <div class="section-content">
            <div class="empresas-grid">
                <!-- Lista de empresas -->
                <div class="empresas-list">
                    <h3>Lista de empresas aliadas</h3>
                    <?php if (!empty($empresas)): ?>
                        <ul>
                        <?php foreach ($empresas as $empresa): ?>
                            <li><?php echo esc($empresa['nombre']); ?></li>
                        <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p>No hay empresas registradas.</p>
                    <?php endif; ?>
                </div>
                <!-- Logos de empresas (estático) -->
                <div class="logos-container">
                    <div class="logo-empresa card">
                        <img src="../assets/img/logo_concorde.png" alt="Logo Concorde" style="max-width:150px;">
                        <p style="color: #666; margin-top: 10px;">Transporte intermunicipal de calidad</p>
                    </div>
                    <div class="logo-empresa card">
                        <img src="../assets/img/logo_rapido_duitama.png" alt="Logo Rápido Duitama" style="max-width:150px;">
                        <p style="color: #666; margin-top: 10px;">Rapidez y seguridad</p>
                    </div>
                    <div class="logo-empresa card" style="grid-column: 1/-1;">
                        <img src="../assets/img/logo_alianza.png" alt="Logo Expreso Alianza" style="max-width:180px;">
                        <p style="color: #666; margin-top: 10px;">Unidos por el mejor servicio de transporte</p>
                    </div>
                </div>
            </div>
        </div>
        <!-- Sección de beneficios de las alianzas -->
        <div class="section-content">
            <h2 style="color: #C41E3A; margin-bottom: 20px;">Beneficios de Nuestras Alianzas</h2>
            <div class="cards-grid">
                <div class="card">
                    <h3>🗺️ Rutas Compartidas</h3>
                    <p>Acceso a múltiples destinos a través de nuestras empresas aliadas.</p>
                </div>
                <div class="card">
                    <h3>🎫 Tiquetes Únicos</h3>
                    <p>Compra un solo tiquete para viajes que requieren conexiones entre diferentes empresas.</p>
                </div>
                <div class="card">
                    <h3>⏰ Horarios Coordinados</h3>
                    <p>Horarios sincronizados para garantizar conexiones eficientes.</p>
                </div>
                <div class="card">
                    <h3>📱 Sistema Integrado</h3>
                    <p>Plataforma única para consultar horarios, precios y disponibilidad.</p>
                </div>
                <div class="card">
                    <h3>🛡️ Garantía de Calidad</h3>
                    <p>Todas nuestras empresas aliadas cumplen altos estándares de servicio.</p>
                </div>
                <div class="card">
                    <h3>💰 Precios Competitivos</h3>
                    <p>Tarifas coordinadas y descuentos especiales en rutas conjuntas.</p>
                </div>
            </div>
        </div>
        <!-- Sección de cobertura regional -->
        <div class="section-content">
            <h2 style="color: #C41E3A; margin-bottom: 20px;">Cobertura Regional</h2>
            <div style="background: rgba(255,255,255,0.7); padding: 30px; border-radius: 15px;">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px;">
                    <div>
                        <h4 style="color: #C41E3A; margin-bottom: 10px;">📍 Cundinamarca</h4>
                        <ul style="color: #666; line-height: 2;">
                            <li>Bogotá - Zipaquirá</li>
                            <li>Chía - Cajicá</li>
                            <li>Gachancipá - Tocancipá</li>
                            <li>Nemocón - Suesca</li>
                        </ul>
                    </div>
                    <div>
                        <h4 style="color: #C41E3A; margin-bottom: 10px;">🏔️ Boyacá</h4>
                        <ul style="color: #666; line-height: 2;">
                            <li>Tunja - Duitama</li>
                            <li>Sogamoso - Nobsa</li>
                            <li>Paipa - Tibasosa</li>
                            <li>Villa de Leyva</li>
                        </ul>
                    </div>
                    <div>
                        <h4 style="color: #C41E3A; margin-bottom: 10px;">🌄 Región Norte</h4>
                        <ul style="color: #666; line-height: 2;">
                            <li>Barbosa - Vélez</li>
                            <li>Moniquirá - Arcabuco</li>
                            <li>Chiquinquirá - Ráquira</li>
                            <li>Santander del Sur</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
        <!-- Sección de formulario CRUD (solo para administradores y vendedores) -->
        <?php if ($canEdit): ?>
        <div class="section-content">
            <h3><?php echo $editar ? 'Editar empresa' : 'Agregar nueva empresa'; ?></h3>
            <form method="post" action="empresas.php">
                <?php if ($editar): ?>
                    <input type="hidden" name="accion" value="actualizar">
                    <input type="hidden" name="empresa_id" value="<?php echo (int)$empresaEditar['id']; ?>">
                <?php else: ?>
                    <input type="hidden" name="accion" value="crear">
                <?php endif; ?>
                <div class="form-group">
                    <label for="nombre">Nombre:</label>
                    <input type="text" name="nombre" id="nombre" value="<?php echo $editar ? esc($empresaEditar['nombre']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label for="descripcion">Descripción:</label>
                    <textarea name="descripcion" id="descripcion" rows="3"><?php echo $editar ? esc($empresaEditar['descripcion']) : ''; ?></textarea>
                </div>
                <div class="form-group" style="margin-top:20px;">
                    <button type="submit" class="btn"><?php echo $editar ? 'Actualizar' : 'Agregar'; ?></button>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/../core/footer.php'; ?>
</body>
</html>