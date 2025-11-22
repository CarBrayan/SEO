<?php
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/functions.php';

// Determinar permisos
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$userRole = $_SESSION['user_role'] ?? '';
$canEdit  = in_array($userRole, ['admin','vendedor']);

// Manejar acciones CRUD
if ($canEdit) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
        $accion  = $_POST['accion'];
        $ruta_id_form = (int) ($_POST['ruta_id'] ?? 0);
        $hora    = $_POST['hora_salida'] ?? '';
        if ($ruta_id_form <= 0 || $hora === '') {
            $mensaje = 'Todos los campos son obligatorios.';
        } else {
            if ($accion === 'crear') {
                $stmt = $pdo->prepare('INSERT INTO horarios (ruta_id, hora_salida) VALUES (?, ?)');
                $stmt->execute([$ruta_id_form, $hora]);
            } elseif ($accion === 'actualizar') {
                $horario_id = (int) ($_POST['horario_id'] ?? 0);
                $stmt = $pdo->prepare('UPDATE horarios SET ruta_id = ?, hora_salida = ? WHERE id = ?');
                $stmt->execute([$ruta_id_form, $hora, $horario_id]);
            }
            header('Location: horarios.php');
            exit;
        }
    }
    if (isset($_GET['eliminar'])) {
        $hid = (int) $_GET['eliminar'];
        $stmt = $pdo->prepare('DELETE FROM horarios WHERE id = ?');
        $stmt->execute([$hid]);
        header('Location: horarios.php');
        exit;
    }
}

// Si se solicita edición
$editar = false;
$horarioEditar = null;
if ($canEdit && isset($_GET['editar'])) {
    $hid = (int) $_GET['editar'];
    $stmt = $pdo->prepare('SELECT * FROM horarios WHERE id = ?');
    $stmt->execute([$hid]);
    $horarioEditar = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($horarioEditar) {
        $editar = true;
    }
}

// Obtener rutas para selector
$rutasDisponibles = $pdo->query('SELECT id, origen, destino, precio FROM rutas ORDER BY origen, destino')->fetchAll(PDO::FETCH_ASSOC);

// Construir arrays únicos de orígenes y destinos para el buscador
$origenes  = [];
$destinos = [];
foreach ($rutasDisponibles as $r) {
    if (!in_array($r['origen'], $origenes)) {
        $origenes[] = $r['origen'];
    }
    if (!in_array($r['destino'], $destinos)) {
        $destinos[] = $r['destino'];
    }
}

// Parámetros de búsqueda
$ruta_id   = isset($_GET['ruta_id']) ? (int) $_GET['ruta_id'] : 0;
$origenParam  = isset($_GET['origen']) && $_GET['origen'] !== '' ? trim($_GET['origen']) : '';
$destinoParam = isset($_GET['destino']) && $_GET['destino'] !== '' ? trim($_GET['destino']) : '';
$fechaParam   = $_GET['fecha'] ?? '';

$rutaInfo = null;

// Determinar consulta según filtros
if ($origenParam && $destinoParam) {
    // Filtrar por origen y destino
    $stmt = $pdo->prepare('SELECT h.id, h.hora_salida, r.id AS ruta_id, r.origen, r.destino, r.precio
                            FROM horarios h
                            JOIN rutas r ON h.ruta_id = r.id
                            WHERE r.origen = ? AND r.destino = ?
                            ORDER BY h.hora_salida');
    $stmt->execute([$origenParam, $destinoParam]);
    $horarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
} elseif ($ruta_id > 0) {
    // Filtrar por ID de ruta
    $stmtRuta = $pdo->prepare('SELECT id, origen, destino, precio FROM rutas WHERE id = ?');
    $stmtRuta->execute([$ruta_id]);
    $rutaInfo = $stmtRuta->fetch(PDO::FETCH_ASSOC);
    $stmtH = $pdo->prepare('SELECT h.id, h.hora_salida, r.id AS ruta_id, r.origen, r.destino, r.precio
                            FROM horarios h
                            JOIN rutas r ON h.ruta_id = r.id
                            WHERE r.id = ?
                            ORDER BY h.hora_salida');
    $stmtH->execute([$ruta_id]);
    $horarios = $stmtH->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Listar todos los horarios con información de ruta y precio
    $stmtAll = $pdo->query('SELECT h.id, h.hora_salida, r.id AS ruta_id, r.origen, r.destino, r.precio
                             FROM horarios h
                             JOIN rutas r ON h.ruta_id = r.id
                             ORDER BY r.origen, r.destino, h.hora_salida');
    $horarios = $stmtAll->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Horarios</title>
    <!-- Metadatos SEO -->
    <meta name="description" content="Consulta horarios de viajes y rutas en nuestro Terminal de Transporte.">
    <meta name="keywords" content="horarios de viaje, horarios de rutas, terminal de transporte">
    <meta name="author" content="Terminal de Transporte">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="horarios.php">
    <meta property="og:title" content="Horarios - Terminal de Transporte">
    <meta property="og:description" content="Conoce los horarios disponibles para cada ruta y planifica tu viaje.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="horarios.php">
    <meta property="og:image" content="../assets/img/reloj.png">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Inclusión de metadatos SEO y seguridad -->
    <?php include __DIR__ . '/../core/meta.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../core/header.php'; ?>

<main class="container">
    <div class="page-content">
        <h1 class="page-title">Consulta de Rutas y Horarios</h1>
        <!-- Buscador de horarios -->
        <div class="section-content">
            <h2 style="color: #C41E3A; margin-bottom: 20px;">Búsqueda rápida</h2>
            <form class="search-form" method="get" action="horarios.php">
                <div class="form-row">
                    <label for="origen">Origen</label>
                    <select name="origen" id="origen">
                        <option value="">Seleccione origen</option>
                        <?php foreach ($origenes as $orig): ?>
                            <option value="<?php echo esc($orig); ?>" <?php echo ($orig === $origenParam) ? 'selected' : ''; ?>><?php echo esc($orig); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label for="destino">Destino</label>
                    <select name="destino" id="destino">
                        <option value="">Seleccione destino</option>
                        <?php foreach ($destinos as $dest): ?>
                            <option value="<?php echo esc($dest); ?>" <?php echo ($dest === $destinoParam) ? 'selected' : ''; ?>><?php echo esc($dest); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-row">
                    <label for="fecha">Fecha de viaje</label>
                    <input type="date" name="fecha" id="fecha" value="<?php echo esc($fechaParam); ?>">
                </div>
                <button type="submit" class="btn">Buscar</button>
            </form>
        </div>

        <!-- Tabla de horarios -->
        <div class="section-content horarios-table">
            <?php if (!empty($horarios)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Ruta</th>
                            <th>Hora de salida</th>
                            <th>Precio (COP)</th>
                            <th>Reserva</th>
                            <?php if ($canEdit): ?><th>Acciones</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($horarios as $hor): ?>
                            <tr>
                                <td><?php echo esc($hor['origen'] . ' → ' . $hor['destino']); ?></td>
                                <td><?php echo esc(substr($hor['hora_salida'], 0, 5)); ?></td>
                                <td>$<?php echo number_format((float)$hor['precio'], 0, ',', '.'); ?></td>
                                <td>
                                    <a href="comprar.php?ruta_id=<?php echo (int)$hor['ruta_id']; ?>&hora=<?php echo urlencode(substr($hor['hora_salida'], 0, 5)); ?><?php echo ($fechaParam !== '') ? '&fecha=' . urlencode($fechaParam) : ''; ?>" class="btn">Reservar</a>
                                </td>
                                <?php if ($canEdit): ?>
                                    <td>
                                        <a href="horarios.php?editar=<?php echo (int)$hor['id']; ?>">Editar</a> |
                                        <a href="horarios.php?eliminar=<?php echo (int)$hor['id']; ?>" onclick="return confirm('¿Eliminar horario?');">Eliminar</a>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>No hay horarios que coincidan con la búsqueda.</p>
            <?php endif; ?>
        </div>

        <!-- Formulario de creación/edición de horarios (solo para roles con permisos) -->
        <?php if ($canEdit): ?>
            <div class="section-content">
                <h3><?php echo $editar ? 'Editar horario' : 'Agregar nuevo horario'; ?></h3>
                <form method="post" action="horarios.php">
                    <?php if ($editar): ?>
                        <input type="hidden" name="accion" value="actualizar">
                        <input type="hidden" name="horario_id" value="<?php echo (int)$horarioEditar['id']; ?>">
                    <?php else: ?>
                        <input type="hidden" name="accion" value="crear">
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="ruta_id">Ruta:</label>
                        <select name="ruta_id" id="ruta_id" required>
                            <option value="">Seleccione...</option>
                            <?php foreach ($rutasDisponibles as $r): ?>
                                <option value="<?php echo (int)$r['id']; ?>" <?php
                                    $selectedId = $editar ? (int)$horarioEditar['ruta_id'] : ($ruta_id ?: 0);
                                    echo ($selectedId == $r['id']) ? 'selected' : '';
                                ?>><?php echo esc($r['origen'] . ' → ' . $r['destino']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="hora_salida">Hora de salida:</label>
                        <input type="time" name="hora_salida" id="hora_salida" value="<?php echo $editar ? esc(substr($horarioEditar['hora_salida'], 0, 5)) : ''; ?>" required>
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