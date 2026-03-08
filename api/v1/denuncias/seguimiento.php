<?php
/**
 * API para actualizar estado de denuncia y agregar seguimiento
 * PUT /api/v1/denuncias/{id}/seguimiento
 */

require_once __DIR__ . '/../../ApiResponse.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../controllers/SeguimientoDenunciasController.php';

// Headers CORS
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, PUT, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Validar método
ApiResponse::validateMethod(['POST', 'PUT']);

try {
    // Verificar autenticación
    $user = AuthMiddleware::authenticate();
    
    // Solo usuarios con rol EntidadEncargada o Administrador
    AuthMiddleware::requireRole(['EntidadEncargada', 'Administrador']);
    
    // Obtener ID de la denuncia (de URL o del body)
    $idDenuncia = $_GET['id'] ?? null;
    $input = null;
    
    // Si no viene en la URL, buscar en el body del JSON
    if (!$idDenuncia) {
        $input = ApiResponse::getJsonInput();
        $idDenuncia = $input['idDenuncia'] ?? null;
    }
    
    if (!$idDenuncia || !is_numeric($idDenuncia)) {
        ApiResponse::error('ID de denuncia requerido', 400);
    }
    
    // Obtener datos del request si no se obtuvieron antes
    if (!$input) {
        $input = ApiResponse::getJsonInput();
    }
    
    // Validar campos requeridos
    ApiResponse::validateRequired($input, ['comentario', 'nuevoEstado']);
    
    // Verificar que la denuncia esté asignada al usuario
    require_once __DIR__ . '/../../../models/Denuncias.php';
    $denunciasModel = new Denuncias();
    
    $denuncia = $denunciasModel->getById($idDenuncia);
    
    if (!$denuncia) {
        ApiResponse::error('Denuncia no encontrada', 404);
    }
    
    if ($denuncia['asignadoA'] != $user['idUsuario'] && $user['nombreRol'] !== 'Administrador') {
        ApiResponse::error('No tiene permisos para actualizar esta denuncia', 403);
    }
    
    // Validar estado
    $estadosValidos = ['Pendiente', 'En Proceso', 'En Revisión', 'Resuelto', 'Cerrado'];
    if (!in_array($input['nuevoEstado'], $estadosValidos)) {
        ApiResponse::error('Estado no válido', 400);
    }
    
    // Crear seguimiento
    $seguimientoData = [
        'idDenuncia' => $idDenuncia,
        'comentario' => trim($input['comentario']),
        'nuevoEstado' => $input['nuevoEstado'],
        'actualizadoPor' => $user['idUsuario'],
        'fechaActualizacion' => date('Y-m-d H:i:s')
    ];
    
    $seguimientoController = new SeguimientoDenunciasController();
    $result = $seguimientoController->crear($seguimientoData);
    
    if ($result) {
        ApiResponse::success([
            'idSeguimiento' => $result,
            'nuevoEstado' => $input['nuevoEstado']
        ], 'Seguimiento agregado exitosamente', 201);
    } else {
        ApiResponse::error('Error al agregar seguimiento', 400);
    }
    
} catch (Exception $e) {
    error_log('Error en seguimiento de denuncia API: ' . $e->getMessage());
    ApiResponse::error('Error interno del servidor', 500);
}
