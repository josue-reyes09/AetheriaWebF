<?php
declare(strict_types=1);
require_once __DIR__ . '/sesion.php';
require_once __DIR__ . '/conexion_admin.php';
require_once __DIR__ . '/solicitud.php';
iniciarSesionSegura();
requerirSesion();   // sin sesión válida → header("Location: login.php")

/* ---------- Parámetros GET: buscador (?q=) y filtro (?filtro=) ---------- */
$busqueda = mb_substr(parametroGet('q'), 0, 100);
$filtro   = parametroGet('filtro');

$alerta = ['tipo' => '', 'texto' => ''];
if ($filtro !== '' && !in_array($filtro, Solicitud::SERVICIOS, true)) {
    $alerta = ['tipo' => 'warning', 'texto' => 'El filtro solicitado no es válido; se muestran todos los registros.'];
    $filtro = '';
}

// Avisos que llegan por GET tras eliminar (lista cerrada)
$avisos = [
    'eliminada' => ['success', 'Solicitud eliminada correctamente.'],
    'noexiste'  => ['warning', 'La solicitud ya no existe.'],
    'token'     => ['danger',  'Solicitud rechazada: token de seguridad inválido.'],
    'id'        => ['danger',  'El identificador de la solicitud no es válido.'],
    'bd'        => ['danger',  'No se pudo eliminar la solicitud. Intenta más tarde.'],
];
if (isset($avisos[parametroGet('msg')])) {
    [$tipo, $texto] = $avisos[parametroGet('msg')];
    $alerta = ['tipo' => $tipo, 'texto' => $texto];
}

/* ---------- Consulta (READ) ---------- */
$solicitudes = [];
try {
    $solicitudes = Solicitud::listar(ConexionAdmin::obtener(), $busqueda, $filtro);
} catch (PDOException $ex) {
    error_log('[Aetheria] Error panel: ' . $ex->getMessage());
    $alerta = ['tipo' => 'danger', 'texto' => 'No se pudieron consultar las solicitudes. Intenta más tarde.'];
}

/** Construye un enlace al panel conservando solo los parámetros con valor. */
function urlPanel(array $parametros): string
{
    $parametros = array_filter($parametros, fn($v) => $v !== '');
    return 'panel.php' . ($parametros ? '?' . http_build_query($parametros) : '');
}

$csrf = tokenCsrf();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Panel - Aetheria</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body class="admin">
    <nav class="navbar navbar-expand-sm navbar-dark navbar-aetheria">
        <div class="container">
            <span class="navbar-brand mb-0 h1">Aetheria · Panel</span>
            <div class="d-flex align-items-center gap-3 text-white">
                <span>👤 <?= e($_SESSION['admin_nombre']) ?></span>
                <a href="logout.php" class="btn btn-sm btn-outline-light">Cerrar sesión</a>
            </div>
        </div>
    </nav>

    <main class="container py-4">
        <h1 class="h3 mb-3">Solicitudes de asistencia</h1>

        <?php if ($alerta['tipo'] !== ''): ?>
            <div class="alert alert-<?= e($alerta['tipo']) ?> alert-dismissible fade show" role="alert">
                <?= e($alerta['texto']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <!-- Buscador: parámetro q enviado por GET -->
        <form class="row g-2 mb-3" method="GET" action="panel.php">
            <?php if ($filtro !== ''): ?>
                <input type="hidden" name="filtro" value="<?= e($filtro) ?>">
            <?php endif; ?>
            <div class="col-sm">
                <input type="search" name="q" class="form-control" maxlength="100"
                       placeholder="Buscar por nombre, correo, servicio o mensaje"
                       value="<?= e($busqueda) ?>" aria-label="Buscar solicitudes">
            </div>
            <div class="col-sm-auto d-flex gap-2">
                <button type="submit" class="btn btn-aetheria">Buscar</button>
                <a href="panel.php" class="btn btn-outline-secondary">Limpiar</a>
            </div>
        </form>

        <!-- Filtros por servicio: hipervínculos GET -->
        <div class="d-flex flex-wrap gap-2 mb-3">
            <a class="btn btn-sm <?= $filtro === '' ? 'btn-aetheria' : 'btn-outline-primary' ?>"
               href="<?= e(urlPanel(['q' => $busqueda])) ?>">Todos</a>
            <?php foreach (Solicitud::SERVICIOS as $servicio): ?>
                <a class="btn btn-sm <?= $filtro === $servicio ? 'btn-aetheria' : 'btn-outline-primary' ?>"
                   href="<?= e(urlPanel(['filtro' => $servicio, 'q' => $busqueda])) ?>"><?= e($servicio) ?></a>
            <?php endforeach; ?>
        </div>

        <p class="text-muted">
            <?= count($solicitudes) ?> solicitud(es)
            <?= $filtro !== '' ? ' · Servicio: ' . e($filtro) : '' ?>
            <?= $busqueda !== '' ? ' · Búsqueda: “' . e($busqueda) . '”' : '' ?>
        </p>

        <div class="table-responsive bg-white rounded shadow-sm">
            <table class="table table-striped table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th><th>Fecha</th><th>Nombre</th><th>Correo</th>
                        <th>Teléfono</th><th>Servicio</th><th>Mensaje</th><th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$solicitudes): ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">No hay solicitudes para mostrar.</td></tr>
                <?php else: foreach ($solicitudes as $s): ?>
                    <tr>
                        <td><?= e($s['id']) ?></td>
                        <td class="text-nowrap"><?= e($s['fecha_registro']) ?></td>
                        <td><?= e($s['nombre']) ?></td>
                        <td><a href="mailto:<?= e($s['correo']) ?>"><?= e($s['correo']) ?></a></td>
                        <td class="text-nowrap"><?= e($s['telefono']) ?></td>
                        <td><span class="badge text-bg-primary"><?= e($s['servicio']) ?></span></td>
                        <td class="tabla-mensaje"><?= nl2br(e($s['mensaje'])) ?></td>
                        <td>
                            <!-- Eliminación (DELETE) mediante formulario POST -->
                            <form method="POST" action="eliminar.php"
                                  onsubmit="return confirm('¿Eliminar esta solicitud? Esta acción no se puede deshacer.');">
                                <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                <button type="submit" class="btn btn-sm btn-danger">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>