<?php
/**
 * Funciones de autenticación y gestión de sesiones.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';

/**
 * Intenta iniciar sesión con las credenciales proporcionadas.
 *
 * @param string $email    Correo electrónico del usuario
 * @param string $password Contraseña del usuario
 * @return bool            True si la autenticación es exitosa
 */
function login(string $email, string $password): bool {
    global $pdo;
    // Comprobar que existan el email y la contraseña
    $stmt = $pdo->prepare("SELECT id, rol FROM usuarios WHERE email = ? AND password = MD5(?) LIMIT 1");
    $stmt->execute([$email, $password]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $_SESSION['user_id']  = (int) $user['id'];
        $_SESSION['user_role'] = $user['rol'];
        return true;
    }
    return false;
}

/**
 * Verifica que el usuario esté autenticado. Si no, redirige a la página de inicio de sesión.
 *
 * @param string|null $role Rol requerido para acceder a la página (opcional)
 */
function require_login(?string $role = null): void {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
    if ($role && (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== $role)) {
        // Si el rol no coincide, redirigir a la página principal
        header('Location: index.php');
        exit;
    }
}

/**
 * Finaliza la sesión actual
 */
function logout(): void {
    // Eliminar todas las variables de sesión
    $_SESSION = [];
    // Destruir la sesión
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
?>