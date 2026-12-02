<?php
declare(strict_types=1);

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/contacto.php';

/**
 * Responde en JSON si el cliente lo pide (fetch) o con una página simple
 * si el formulario se envió de forma tradicional.
 */
function responder(int $codigo, bool $ok, string $mensaje, array $errores = []): never
{
    http_response_code($codigo);

    $quiereJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

    if ($quiereJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(
            ['ok' => $ok, 'mensaje' => $mensaje, 'errores' => $errores],
            JSON_UNESCAPED_UNICODE
        );
    } else {
        header('Content-Type: text/html; charset=utf-8');
        $titulo = $ok ? 'Solicitud recibida' : 'No se pudo enviar';
        echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">'
           . '<title>' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</title></head><body>'
           . '<h1>' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</h1>'
           . '<p>' . htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8') . '</p>';
        if ($errores) {
            echo '<ul>';
            foreach ($errores as $error) {
                echo '<li>' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</li>';
            }
            echo '</ul>';
        }
        echo '<p><a href="../index.html#contacto">Volver al formulario</a></p></body></html>';
    }
    exit;
}

/* 1. Solo se acepta POST */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    responder(405, false, 'Método no permitido.');
}

/* 2. Recibir y limpiar datos */
$nombre   = trim((string)($_POST['nombre']   ?? ''));
$correo   = trim((string)($_POST['correo']   ?? ''));
$telefono = trim((string)($_POST['telefono'] ?? ''));
$servicio = trim((string)($_POST['servicio'] ?? ''));
$mensaje  = trim((string)($_POST['mensaje']  ?? ''));

/* 3. Validar (mismas opciones que el <select> del formulario) */
$serviciosValidos = [
    'Soporte técnico',
    'Desarrollo web',
    'Redes corporativas',
    'Ciberseguridad',
    'Nube y respaldos',
    'Bases de datos',
];

$errores = [];

if ($nombre === '') {
    $errores['nombre'] = 'El nombre es obligatorio.';
} elseif (mb_strlen($nombre) > 100) {
    $errores['nombre'] = 'El nombre no puede exceder 100 caracteres.';
}

if ($correo === '') {
    $errores['correo'] = 'El correo es obligatorio.';
} elseif (mb_strlen($correo) > 150 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    $errores['correo'] = 'Escribe un correo válido.';
}

$digitos = preg_replace('/\D/', '', $telefono);
if ($telefono === '') {
    $errores['telefono'] = 'El teléfono es obligatorio.';
} elseif (!preg_match('/^[0-9+\-\s()]+$/', $telefono)
          || strlen($digitos) < 10 || strlen($digitos) > 15) {
    $errores['telefono'] = 'Escribe un teléfono válido (10 a 15 dígitos).';
}

if ($servicio === '') {
    $errores['servicio'] = 'Selecciona un servicio.';
} elseif (!in_array($servicio, $serviciosValidos, true)) {
    $errores['servicio'] = 'El servicio seleccionado no es válido.';
}

if ($mensaje === '') {
    $errores['mensaje'] = 'El mensaje es obligatorio.';
} elseif (mb_strlen($mensaje) > 2000) {
    $errores['mensaje'] = 'El mensaje no puede exceder 2000 caracteres.';
}

if (!empty($errores)) {
    responder(422, false, 'Revisa los datos del formulario.', $errores);
}

/* 4. Crear el objeto y guardarlo en MySQL */
try {
    $contacto = new Contacto($nombre, $correo, $telefono, $servicio, $mensaje);
    $contacto->guardar(Conexion::obtener());
} catch (PDOException $e) {
    // El detalle va al log del servidor, nunca al visitante
    error_log('[Aetheria] Error BD: ' . $e->getMessage());
    responder(500, false, 'No pudimos guardar tu solicitud. Intenta más tarde.');
}

responder(200, true, '¡Gracias, ' . $contacto->getNombre() . '! Tu solicitud fue registrada.');