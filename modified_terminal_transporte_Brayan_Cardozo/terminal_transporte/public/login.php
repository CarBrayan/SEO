<?php
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/functions.php';

// Si el usuario ya inició sesión, redirigir al panel
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    if (login($email, $password)) {
        header('Location: dashboard.php');
        exit;
    } else {
        $error = 'Credenciales inválidas. Intenta nuevamente.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión</title>
    <!-- Metadatos SEO -->
    <meta name="description" content="Inicia sesión en el Terminal de Transporte para comprar o cotizar tus tiquetes de viaje.">
    <meta name="keywords" content="iniciar sesión, login, terminal de transporte, tiquetes de viaje">
    <meta name="author" content="Terminal de Transporte">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="login.php">
    <meta property="og:title" content="Iniciar sesión - Terminal de Transporte">
    <meta property="og:description" content="Accede a tu cuenta en el portal para gestionar tus viajes y comprar tiquetes en línea.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="login.php">
    <meta property="og:image" content="../assets/img/terminal_bus1.png">
    <meta name="twitter:card" content="summary_large_image">
    <!-- Hoja de estilos actualizada -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Inclusión de metadatos SEO y seguridad -->
    <?php include __DIR__ . '/../core/meta.php'; ?>
</head>
<body>
    <!-- Wrapper para centrar el formulario en pantalla completa con un fondo degradado azul -->
    <div class="login-wrapper" style="min-height:100vh; display:flex; align-items:center; justify-content:center; background: var(--gradient-red);">
        <div class="login-card">
            <h2>Iniciar sesión</h2>
            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo esc($error); ?></div>
            <?php endif; ?>
            <form method="post">
                <div class="form-group">
                    <label for="email">Correo electrónico</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password">
                </div>
                <div style="text-align:center; margin-top:20px;">
                    <button type="submit" class="btn">Entrar</button>
                </div>
            </form>
            <div class="extra-credentials">
                <p>Usuario administrador de ejemplo:</p>
                <p><strong>Email:</strong> admin@demo.com</p>
                <p><strong>Contraseña:</strong> 123456</p>
            </div>
            <div class="register-link">
                <p>¿No tienes una cuenta? <a href="registro.php">Regístrate aquí</a></p>
            </div>
        </div>
    </div>
    <!-- Pie de página simple para la página de inicio de sesión -->
    <footer class="footer" style="text-align:center; padding: 1rem 0; background: var(--color-bg-primary); color: var(--color-text-secondary);">
        <p>&copy; <?php echo date('Y'); ?> Terminal de Transporte</p>
    </footer>
</body>
</html>