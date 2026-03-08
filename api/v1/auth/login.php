<?php
/**
 * API de Login - Autenticación para aplicación móvil
 * POST /api/v1/auth/login
 */

require_once __DIR__ . '/../../ApiResponse.php';
require_once __DIR__ . '/../../../controllers/LoginController.php';

// Headers CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Validar método
ApiResponse::validateMethod(['POST']);

try {
    // Obtener datos del request
    $input = ApiResponse::getJsonInput();
    
    // Validar campos requeridos
    ApiResponse::validateRequired($input, ['usuario', 'contrasena']);
    
    $usuario = trim($input['usuario']);
    $contrasena = $input['contrasena'];
    
    // Intentar login
    $loginController = new LoginController();
    $result = $loginController->login($usuario, $contrasena);
    
    if (isset($result['success'])) {
        // Login exitoso - obtener usuario de la sesión
        require_once __DIR__ . '/../../../models/Usuarios.php';
        $userModel = new Usuarios();
        
        // Obtener el usuario completo con información de rol
        $user = $userModel->getWithRole($_SESSION['usuario']['idUsuario']);
        
        if (!$user) {
            $user = $_SESSION['usuario'];
            $user['rolNombre'] = 'Usuario'; // Fallback
        }
        
        // Generar token fijo que nunca expira (basado en ID de usuario)
        $token = 'SIGMAEC_TOKEN_' . $user['idUsuario'] . '_PERMANENTE_' . hash('sha256', $user['idUsuario'] . 'SIGMAEC_SECRET_KEY_2025');
        
        // Almacenar el token permanente en sesión
        $_SESSION['api_token'] = $token;
        
        ApiResponse::success([
            'token' => $token,
            'user' => [
                'id' => $user['idUsuario'],
                'username' => $user['nombreUsuario'],
                'fullName' => ($user['nombres'] ?? '') . ' ' . ($user['apellidos'] ?? ''),
                'email' => $user['correo'],
                'role' => $user['rolNombre'] ?? $user['nombreRol'] ?? 'Usuario',
                'institution' => $user['institucion'] ?? null
            ]
        ], 'Login exitoso');
        
    } else if (isset($result['change_password'])) {
        // Requiere cambio de contraseña
        ApiResponse::error('Debe cambiar su contraseña', 202, [
            'change_password_required' => true,
            'idUsuario' => $result['idUsuario']
        ]);
        
    } else {
        // Error de login
        ApiResponse::error($result['error'] ?? 'Error de autenticación', 401);
    }
    
} catch (Exception $e) {
    error_log('Error en login API: ' . $e->getMessage());
    ApiResponse::error('Error interno del servidor', 500);
}
