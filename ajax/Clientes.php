<?php

// Inicializa la sesion y carga la conexion y las funciones compartidas
require_once __DIR__ . '/../config/auth.php';
requerirSesionAjax();
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../funciones.php';

// Envia una respuesta JSON y termina la solicitud
function responderCliente($status, $message, $extra = array(), $httpStatus = 200)
{
    http_response_code($httpStatus);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge(array('status' => $status, 'message' => $message), $extra));
    exit;
}

// Comprueba que la fecha exista y tenga el formato YYYY-MM-DD
function validarFechaCliente($fecha)
{
    $date = DateTime::createFromFormat('!Y-m-d', $fecha);
    return $date && $date->format('Y-m-d') === $fecha;
}

// Acepta telefonos compuestos por entre 7 y 15 digitos
function validarTelefonoCliente($telefono)
{
    return preg_match('/^[0-9]{7,15}$/', $telefono) === 1;
}

// Permite letras Unicode, espacios, apostrofes y guiones en los nombres
function validarNombreCliente($nombre)
{
    return preg_match('/^[\p{L}\s\'-]+$/u', $nombre) === 1;
}

// Valida los datos personales comunes y los requeridos segun el perfil
function validarPersonaGarante($persona, $clientProfile)
{
    $required = array(
        'tipos_documentos_id',
        'numero_documento',
        'nombres_cliente',
        'apellidos_clientes',
        'fecha_nacimiento',
        'estado_civil',
        'nacionalidades_id',
        'direccion'
    );
    // El correo es obligatorio para clientes, pero no para garantes
    if ($clientProfile) {
        $required[] = 'correo';
    }

    foreach ($required as $field) {
        if (!isset($persona[$field]) || trim((string) $persona[$field]) === '') {
            return 'Complete todos los datos personales obligatorios.';
        }
    }
    if (!ctype_digit((string) $persona['tipos_documentos_id']) || (int) $persona['tipos_documentos_id'] <= 0 ||
        !ctype_digit((string) $persona['nacionalidades_id']) || (int) $persona['nacionalidades_id'] <= 0) {
        return 'Seleccione un tipo de documento y una nacionalidad válidos.';
    }

    // Aplica limites de longitud y valida documento y nombres
    $lengthLimits = array(
        'numero_documento' => 13,
        'nombres_cliente' => 40,
        'apellidos_clientes' => 40,
        'estado_civil' => 15,
        'correo' => 60
    );
    foreach ($lengthLimits as $field => $limit) {
        if (isset($persona[$field]) && mb_strlen((string) $persona[$field]) > $limit) {
            return 'Uno de los datos personales excede el máximo permitido.';
        }
    }

    $documento = (string) $persona['numero_documento'];
    $tipoDocumento = (int) $persona['tipos_documentos_id'];
    // Cédula (id 1): 11 dígitos. Pasaporte y cualquier otro tipo agregado en Tablas Auxiliares: alfanumérico de 1 a 13
    $documentoValido = $tipoDocumento === 1
        ? ctype_digit($documento) && strlen($documento) === 11
        : ($tipoDocumento > 1 && preg_match('/^[a-zA-Z0-9]{1,13}$/', $documento) === 1);
    if (!$documentoValido ||
        !validarNombreCliente(trim((string) $persona['nombres_cliente'])) ||
        !validarNombreCliente(trim((string) $persona['apellidos_clientes']))) {
        return 'Revise el tipo y número de documento y que los nombres contengan solo letras.';
    }

    if (!validarFechaCliente((string) $persona['fecha_nacimiento'])) {
        return 'La fecha de nacimiento no es válida.';
    }
    if (!empty($persona['correo']) && !filter_var($persona['correo'], FILTER_VALIDATE_EMAIL)) {
        return 'El correo electrónico no es válido.';
    }
    if (empty($persona['correo'])) {
        $persona['correo'] = '';
    }
    if (empty($persona['referencia_direccion'])) {
        $persona['referencia_direccion'] = '';
    }
    return null;
}

// Valida los datos laborales que se solicitan para ambos perfiles
function validarDatosLaborales($empresa)
{
    $required = array('empresa', 'cargo', 'tiempo_laborando', 'sueldo', 'telefono_empresa', 'direccion_empresa');
    foreach ($required as $field) {
        if (!isset($empresa[$field]) || trim((string) $empresa[$field]) === '') {
            return 'Complete todos los datos laborales obligatorios.';
        }
    }
    if (!ctype_digit((string) $empresa['tiempo_laborando'])) {
        return 'El año de ingreso laboral no es válido.';
    }
    $year = (int) $empresa['tiempo_laborando'];
    if ($year < 1960 || $year > (int) date('Y')) {
        return 'El año de ingreso laboral no es válido.';
    }
    if (filter_var($empresa['sueldo'], FILTER_VALIDATE_INT) === false || (int) $empresa['sueldo'] < 0) {
        return 'El sueldo mensual no es válido.';
    }
    if (strlen((string) $empresa['empresa']) > 40 || strlen((string) $empresa['cargo']) > 30) {
        return 'Uno de los datos laborales excede el máximo permitido.';
    }
    if (!validarTelefonoCliente((string) $empresa['telefono_empresa'])) {
        return 'El teléfono de la empresa no es válido.';
    }
    return null;
}

// Guarda un telefono asociado al expediente y falla si la insercion no se completa
function guardarTelefonoCliente($con, $clienteId, $telefono)
{
    $inserted = $con->insert(
        "INSERT INTO clientes_telefonos (tipo_telefono, numero, principal, clientes_id) VALUES (?, ?, ?, ?)",
        "ssii",
        array($telefono['tipo'], $telefono['numero'], (int) $telefono['principal'], $clienteId)
    );
    if ($inserted <= 0) {
        throw new Exception('No se pudo guardar un teléfono.');
    }
}

// Guarda la informacion laboral asociada al expediente
function guardarEmpresaCliente($con, $clienteId, $empresa)
{
    $inserted = $con->insert(
        "INSERT INTO clientes_empresas (empresa, cargo, tiempo_laborando, sueldo, telefono_empresa, direccion_empresa, clientes_id) VALUES (?, ?, ?, ?, ?, ?, ?)",
        "ssiissi",
        array(
            $empresa['empresa'],
            $empresa['cargo'],
            (int) $empresa['tiempo_laborando'],
            (int) $empresa['sueldo'],
            $empresa['telefono_empresa'],
            $empresa['direccion_empresa'],
            $clienteId
        )
    );
    if ($inserted <= 0) {
        throw new Exception('No se pudieron guardar los datos laborales.');
    }
}

// Evita duplicar documentos, permitiendo excluir el expediente que se esta editando
function documentoEnUso($con, $documento, $idExcluir = 0)
{
    $registros = $con->select(
        "SELECT id_cliente FROM clientes WHERE REPLACE(REPLACE(numero_documento, '-', ''), ' ', '') = ? AND id_cliente <> ? LIMIT 1",
        "si",
        array($documento, $idExcluir)
    );
    return !empty($registros);
}

// Tipos de documento activos; si un cliente usa uno desactivado, se agrega para no perder su valor al editar
function documentosActivos($con)
{
    $tieneEstado = $con->select("SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tipos_documentos' AND COLUMN_NAME = 'estado'");
    if (!$tieneEstado) {
        return $con->select("SELECT id_tipo_documento, nombre_documento FROM tipos_documentos ORDER BY nombre_documento") ?: array();
    }
    return $con->select(
        "SELECT id_tipo_documento, nombre_documento, estado FROM tipos_documentos
         WHERE estado = 1 OR id_tipo_documento IN (SELECT DISTINCT tipos_documentos_id FROM clientes)
         ORDER BY estado DESC, nombre_documento"
    ) ?: array();
}

// Devuelve los catalogos necesarios para completar los selectores del formulario
if (isset($_GET['getCatalogosCliente'])) {
    if (!isset($_SESSION['user_login_status']) || $_SESSION['user_login_status'] != 1) {
        responderCliente('error', 'La sesión no es válida.', array(), 401);
    }
    $con = new DB();
    responderCliente('ok', '', array(
        'documentos' => documentosActivos($con),
        'nacionalidades' => $con->select("SELECT id_nacionalidad, descripcion_nacionalidad FROM nacionalidades ORDER BY descripcion_nacionalidad") ?: array()
    ));
}

// Busca candidatos a garante y excluye el expediente actual de los resultados
if (isset($_GET['buscarGarantes'])) {
    if (!isset($_SESSION['user_login_status']) || $_SESSION['user_login_status'] != 1) {
        responderCliente('error', 'La sesión no es válida.', array(), 401);
    }
    $termino = isset($_GET['termino']) && is_string($_GET['termino']) ? trim($_GET['termino']) : '';
    $excluir = isset($_GET['excluir']) ? (int) $_GET['excluir'] : 0;
    $con = new DB();
    $garantes = $con->select(
        "SELECT c.id_cliente, c.numero_documento, c.nombres_cliente, c.apellidos_clientes,
                t.numero AS telefono, (c.limite_credito IS NOT NULL) AS es_cliente
         FROM clientes c
         LEFT JOIN clientes_telefonos t ON t.clientes_id = c.id_cliente AND t.principal = 1
         WHERE c.id_cliente <> ?
           AND (c.numero_documento LIKE ? OR c.nombres_cliente LIKE ? OR c.apellidos_clientes LIKE ?)
         ORDER BY c.nombres_cliente, c.apellidos_clientes
         LIMIT 100",
        "isss",
        array($excluir, '%' . $termino . '%', '%' . $termino . '%', '%' . $termino . '%')
    );
    responderCliente('ok', '', array('data' => $garantes ?: array()));
}

// Crea un garante desde el formulario rapido, junto con su telefono y datos laborales
if (isset($_POST['crearGaranteRapido'])) {
    if (!isset($_SESSION['user_login_status']) || $_SESSION['user_login_status'] != 1 || empty($_SESSION['id_usuario'])) {
        responderCliente('error', 'La sesión no es válida.', array(), 401);
    }
    $data = isset($_POST['garante']) ? json_decode($_POST['garante'], true) : null;
    if (!is_array($data)) {
        responderCliente('error', 'Los datos del garante no tienen un formato válido.', array(), 400);
    }
    $error = validarPersonaGarante($data, false);
    if ($error) responderCliente('error', $error, array(), 422);
    $error = validarDatosLaborales($data);
    if ($error) responderCliente('error', $error, array(), 422);

    $phone = array(
        'tipo' => isset($data['tipo_telefono']) ? $data['tipo_telefono'] : '',
        'numero' => isset($data['telefono']) ? trim($data['telefono']) : '',
        'principal' => 1
    );
    if (!in_array($phone['tipo'], array('Celular', 'Residencial', 'Trabajo'), true) || !validarTelefonoCliente($phone['numero'])) {
        responderCliente('error', 'Ingrese un teléfono principal válido.', array(), 422);
    }
    $con = new DB();
    if (documentoEnUso($con, $data['numero_documento'])) {
        responderCliente('error', 'Ya existe un expediente con ese número de documento.', array(), 409);
    }
    // Mantiene el garante y sus registros relacionados como una sola operacion
    try {
        $con->beginTransaction();
        $con->insert(
            "INSERT INTO clientes (numero_documento, nombres_cliente, apellidos_clientes, fecha_nacimiento, estado_civil, correo, direccion, referencia_direccion, limite_credito, estado, nacionalidades_id, tipos_documentos_id, usuario_creacion_id)
             VALUES (?, ?, ?, ?, ?, '', ?, '', NULL, 1, ?, ?, ?)",
            "ssssssiii",
            array(
                $data['numero_documento'],
                $data['nombres_cliente'],
                $data['apellidos_clientes'],
                $data['fecha_nacimiento'],
                $data['estado_civil'],
                $data['direccion'],
                (int) $data['nacionalidades_id'],
                (int) $data['tipos_documentos_id'],
                (int) $_SESSION['id_usuario']
            )
        );
        $garanteId = $con->getLastInsertId();
        if ($garanteId <= 0) throw new Exception('No se pudo crear el registro del garante.');
        guardarTelefonoCliente($con, $garanteId, $phone);
        guardarEmpresaCliente($con, $garanteId, $data);
        $con->commit();

        responderCliente('ok', 'Garante creado correctamente.', array('garante' => array(
            'id' => $garanteId,
            'documento' => $data['numero_documento'],
            'nombre' => trim($data['nombres_cliente'] . ' ' . $data['apellidos_clientes']),
            'telefono' => $phone['numero']
        )));
    } catch (Exception $exception) {
        $con->rollback();
        error_log($exception->getMessage());
        responderCliente('error', 'No se pudo guardar el garante. Revise los datos e intente nuevamente.', array(), 500);
    }
}

// Crea o actualiza el expediente completo y sus registros relacionados
if (isset($_POST['guardarExpediente'])) {
    if (!isset($_SESSION['user_login_status']) || $_SESSION['user_login_status'] != 1 || empty($_SESSION['id_usuario'])) {
        responderCliente('error', 'La sesión no es válida.', array(), 401);
    }
    $data = isset($_POST['expediente']) ? json_decode($_POST['expediente'], true) : null;
    if (!is_array($data)) {
        responderCliente('error', 'Los datos del expediente no tienen un formato válido.', array(), 400);
    }

    // Determina el perfil antes de aplicar sus reglas de validacion
    $profile = isset($data['tipo_perfil']) ? $data['tipo_perfil'] : '';
    if (!in_array($profile, array('cliente', 'garante'), true)) {
        responderCliente('error', 'El perfil seleccionado no es válido.', array(), 422);
    }
    $clientProfile = $profile === 'cliente';
    $error = validarPersonaGarante($data, $clientProfile);
    if ($error) responderCliente('error', $error, array(), 422);
    $company = isset($data['empresa']) && is_array($data['empresa']) ? $data['empresa'] : array();
    $error = validarDatosLaborales($company);
    if ($error) responderCliente('error', $error, array(), 422);

    // Exige telefonos validos y exactamente un telefono principal
    $phones = isset($data['telefonos']) && is_array($data['telefonos']) ? $data['telefonos'] : array();
    $principalCount = 0;
    foreach ($phones as $phone) {
        if (!isset($phone['tipo'], $phone['numero']) || !in_array($phone['tipo'], array('Celular', 'Residencial', 'Trabajo'), true) || !validarTelefonoCliente(trim((string) $phone['numero']))) {
            responderCliente('error', 'Revise los teléfonos ingresados.', array(), 422);
        }
        if (!empty($phone['principal'])) $principalCount++;
    }
    if (count($phones) < 1 || $principalCount !== 1) {
        responderCliente('error', 'Registre al menos un teléfono y marque exactamente uno como principal.', array(), 422);
    }

    // Limpia la lista de garantes y aplica sus reglas segun el perfil
    $guarantors = isset($data['garantes']) && is_array($data['garantes']) ? array_values(array_unique(array_map('intval', $data['garantes']))) : array();
    if ($clientProfile && count($guarantors) < 1) {
        responderCliente('error', 'Asocie al menos un garante al cliente.', array(), 422);
    }
    if (!$clientProfile && count($guarantors) > 0) {
        responderCliente('error', 'El perfil Solo Garante no puede asociar otros garantes.', array(), 422);
    }
    // Familiares y referencias solo forman parte de un perfil de cliente
    $families = isset($data['familiares']) && is_array($data['familiares']) ? $data['familiares'] : array();
    $personalReferences = isset($data['referencias']) && is_array($data['referencias']) ? $data['referencias'] : array();
    if ($clientProfile) {
        foreach ($families as $family) {
            if (empty($family['nombre']) || empty($family['parentesco']) || empty($family['telefono']) || empty($family['direccion'])) {
                responderCliente('error', 'Complete todos los datos de cada familiar agregado.', array(), 422);
            }
            if (!validarNombreCliente(trim((string) $family['nombre']))) {
                responderCliente('error', 'El nombre del familiar solo puede contener letras.', array(), 422);
            }
            if (strlen((string) $family['nombre']) > 40 || strlen((string) $family['parentesco']) > 20) {
                responderCliente('error', 'Uno de los datos del familiar excede el máximo permitido.', array(), 422);
            }
            if (!validarTelefonoCliente((string) $family['telefono'])) {
                responderCliente('error', 'El teléfono del familiar no es válido.', array(), 422);
            }
        }
        foreach ($personalReferences as $reference) {
            if (empty($reference['nombre']) || empty($reference['telefono'])) {
                responderCliente('error', 'Complete todos los datos de cada referencia agregada.', array(), 422);
            }
            if (!validarNombreCliente(trim((string) $reference['nombre']))) {
                responderCliente('error', 'El nombre de la referencia solo puede contener letras.', array(), 422);
            }
            if (strlen((string) $reference['nombre']) > 60) {
                responderCliente('error', 'Uno de los datos de la referencia excede el máximo permitido.', array(), 422);
            }
            if (!validarTelefonoCliente((string) $reference['telefono'])) {
                responderCliente('error', 'El teléfono de la referencia no es válido.', array(), 422);
            }
        }
    } else {
        $families = array();
        $personalReferences = array();
    }

    // Comprueba duplicados y que todos los garantes asociados existan
    $con = new DB();
    $id = isset($data['id_cliente']) ? (int) $data['id_cliente'] : 0;
    if (documentoEnUso($con, $data['numero_documento'], $id)) {
        responderCliente('error', 'Ya existe un expediente con ese número de documento.', array(), 409);
    }
    foreach ($guarantors as $guarantorId) {
        if ($guarantorId <= 0 || $guarantorId === $id || empty($con->select("SELECT id_cliente FROM clientes WHERE id_cliente = ?", "i", array($guarantorId)))) {
            responderCliente('error', 'Uno de los garantes seleccionados no es válido.', array(), 422);
        }
    }

    // Guarda los cambios en una transaccion para evitar expedientes parciales
    try {
        $con->beginTransaction();
        if ($clientProfile && (!isset($data['limite_credito']) || !is_numeric($data['limite_credito']) || (float) $data['limite_credito'] <= 0 || (float) $data['limite_credito'] > 99999999.99)) {
            throw new InvalidArgumentException('El límite de crédito debe ser mayor que cero.');
        }
        $limit = $clientProfile ? (float) $data['limite_credito'] : null;
        $baseParams = array(
            $data['numero_documento'],
            $data['nombres_cliente'],
            $data['apellidos_clientes'],
            $data['fecha_nacimiento'],
            $data['estado_civil'],
            isset($data['correo']) ? $data['correo'] : '',
            $data['direccion'],
            isset($data['referencia_direccion']) ? $data['referencia_direccion'] : ''
        );
        $state = isset($data['estado']) && (string) $data['estado'] === '0' ? 0 : 1;
        if ($id > 0) {
            // Actualiza el registro principal antes de reemplazar sus datos relacionados
            $existing = $con->select("SELECT id_cliente FROM clientes WHERE id_cliente = ? LIMIT 1", "i", array($id));
            if (empty($existing)) throw new InvalidArgumentException('El expediente que intenta editar no existe.');
            if ($clientProfile) {
                $con->update(
                    "UPDATE clientes SET numero_documento=?, nombres_cliente=?, apellidos_clientes=?, fecha_nacimiento=?, estado_civil=?, correo=?, direccion=?, referencia_direccion=?, limite_credito=?, estado=?, nacionalidades_id=?, tipos_documentos_id=?, usuario_modificacion_id=? WHERE id_cliente=?",
                    str_repeat('s', 8) . 'd' . str_repeat('i', 5),
                    array_merge($baseParams, array($limit, $state, (int) $data['nacionalidades_id'], (int) $data['tipos_documentos_id'], (int) $_SESSION['id_usuario'], $id))
                );
            } else {
                $con->update(
                    "UPDATE clientes SET numero_documento=?, nombres_cliente=?, apellidos_clientes=?, fecha_nacimiento=?, estado_civil=?, correo=?, direccion=?, referencia_direccion=?, limite_credito=NULL, estado=?, nacionalidades_id=?, tipos_documentos_id=?, usuario_modificacion_id=? WHERE id_cliente=?",
                    str_repeat('s', 8) . str_repeat('i', 5),
                    array_merge($baseParams, array($state, (int) $data['nacionalidades_id'], (int) $data['tipos_documentos_id'], (int) $_SESSION['id_usuario'], $id))
                );
            }
            // Los registros relacionados se reconstruyen con los datos recibidos
            $con->delete("DELETE FROM clientes_telefonos WHERE clientes_id = ?", "i", array($id));
            $con->delete("DELETE FROM clientes_empresas WHERE clientes_id = ?", "i", array($id));
            $con->delete("DELETE FROM clientes_familiares WHERE clientes_id = ?", "i", array($id));
            $con->delete("DELETE FROM clientes_referencias WHERE clientes_id = ?", "i", array($id));
            $con->delete("DELETE FROM clientes_garantes WHERE clientes_id = ?", "i", array($id));
        } else {
            // Inserta un expediente nuevo; el limite solo aplica al perfil cliente
            if ($clientProfile) {
                $con->insert(
                    "INSERT INTO clientes (numero_documento, nombres_cliente, apellidos_clientes, fecha_nacimiento, estado_civil, correo, direccion, referencia_direccion, limite_credito, estado, nacionalidades_id, tipos_documentos_id, usuario_creacion_id)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    str_repeat('s', 8) . 'd' . str_repeat('i', 4),
                    array_merge($baseParams, array($limit, $state, (int) $data['nacionalidades_id'], (int) $data['tipos_documentos_id'], (int) $_SESSION['id_usuario']))
                );
            } else {
                $con->insert(
                    "INSERT INTO clientes (numero_documento, nombres_cliente, apellidos_clientes, fecha_nacimiento, estado_civil, correo, direccion, referencia_direccion, limite_credito, estado, nacionalidades_id, tipos_documentos_id, usuario_creacion_id)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, ?, ?)",
                    str_repeat('s', 8) . str_repeat('i', 4),
                    array_merge($baseParams, array($state, (int) $data['nacionalidades_id'], (int) $data['tipos_documentos_id'], (int) $_SESSION['id_usuario']))
                );
            }
            $id = $con->getLastInsertId();
            if ($id <= 0) throw new Exception('No se pudo crear el expediente.');
        }

        // Guarda telefonos, empleo, familiares, referencias y garantes asociados
        foreach ($phones as $phone) guardarTelefonoCliente($con, $id, $phone);
        guardarEmpresaCliente($con, $id, $company);
        foreach ($families as $family) {
            $saved = $con->insert(
                "INSERT INTO clientes_familiares (cercano, nombre, parentesco, telefono, direccion, clientes_id) VALUES (?, ?, ?, ?, ?, ?)",
                "issssi",
                array(!empty($family['cercano']) ? 1 : 0, $family['nombre'], $family['parentesco'], $family['telefono'], $family['direccion'], $id)
            );
            if ($saved <= 0) throw new Exception('No se pudo guardar un familiar.');
        }
        foreach ($personalReferences as $reference) {
            $saved = $con->insert(
                "INSERT INTO clientes_referencias (nombre, telefono, clientes_id) VALUES (?, ?, ?)",
                "ssi",
                array($reference['nombre'], $reference['telefono'], $id)
            );
            if ($saved <= 0) throw new Exception('No se pudo guardar una referencia.');
        }
        foreach ($guarantors as $guarantorId) {
            $saved = $con->insert(
                "INSERT INTO clientes_garantes (id_garante, fecha_asignacion, clientes_id) VALUES (?, NOW(), ?)",
                "ii",
                array($guarantorId, $id)
            );
            if ($saved <= 0) throw new Exception('No se pudo asociar un garante.');
        }
        // Confirma todos los cambios una vez guardadas las relaciones
        $con->commit();
        responderCliente('ok', 'Expediente guardado correctamente.', array('id_cliente' => $id));
    } catch (Exception $exception) {
        $con->rollback();
        if ($exception instanceof InvalidArgumentException) {
            responderCliente('error', $exception->getMessage(), array(), 422);
        }
        error_log($exception->getMessage());
        responderCliente('error', 'No se pudo guardar el expediente. Revise los datos e intente nuevamente.', array(), 500);
    }
}

// Filtra expedientes por rango, estado, estado civil, nacionalidad, texto y perfil
if (isset($_GET['getClientes'])) {

    $parametros = isset($_GET['parametros']) && is_array($_GET['parametros']) ? $_GET['parametros'] : array();
    $rango_min = (int) ($parametros['rangoMin'] ?? 0);
    $rango_max = (int) ($parametros['rangoMax'] ?? 500000);
    $input = trim((string) ($parametros['input'] ?? ''));
    $estado_civil = (string) ($parametros['estado_civil'] ?? '');
    $estado = (string) ($parametros['estado'] ?? '');
    $nacionalidad = (string) ($parametros['nacionalidad'] ?? '');
    $garante = (string) ($parametros['garante'] ?? '');

    $where = "and (t1.limite_credito BETWEEN ? and ? OR t1.limite_credito IS NULL) ";

    $parametros_sql = [];
    $param_type = "ii";

    $parametros_sql[] = $rango_min;
    $parametros_sql[] = $rango_max;

    $inner = "";



    if ($estado != "") {
        $parametros_sql[] = $estado;
        $param_type .= "i";
        $where .= "and t1.estado = ? ";
    }

    if ($estado_civil != "") {
        $parametros_sql[] = $estado_civil;
        $param_type .= "s";
        $where .= "and t1.estado_civil = ? ";
    }

    if ($nacionalidad != "") {
        $parametros_sql[] = $nacionalidad;
        $param_type .= "i";
        $where .= "and t1.nacionalidades_id = ? ";
    }

    if ($input != "") {
        $parametros_sql[] = "%" . $input . "%";
        $param_type .= "s";
        $where .= "and CONCAT_WS(' ', t1.nombres_cliente, t1.apellidos_clientes, t1.numero_documento, t3.numero) LIKE ? ";
    }

    if ($garante === '0') {
        $where .= "and t1.limite_credito IS NOT NULL ";
    } else if ($garante === '1') {
        // Solo personas que figuran como garantes de algún cliente (sin repetirlas)
        $where .= "and EXISTS (SELECT 1 FROM clientes_garantes t4 WHERE t4.id_garante = t1.id_cliente) ";
    }

    $con = new DB();
    $clientes = $con->select("SELECT t1.id_cliente,t1.nombres_cliente,t1.apellidos_clientes,t1.numero_documento, t1.estado_civil,t1.limite_credito,t3.numero,t2.descripcion_nacionalidad, t1.estado 
    FROM clientes t1 INNER JOIN nacionalidades t2 on t1.nacionalidades_id=t2.id_nacionalidad INNER JOIN clientes_telefonos t3 on t3.clientes_id=t1.id_cliente $inner
    WHERE t3.principal=1 $where", $param_type, $parametros_sql);

    echo json_encode(array('data' => $clientes));
}

// Devuelve clientes activos con credito y un resumen de sus prestamos vigentes
if (isset($_GET['seleccionarClientes'])) {
    $con = new DB();
    $sql = "SELECT t1.id_cliente, t2.numero, t1.numero_documento, t1.nombres_cliente, t1.apellidos_clientes, t1.limite_credito, COUNT(t3.id_prestamos) AS prestamos_activos, 
    COALESCE(SUM(t3.capital_pendiente), 0) AS capital_adeudado, (t1.limite_credito - COALESCE(SUM(t3.capital_pendiente), 0)) AS limite_disponible 
    FROM clientes t1 INNER JOIN clientes_telefonos t2 ON t1.id_cliente = t2.clientes_id AND t2.principal = 1 LEFT JOIN prestamos t3 ON t1.id_cliente = t3.clientes_id AND t3.estado = 1 
    WHERE t1.estado = 1 AND t1.limite_credito IS NOT NULL AND t1.limite_credito > 0 GROUP BY t1.id_cliente, t2.numero, t1.numero_documento, t1.nombres_cliente, t1.apellidos_clientes, t1.limite_credito";
    $clientes = $con->select($sql);
    echo json_encode(array('data' => $clientes));

}

if (isset($_GET['getDetalleCliente'])) {
    header('Content-Type: application/json; charset=utf-8');

    $id = (int) $_GET['idCliente'];
    $con = new DB();

    // Recupera los datos principales, la nacionalidad, el documento y la deuda activa
    $cliente = $con->select("
        SELECT c.*, n.descripcion_nacionalidad, td.nombre_documento,
               COALESCE((SELECT SUM(capital_pendiente) FROM prestamos WHERE clientes_id = c.id_cliente AND estado = 1), 0) AS capital_adeudado
        FROM clientes c
        INNER JOIN nacionalidades n ON c.nacionalidades_id = n.id_nacionalidad
        INNER JOIN tipos_documentos td ON c.tipos_documentos_id = td.id_tipo_documento
        WHERE c.id_cliente = ?
    ", "i", [$id]);

    if (empty($cliente)) {
        echo json_encode(['status' => 'error', 'message' => 'Registro no encontrado.']);
        exit;
    }

    // Carga telefonos, empleo, familiares y referencias del expediente
    $telefonos = $con->select("SELECT tipo_telefono, numero, principal FROM clientes_telefonos WHERE clientes_id = ? ORDER BY principal DESC", "i", [$id]) ?? [];
    $empresa = $con->select("SELECT * FROM clientes_empresas WHERE clientes_id = ? LIMIT 1", "i", [$id]) ?? [];
    $familiares = $con->select("SELECT * FROM clientes_familiares WHERE clientes_id = ?", "i", [$id]) ?? [];
    $referencias = $con->select("SELECT * FROM clientes_referencias WHERE clientes_id = ?", "i", [$id]) ?? [];

    // Obtiene los garantes vinculados y sus datos de contacto
    $garantes = $con->select("
        SELECT cg.id_garante, cg.fecha_asignacion,
               g.numero_documento, CONCAT(g.nombres_cliente, ' ', g.apellidos_clientes) AS nombre_completo,
               t.numero AS telefono
        FROM clientes_garantes cg
        INNER JOIN clientes g ON cg.id_garante = g.id_cliente
        LEFT JOIN clientes_telefonos t ON g.id_cliente = t.clientes_id AND t.principal = 1
        WHERE cg.clientes_id = ?
    ", "i", [$id]) ?? [];

    echo json_encode([
        'status' => 'ok',
        'cliente' => $cliente[0],
        'telefonos' => $telefonos,
        'empresa' => $empresa[0] ?? null,
        'familiares' => $familiares,
        'referencias' => $referencias,
        'garantes' => $garantes
    ]);

}