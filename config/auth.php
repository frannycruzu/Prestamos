<?php
require_once __DIR__ . '/app.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function usuarioAutenticado(): bool
{
    return isset($_SESSION['user_login_status']) && (int) $_SESSION['user_login_status'] === 1;
}

function esAdministrador(): bool
{
    return ($_SESSION['rol'] ?? '') === 'Administrador';
}

function requerirSesionPagina(): void
{
    if (!usuarioAutenticado()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

function requerirSesionAjax(): void
{
    if (!usuarioAutenticado()) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'estatus' => 0, 'message' => 'La sesión expiró. Inicie sesión nuevamente.', 'mensaje' => 'La sesión expiró. Inicie sesión nuevamente.']);
        exit;
    }
}

function requerirAdminAjax(): void
{
    requerirSesionAjax();
    if (!esAdministrador()) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'error', 'estatus' => 0, 'message' => 'No tiene permisos para esta acción.', 'mensaje' => 'No tiene permisos para esta acción.']);
        exit;
    }
}
