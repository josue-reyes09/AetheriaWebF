<?php
declare(strict_types=1);

/**
 * Clase Solicitud
 * Consulta (READ) y elimina (DELETE) las solicitudes guardadas por el formulario.
 * La inserción (CREATE) la hace la clase Contacto con otro usuario de BD.
 */
class Solicitud
{
    /** Mismas opciones del <select> del formulario público. */
    public const SERVICIOS = [
        'Soporte técnico',
        'Desarrollo web',
        'Redes corporativas',
        'Ciberseguridad',
        'Nube y respaldos',
        'Bases de datos',
    ];

    /**
     * Lista solicitudes, de la más reciente a la más antigua.
     * $busqueda: texto a buscar en nombre, correo, servicio o mensaje.
     * $servicio: filtro exacto por servicio ('' = todos).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listar(PDO $pdo, string $busqueda = '', string $servicio = ''): array
    {
        $sql = 'SELECT id, nombre, correo, telefono, servicio, mensaje, fecha_registro
                  FROM contactos';
        $condiciones = [];
        $params = [];

        if ($servicio !== '') {
            $condiciones[] = 'servicio = :servicio';
            $params[':servicio'] = $servicio;
        }

        if ($busqueda !== '') {
            // Se escapan % y _ para que se busquen como texto normal.
            // Con prepares reales no se puede repetir un marcador: uno por columna.
            $like = '%' . addcslashes($busqueda, '\\%_') . '%';
            $condiciones[] = '(nombre LIKE :b1 OR correo LIKE :b2 OR servicio LIKE :b3 OR mensaje LIKE :b4)';
            foreach ([':b1', ':b2', ':b3', ':b4'] as $marcador) {
                $params[$marcador] = $like;
            }
        }

        if ($condiciones) {
            $sql .= ' WHERE ' . implode(' AND ', $condiciones);
        }
        $sql .= ' ORDER BY id DESC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Elimina una solicitud por id. Devuelve true si existía y se borró.
     *
     * @throws PDOException si falla la consulta
     */
    public static function eliminar(PDO $pdo, int $id): bool
    {
        $stmt = $pdo->prepare('DELETE FROM contactos WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}