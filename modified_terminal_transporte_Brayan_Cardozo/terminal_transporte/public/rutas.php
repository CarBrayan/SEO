<?php
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/functions.php';

// Obtener rol del usuario para determinar permisos
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$userRole = $_SESSION['user_role'] ?? '';
$canEdit  = in_array($userRole, ['admin','vendedor']);

// Manejar acciones CRUD
if ($canEdit) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
        $accion  = $_POST['accion'];
        $origen  = trim($_POST['origen'] ?? '');
        $destino = trim($_POST['destino'] ?? '');
        $precio  = isset($_POST['precio']) ? (float) $_POST['precio'] : 0.0;
        if ($origen === '' || $destino === '' || $precio <= 0) {
            $mensaje = 'Todos los campos (origen, destino, precio) son obligatorios y válidos.';
        } else {
            if ($accion === 'crear') {
                $stmt = $pdo->prepare('INSERT INTO rutas (origen, destino, precio) VALUES (?,?,?)');
                $stmt->execute([$origen, $destino, $precio]);
            } elseif ($accion === 'actualizar') {
                $ruta_id = (int) ($_POST['ruta_id'] ?? 0);
                $stmt = $pdo->prepare('UPDATE rutas SET origen = ?, destino = ?, precio = ? WHERE id = ?');
                $stmt->execute([$origen, $destino, $precio, $ruta_id]);
            }
            header('Location: rutas.php');
            exit;
        }
    }
    if (isset($_GET['eliminar'])) {
        $rid = (int) $_GET['eliminar'];
        $stmt = $pdo->prepare('DELETE FROM rutas WHERE id = ?');
        $stmt->execute([$rid]);
        header('Location: rutas.php');
        exit;
    }
}

// Preparar edición
$editar = false;
$rutaEditar = null;
if ($canEdit && isset($_GET['editar'])) {
    $rid = (int) $_GET['editar'];
    $stmt = $pdo->prepare('SELECT * FROM rutas WHERE id = ?');
    $stmt->execute([$rid]);
    $rutaEditar = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($rutaEditar) {
        $editar = true;
    }
}

// Obtener todas las rutas
$stmt  = $pdo->query('SELECT id, origen, destino, precio FROM rutas ORDER BY origen, destino');
$rutas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rutas disponibles</title>
    <!-- Metadatos SEO -->
    <meta name="description" content="Encuentra rutas de transporte disponibles, con información de origen, destino y precios en el Terminal de Transporte.">
    <meta name="keywords" content="rutas de transporte, rutas disponibles, terminal de transporte, viajes en bus, precios de rutas">
    <meta name="author" content="Terminal de Transporte">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="rutas.php">
    <meta property="og:title" content="Rutas disponibles - Terminal de Transporte">
    <meta property="og:description" content="Consulta las rutas de transporte disponibles, sus orígenes, destinos y tarifas.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="rutas.php">
    <meta property="og:image" content="../assets/img/mapa.png">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Inclusión de metadatos SEO y seguridad -->
    <?php include __DIR__ . '/../core/meta.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../core/header.php'; ?>

<main class="container">
    <div class="page-content">
        <h1 class="page-title">Rutas disponibles</h1>
        <!-- Mostrar listado de rutas en tarjetas -->
        <?php if (!empty($rutas)): ?>
            <div class="cards-grid rutas-grid">
                <?php
                // Definir un conjunto de imágenes para las tarjetas de rutas.
                $imagenes = [
                    'mapa.png',
                    'duracion.png',
                    'rutas_compartidas.png',
                    'disponibilidad.png',
                    'vehiculo.png'
                ];
                $imgCount = count($imagenes);
                $idx = 0;
                foreach ($rutas as $ruta):
                    // Seleccionar una imagen de forma cíclica
                    $img   = $imagenes[$idx % $imgCount];
                    $idx++;
                ?>
                    <div class="card route-card">
                        <!-- Se corrige la ruta de las imágenes para utilizar la carpeta de assets -->
                        <img src="../assets/img/<?php echo $img; ?>" alt="<?php echo 'Ilustración de la ruta ' . esc($ruta['origen']) . ' a ' . esc($ruta['destino']); ?>" class="route-img">
                        <h3>Ruta <?php echo esc($ruta['origen']); ?> → <?php echo esc($ruta['destino']); ?></h3>
                        <p><strong>Origen:</strong> <?php echo esc($ruta['origen']); ?></p>
                        <p><strong>Destino:</strong> <?php echo esc($ruta['destino']); ?></p>
                        <p><strong>Precio:</strong> $<?php echo number_format((float)$ruta['precio'], 0, ',', '.'); ?></p>
                        <a href="horarios.php?ruta_id=<?php echo (int)$ruta['id']; ?>" class="btn">Ver horarios</a>
                        <?php if ($canEdit): ?>
                            <div class="admin-actions">
                                <a href="rutas.php?editar=<?php echo (int)$ruta['id']; ?>">Editar</a> |
                                <a href="rutas.php?eliminar=<?php echo (int)$ruta['id']; ?>" onclick="return confirm('¿Desea eliminar esta ruta?');">Eliminar</a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>No se encontraron rutas.</p>
        <?php endif; ?>
        <!-- Formulario de creación/edición de rutas (solo para roles con permisos) -->
        <?php if ($canEdit): ?>
            <div class="section-content">
                <h3><?php echo $editar ? 'Editar ruta' : 'Agregar nueva ruta'; ?></h3>
                <form method="post" action="rutas.php">
                    <?php if ($editar): ?>
                        <input type="hidden" name="accion" value="actualizar">
                        <input type="hidden" name="ruta_id" value="<?php echo (int)$rutaEditar['id']; ?>">
                    <?php else: ?>
                        <input type="hidden" name="accion" value="crear">
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="origen">Origen:</label>
                        <input type="text" name="origen" id="origen" value="<?php echo $editar ? esc($rutaEditar['origen']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="destino">Destino:</label>
                        <input type="text" name="destino" id="destino" value="<?php echo $editar ? esc($rutaEditar['destino']) : ''; ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="precio">Precio:</label>
                        <input type="number" name="precio" id="precio" step="0.01" value="<?php echo $editar ? (float)$rutaEditar['precio'] : ''; ?>" required>
                    </div>
                    <div class="form-group" style="margin-top:20px;">
                        <button type="submit" class="btn"><?php echo $editar ? 'Actualizar' : 'Agregar'; ?></button>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <!-- Mapa interactivo de la ubicación del Terminal del Norte en Bogotá -->
        <div class="section-content">
            <h2 style="color: #C41E3A; margin-bottom: 20px;">Ubicación Terminal del Norte (Bogotá)</h2>
            <div class="map-container">
                <iframe src="https://www.openstreetmap.org/export/embed.html?bbox=-74.10563,4.71205,-74.10163,4.71405&amp;layer=mapnik&amp;marker=4.71305,-74.10363" style="width:100%; height:450px; border:0;" allowfullscreen="" loading="lazy"></iframe>
                <small><a href="https://www.openstreetmap.org/?mlat=4.71305&amp;mlon=-74.10363#map=18/4.71305/-74.10363" target="_blank" rel="noopener">Ver mapa más grande</a></small>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../core/footer.php'; ?>
</body>
</html>