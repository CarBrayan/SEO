<?php
// Página de cotización de tiquetes.
// Permite al usuario calcular el costo total de un viaje según la ruta y la cantidad de pasajeros.
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/functions.php';

// El usuario debe iniciar sesión para cotizar. Cualquier rol puede acceder (cliente, vendedor, admin)
require_login();

// Variables para almacenar datos del formulario y resultado
$rutas = [];
$ruta_id = null;
$cantidad = 1;
$total = null;
$error = '';

// Obtener todas las rutas para el desplegable
$stmt = $pdo->query('SELECT id, origen, destino, precio FROM rutas ORDER BY origen, destino');
$rutas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ruta_id = isset($_POST['ruta_id']) ? (int) $_POST['ruta_id'] : 0;
    $cantidad = isset($_POST['cantidad']) ? (int) $_POST['cantidad'] : 1;
    if ($ruta_id <= 0 || $cantidad <= 0) {
        $error = 'Debe seleccionar una ruta y una cantidad válida.';
    } else {
        // Obtener precio de la ruta seleccionada
        $stmtPrecio = $pdo->prepare('SELECT precio FROM rutas WHERE id = ?');
        $stmtPrecio->execute([$ruta_id]);
        $data = $stmtPrecio->fetch(PDO::FETCH_ASSOC);
        if ($data) {
            $precio = (float) $data['precio'];
            // Calcular total multiplicando por la cantidad
            $total = $precio * $cantidad;
        } else {
            $error = 'La ruta seleccionada no existe.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cotizar tiquete</title>
    <!-- Metadatos SEO -->
    <meta name="description" content="Cotiza tu viaje seleccionando la ruta y la cantidad de personas para conocer el costo total en el Terminal de Transporte.">
    <meta name="keywords" content="cotizar tiquete, cotización de viaje, rutas de transporte, terminal de transporte">
    <meta name="author" content="Terminal de Transporte">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="cotizar.php">
    <meta property="og:title" content="Cotizar tiquete - Terminal de Transporte">
    <meta property="og:description" content="Calcula el costo de tu próximo viaje seleccionando origen, destino y número de pasajeros.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="cotizar.php">
    <meta property="og:image" content="../assets/img/terminal_bus1.png">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Inclusión de metadatos SEO y seguridad -->
    <?php include __DIR__ . '/../core/meta.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../core/header.php'; ?>

<main class="page-content">
    <h1 class="page-title">Cotizar tiquete</h1>
    <div class="section-content">
        <p>Seleccione una ruta y la cantidad de personas para estimar el costo total del viaje.</p>
        <?php if (!empty($error)): ?>
            <div class="alert alert-error"><?php echo esc($error); ?></div>
        <?php endif; ?>
        <form method="post" action="cotizar.php">
            <div class="form-group">
                <label for="ruta_id">Ruta:</label>
                <select name="ruta_id" id="ruta_id" required>
                    <option value="">Seleccione...</option>
                    <?php foreach ($rutas as $ruta): ?>
                        <option value="<?php echo (int) $ruta['id']; ?>" <?php echo ($ruta_id == $ruta['id']) ? 'selected' : ''; ?>>
                            <?php echo esc($ruta['origen'] . ' → ' . $ruta['destino'] . ' (' . number_format($ruta['precio'],0,',','.') . ' COP)'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="cantidad">Cantidad de personas:</label>
                <input type="number" name="cantidad" id="cantidad" value="<?php echo (int)$cantidad; ?>" min="1" required>
            </div>
            <div class="form-group" style="margin-top:20px;">
                <button type="submit" class="btn">Calcular</button>
            </div>
        </form>
        <?php if ($total !== null): ?>
            <div class="alert alert-info" style="margin-top:20px;">
                <p>El valor total de la cotización es: <strong><?php echo number_format($total, 0, ',', '.'); ?> COP</strong></p>
                <p>Si desea realizar la compra, proceda al módulo de compra:</p>
                <p><a href="comprar.php?ruta_id=<?php echo (int) $ruta_id; ?>&cantidad=<?php echo (int) $cantidad; ?>" class="btn">Ir a comprar</a></p>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/../core/footer.php'; ?>
</body>
</html>