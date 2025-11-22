<?php
/**
 * Archivo de metadatos SEO y seguridad.
 * Este archivo define etiquetas meta adicionales, enlaces y datos estructurados
 * para mejorar el posicionamiento en buscadores y reforzar algunas políticas
 * de seguridad a nivel de cliente.
 *
 * Para usarlo, inclúyelo en la sección <head> de cada página:
 * <?php include __DIR__ . '/../core/meta.php'; ?>
 */

if (!function_exists('hesc')) {
    /**
     * Escapar texto de forma segura para salida en HTML.
     *
     * @param string|null $str
     * @return string
     */
    function hesc(?string $str): string {
        return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
    }
}

// Obtener el archivo actual para configurar los enlaces hreflang
$path = basename($_SERVER['PHP_SELF'] ?? '');
?>
<!-- Metadatos de localización y sitio -->
<meta property="og:locale" content="es_ES">
<meta property="og:site_name" content="Terminal de Transporte">
<meta name="language" content="Spanish">
<meta http-equiv="Content-Language" content="es">
<link rel="alternate" hreflang="es-CO" href="<?php echo hesc($path); ?>">
<link rel="alternate" hreflang="en-US" href="<?php echo hesc($path); ?>?lang=en">

<!-- Preconexión a servicios externos (fuentes) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

<!-- Encabezados de seguridad (client‑side) -->
<meta http-equiv="Content-Security-Policy" content="default-src 'self' https:; script-src 'self' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; frame-src https://www.openstreetmap.org; object-src 'none'; base-uri 'self'; form-action 'self';">
<meta http-equiv="X-Content-Type-Options" content="nosniff">
<meta http-equiv="X-Frame-Options" content="DENY">
<meta http-equiv="X-XSS-Protection" content="1; mode=block">
<meta http-equiv="Referrer-Policy" content="strict-origin-when-cross-origin">
<meta http-equiv="Permissions-Policy" content="geolocation=(), microphone=(), camera=()">

<!-- Apariencia en navegadores móviles -->
<meta name="theme-color" content="#1e3a8a">
<link rel="manifest" href="../manifest.json">
<link rel="apple-touch-icon" href="../assets/img/terminal_bus1.png">

<!-- Datos estructurados JSON‑LD para motores de búsqueda -->
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@type": "TravelAgency",
  "name": "Terminal de Transporte",
  "url": "http://localhost",
  "logo": "../assets/img/logo_alianza.png",
  "image": "../assets/img/terminal_bus1.png",
  "description": "Portal oficial del Terminal de Transporte donde puedes cotizar y comprar tiquetes de viaje en línea.",
  "telephone": "+57 601 234 5678",
  "address": {
    "@type": "PostalAddress",
    "streetAddress": "Terminal del Norte",
    "addressLocality": "Bogotá",
    "addressRegion": "Cundinamarca",
    "addressCountry": "CO"
  },
  "openingHoursSpecification": {
    "@type": "OpeningHoursSpecification",
    "dayOfWeek": ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"],
    "opens": "06:00",
    "closes": "22:00"
  }
}
</script>