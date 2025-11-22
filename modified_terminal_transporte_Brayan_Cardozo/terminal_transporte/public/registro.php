<?php
// Página de registro de nuevos usuarios (clientes)
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/functions.php';

// Si el usuario ya inició sesión, redirigir a la página principal
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

// Variables para mensajes
$error   = '';
$mensaje = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre           = trim($_POST['nombre'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    // Validar campos
    if ($nombre === '' || $email === '' || $password === '' || $confirm_password === '') {
        $error = 'Todos los campos son obligatorios.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo electrónico no es válido.';
    } elseif ($password !== $confirm_password) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        // Verificar si el correo ya está registrado
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'El correo ya está registrado. Inicie sesión o utilice otro correo.';
        } else {
            // Insertar nuevo usuario con rol "cliente" y password MD5 (consistente con el resto del sistema)
            $stmtIns = $pdo->prepare('INSERT INTO usuarios (nombre, email, password, rol) VALUES (?,?,MD5(?), "cliente")');
            if ($stmtIns->execute([$nombre, $email, $password])) {
                // Iniciar sesión automáticamente después de registrarse
                login($email, $password);
                // Redirigir al inicio
                header('Location: index.php');
                exit;
            } else {
                $error = 'Ocurrió un error al crear la cuenta. Intente nuevamente.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro de usuario</title>
    <!-- Metadatos SEO -->
    <meta name="description" content="Regístrate gratis en el sistema del Terminal de Transporte y gestiona tus viajes.">
    <meta name="keywords" content="registro, crear cuenta, terminal de transporte, tiquetes de viaje, viajes en bus">
    <meta name="author" content="Terminal de Transporte">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="registro.php">
    <meta property="og:title" content="Registro de usuario - Terminal de Transporte">
    <meta property="og:description" content="Crea tu cuenta para cotizar y comprar tiquetes de viaje en línea de forma segura.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="registro.php">
    <meta property="og:image" content="../assets/img/terminal_bus1.png">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Inclusión de metadatos SEO y seguridad -->
    <?php include __DIR__ . '/../core/meta.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../core/header.php'; ?>

<main class="page-content login-container">
    <div class="login-card">
        <h2>Registro de nuevo usuario</h2>
        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo esc($error); ?></div>
        <?php elseif (!empty($mensaje)): ?>
            <div class="alert alert-success"><?php echo esc($mensaje); ?></div>
        <?php endif; ?>
        <form method="post" action="registro.php">
            <div class="form-group">
                <label for="nombre">Nombre completo</label>
                <input type="text" id="nombre" name="nombre" value="<?php echo esc($nombre ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Correo electrónico</label>
                <input type="email" id="email" name="email" value="<?php echo esc($email ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="password">Contraseña</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirmar contraseña</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <div style="text-align:center; margin-top:20px;">
                <button type="submit" class="btn">Crear cuenta</button>
            </div>
        </form>
        <div class="register-link">
            <p>¿Ya tienes una cuenta? <a href="login.php">Inicia sesión aquí</a></p>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../core/footer.php'; ?>
</body>
</html>