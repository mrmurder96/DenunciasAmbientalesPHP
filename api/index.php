<?php
/**
 * Router principal para las APIs móviles
 * Punto de entrada: /api/index.php
 */

// Headers CORS globales
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight OPTIONS global
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/ApiResponse.php';

// Obtener la ruta solicitada
$requestUri = $_SERVER['REQUEST_URI'];
$scriptName = $_SERVER['SCRIPT_NAME'];

// Remover el script name de la URI
$path = str_replace(dirname($scriptName), '', $requestUri);
$path = trim($path, '/');

// Parsear query parameters
$queryPos = strpos($path, '?');
if ($queryPos !== false) {
    $path = substr($path, 0, $queryPos);
}

// Dividir la ruta en segmentos
$segments = explode('/', $path);

// Remover 'api' del inicio si está presente
if (isset($segments[0]) && $segments[0] === 'api') {
    array_shift($segments);
}

// Verificar versión
if (!isset($segments[0]) || $segments[0] !== 'v1') {
    ApiResponse::error('Versión de API no especificada o no soportada', 400);
}

// Remover versión
array_shift($segments);

// Rutear según el endpoint
if (empty($segments)) {
    ApiResponse::success([
        'message' => 'API SIGMAEC Mobile v1.0',
        'endpoints' => [
            'auth' => [
                'POST /api/v1/auth/login' => 'Autenticación con usuario y contraseña',
                'POST /api/v1/auth/qr-login' => 'Autenticación con código QR',
                'POST /api/v1/auth/logout' => 'Cerrar sesión',
                'GET /api/v1/auth/profile' => 'Obtener perfil del usuario'
            ],
            'public' => [
                'POST /api/v1/public/denuncia' => 'Registrar nueva denuncia (público)',
                'GET /api/v1/public/consulta-denuncia' => 'Consultar denuncia por código (público)',
                'GET /api/v1/public/categorias' => 'Obtener categorías y subcategorías (público)'
            ],
            'denuncias' => [
                'GET /api/v1/denuncias' => 'Listar denuncias asignadas (requiere auth)',
                'GET /api/v1/denuncias/{id}' => 'Obtener detalles de denuncia (requiere auth)',
                'PUT /api/v1/denuncias/{id}/seguimiento' => 'Agregar seguimiento (requiere auth)',
                'POST /api/v1/denuncias/{id}/evidencias' => 'Subir evidencias (requiere auth)'
            ]
        ]
    ], 'API funcionando correctamente');
}

$module = $segments[0];
$action = $segments[1] ?? 'index';

try {
    switch ($module) {
        case 'auth':
            switch ($action) {
                case 'login':
                    require_once __DIR__ . '/v1/auth/login.php';
                    break;
                case 'qr-login':
                    require_once __DIR__ . '/v1/auth/qr-login.php';
                    break;
                case 'logout':
                    require_once __DIR__ . '/v1/auth/logout.php';
                    break;
                case 'profile':
                    require_once __DIR__ . '/v1/auth/profile.php';
                    break;
                default:
                    ApiResponse::error('Endpoint de autenticación no encontrado', 404);
            }
            break;
            
        case 'public':
            switch ($action) {
                case 'denuncia':
                    require_once __DIR__ . '/v1/public/denuncia.php';
                    break;
                case 'consulta-denuncia':
                    require_once __DIR__ . '/v1/public/consulta-denuncia.php';
                    break;
                case 'categorias':
                    require_once __DIR__ . '/v1/public/categorias.php';
                    break;
                default:
                    ApiResponse::error('Endpoint público no encontrado', 404);
            }
            break;
            
        case 'denuncias':
            if ($action === 'index' || is_numeric($action)) {
                if (is_numeric($action)) {
                    // /denuncias/{id} o /denuncias/{id}/accion
                    $_GET['id'] = $action;
                    $subAction = $segments[2] ?? 'show';
                    
                    switch ($subAction) {
                        case 'show':
                            require_once __DIR__ . '/v1/denuncias/show.php';
                            break;
                        case 'seguimiento':
                            require_once __DIR__ . '/v1/denuncias/seguimiento.php';
                            break;
                        case 'evidencias':
                            require_once __DIR__ . '/v1/denuncias/evidencias.php';
                            break;
                        default:
                            ApiResponse::error('Acción de denuncia no encontrada', 404);
                    }
                } else {
                    // /denuncias (listar)
                    require_once __DIR__ . '/v1/denuncias/index.php';
                }
            } else {
                ApiResponse::error('Endpoint de denuncias no encontrado', 404);
            }
            break;
            
        default:
            ApiResponse::error('Módulo de API no encontrado', 404);
    }
    
} catch (Exception $e) {
    error_log('Error en router API: ' . $e->getMessage());
    ApiResponse::error('Error interno del servidor', 500);
}
