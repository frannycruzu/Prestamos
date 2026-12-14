<?php

require_once __DIR__ . '/../vendor/autoload.php';

// Carga las variables del archivo .env desde la raíz del proyecto
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->safeLoad();

/**
 * Clase Login
 * Maneja el inicio y cierre de sesión del sistema de préstamos usando PDO
 */
class Login
{
    /** @var PDO|null Conexión PDO a la base de datos */
    private $db_connection = null;

    /** @var array Colección de mensajes de error */
    public $errors = [];

    /** @var array Colección de mensajes informativos o de éxito */
    public $messages = [];

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (isset($_GET["logout"])) {
            $this->doLogout();
        } elseif (isset($_POST["login"])) {
            $this->dologinWithPostData();
        }
    }

    /**
     * Inicia sesión validando credenciales con PDO y password_verify()
     */
    private function dologinWithPostData()
    {
        if (empty($_POST['user_name'])) {
            $this->errors[] = "El campo usuario o correo está vacío.";
            return;
        }

        if (empty($_POST['user_password'])) {
            $this->errors[] = "El campo contraseña está vacío.";
            return;
        }

        try {
            $host = $_ENV['DB_HOST'];
            $db   = $_ENV['DB_NAME'];
            $user = $_ENV['DB_USER'];
            $pass = $_ENV['DB_PASSWORD'];

            $this->db_connection = new PDO(
                "mysql:host=$host;dbname=$db;charset=utf8mb4",
                $user,
                $pass,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );

            $userInput = trim($_POST['user_name']);
            $passwordInput = $_POST['user_password'];

            // Consulta preparada usando los campos exactos de tu tabla `usuarios`
            $sql = "SELECT id_usuario, nombre_completo, usuario, correo, password_hash, rol, estado
                    FROM usuarios
                    WHERE usuario = :usuario OR correo = :correo
                    LIMIT 1";

            $stmt = $this->db_connection->prepare($sql);
            $stmt->execute([
                'usuario' => $userInput,
                'correo'  => $userInput
            ]);

            $result_row = $stmt->fetch();

            if ($result_row) {
                // Verifica que el estado sea 'Activo' (definido así en tu tabla usuarios)
                if ($result_row->estado === 1) {

                    // Verifica la contraseña contra el hash generado con password_hash(..., PASSWORD_DEFAULT)
                    if (password_verify($passwordInput, $result_row->password_hash)) {

                        // Regenera el ID de sesión para prevenir fijación de sesión (Session Fixation)
                        session_regenerate_id(true);

                        // Guarda los datos del usuario en $_SESSION
                        $_SESSION['id_usuario']        = $result_row->id_usuario;
                        $_SESSION['nombre_completo']   = $result_row->nombre_completo;
                        $_SESSION['usuario']           = $result_row->usuario;
                        $_SESSION['correo']            = $result_row->correo;
                        $_SESSION['rol']               = $result_row->rol;
                        $_SESSION['user_login_status'] = 1;
                    } else {
                        $this->errors[] = "Usuario y/o contraseña no coinciden.";
                    }
                } else {
                    $this->errors[] = "Este usuario no está activo en el sistema.";
                }
            } else {
                $this->errors[] = "Usuario y/o contraseña no coinciden.";
            }
        } catch (PDOException $e) {
            // En producción conviene registrar $e->getMessage() en un log y mostrar mensaje genérico
            $this->errors[] = "Problema de conexión con la base de datos.";
        }
    }

    /**
     * Cierra la sesión actual
     */
    public function doLogout()
    {
        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }

        session_destroy();
        $this->messages[] = "Has sido desconectado.";
        header("Location: /sistema-prestamos/login.php");
    }

    /**
     * Retorna el estado actual de autenticación
     * @return bool
     */
    public function isUserLoggedIn()
    {
        return isset($_SESSION['user_login_status']) && $_SESSION['user_login_status'] == 1;
    }
}
