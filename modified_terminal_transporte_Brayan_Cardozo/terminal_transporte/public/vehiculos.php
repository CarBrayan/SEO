<?php
// Gestión de vehículos.
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/functions.php';

// Solo usuarios autenticados pueden acceder
require_login();

$userRole = $_SESSION['user_role'] ?? '';
$canEdit  = in_array($userRole, ['admin','vendedor']);

// Obtener lista de empresas para selector
$empresas = $pdo->query('SELECT id, nombre FROM empresas ORDER BY nombre')->fetchAll(PDO::FETCH_ASSOC);

// Gestionar acciones CRUD si el usuario tiene permisos
if ($canEdit) {
    // Agregar nuevo vehículo
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
        $accion     = $_POST['accion'];
        $empresa_id = (int) ($_POST['empresa_id'] ?? 0);
        $tipo       = trim($_POST['tipo'] ?? '');
        $capacidad  = (int) ($_POST['capacidad'] ?? 0);
        $placa      = trim($_POST['placa'] ?? '');
        if ($empresa_id <= 0 || $capacidad <= 0 || $tipo === '') {
            $mensaje = 'Todos los campos (empresa, tipo, capacidad) son obligatorios.';
        } else {
            if ($accion === 'crear') {
                $stmt = $pdo->prepare('INSERT INTO vehiculos (empresa_id, tipo, capacidad, placa) VALUES (?,?,?,?)');
                $stmt->execute([$empresa_id, $tipo, $capacidad, $placa]);
                $mensaje = 'Vehículo agregado correctamente.';
            } elseif ($accion === 'actualizar') {
                $vehiculo_id = (int) ($_POST['vehiculo_id'] ?? 0);
                $stmt = $pdo->prepare('UPDATE vehiculos SET empresa_id = ?, tipo = ?, capacidad = ?, placa = ? WHERE id = ?');
                $stmt->execute([$empresa_id, $tipo, $capacidad, $placa, $vehiculo_id]);
                $mensaje = 'Vehículo actualizado correctamente.';
            }
            // Redirigir para evitar reenvío de formulario
            header('Location: vehiculos.php');
            exit;
        }
    }
    // Eliminar vehículo
    if (isset($_GET['eliminar'])) {
        $vehiculo_id = (int) $_GET['eliminar'];
        $stmt = $pdo->prepare('DELETE FROM vehiculos WHERE id = ?');
        $stmt->execute([$vehiculo_id]);
        header('Location: vehiculos.php');
        exit;
    }
}

// Preparar variables para formulario de edición
$editar = false;
$vehiculoEditar = null;
if ($canEdit && isset($_GET['editar'])) {
    $idEdit = (int) $_GET['editar'];
    $stmt   = $pdo->prepare('SELECT * FROM vehiculos WHERE id = ?');
    $stmt->execute([$idEdit]);
    $vehiculoEditar = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($vehiculoEditar) {
        $editar = true;
    }
}

// Obtener listado de vehículos para mostrar
$query = 'SELECT v.id, v.tipo, v.capacidad, v.placa, e.nombre AS empresa FROM vehiculos v JOIN empresas e ON v.empresa_id = e.id ORDER BY e.nombre, v.tipo';
$vehiculos = $pdo->query($query)->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de vehículos</title>
    <!-- Metadatos SEO (noindex para secciones administrativas) -->
    <meta name="description" content="Gestione la flota de vehículos de las empresas de transporte asociadas al Terminal de Transporte.">
    <meta name="keywords" content="gestión de vehículos, flota de buses, administración de vehículos, terminal de transporte">
    <meta name="author" content="Terminal de Transporte">
    <meta name="robots" content="noindex, nofollow">
    <link rel="canonical" href="vehiculos.php">
    <meta property="og:title" content="Gestión de vehículos - Terminal de Transporte">
    <meta property="og:description" content="Área administrativa para dar de alta, modificar y eliminar vehículos registrados en el portal.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="vehiculos.php">
    <meta property="og:image" content="../assets/img/vehiculo.png">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Inclusión de metadatos SEO y seguridad -->
    <?php include __DIR__ . '/../core/meta.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../core/header.php'; ?>

<main class="page-content">
    <h1 class="page-title">Gestión de vehículos</h1>
    <!-- Mostrar mensaje si existe (error o éxito) -->
    <?php if (!empty($mensaje ?? '')): ?>
        <div class="alert alert-error"><?php echo esc($mensaje); ?></div>
    <?php endif; ?>

    <!-- Sección listado de vehículos -->
    <div class="section-content horarios-table">
        <h3>Vehículos registrados</h3>
        <?php if (!empty($vehiculos)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Empresa</th>
                        <th>Tipo</th>
                        <th>Capacidad</th>
                        <th>Placa</th>
                        <?php if ($canEdit): ?><th>Acciones</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vehiculos as $vehiculo): ?>
                        <tr>
                            <td><?php echo esc($vehiculo['empresa']); ?></td>
                            <td><?php echo esc($vehiculo['tipo']); ?></td>
                            <td><?php echo (int) $vehiculo['capacidad']; ?></td>
                            <td><?php echo esc($vehiculo['placa']); ?></td>
                            <?php if ($canEdit): ?>
                                <td>
                                    <a href="vehiculos.php?editar=<?php echo (int) $vehiculo['id']; ?>">Editar</a> |
                                    <a href="vehiculos.php?eliminar=<?php echo (int) $vehiculo['id']; ?>" onclick="return confirm('¿Está seguro de eliminar este vehículo?');">Eliminar</a>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No se encontraron vehículos registrados.</p>
        <?php endif; ?>
    </div>

    <!-- Sección formulario de creación/edición -->
    <?php if ($canEdit): ?>
        <div class="section-content">
            <h3><?php echo $editar ? 'Editar vehículo' : 'Agregar nuevo vehículo'; ?></h3>
            <form method="post" action="vehiculos.php">
                <?php if ($editar): ?>
                    <input type="hidden" name="accion" value="actualizar">
                    <input type="hidden" name="vehiculo_id" value="<?php echo (int) $vehiculoEditar['id']; ?>">
                <?php else: ?>
                    <input type="hidden" name="accion" value="crear">
                <?php endif; ?>
                <div class="form-group">
                    <label for="empresa_id">Empresa:</label>
                    <select name="empresa_id" id="empresa_id" required>
                        <option value="">Seleccione...</option>
                        <?php foreach ($empresas as $emp): ?>
                            <option value="<?php echo (int) $emp['id']; ?>"
                                <?php
                                $selectedId = $editar ? (int) $vehiculoEditar['empresa_id'] : 0;
                                echo ($selectedId == $emp['id']) ? 'selected' : '';
                                ?>>
                                <?php echo esc($emp['nombre']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="tipo">Tipo de vehículo:</label>
                    <input type="text" name="tipo" id="tipo" value="<?php echo $editar ? esc($vehiculoEditar['tipo']) : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label for="capacidad">Capacidad:</label>
                    <input type="number" name="capacidad" id="capacidad" min="1" value="<?php echo $editar ? (int) $vehiculoEditar['capacidad'] : ''; ?>" required>
                </div>
                <div class="form-group">
                    <label for="placa">Placa:</label>
                    <input type="text" name="placa" id="placa" value="<?php echo $editar ? esc($vehiculoEditar['placa']) : ''; ?>">
                </div>
                <div class="form-group" style="margin-top:20px;">
                    <button type="submit" class="btn"><?php echo $editar ? 'Actualizar' : 'Agregar'; ?></button>
                </div>
            </form>
        </div>
    <?php else: ?>
        <div class="section-content">
            <p>No tiene permisos para modificar los vehículos.</p>
        </div>
    <?php endif; ?>
</main>

<?php include __DIR__ . '/../core/footer.php'; ?>
</body>
</html>