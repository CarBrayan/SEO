<?php
// Iniciar sesión si no se ha iniciado
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<header class="header" role="banner">
    <div class="container nav-menu">
        <a href="index.php" class="logo">Terminal&nbsp;de&nbsp;Transporte</a>
        <nav class="nav-links" role="navigation" aria-label="Navegación principal">
            <?php
            // Determinar página actual para marcar enlace activo
            $currentPage = basename($_SERVER['PHP_SELF']);
            $role = $_SESSION['user_role'] ?? null;
            ?>
            <a href="index.php" class="<?php echo ($currentPage === 'index.php') ? 'active' : ''; ?>">Inicio</a>
            <a href="empresas.php" class="<?php echo ($currentPage === 'empresas.php') ? 'active' : ''; ?>">Empresas</a>
            <a href="rutas.php" class="<?php echo ($currentPage === 'rutas.php') ? 'active' : ''; ?>">Rutas</a>
            <a href="horarios.php" class="<?php echo ($currentPage === 'horarios.php') ? 'active' : ''; ?>">Horarios</a>
            <a href="cotizar.php" class="<?php echo ($currentPage === 'cotizar.php') ? 'active' : ''; ?>">Cotizar</a>
            <a href="comprar.php" class="<?php echo ($currentPage === 'comprar.php') ? 'active' : ''; ?>">Comprar</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if (in_array($role, ['admin','vendedor'])): ?>
                    <a href="vehiculos.php" class="<?php echo ($currentPage === 'vehiculos.php') ? 'active' : ''; ?>">Vehículos</a>
                <?php endif; ?>
                <a href="dashboard.php" class="<?php echo ($currentPage === 'dashboard.php') ? 'active' : ''; ?>">Panel</a>
                <a href="logout.php">Cerrar sesión</a>
            <?php else: ?>
                <a href="login.php" class="<?php echo ($currentPage === 'login.php') ? 'active' : ''; ?>">Iniciar sesión</a>
            <?php endif; ?>
        </nav>

        <!-- Conmutador de idioma para mostrar enlaces ES/EN -->
        <div class="language-switcher">
            <?php
            $currentFile = basename($_SERVER['PHP_SELF']);
            $currentLang = $_GET['lang'] ?? 'es';
            ?>
            <a href="<?php echo htmlspecialchars($currentFile); ?>?lang=es" <?php echo ($currentLang === 'es') ? 'class="active"' : ''; ?>>ES</a>
            <span>|</span>
            <a href="<?php echo htmlspecialchars($currentFile); ?>?lang=en" <?php echo ($currentLang === 'en') ? 'class="active"' : ''; ?>>EN</a>
        </div>
    </div>
</header>