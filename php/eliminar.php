<?php
declare(strict_types=1);
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/conexion_admin.php';
require_once __DIR__ . '/solicitud.php';
iniciarSesionSegura();
requerirSesion();

/* 1. Solo POST: abrir eliminar.php por la URL no borra nada */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: panel.php');
    exit();
}

/* 2. Token anti-CSRF: la petición debe venir del formulario del propio panel */
$tokenRecibido = (string)($_POST['csrf'] ?? '');
if (!hash_equals($_SESSION['csrf'] ?? '', $tokenRecibido)) {
    header('Location: panel.php?msg=token');
    exit();
}

/* 3. Validar el id (entero positivo) */
$id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    header('Location: panel.php?msg=id');
    exit();
}

/* 4. Eliminar y volver al panel con un aviso por GET */
try {
    $borrada = Solicitud::eliminar(ConexionAdmin::obtener(), $id);
} catch (PDOException $e) {
    error_log('[Aetheria] Error al eliminar: ' . $e->getMessage());
    header('Location: panel.php?msg=bd');
    exit();
}

header('Location: panel.php?msg=' . ($borrada ? 'eliminada' : 'noexiste'));
exit();