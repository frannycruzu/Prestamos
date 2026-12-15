<?php
/**
 * Mantenimiento de las tablas auxiliares (catálogos) del sistema:
 * Tipos de Préstamo, Tipos de Documento y Métodos de Pago.
 *
 * Las columnas de cada tabla se leen de la base de datos, así que si a una
 * tabla se le agrega un campo (por ejemplo "dias" o "descripcion") aparece
 * solo en el formulario sin tener que tocar este archivo.
 */
require_once __DIR__ . '/../config/auth.php';
requerirSesionAjax();
require_once __DIR__ . '/../config/conexion.php';

header('Content-Type: application/json; charset=utf-8');

const CATALOGOS = [
    'tipos_prestamos' => [
        'tabla'     => 'tipos_prestamos',
        'id'        => 'id_tipos_prestamos',
        'nombre'    => 'nombre_tipo',
        'titulo'    => 'Tipos de Préstamo',
        'singular'  => 'tipo de préstamo',
        'etiqueta'  => 'Nombre del tipo',
        'icono'     => 'fa-hand-holding-usd',
        'uso'       => [['tabla' => 'prestamos', 'columna' => 'tipos_prestamos_id', 'etiqueta' => 'préstamos']],
        'protegidos' => [],
    ],
    'tipos_documentos' => [
        'tabla'     => 'tipos_documentos',
        'id'        => 'id_tipo_documento',
        'nombre'    => 'nombre_documento',
        'titulo'    => 'Tipos de Documento',
        'singular'  => 'tipo de documento',
        'etiqueta'  => 'Nombre del documento',
        'icono'     => 'fa-id-card',
        'uso'       => [['tabla' => 'clientes', 'columna' => 'tipos_documentos_id', 'etiqueta' => 'clientes']],
        // La Cédula (id 1) tiene validación especial en el sistema: no se puede desactivar ni borrar
        'protegidos' => [1 => 'La Cédula la usa el sistema para validar documentos; no se puede desactivar ni eliminar.'],
    ],
    'formas_pago' => [
        'tabla'     => 'formas_pago',
        'id'        => 'id_forma_pago',
        'nombre'    => 'descripcion',
        'titulo'    => 'Métodos de Pago',
        'singular'  => 'método de pago',
        'etiqueta'  => 'Descripción',
        'icono'     => 'fa-money-check-alt',
        'uso'       => [['tabla' => 'recibos', 'columna' => 'formas_pago_id', 'etiqueta' => 'recibos']],
        'protegidos' => [],
    ],
];

// Columnas de auditoría que el sistema llena solo y no se muestran en el formulario
const COLUMNAS_AUDITORIA = '/^(usuario_|fecha_|created_|updated_|deleted_)/i';

function responder(array $datos, int $codigo = 200): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

function error(string $mensaje, int $codigo = 200): void
{
    responder(['estatus' => 0, 'mensaje' => $mensaje], $codigo);
}

function catalogoSolicitado(): array
{
    $clave = (string) ($_POST['catalogo'] ?? $_GET['catalogo'] ?? '');
    if (!isset(CATALOGOS[$clave])) {
        error('El catálogo solicitado no existe.', 400);
    }
    return CATALOGOS[$clave] + ['clave' => $clave];
}

/** Lee las columnas reales de la tabla desde information_schema. */
function columnasTabla(DB $con, string $tabla): array
{
    static $cache = [];
    if (isset($cache[$tabla])) {
        return $cache[$tabla];
    }
    $filas = $con->execute(
        "SELECT COLUMN_NAME, DATA_TYPE, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA,
                CHARACTER_MAXIMUM_LENGTH, NUMERIC_SCALE, COLUMN_COMMENT
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?
         ORDER BY ORDINAL_POSITION",
        's',
        [$tabla]
    );
    $columnas = [];
    foreach ($filas as $f) {
        $columnas[$f['COLUMN_NAME']] = $f;
    }
    return $cache[$tabla] = $columnas;
}

function tieneColumna(DB $con, string $tabla, string $columna): bool
{
    return isset(columnasTabla($con, $tabla)[$columna]);
}

/** Convierte "dias_gracia" en "Días gracia" para usarlo como etiqueta. */
function etiquetaCampo(string $columna, string $comentario = ''): string
{
    if (trim($comentario) !== '') {
        return trim($comentario);
    }
    $conocidas = [
        'dias' => 'Días', 'descripcion' => 'Descripción', 'abreviatura' => 'Abreviatura',
        'codigo' => 'Código', 'tasa' => 'Tasa (%)', 'tasa_interes' => 'Tasa de interés (%)',
        'longitud' => 'Longitud', 'mascara' => 'Máscara', 'observacion' => 'Observación',
        'observaciones' => 'Observaciones', 'monto_minimo' => 'Monto mínimo',
        'monto_maximo' => 'Monto máximo', 'plazo_maximo' => 'Plazo máximo',
    ];
    if (isset($conocidas[$columna])) {
        return $conocidas[$columna];
    }
    $texto = str_replace('_', ' ', $columna);
    return mb_strtoupper(mb_substr($texto, 0, 1)) . mb_substr($texto, 1);
}

/** Valor por defecto real (MariaDB devuelve el texto "NULL" y comillas en los textos). */
function defectoColumna(array $c): ?string
{
    $d = $c['COLUMN_DEFAULT'];
    if ($d === null || strtoupper($d) === 'NULL') {
        return null;
    }
    return trim($d, "'");
}

/** Describe los campos editables (además del nombre) para construir el formulario. */
function camposExtra(DB $con, array $cat): array
{
    $campos = [];
    foreach (columnasTabla($con, $cat['tabla']) as $nombre => $c) {
        if (in_array($nombre, [$cat['id'], $cat['nombre'], 'estado'], true)
            || preg_match(COLUMNAS_AUDITORIA, $nombre)
            || stripos($c['EXTRA'], 'auto_increment') !== false
            || stripos($c['EXTRA'], 'generated') !== false) {
            continue;
        }

        $tipoDato = strtolower($c['DATA_TYPE']);
        $campo = [
            'nombre'    => $nombre,
            'etiqueta'  => etiquetaCampo($nombre, (string) $c['COLUMN_COMMENT']),
            'requerido' => $c['IS_NULLABLE'] === 'NO' && defectoColumna($c) === null,
            'defecto'   => defectoColumna($c),
            'tipo'      => 'texto',
        ];

        if (in_array($tipoDato, ['tinyint', 'smallint', 'mediumint', 'int', 'bigint'], true)) {
            $campo['tipo'] = 'entero';
        } elseif (in_array($tipoDato, ['decimal', 'float', 'double'], true)) {
            $campo['tipo'] = 'decimal';
            $campo['decimales'] = (int) ($c['NUMERIC_SCALE'] ?? 2) ?: 2;
        } elseif ($tipoDato === 'enum') {
            $campo['tipo'] = 'lista';
            preg_match_all("/'((?:[^']|'')*)'/", $c['COLUMN_TYPE'], $m);
            $campo['opciones'] = array_map(fn($v) => str_replace("''", "'", $v), $m[1]);
        } elseif ($tipoDato === 'date') {
            $campo['tipo'] = 'fecha';
        } elseif (in_array($tipoDato, ['text', 'mediumtext', 'longtext', 'tinytext'], true)) {
            $campo['tipo'] = 'texto_largo';
        } else {
            $campo['max'] = (int) ($c['CHARACTER_MAXIMUM_LENGTH'] ?? 255) ?: 255;
        }
        $campos[] = $campo;
    }
    return $campos;
}

/** Referencias válidas (solo las que existen en la base de datos). */
function usosValidos(DB $con, array $cat): array
{
    return array_values(array_filter($cat['uso'], fn($u) => tieneColumna($con, $u['tabla'], $u['columna'])));
}

function contarUso(DB $con, array $cat, int $id): int
{
    $total = 0;
    foreach (usosValidos($con, $cat) as $u) {
        $fila = $con->execute("SELECT COUNT(*) AS total FROM `{$u['tabla']}` WHERE `{$u['columna']}` = ?", 'i', [$id]);
        $total += (int) ($fila[0]['total'] ?? 0);
    }
    return $total;
}

function buscarRegistro(DB $con, array $cat, int $id): ?array
{
    $fila = $con->execute("SELECT * FROM `{$cat['tabla']}` WHERE `{$cat['id']}` = ? LIMIT 1", 'i', [$id]);
    return $fila[0] ?? null;
}

try {
    $con = new DB();
    $cat = catalogoSolicitado();
    $accion = (string) ($_POST['accion'] ?? $_GET['accion'] ?? '');
    $tieneEstado = tieneColumna($con, $cat['tabla'], 'estado');

    if (!columnasTabla($con, $cat['tabla'])) {
        error('No se encontró la tabla "' . $cat['tabla'] . '" en la base de datos.', 500);
    }

    // Todo lo que cambia datos es solo para administradores
    if (in_array($accion, ['guardar', 'cambiarEstado', 'eliminar'], true)) {
        requerirAdminAjax();
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            error('Método no permitido.', 405);
        }
    }

    switch ($accion) {
        // ---------------------------------------------------------------
        case 'esquema':
            $nombreCol = columnasTabla($con, $cat['tabla'])[$cat['nombre']];
            responder([
                'estatus'      => 1,
                'titulo'       => $cat['titulo'],
                'singular'     => $cat['singular'],
                'etiqueta'     => $cat['etiqueta'],
                'icono'        => $cat['icono'],
                'maxNombre'    => (int) ($nombreCol['CHARACTER_MAXIMUM_LENGTH'] ?? 100) ?: 100,
                'tieneEstado'  => $tieneEstado,
                'campos'       => camposExtra($con, $cat),
                'usos'         => array_column(usosValidos($con, $cat), 'etiqueta'),
                'puedeEditar'  => esAdministrador(),
                'tieneFecha'   => tieneColumna($con, $cat['tabla'], 'fecha_creacion'),
            ]);

        // ---------------------------------------------------------------
        case 'listar':
            $subconsultas = [];
            foreach (usosValidos($con, $cat) as $i => $u) {
                $subconsultas[] = "(SELECT COUNT(*) FROM `{$u['tabla']}` r{$i} WHERE r{$i}.`{$u['columna']}` = t.`{$cat['id']}`)";
            }
            $uso = $subconsultas ? implode(' + ', $subconsultas) : '0';
            $filas = $con->execute(
                "SELECT t.*, t.`{$cat['id']}` AS id_registro, t.`{$cat['nombre']}` AS nombre_registro,
                        ($uso) AS en_uso
                 FROM `{$cat['tabla']}` t
                 ORDER BY t.`{$cat['nombre']}`"
            );
            foreach ($filas as &$f) {
                $f['protegido'] = isset($cat['protegidos'][(int) $f['id_registro']]);
                $f['motivo_protegido'] = $cat['protegidos'][(int) $f['id_registro']] ?? '';
                if (!$tieneEstado) {
                    $f['estado'] = 1;
                }
            }
            unset($f);
            responder(['estatus' => 1, 'data' => $filas]);

        // ---------------------------------------------------------------
        case 'guardar':
            $id = (int) ($_POST['id'] ?? 0);
            $nombre = preg_replace('/\s+/u', ' ', trim((string) ($_POST['nombre'] ?? '')));
            $maxNombre = (int) (columnasTabla($con, $cat['tabla'])[$cat['nombre']]['CHARACTER_MAXIMUM_LENGTH'] ?? 100) ?: 100;

            if (mb_strlen($nombre) < 2) {
                error('El nombre debe tener al menos 2 caracteres.');
            }
            if (mb_strlen($nombre) > $maxNombre) {
                error("El nombre no puede pasar de $maxNombre caracteres.");
            }
            if ($id > 0 && !buscarRegistro($con, $cat, $id)) {
                error('El registro que intenta editar ya no existe.');
            }

            $duplicado = $con->execute(
                "SELECT 1 FROM `{$cat['tabla']}` WHERE LOWER(TRIM(`{$cat['nombre']}`)) = LOWER(?) AND `{$cat['id']}` <> ? LIMIT 1",
                'si',
                [$nombre, $id]
            );
            if ($duplicado) {
                error("Ya existe un {$cat['singular']} con el nombre \"$nombre\".");
            }

            // Campos adicionales detectados en la tabla
            $valores = [$cat['nombre'] => $nombre];
            $extras = $_POST['extras'] ?? [];
            if (!is_array($extras)) {
                $extras = [];
            }
            foreach (camposExtra($con, $cat) as $campo) {
                $valor = isset($extras[$campo['nombre']]) ? trim((string) $extras[$campo['nombre']]) : '';
                if ($valor === '') {
                    if ($campo['requerido']) {
                        error("El campo \"{$campo['etiqueta']}\" es obligatorio.");
                    }
                    $valores[$campo['nombre']] = $campo['defecto'];
                    continue;
                }
                switch ($campo['tipo']) {
                    case 'entero':
                        if (!preg_match('/^-?\d+$/', $valor) || (int) $valor < 0) {
                            error("\"{$campo['etiqueta']}\" debe ser un número entero mayor o igual a 0.");
                        }
                        $valor = (string) (int) $valor;
                        break;
                    case 'decimal':
                        if (!is_numeric($valor) || (float) $valor < 0) {
                            error("\"{$campo['etiqueta']}\" debe ser un número mayor o igual a 0.");
                        }
                        break;
                    case 'lista':
                        if (!in_array($valor, $campo['opciones'], true)) {
                            error("El valor de \"{$campo['etiqueta']}\" no es válido.");
                        }
                        break;
                    case 'fecha':
                        $d = DateTime::createFromFormat('!Y-m-d', $valor);
                        if (!$d || $d->format('Y-m-d') !== $valor) {
                            error("\"{$campo['etiqueta']}\" no es una fecha válida.");
                        }
                        break;
                    default:
                        if (isset($campo['max']) && mb_strlen($valor) > $campo['max']) {
                            error("\"{$campo['etiqueta']}\" no puede pasar de {$campo['max']} caracteres.");
                        }
                }
                $valores[$campo['nombre']] = $valor;
            }

            // Un catálogo de préstamos con "dias" en 0 no tiene sentido
            if (array_key_exists('dias', $valores) && $valores['dias'] !== null && (int) $valores['dias'] <= 0) {
                error('Los días deben ser mayores que 0.');
            }

            $idUsuario = (int) ($_SESSION['id_usuario'] ?? 0);
            $columnas = columnasTabla($con, $cat['tabla']);

            if ($id > 0) {
                $sets = [];
                $params = [];
                foreach ($valores as $col => $val) {
                    $sets[] = "`$col` = ?";
                    $params[] = $val;
                }
                if (isset($columnas['usuario_modificacion_id']) && $idUsuario > 0) {
                    $sets[] = '`usuario_modificacion_id` = ?';
                    $params[] = $idUsuario;
                }
                if (isset($columnas['fecha_modificacion'])) {
                    $sets[] = '`fecha_modificacion` = NOW()';
                }
                $params[] = $id;
                $con->update(
                    "UPDATE `{$cat['tabla']}` SET " . implode(', ', $sets) . " WHERE `{$cat['id']}` = ?",
                    str_repeat('s', count($params) - 1) . 'i',
                    $params
                );
                responder(['estatus' => 1, 'mensaje' => ucfirst($cat['singular']) . ' actualizado correctamente.', 'id' => $id]);
            }

            if ($tieneEstado) {
                $valores['estado'] = '1';
            }
            if (isset($columnas['usuario_creacion_id']) && $idUsuario > 0) {
                $valores['usuario_creacion_id'] = (string) $idUsuario;
            }
            $cols = array_keys($valores);
            $marcas = array_fill(0, count($cols), '?');
            if (isset($columnas['fecha_creacion']) && defectoColumna($columnas['fecha_creacion']) === null) {
                $cols[] = 'fecha_creacion';
                $marcas[] = 'NOW()';
            }
            $con->insert(
                "INSERT INTO `{$cat['tabla']}` (`" . implode('`, `', $cols) . "`) VALUES (" . implode(', ', $marcas) . ")",
                str_repeat('s', count($valores)),
                array_values($valores)
            );
            responder(['estatus' => 1, 'mensaje' => ucfirst($cat['singular']) . ' registrado correctamente.', 'id' => (int) $con->getLastInsertId()]);

        // ---------------------------------------------------------------
        case 'cambiarEstado':
            if (!$tieneEstado) {
                error('Esta tabla no tiene campo de estado.');
            }
            $id = (int) ($_POST['id'] ?? 0);
            $nuevo = (string) ($_POST['estado'] ?? '');
            if (!in_array($nuevo, ['0', '1'], true)) {
                error('El estado no es válido.');
            }
            $registro = buscarRegistro($con, $cat, $id);
            if (!$registro) {
                error('El registro ya no existe.');
            }
            if ($nuevo === '0') {
                if (isset($cat['protegidos'][$id])) {
                    error($cat['protegidos'][$id]);
                }
                $activos = $con->execute(
                    "SELECT COUNT(*) AS total FROM `{$cat['tabla']}` WHERE estado = 1 AND `{$cat['id']}` <> ?",
                    'i',
                    [$id]
                );
                if ((int) ($activos[0]['total'] ?? 0) === 0) {
                    error("Debe quedar al menos un {$cat['singular']} activo para poder seguir trabajando.");
                }
            }
            $con->update(
                "UPDATE `{$cat['tabla']}` SET estado = ? WHERE `{$cat['id']}` = ?",
                'ii',
                [(int) $nuevo, $id]
            );
            responder([
                'estatus' => 1,
                'mensaje' => ucfirst($cat['singular']) . ($nuevo === '1' ? ' activado.' : ' desactivado. Ya no aparecerá en las opciones nuevas, pero los registros anteriores se mantienen.'),
            ]);

        // ---------------------------------------------------------------
        case 'eliminar':
            $id = (int) ($_POST['id'] ?? 0);
            if (!buscarRegistro($con, $cat, $id)) {
                error('El registro ya no existe.');
            }
            if (isset($cat['protegidos'][$id])) {
                error($cat['protegidos'][$id]);
            }
            $enUso = contarUso($con, $cat, $id);
            if ($enUso > 0) {
                error("No se puede eliminar porque está en uso en $enUso registro(s)." . ($tieneEstado ? ' Puede desactivarlo en su lugar.' : ''));
            }
            try {
                $con->delete("DELETE FROM `{$cat['tabla']}` WHERE `{$cat['id']}` = ?", 'i', [$id]);
            } catch (mysqli_sql_exception $e) {
                if ((int) $e->getCode() === 1451) {
                    error('No se puede eliminar porque otros registros lo están usando.' . ($tieneEstado ? ' Puede desactivarlo en su lugar.' : ''));
                }
                throw $e;
            }
            responder(['estatus' => 1, 'mensaje' => ucfirst($cat['singular']) . ' eliminado.']);

        default:
            error('Acción no válida.', 400);
    }
} catch (mysqli_sql_exception $e) {
    error_log('Catalogos.php: ' . $e->getMessage());
    if ((int) $e->getCode() === 1062) {
        error('Ya existe un registro con ese valor.');
    }
    error('Ocurrió un error en la base de datos. Intente de nuevo.', 500);
} catch (Throwable $e) {
    error_log('Catalogos.php: ' . $e->getMessage());
    error('Ocurrió un error inesperado. Intente de nuevo.', 500);
}
