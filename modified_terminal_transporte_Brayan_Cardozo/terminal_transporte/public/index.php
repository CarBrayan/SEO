<?php
// Página principal del sistema
require_once __DIR__ . '/../core/db.php';
require_once __DIR__ . '/../core/functions.php';

// Consultar rutas y empresas utilizando PDO
$rutas_stmt    = $pdo->query('SELECT id, origen, destino, precio FROM rutas ORDER BY origen, destino');
$rutas_result  = $rutas_stmt->fetchAll(PDO::FETCH_ASSOC);
$emp_stmt      = $pdo->query('SELECT id, nombre, descripcion FROM empresas ORDER BY nombre');
$empresas_result = $emp_stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Terminal de Transporte – Inicio</title>
    <!-- Metadatos SEO -->
    <meta name="description" content="Portal oficial del Terminal de Transporte donde puedes cotizar y comprar tiquetes de viaje en línea. Explora rutas, horarios y empresas de transporte.">
    <meta name="keywords" content="terminal de transporte, tiquetes de viaje, rutas, horarios, empresas de transporte, comprar tiquetes, cotizar viajes">
    <meta name="author" content="Terminal de Transporte">
    <meta name="robots" content="index, follow">
    <!-- Canonical y metadatos sociales -->
    <link rel="canonical" href="index.php">
    <meta property="og:title" content="Terminal de Transporte – Inicio">
    <meta property="og:description" content="Compra y cotiza tiquetes de viaje en nuestro portal oficial. Conoce rutas, horarios y empresas de transporte.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="index.php">
    <meta property="og:image" content="../assets/img/terminal_bus1.png">
    <meta name="twitter:card" content="summary_large_image">
    <!-- Hoja de estilos principal -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Inclusión de metadatos SEO y seguridad -->
    <?php include __DIR__ . '/../core/meta.php'; ?>
</head>
<body>
<?php include __DIR__ . '/../core/header.php'; ?>

<main class="container">
    <!-- Sección de bienvenida y galería de buses -->
    <div class="main-content">
        <div class="left-section">
        <h1 class="welcome-text">Bienvenido al sistema en línea del Terminal de Transporte</h1>
        <div class="vehicles-section">
                <!-- Imágenes de buses propias del Terminal de Transporte -->
                <img src="../assets/img/terminal_bus1.png" alt="Bus del Terminal de Transporte" class="vehicle-image">
                <div class="year-badge">2025</div>
                <img src="../assets/img/terminal_bus2.png" alt="Mini bus del Terminal de Transporte" class="vehicle-image">
            </div>
        </div>
        <div class="right-section">
            <div class="company-logo">
            <div class="arizona-logo" style="font-size: 40px; font-weight: 700; color: var(--color-primary);">
                Terminal de Transporte
            </div>
                <div class="tagline">¡Calidad en movimiento!</div>
            </div>
            <img src="../assets/img/terminal_bus1.png" alt="Bus principal del Terminal de Transporte" class="bus-image">
        </div>
    </div>
</main>
   <!-- Sección de llamado a la acción -->
    <section class="section-content" style="background: var(--gradient-red); color: white; text-align: center;" aria-labelledby="cta-title">
        <h2 id="cta-title" style="color: white; font-size: var(--font-size-3xl); margin-bottom: var(--spacing-md);">
            ¿Listo para tu próximo viaje?
        </h2>
        <p style="font-size: var(--font-size-lg); margin-bottom: var(--spacing-xl); opacity: 0.95;">
            Compra tus tiquetes en línea de forma rápida y segura
        </p>
        <div style="display: flex; gap: var(--spacing-md); justify-content: center; flex-wrap: wrap;">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="comprar.php" class="btn" style="text-decoration: none; background: white; color: var(--color-primary); font-size: var(--font-size-lg); padding: var(--spacing-md) var(--spacing-xl);">
                    Comprar tiquete ahora
                </a>
                <a href="cotizar.php" class="btn btn-secondary" style="text-decoration: none; background: rgba(255,255,255,0.2); color: white; border: 2px solid white; font-size: var(--font-size-lg); padding: var(--spacing-md) var(--spacing-xl);">
                    Cotizar viaje
                </a>
            <?php else: ?>
                <a href="registro.php" class="btn" style="text-decoration: none; background: white; color: var(--color-primary); font-size: var(--font-size-lg); padding: var(--spacing-md) var(--spacing-xl);">
                    Crear cuenta gratis
                </a>
                <a href="login.php" class="btn btn-secondary" style="text-decoration: none; background: rgba(255,255,255,0.2); color: white; border: 2px solid white; font-size: var(--font-size-lg); padding: var(--spacing-md) var(--spacing-xl);">
                    Iniciar sesión
                </a>
            <?php endif; ?>
        </div>
    </section>
    
    <!-- Sección de contacto rápido -->
    <section class="section-content" aria-labelledby="contact-title">
        <h2 id="contact-title" style="color: var(--color-primary); text-align: center; margin-bottom: var(--spacing-xl);">
            ¿Necesitas ayuda?
        </h2>
        <div class="contact-grid">
            <div class="contact-card">
                <h3>📞 Llámanos</h3>
                <p style="font-size: var(--font-size-xl); font-weight: 700; color: var(--color-primary); margin-top: var(--spacing-sm);">
                    601 234 5678
                </p>
                <p style="color: var(--color-text-secondary); margin-top: var(--spacing-xs);">
                    Lunes a Domingo<br>6:00 AM - 10:00 PM
                </p>
            </div>
            
            <div class="contact-card">
                <h3>📧 Escríbenos</h3>
                <p style="font-size: var(--font-size-lg); color: var(--color-primary); margin-top: var(--spacing-sm);">
                    info@terminaldetransporte.com
                </p>
                <p style="color: var(--color-text-secondary); margin-top: var(--spacing-xs);">
                    Respuesta en menos de 24 horas
                </p>
            </div>
            
            <div class="contact-card">
                <h3>💬 Redes Sociales</h3>
                <div class="social-icons" style="margin-top: var(--spacing-md);">
                    <a href="https://wa.me/573045262688" 
                       class="social-icon whatsapp" 
                       target="_blank" 
                       rel="noopener noreferrer"
                       aria-label="Contactar por WhatsApp">
                        <span style="font-size: 24px;">💬</span>
                    </a>
                    <a href="https://facebook.com/" 
                       class="social-icon facebook" 
                       target="_blank" 
                       rel="noopener noreferrer"
                       aria-label="Visitar Facebook">
                        <span style="font-size: 24px;">👥</span>
                    </a>
                    <a href="https://instagram.com" 
                       class="social-icon instagram" 
                       target="_blank" 
                       rel="noopener noreferrer"
                       aria-label="Visitar Instagram">
                        <span style="font-size: 24px;">📷</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
</div>

<!-- Botón flotante de WhatsApp -->
<a href="https://wa.me/573145245124" 
   class="whatsapp-float" 
   target="_blank" 
   rel="noopener noreferrer"
   aria-label="Contactar por WhatsApp"
   title="¿Tienes preguntas? ¡Escríbenos!">
    <img src="../assets/img/whatsapp.png" alt="WhatsApp" style="width: 100%; height: 100%; object-fit: contain;">
    <span class="whatsapp-tooltip">¿Quieres saber más?</span>
</a>

<!-- Redes sociales flotantes -->
<div class="social-float">
    <a href="https://facebook.com" 
       class="social-float-btn facebook-float" 
       target="_blank" 
       rel="noopener noreferrer"
       aria-label="Visitar Facebook"
       title="Síguenos en Facebook">
        <img src="../assets/img/facebook.png" alt="Facebook" style="width: 100%; height: 100%; object-fit: contain;">
    </a>
    <a href="https://instagram.com/" 
       class="social-float-btn instagram-float" 
       target="_blank" 
       rel="noopener noreferrer"
       aria-label="Visitar Instagram"
       title="Síguenos en Instagram">
        <img src="../assets/img/instagram.png" alt="Instagram" style="width: 100%; height: 100%; object-fit: contain;">
    </a>
</div>

<style>
/* Botón flotante de WhatsApp */
.whatsapp-float {
    position: fixed;
    bottom: 30px;
    right: 30px;
    width: 70px;
    height: 70px;
    background: #25D366;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 8px 24px rgba(37, 211, 102, 0.4);
    z-index: 999;
    transition: all 0.3s ease;
    padding: 14px;
    animation: pulse-whatsapp 2s infinite;
}

.whatsapp-float:hover {
    transform: scale(1.1);
    box-shadow: 0 12px 32px rgba(37, 211, 102, 0.6);
    animation: none;
}

.whatsapp-tooltip {
    position: absolute;
    right: 80px;
    background: white;
    color: #333;
    padding: 12px 20px;
    border-radius: 25px;
    font-weight: 600;
    font-size: 14px;
    white-space: nowrap;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    opacity: 0;
    transform: translateX(10px);
    transition: all 0.3s ease;
    pointer-events: none;
}

.whatsapp-float:hover .whatsapp-tooltip {
    opacity: 1;
    transform: translateX(0);
}

.whatsapp-tooltip::after {
    content: '';
    position: absolute;
    right: -6px;
    top: 50%;
    transform: translateY(-50%);
    width: 0;
    height: 0;
    border-left: 6px solid white;
    border-top: 6px solid transparent;
    border-bottom: 6px solid transparent;
}

@keyframes pulse-whatsapp {
    0%, 100% {
        box-shadow: 0 8px 24px rgba(37, 211, 102, 0.4);
    }
    50% {
        box-shadow: 0 8px 24px rgba(37, 211, 102, 0.4), 0 0 0 15px rgba(37, 211, 102, 0.1);
    }
}

/* Redes sociales flotantes */
.social-float {
    position: fixed;
    bottom: 30px;
    left: 30px;
    display: flex;
    flex-direction: column;
    gap: 15px;
    z-index: 999;
}

.social-float-btn {
    width: 55px;
    height: 55px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 6px 20px rgba(0,0,0,0.2);
    transition: all 0.3s ease;
    padding: 12px;
    animation: float-in 0.6s ease-out;
}

.facebook-float {
    background: #1877F2;
    animation-delay: 0.1s;
}

.instagram-float {
    background: linear-gradient(45deg, #405DE6, #833AB4, #E1306C);
    animation-delay: 0.2s;
}

.social-float-btn:hover {
    transform: scale(1.15) rotate(5deg);
    box-shadow: 0 8px 28px rgba(0,0,0,0.3);
}

@keyframes float-in {
    from {
        opacity: 0;
        transform: translateX(-50px);
    }
    to {
        opacity: 1;
        transform: translateX(0);
    }
}

/* Responsive para botones flotantes */
@media (max-width: 768px) {
    .whatsapp-float {
        width: 60px;
        height: 60px;
        bottom: 20px;
        right: 20px;
        padding: 12px;
    }
    
    .whatsapp-tooltip {
        display: none;
    }
    
    .social-float {
        bottom: 20px;
        left: 20px;
        gap: 12px;
    }
    
    .social-float-btn {
        width: 48px;
        height: 48px;
        padding: 10px;
    }
}

@media (max-width: 480px) {
    .whatsapp-float {
        width: 55px;
        height: 55px;
        bottom: 15px;
        right: 15px;
    }
    
    .social-float {
        bottom: 15px;
        left: 15px;
        gap: 10px;
    }
    
    .social-float-btn {
        width: 45px;
        height: 45px;
        padding: 9px;
    }
}
</style>
<?php include __DIR__ . '/../core/footer.php'; ?>
</body>
</html>