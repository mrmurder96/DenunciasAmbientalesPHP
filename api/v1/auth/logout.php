<?php
/**
 * API de Logout
 * POST /api/v1/auth/logout
 */

require_once __DIR__ . '/../../ApiResponse.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';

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
    // Verificar autenticación
    $user = AuthMiddleware::authenticate();
    
    // Limpiar token de sesión
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    
    // Limpiar variables de sesión relacionadas con API
    unset($_SESSION['api_token']);
    unset($_SESSION['usuario']);
    
    // Destruir la sesión completamente
    session_destroy();
    
    ApiResponse::success(null, 'Logout exitoso');
    
} catch (Exception $e) {
    error_log('Error en logout API: ' . $e->getMessage());
    ApiResponse::error('Error interno del servidor', 500);
}
