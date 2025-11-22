<?php
// Página de recibo de compra: muestra detalles de una compra realizada
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/functions.php';

// Solo usuarios autenticados pueden ver el recibo
require_login();

// Obtener el ID de la compra desde la URL
$compraId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Consultar la información de la compra, la ruta y el usuario
$stmt = $pdo->prepare('SELECT c.*, r.origen, r.destino, r.precio AS precio_unitario, u.nombre AS usuario_nombre, u.email AS usuario_email FROM compras c JOIN rutas r ON c.ruta_id = r.id JOIN usuarios u ON c.usuario_id = u.id WHERE c.id = ?');
$stmt->execute([$compraId]);
$compra = $stmt->fetch(PDO::FETCH_ASSOC);

// Verificar que la compra exista y que el usuario tenga permiso para verla
if (!$compra) {
    die('Compra no encontrada.');
}
// Solo el dueño de la compra o un admin/vendedor puede ver el recibo
if ($compra['usuario_id'] != $_SESSION['user_id'] && !in_array($_SESSION['user_role'], ['admin','vendedor'])) {
    die('No tiene permiso para ver este recibo.');
}

// Formatear valores para presentación
$precioUnitario = number_format((float)$compra['precio_unitario'], 0, ',', '.');
$totalPagado    = number_format((float)$compra['total'], 0, ',', '.');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recibo de compra</title>
    <!-- Metadatos SEO (noindex porque es contenido personal) -->
    <meta name="description" content="Consulta y descarga el recibo de tu compra de tiquetes de viaje en el Terminal de Transporte.">
    <meta name="keywords" content="recibo de compra, comprobante de pago, tiquetes de viaje, terminal de transporte">
    <meta name="author" content="Terminal de Transporte">
    <meta name="robots" content="noindex, nofollow">
    <link rel="canonical" href="recibo.php">
    <meta property="og:title" content="Recibo de compra - Terminal de Transporte">
    <meta property="og:description" content="Detalles de la compra de tu tiquete de viaje, incluyendo ruta, horarios y métodos de pago.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="recibo.php">
    <meta property="og:image" content="../assets/img/tiquetes.png">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Inclusión de metadatos SEO y seguridad -->
    <?php include __DIR__ . '/../core/meta.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../core/header.php'; ?>

<main class="page-content">
    <div class="recibo-container">
        <h2>Recibo de compra</h2>
        <div class="recibo-details">
            <p><strong>Número de recibo:</strong> <?php echo (int) $compra['id']; ?></p>
            <p><strong>Nombre del cliente:</strong> <?php echo esc($compra['usuario_nombre']); ?></p>
            <p><strong>Correo del cliente:</strong> <?php echo esc($compra['usuario_email']); ?></p>
            <p><strong>Ruta:</strong> <?php echo esc($compra['origen'] . ' → ' . $compra['destino']); ?></p>
            <p><strong>Fecha de viaje:</strong> <?php echo esc($compra['fecha']); ?></p>
            <p><strong>Hora de salida:</strong> <?php echo esc(substr($compra['hora_salida'], 0, 5)); ?></p>
            <p><strong>Cantidad de personas:</strong> <?php echo (int) $compra['cantidad_personas']; ?></p>
            <p><strong>Precio unitario:</strong> <?php echo $precioUnitario; ?> COP</p>
            <p><strong>Total pagado:</strong> <?php echo $totalPagado; ?> COP</p>
            <p><strong>Método de pago:</strong> <?php echo esc($compra['metodo_pago']); ?></p>
            <p><strong>Fecha de compra:</strong> <?php echo esc($compra['fecha_registro']); ?></p>
        </div>
        <div class="print-btn">
            <a href="#" class="btn" onclick="window.print(); return false;">Imprimir recibo</a>
        </div>
        <div class="print-btn" style="margin-top: 10px;">
            <a href="index.php" class="btn">Volver al inicio</a>
        </div>
    </div>
</main>

<?php include __DIR__ . '/../core/footer.php'; ?>
</body>
</html>