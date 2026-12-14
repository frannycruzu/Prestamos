<?php

//print_r($_SESSION);

// include the configs / constants for the database connection
// require_once("config/db.php");
// require_once("config/conexion.php");

// load the login class
require_once("config/classLogin.php");




//$info = get_info();
//$title = $info['data']['app_name'] . " | Login";





// create a login object. when this object is created, it will do all login/logout stuff automatically
// so this single line handles the entire login process. in consequence, you can simply ...
$login = new Login();

// ... ask if we are logged in here:
if ($login->isUserLoggedIn() == true) {
    // the user is logged in. you can do whatever you want here.
    // for demonstration purposes, we simply show the "you are logged in" view.
    header("Location: index.php");
    exit;
} else {
    // the user is not logged in. you can do whatever you want here.
    // for demonstration purposes, we simply show the "you are not logged in" view.
?>




    <!DOCTYPE html>
    <html lang="es">

    <head>
        <meta charset="UTF-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Iniciar sesión | CrediGest</title>

        <link rel="stylesheet" href="src/css/bootstrap.min.css">

        <link rel="stylesheet" href="src/css/all.min.css">

        <style>
            body {
                background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
                min-height: 100vh;
                min-height: 100dvh;
                margin: 0;
                padding: 1.5rem 0;
                display: flex;
                align-items: center;
                justify-content: center;
                font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            }

            .login-card {
                width: 100%;
                max-width: 410px;
                border: none;
                border-radius: 1rem;
                box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.35);
                overflow: hidden;
                background-color: #ffffff;
            }

            .login-header {
                background-color: #212529;
                color: #ffffff;
                padding: 2rem 1.5rem 1.75rem;
                text-align: center;
            }

            .login-icon {
                width: 60px;
                height: 60px;
                /* background-color: #0d6efd; */
                color: #ffffff;
                border-radius: 50%;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 1.75rem;
                margin-bottom: 0.75rem;
                /* box-shadow: 0 4px 12px rgba(13, 110, 253, 0.4); */
            }

            .form-control:focus {
                border-color: #0d6efd;
                box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.15);
            }

            .input-group-text {
                background-color: #f8f9fa;
                color: #6c757d;
            }

            .btn-login {
                padding: 0.65rem;
                font-weight: 600;
                letter-spacing: 0.3px;
                border-radius: 0.5rem;
                transition: all 0.2s ease-in-out;
            }

            .btn-login:hover {
                transform: translateY(-1px);
                box-shadow: 0 4px 12px rgba(13, 110, 253, 0.3);
            }

            .alerta {
                margin-top: 1.25rem;
                max-width: 410px;
                text-align: center;
            }

            .login-contenedor {
                width: 100%;
                max-width: 410px;
                margin: 0 auto;
            }

            @media (max-width: 400px) {
                .login-header {
                    padding: 1.5rem 1rem 1.25rem;
                }

                .login-card .card-body {
                    padding: 1.25rem !important;
                }
            }
        </style>
    </head>

    <body>
        <main class="px-3 w-100">

            <div class="login-contenedor">

                <div class="card login-card">

                    <!-- Encabezado oscuro-->
                    <div class="login-header">
                        <div class="login-icon">
                            <i class="fas fa-hand-holding-usd"></i>
                        </div>
                        <h4 class="mb-1 fw-bold">Sistema de Préstamos</h4>
                        <p class="text-white-50 small mb-0">Ingresa tus credenciales para continuar</p>
                    </div>

                    <!-- Cuerpo del formulario -->
                    <div class="card-body p-4">
                        <form action="" method="POST">

                            <!-- Campo Usuario o Correo -->
                            <div class="mb-3">
                                <label for="user_name" class="form-label fw-semibold small text-secondary">
                                    Usuario o Correo Electrónico
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-user"></i>
                                    </span>
                                    <input type="text"
                                        class="form-control"
                                        id="user_name"
                                        name="user_name"
                                        placeholder="Ej. admin o usuario@correo.com"
                                        value="<?= htmlspecialchars($_POST['user_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        autocomplete="username"
                                        autocapitalize="none"
                                        required
                                        autofocus>
                                </div>
                            </div>

                            <!-- Campo Contraseña -->
                            <div class="mb-4">
                                <label for="user_password" class="form-label fw-semibold small text-secondary">
                                    Contraseña
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fas fa-lock"></i>
                                    </span>
                                    <input type="password"
                                        class="form-control"
                                        id="user_password"
                                        name="user_password"
                                        placeholder="••••••••"
                                        autocomplete="current-password"
                                        required>
                                </div>
                            </div>

                            <!-- Botón Submit (name="login" coincide con tu clase Login) -->
                            <div class="d-grid">
                                <button type="submit" name="login" class="btn btn-primary btn-login">
                                    <i class="fas fa-right-to-bracket me-1"></i> Iniciar Sesión
                                </button>
                            </div>

                        </form>
                    </div>

                    <!-- Pie de tarjeta -->
                    <div class="card-footer bg-light text-center py-3 border-0">
                        <span class="text-muted small">Acceso exclusivo para personal autorizado</span>
                    </div>

                </div>


                <div class="alerta">
                    <?php
                    // show potential errors / feedback (from login object)
                    if (isset($login)) {
                        if ($login->errors) {
                    ?>
                            <div class="alert alert-danger alert-dismissible" role="alert">
                                <strong>Error!</strong>

                                <?php
                                foreach ($login->errors as $error) {
                                    echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8');
                                }
                                ?>
                            </div>
                        <?php
                        }
                        if ($login->messages) {
                        ?>
                            <div class="alert alert-success alert-dismissible" role="alert">
                                <strong>Aviso!</strong>
                                <?php
                                foreach ($login->messages as $message) {
                                    echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
                                }
                                ?>
                            </div>
                    <?php
                        }
                    }
                    ?>
                </div>

            </div>
        </main>

    </body>

    </html>



<?php
}
