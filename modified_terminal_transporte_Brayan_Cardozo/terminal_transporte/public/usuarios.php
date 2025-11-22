<?php
// Gestión de usuarios - Solo para administradores
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/functions.php';

// Solo administradores pueden gestionar usuarios
require_login();
if ($_SESSION['user_role'] !== 'admin') {
    header('Location: dashboard.php');
    exit;
}

$mensaje = '';
$error = '';

// Procesar acciones CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    
    if ($accion === 'crear') {
        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $rol = $_POST['rol'] ?? 'cliente';
        
        if (empty($nombre) || empty($email) || empty($password)) {
            $error = 'Todos los campos son obligatorios.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'El email no es válido.';
        } else {
            // Verificar si el email ya existe
            $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'El email ya está registrado.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO usuarios (nombre, email, password, rol) VALUES (?, ?, MD5(?), ?)');
                if ($stmt->execute([$nombre, $email, $password, $rol])) {
                    $mensaje = 'Usuario creado exitosamente.';
                } else {
                    $error = 'Error al crear el usuario.';
                }
            }
        }
    } elseif ($accion === 'actualizar') {
        $id = (int) ($_POST['usuario_id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $rol = $_POST['rol'] ?? 'cliente';
        $password = $_POST['password'] ?? '';
        
        if (empty($nombre) || empty($email)) {
            $error = 'Nombre y email son obligatorios.';
        } else {
            // Si se proporciona nueva contraseña, actualizarla
            if (!empty($password)) {
                $stmt = $pdo->prepare('UPDATE usuarios SET nombre = ?, email = ?, password = MD5(?), rol = ? WHERE id = ?');
                $stmt->execute([$nombre, $email, $password, $rol, $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE usuarios SET nombre = ?, email = ?, rol = ? WHERE id = ?');
                $stmt->execute([$nombre, $email, $rol, $id]);
            }
            $mensaje = 'Usuario actualizado exitosamente.';
        }
    }
}

// Eliminar usuario
if (isset($_GET['eliminar'])) {
    $id = (int) $_GET['eliminar'];
    // No permitir eliminar el propio usuario
    if ($id != $_SESSION['user_id']) {
        $stmt = $pdo->prepare('DELETE FROM usuarios WHERE id = ?');
        $stmt->execute([$id]);
        $mensaje = 'Usuario eliminado exitosamente.';
    } else {
        $error = 'No puedes eliminar tu propio usuario.';
    }
}

// Obtener usuario para editar
$editar = false;
$usuarioEditar = null;
if (isset($_GET['editar'])) {
    $id = (int) $_GET['editar'];
    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id = ?');
    $stmt->execute([$id]);
    $usuarioEditar = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($usuarioEditar) {
        $editar = true;
    }
}

// Obtener todos los usuarios
$stmt = $pdo->query('SELECT id, nombre, email, rol FROM usuarios ORDER BY nombre');
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios</title>
    <!-- Metadatos SEO (noindex porque es un área administrativa) -->
    <meta name="description" content="Administración de usuarios del sistema del Terminal de Transporte.">
    <meta name="keywords" content="gestión de usuarios, administración de usuarios, terminal de transporte">
    <meta name="author" content="Terminal de Transporte">
    <meta name="robots" content="noindex, nofollow">
    <link rel="canonical" href="usuarios.php">
    <meta property="og:title" content="Gestión de Usuarios - Terminal de Transporte">
    <meta property="og:description" content="Sección administrativa para el manejo de los usuarios registrados en el portal.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="usuarios.php">
    <meta property="og:image" content="../assets/img/terminal_bus1.png">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Inclusión de metadatos SEO y seguridad -->
    <?php include __DIR__ . '/../core/meta.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../core/header.php'; ?>

<main class="page-content">
    <h1 class="page-title">Gestión de Usuarios</h1>
    
    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?php echo esc($error); ?></div>
    <?php endif; ?>
    
    <?php if (!empty($mensaje)): ?>
        <div class="alert alert-success"><?php echo esc($mensaje); ?></div>
    <?php endif; ?>
    
    <!-- Formulario de creación/edición -->
    <div class="section-content">
        <h3><?php echo $editar ? 'Editar Usuario' : 'Crear Nuevo Usuario'; ?></h3>
        <form method="post" action="usuarios.php">
            <?php if ($editar): ?>
                <input type="hidden" name="accion" value="actualizar">
                <input type="hidden" name="usuario_id" value="<?php echo $usuarioEditar['id']; ?>">
            <?php else: ?>
                <input type="hidden" name="accion" value="crear">
            <?php endif; ?>
            
            <div class="form-group">
                <label for="nombre">Nombre completo:</label>
                <input type="text" name="nombre" id="nombre" 
                       value="<?php echo $editar ? esc($usuarioEditar['nombre']) : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" name="email" id="email" 
                       value="<?php echo $editar ? esc($usuarioEditar['email']) : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña<?php echo $editar ? ' (dejar en blanco para no cambiar)' : ''; ?>:</label>
                <input type="password" name="password" id="password" <?php echo !$editar ? 'required' : ''; ?>>
            </div>
            
            <div class="form-group">
                <label for="rol">Rol:</label>
                <select name="rol" id="rol" required>
                    <option value="cliente" <?php echo ($editar && $usuarioEditar['rol'] === 'cliente') ? 'selected' : ''; ?>>Cliente</option>
                    <option value="vendedor" <?php echo ($editar && $usuarioEditar['rol'] === 'vendedor') ? 'selected' : ''; ?>>Vendedor</option>
                    <option value="admin" <?php echo ($editar && $usuarioEditar['rol'] === 'admin') ? 'selected' : ''; ?>>Administrador</option>
                </select>
            </div>
            
            <div class="form-group" style="margin-top:20px;">
                <button type="submit" class="btn"><?php echo $editar ? 'Actualizar Usuario' : 'Crear Usuario'; ?></button>
                <?php if ($editar): ?>
                    <a href="usuarios.php" class="btn btn-secondary" style="margin-left:10px;">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <!-- Lista de usuarios -->
    <div class="section-content horarios-table">
        <h3>Usuarios Registrados (<?php echo count($usuarios); ?>)</h3>
        <?php if (!empty($usuarios)): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Email</th>
                        <th>Rol</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $usuario): ?>
                        <tr>
                            <td>#<?php echo $usuario['id']; ?></td>
                            <td><?php echo esc($usuario['nombre']); ?></td>
                            <td><?php echo esc($usuario['email']); ?></td>
                            <td>
                                <span class="badge badge-<?php echo $usuario['rol']; ?>">
                                    <?php echo ucfirst($usuario['rol']); ?>
                                </span>
                            </td>
                            <td>
                                <a href="usuarios.php?editar=<?php echo $usuario['id']; ?>" class="btn-small">Editar</a>
                                <?php if ($usuario['id'] != $_SESSION['user_id']): ?>
                                    <a href="usuarios.php?eliminar=<?php echo $usuario['id']; ?>" 
                                       class="btn-small btn-danger" 
                                       onclick="return confirm('¿Está seguro de eliminar este usuario?');">Eliminar</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>No hay usuarios registrados.</p>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/../core/footer.php'; ?>

<style>
.badge {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    text-transform: uppercase;
}

.badge-admin {
    background: rgba(196, 30, 58, 0.1);
    color: #C41E3A;
}

.badge-vendedor {
    background: rgba(255, 165, 0, 0.1);
    color: #FFA500;
}

.badge-cliente {
    background: rgba(23, 162, 184, 0.1);
    color: #17a2b8;
}

.btn-small {
    display: inline-block;
    padding: 6px 12px;
    background: #C41E3A;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-size: 13px;
    margin-right: 5px;
    transition: all 0.3s ease;
}

.btn-small:hover {
    background: #A01729;
}

.btn-danger {
    background: #dc3545;
}

.btn-danger:hover {
    background: #c82333;
}
</style>
</body>
</html>