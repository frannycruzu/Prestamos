<?php
require_once __DIR__ . '/../config/auth.php';
requerirAdminAjax();
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../funciones.php';

if (isset($_POST["registarUsuario"])) {

    $parametros = $_POST["parametros"] ?? [];
    $accion = ($_POST["accion"] ?? '') === "editar" ? "editar" : "registrar";

    $id      = (int)($parametros["idUsuario"] ?? 0);
    $nombre  = trim($parametros["nombre"] ?? '');
    $usuario = trim($parametros["usuario"] ?? '');
    $rol     = $parametros["rol"] ?? '';
    $correo  = trim($parametros["correo"] ?? '');
    $estado  = (string)($parametros["estado"] ?? '');
    $pass    = $_POST["password"] ?? '';

    // El id solo es obligatorio al editar; el estado puede ser "0" (Inactivo)
    if (!validarParametros([$nombre, $usuario, $rol, $correo, $estado]) || ($accion === "editar" && $id <= 0)) {
        echo json_encode(array("estatus" => 0, "mensaje" => 'Campos sin llenar'));
        exit;
    }

    if (!in_array($rol, ['Administrador', 'Oficial', 'Cajero'], true) || !in_array($estado, ['0', '1'], true)) {
        echo json_encode(array("estatus" => 0, "mensaje" => 'El rol o el estado no son válidos'));
        exit;
    }

    if (!validarCorreo($correo)) {
        echo json_encode(array("estatus" => 0, "mensaje" => 'El correo es invalido'));
        exit;
    }

    if ($accion === "registrar" && !validadClave($pass)) {
        echo json_encode(array("estatus" => 0, "mensaje" => 'La clave debe tener mínimo 8 caracteres, letras, números y un símbolo'));
        exit;
    }

    $id_usuario_sesion = (int)$_SESSION['id_usuario'];
    $con = new DB();

    // Evita usuarios o correos duplicados
    $duplicado = $con->select(
        "SELECT id_usuario FROM usuarios WHERE (usuario = ? OR correo = ?) AND id_usuario <> ? LIMIT 1",
        "ssi",
        [$usuario, $correo, $id]
    );
    if (!empty($duplicado)) {
        echo json_encode(array("estatus" => 0, "mensaje" => 'Ya existe un usuario con ese nombre de usuario o correo'));
        exit;
    }

    // Un administrador no puede desactivarse ni quitarse el rol a sí mismo
    if ($accion === "editar" && $id === $id_usuario_sesion && ($estado !== '1' || $rol !== 'Administrador')) {
        echo json_encode(array("estatus" => 0, "mensaje" => 'No puede desactivar ni cambiar el rol de su propio usuario'));
        exit;
    }

    try {
        if ($accion === "registrar") {
            $passwordHash = password_hash($pass, PASSWORD_DEFAULT);
            $sql = "INSERT INTO usuarios
                (nombre_completo, usuario, correo, password_hash, rol, estado, usuario_creacion_id) VALUES(?,?,?,?,?,?,?)";
            $resultado = $con->insert($sql, "sssssii", [$nombre, $usuario, $correo, $passwordHash, $rol, (int)$estado, $id_usuario_sesion]);
        } else {
            $sql = "UPDATE usuarios SET nombre_completo=?,usuario=?,correo=?,rol=?,estado=?,usuario_modificacion_id=? WHERE id_usuario=?";
            $con->update($sql, "ssssiii", [$nombre, $usuario, $correo, $rol, (int)$estado, $id_usuario_sesion, $id]);
            // UPDATE devuelve 0 filas si no hubo cambios: se considera correcto
            $resultado = 1;
        }
    } catch (Throwable $e) {
        error_log('registarUsuario: ' . $e->getMessage());
        echo json_encode(array("estatus" => 0, "mensaje" => 'No se pudo guardar el usuario'));
        exit;
    }

    echo json_encode(array("estatus" => $resultado));
    exit;
}

if (isset($_GET['getUsuarios'])) {
    $parametros = $_GET['parametros'] ?? [];
    $general = "%" . ($parametros['general'] ?? '') . "%";
    $rol = $parametros['rol'] ?? '';
    $estado = $parametros['estado'] ?? '';

    $where = "";
    $parametros_sql = [];
    $parametros_sql[] = $general;
    $param_type = "s";

    if ($estado != "") {
        $parametros_sql[] = $estado;
        $param_type .= "i";
        $where .= "and estado = ? ";
    }

    if ($rol != "") {
        $parametros_sql[] = $rol;
        $param_type .= "s";
        $where .= "and rol = ? ";
    }

    $con = new DB();
    $sql = "SELECT id_usuario,nombre_completo,usuario,correo,rol,fecha_creacion,estado FROM usuarios WHERE CONCAT_WS(' ',nombre_completo, usuario, correo) LIKE ? $where";
    $usuarios = $con->select($sql, $param_type, $parametros_sql);
    echo json_encode(array("data" => $usuarios));
}

if (isset($_POST['cambioEstadoUsuario'])) {

    $id_usuario = (int)($_POST['id_usuario'] ?? 0);
    $estado = $_POST['estado'] ?? '';

    if ($id_usuario === (int)$_SESSION['id_usuario']) {
        echo json_encode(array("estatus" => 0, "mensaje" => 'No puede desactivar su propio usuario'));
        exit;
    }

    $estado = ($estado == 0) ? 1 : 0;
    $sql = "UPDATE usuarios SET estado=? WHERE id_usuario=?";
    $con = new DB();
    $resultado = $con->update($sql, "ii", [$estado, $id_usuario]);

    echo json_encode(array("estatus" => $resultado));
}
