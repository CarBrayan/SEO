<?php
/**
 * Funciones reutilizables del sistema.
 * Por ahora este archivo incluye funciones auxiliares simples, pero puede
 * extenderse para contener validaciones, cálculos de costos y otros métodos
 * comunes para múltiples páginas.
 */

/**
 * Escapar texto para salida en HTML.
 *
 * @param string|null $str
 * @return string
 */
function esc(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

?>