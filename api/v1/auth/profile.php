<?php
/**
 * API de Perfil de Usuario
 * GET /api/v1/auth/profile
 */

require_once __DIR__ . '/../../ApiResponse.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

// Headers CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Validar método
ApiResponse::validateMethod(['GET']);

try {
    // Verificar autenticación
    $user = AuthMiddleware::authenticate();
    
    require_once __DIR__ . '/../../../models/Usuarios.php';
    $userModel = new Usuarios();
    $fullUser = $userModel->getWithRole($user['idUsuario']);
    
    if (!$fullUser) {
        $fullUser = $user; // Usar datos del middleware si no se encuentra
    }
    
    ApiResponse::success([
        'id' => $fullUser['idUsuario'],
        'username' => $fullUser['nombreUsuario'],
        'fullName' => ($fullUser['nombres'] ?? '') . ' ' . ($fullUser['apellidos'] ?? ''),
        'email' => $fullUser['correo'],
        'role' => $fullUser['rolNombre'] ?? $fullUser['nombreRol'] ?? 'Usuario',
        'institution' => $fullUser['institucion'] ?? null,
        'state' => $fullUser['estado']
    ], 'Perfil obtenido exitosamente');
    
} catch (Exception $e) {
    error_log('Error en profile API: ' . $e->getMessage());
    ApiResponse::error('Error interno del servidor', 500);
}
