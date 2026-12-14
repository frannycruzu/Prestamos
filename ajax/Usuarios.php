<?php
session_start();
require_once __DIR__ . '/../config/conexion.php';
require_once "../funciones.php";

if (isset($_POST["registarUsuario"])) {

    $parametros = $_POST["parametros"];

    if (!validarParametros($parametros)) {
        echo (json_encode(array("estatus" => 0, "mensaje" => 'Campos sin llenar')));
        exit;
    }

    $accion = $_POST["accion"];

    $id = $parametros["idUsuario"];
    $nombre = $parametros["nombre"];
    $usuario = $parametros["usuario"];
    $rol = $parametros["rol"];
    $correo = $parametros["correo"];
    $estado = $parametros["estado"];

    $pass = $_POST["password"];


    $id_usuario_sesion = $_SESSION['id_usuario'];
    if (!validarCorreo($correo)) {
        echo (json_encode(array("estatus" => 0, "mensaje" => 'El correo es invalido')));
        exit;
    }

    if (!validadClave($pass) && $accion != "editar") {
        echo (json_encode(array("estatus" => 0, "mensaje" => 'La clave es invalida')));
        exit;
    }

    $passwordHash = password_hash($pass, PASSWORD_DEFAULT);

    $p = array($nombre, $usuario, $correo, $passwordHash, $rol, $estado, $id_usuario_sesion);

    $param_type = "sssssii";
    $con = new DB();
    if ($accion == "registrar") {
        $sql = "INSERT INTO usuarios 
    (nombre_completo, usuario, correo, password_hash, rol, estado, usuario_creacion_id) VALUES(?,?,?,?,?,?,?)";
        $resultado = $con->insert($sql, $param_type, $p);
    } else {
        $param_type = "sssssii";

        $p = array($nombre, $usuario, $correo, $rol, $estado, $id_usuario_sesion, $id);


        $sql = "UPDATE usuarios SET nombre_completo=?,usuario=?,correo=?,rol=?,estado=?,usuario_modificacion_id=? WHERE id_usuario=?";
        $resultado = $con->update($sql, $param_type, $p);
    }

    echo (json_encode(array("estatus" => $resultado)));
}

if (isset($_GET['getUsuarios'])) {
    $parametros = $_GET['parametros'];
    $general = "%" . $parametros['general'] . "%";
    $rol = $parametros['rol'];
    $estado = $parametros['estado'];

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

    $id_usuario = $_POST['id_usuario'];
    $estado = $_POST['estado'];


    $estado = ($estado == 0) ? 1 : 0;
    $sql = "UPDATE usuarios SET estado=? WHERE id_usuario=?";
    $con = new DB();
    $resultado = $con->update($sql, "ii", [$estado, $id_usuario]);

    echo json_encode(array("estatus" => $resultado));
}
