<?php
// Página para registrar compras de tiquetes.
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/auth.php';
require_once __DIR__ . '/../core/functions.php';

// El usuario debe iniciar sesión para comprar
require_login();

// Obtener datos de rutas
$rutas = $pdo->query('SELECT id, origen, destino, precio FROM rutas ORDER BY origen, destino')->fetchAll(PDO::FETCH_ASSOC);

// Inicializar variables
$ruta_id = isset($_GET['ruta_id']) ? (int) $_GET['ruta_id'] : 0;
$cantidad = isset($_GET['cantidad']) ? (int) $_GET['cantidad'] : 1;
$fecha = date('Y-m-d');
$hora_salida = '';
$metodo_pago = '';
$mensaje = '';
$error = '';

// Función para obtener horarios de una ruta específica
function obtenerHorarios($pdo, int $rutaId): array {
    $stmt = $pdo->prepare('SELECT hora_salida FROM horarios WHERE ruta_id = ? ORDER BY hora_salida');
    $stmt->execute([$rutaId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Procesar el formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Actualizar variables del formulario
    $ruta_id     = isset($_POST['ruta_id']) ? (int) $_POST['ruta_id'] : 0;
    $cantidad    = isset($_POST['cantidad']) ? (int) $_POST['cantidad'] : 1;
    $fecha       = $_POST['fecha'] ?? date('Y-m-d');
    $hora_salida = $_POST['hora_salida'] ?? '';
    $metodo_pago = trim($_POST['metodo_pago'] ?? '');
    // Si se envió la compra (botón con name="comprar")
    if (isset($_POST['comprar'])) {
        // Validaciones básicas
        if ($ruta_id <= 0 || $cantidad <= 0 || empty($fecha) || empty($hora_salida) || empty($metodo_pago)) {
            $error = 'Todos los campos son obligatorios.';
        } else {
            // Obtener precio de la ruta
            $stmtPrecio = $pdo->prepare('SELECT precio FROM rutas WHERE id = ?');
            $stmtPrecio->execute([$ruta_id]);
            $data = $stmtPrecio->fetch(PDO::FETCH_ASSOC);
if ($data) {
                $precio = (float) $data['precio'];
                $total  = $precio * $cantidad;

                // Verificar disponibilidad de cupos
                // Obtener la capacidad máxima de los vehículos (como referencia)
                $stmtCap = $pdo->query('SELECT MAX(capacidad) AS capacidad FROM vehiculos');
                $rowCap = $stmtCap->fetch(PDO::FETCH_ASSOC);
                $capacidad = isset($rowCap['capacidad']) ? (int)$rowCap['capacidad'] : 0;
                // Calcular cuántos cupos ya están reservados en la misma ruta, fecha y hora
                $stmtOcup = $pdo->prepare('SELECT SUM(cantidad_personas) AS total FROM compras WHERE ruta_id = ? AND fecha = ? AND hora_salida = ?');
                $stmtOcup->execute([$ruta_id, $fecha, $hora_salida]);
                $ocupados = (int) $stmtOcup->fetchColumn();
                $disponibles = $capacidad - $ocupados;

                if ($cantidad > $disponibles) {
                    $error = 'No hay suficientes cupos disponibles. Cupos disponibles: ' . $disponibles;
                } else {
                    // Insertar compra
                    $stmtIns = $pdo->prepare('INSERT INTO compras (usuario_id, ruta_id, fecha, hora_salida, cantidad_personas, total, metodo_pago) VALUES (?,?,?,?,?,?,?)');
                    $ok = $stmtIns->execute([
                        $_SESSION['user_id'],
                        $ruta_id,
                        $fecha,
                        $hora_salida,
                        $cantidad,
                        $total,
                        $metodo_pago
                    ]);
                    if ($ok) {
                        // Obtener ID de la compra
                        $lastId = $pdo->lastInsertId();
                        // Redirigir al recibo
                        header('Location: recibo.php?id=' . $lastId);
                        exit;
                    } else {
                        $error = 'Ocurrió un error al registrar la compra.';
                    }
                }
            } else {
                $error = 'La ruta seleccionada no existe.';
            }
        }
    }
}

// Obtener horarios para la ruta seleccionada (si existe)
$horarios = [];
if ($ruta_id > 0) {
    $horarios = obtenerHorarios($pdo, $ruta_id);
}

// Calcular datos de la ruta para mostrar en el resumen
$precio_unit = 0;
$precio_estimado = 0;
$disponibles = null; // cupos disponibles para mostrar en resumen
$origen = '';
$destino = '';
if ($ruta_id > 0) {
    $stmtRutaInfo = $pdo->prepare('SELECT origen, destino, precio FROM rutas WHERE id = ?');
    $stmtRutaInfo->execute([$ruta_id]);
    $rowRuta = $stmtRutaInfo->fetch(PDO::FETCH_ASSOC);
    if ($rowRuta) {
        $origen = $rowRuta['origen'];
        $destino = $rowRuta['destino'];
        $precio_unit = (float)$rowRuta['precio'];
        $precio_estimado = $precio_unit * $cantidad;
        // Calcular cupos disponibles si se ha seleccionado también hora y fecha
        if (!empty($hora_salida) && !empty($fecha)) {
            // Capacidad máxima de vehículos
            $stmtCapDisp = $pdo->query('SELECT MAX(capacidad) AS capacidad FROM vehiculos');
            $capRow = $stmtCapDisp->fetch(PDO::FETCH_ASSOC);
            $capacidadResumen = isset($capRow['capacidad']) ? (int)$capRow['capacidad'] : 0;
            // Ocupados
            $stmtOcupResumen = $pdo->prepare('SELECT SUM(cantidad_personas) AS total FROM compras WHERE ruta_id = ? AND fecha = ? AND hora_salida = ?');
            $stmtOcupResumen->execute([$ruta_id, $fecha, $hora_salida]);
            $ocupadosResumen = (int) $stmtOcupResumen->fetchColumn();
            $disponibles = $capacidadResumen - $ocupadosResumen;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprar tiquete</title>
    <!-- Metadatos SEO -->
    <meta name="description" content="Compra tus tiquetes de viaje en línea de forma rápida y segura utilizando diferentes métodos de pago.">
    <meta name="keywords" content="comprar tiquete, compra de tiquetes, pago en línea, rutas de transporte, terminal de transporte">
    <meta name="author" content="Terminal de Transporte">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="comprar.php">
    <meta property="og:title" content="Comprar tiquete - Terminal de Transporte">
    <meta property="og:description" content="Adquiere tus tiquetes de viaje de manera sencilla y segura con nuestros métodos de pago disponibles.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="comprar.php">
    <meta property="og:image" content="../assets/img/terminal_bus1.png">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Inclusión de metadatos SEO y seguridad -->
    <?php include __DIR__ . '/../core/meta.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../core/header.php'; ?>

<main class="page-content">
    <h1 class="page-title">Compra de tiquete</h1>
    <!-- Mensajes -->
    <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?php echo esc($error); ?></div>
    <?php endif; ?>
    <?php if (!empty($mensaje)): ?>
        <div class="alert alert-success"><?php echo esc($mensaje); ?></div>
    <?php endif; ?>
    <!-- Formulario de compra -->
    <form method="post" action="comprar.php">
    <div class="comprar-container">
        <!-- Sección datos de viaje -->
        <div class="formulario-section">
            <div class="section-header">Datos del viaje</div>
            <div class="form-group">
                <label for="ruta_id">Ruta:</label>
                <select name="ruta_id" id="ruta_id" onchange="this.form.submit()">
                    <option value="">Seleccione...</option>
                    <?php foreach ($rutas as $ruta): ?>
                        <option value="<?php echo (int) $ruta['id']; ?>" <?php echo ($ruta_id == $ruta['id']) ? 'selected' : ''; ?>>
                            <?php echo esc($ruta['origen'] . ' → ' . $ruta['destino'] . ' (' . number_format($ruta['precio'],0,',','.') . ' COP)'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="fecha">Fecha de viaje:</label>
                <input type="date" name="fecha" id="fecha" value="<?php echo esc($fecha); ?>" min="<?php echo date('Y-m-d'); ?>" required>
            </div>
            <div class="form-group">
                <label for="hora_salida">Hora de salida:</label>
                <select name="hora_salida" id="hora_salida" required>
                    <option value="">Seleccione...</option>
                    <?php foreach ($horarios as $hor): ?>
                        <option value="<?php echo esc($hor); ?>" <?php echo ($hora_salida == $hor) ? 'selected' : ''; ?>><?php echo esc(substr($hor, 0, 5)); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="cantidad">Cantidad de personas:</label>
                <input type="number" name="cantidad" id="cantidad" value="<?php echo (int) $cantidad; ?>" min="1" required>
            </div>
        </div>
        <!-- Sección resumen y pago -->
        <div class="pagos-section">
            <div class="section-header">Resumen y método de pago</div>
            <?php if ($ruta_id > 0): ?>
                <p><strong>Origen:</strong> <?php echo esc($origen); ?></p>
                <p><strong>Destino:</strong> <?php echo esc($destino); ?></p>
                <p><strong>Fecha:</strong> <?php echo esc($fecha); ?></p>
                <?php if (!empty($hora_salida)): ?>
                    <p><strong>Hora de salida:</strong> <?php echo esc(substr($hora_salida, 0, 5)); ?></p>
                <?php endif; ?>
                <p><strong>Cantidad de personas:</strong> <?php echo (int) $cantidad; ?></p>
                <p><strong>Precio unitario:</strong> <?php echo number_format($precio_unit, 0, ',', '.'); ?> COP</p>
                <p><strong>Total estimado:</strong> <span class="precio"><?php echo number_format($precio_estimado, 0, ',', '.'); ?> COP</span></p>
                <?php if ($disponibles !== null): ?>
                    <p><strong>Cupos disponibles:</strong> <?php echo $disponibles; ?></p>
                <?php endif; ?>
            <?php else: ?>
                <p>Seleccione una ruta para ver el resumen.</p>
            <?php endif; ?>
            <div class="form-group">
                <label>Método de pago:</label>
                <div class="payment-methods">
                    <label class="payment-option tarjetas">
                        <input type="radio" name="metodo_pago" value="Tarjeta" <?php echo ($metodo_pago == 'Tarjeta') ? 'checked' : ''; ?>>
                        <img src="../assets/img/tarjetas.png" alt="Pago con tarjeta de crédito" width="40" height="25"> <span>Tarjeta de crédito</span>
                    </label>
                    <label class="payment-option pse">
                        <input type="radio" name="metodo_pago" value="PSE" <?php echo ($metodo_pago == 'PSE') ? 'checked' : ''; ?>>
                        <img src="../assets/img/pse.png" alt="Pago PSE" width="40" height="25"> <span>PSE</span>
                    </label>
                    <label class="payment-option nequi">
                        <input type="radio" name="metodo_pago" value="Nequi" <?php echo ($metodo_pago == 'Nequi') ? 'checked' : ''; ?>>
                        <img src="../assets/img/nequi.png" alt="Pago con Nequi" width="40" height="25"> <span>Nequi</span>
                    </label>
                    <label class="payment-option daviplata">
                        <input type="radio" name="metodo_pago" value="Daviplata" <?php echo ($metodo_pago == 'Daviplata') ? 'checked' : ''; ?>>
                        <img src="../assets/img/daviplata.png" alt="Pago con Daviplata" width="40" height="25"> <span>Daviplata</span>
                    </label>
                </div>
            </div>
            <div class="form-group" style="margin-top:20px;">
                <button type="submit" name="comprar" class="btn">Confirmar compra</button>
            </div>
        </div>
    </div>
    </form>
</main>

<?php include __DIR__ . '/../core/footer.php'; ?>
</body>
</html>