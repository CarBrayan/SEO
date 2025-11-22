<?php
require_once __DIR__ . '/../core/auth.php';
// Cerrar la sesión y redirigir a la página principal
logout();
header('Location: index.php');
exit;