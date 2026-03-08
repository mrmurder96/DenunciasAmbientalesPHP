<?php
/**
 * API para subir evidencias a una denuncia
 * POST /api/v1/denuncias/{id}/evidencias
 */

require_once __DIR__ . '/../../ApiResponse.php';
require_once __DIR__ . '/../../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../../controllers/EvidenciasController.php';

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
    
    // Solo usuarios con rol EntidadEncargada o Administrador
    AuthMiddleware::requireRole(['EntidadEncargada', 'Administrador']);
    
    // Obtener ID de la denuncia (de URL o del body)
    $idDenuncia = $_GET['id'] ?? null;
    
    // Si no viene en la URL, buscar en el body del JSON
    if (!$idDenuncia) {
        $input = ApiResponse::getJsonInput();
        $idDenuncia = $input['idDenuncia'] ?? null;
    }
    
    if (!$idDenuncia || !is_numeric($idDenuncia)) {
        ApiResponse::error('ID de denuncia requerido', 400);
    }
    
    // Verificar que la denuncia esté asignada al usuario
    require_once __DIR__ . '/../../../models/Denuncias.php';
    $denunciasModel = new Denuncias();
    
    $denuncia = $denunciasModel->getById($idDenuncia);
    
    if (!$denuncia) {
        ApiResponse::error('Denuncia no encontrada', 404);
    }
    
    if ($denuncia['asignadoA'] != $user['idUsuario'] && $user['nombreRol'] !== 'Administrador') {
        ApiResponse::error('No tiene permisos para agregar evidencias a esta denuncia', 403);
    }
    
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
    
    // Verificar que la denuncia esté asignada al usuario
    require_once __DIR__ . '/../../../models/Denuncias.php';
    $denunciasModel = new Denuncias();
    
    $denuncia = $denunciasModel->getById($idDenuncia);
    
    if (!$denuncia) {
        ApiResponse::error('Denuncia no encontrada', 404);
    }
    
    if ($denuncia['asignadoA'] != $user['idUsuario'] && $user['nombreRol'] !== 'Administrador') {
        ApiResponse::error('No tiene permisos para gestionar evidencias de esta denuncia', 403);
    }
    
    $evidenciasController = new EvidenciasController();
    
    // Determinar el tipo de operación basado en los datos recibidos
    if (isset($_FILES['evidencias']) && !empty($_FILES['evidencias']['name'][0])) {
        // SUBIDA DE NUEVOS ARCHIVOS
        $evidenciasSubidas = [];
        $errores = [];
        
        // Procesar cada archivo
        $archivos = $_FILES['evidencias'];
        $numArchivos = count($archivos['name']);
        
        for ($i = 0; $i < $numArchivos; $i++) {
            if ($archivos['error'][$i] === UPLOAD_ERR_OK) {
                $archivo = [
                    'name' => $archivos['name'][$i],
                    'type' => $archivos['type'][$i],
                    'tmp_name' => $archivos['tmp_name'][$i],
                    'error' => $archivos['error'][$i],
                    'size' => $archivos['size'][$i]
                ];
                
                $resultado = $evidenciasController->store([
                    'idDenuncia' => $idDenuncia,
                    'tipoEvidencia' => $this->determinarTipoEvidencia($archivo['type']),
                    'rutaArchivo' => $this->guardarArchivoEvidencia($archivo, $idDenuncia),
                    'fechaCarga' => date('Y-m-d H:i:s'),
                    'estado' => 'A'
                ]);
                
                if ($resultado) {
                    $evidenciasSubidas[] = [
                        'id' => $resultado,
                        'tipo' => $this->determinarTipoEvidencia($archivo['type']),
                        'url' => '/Integrador/public/IMG/evidencias/' . basename($this->guardarArchivoEvidencia($archivo, $idDenuncia)),
                        'nombre' => $archivos['name'][$i]
                    ];
                } else {
                    $errores[] = [
                        'archivo' => $archivos['name'][$i],
                        'error' => 'Error al guardar en base de datos'
                    ];
                }
            } else {
                $errores[] = [
                    'archivo' => $archivos['name'][$i],
                    'error' => 'Error en la subida del archivo'
                ];
            }
        }
        
        if (!empty($evidenciasSubidas)) {
            $mensaje = count($evidenciasSubidas) . ' evidencia(s) subida(s) exitosamente';
            if (!empty($errores)) {
                $mensaje .= ', ' . count($errores) . ' archivo(s) con errores';
            }
            
            ApiResponse::success([
                'evidenciasSubidas' => $evidenciasSubidas,
                'errores' => $errores
            ], $mensaje, 201);
        } else {
            ApiResponse::error('No se pudo subir ninguna evidencia', 400, $errores);
        }
        
    } elseif ($input && isset($input['evidencias']) && is_array($input['evidencias'])) {
        // ASIGNACIÓN DE EVIDENCIAS EXISTENTES
        $evidenciasIds = array_column($input['evidencias'], 'id');
        
        if (empty($evidenciasIds)) {
            ApiResponse::error('No se encontraron IDs de evidencias para asignar', 400);
        }
        
        $resultado = $evidenciasController->asignarEvidencias($idDenuncia, $evidenciasIds);
        
        if ($resultado['success']) {
            ApiResponse::success([
                'asignadas' => $resultado['asignadas'],
                'errores' => $resultado['errores']
            ], $resultado['mensaje'], 200);
        } else {
            ApiResponse::error($resultado['message'], 400, $resultado['errores'] ?? null);
        }
        
    } else {
        ApiResponse::error('No se encontraron archivos para subir ni evidencias para asignar', 400);
    }
    
} catch (Exception $e) {
    error_log('Error en subida de evidencias API: ' . $e->getMessage());
    ApiResponse::error('Error interno del servidor', 500);
}

/**
 * Determinar el tipo de evidencia basado en el MIME type
 */
function determinarTipoEvidencia($mimeType) {
    if (strpos($mimeType, 'image/') === 0) {
        return 'imagen';
    } elseif (strpos($mimeType, 'video/') === 0) {
        return 'video';
    } else {
        return 'documento';
    }
}

/**
 * Guardar archivo de evidencia en el servidor
 */
function guardarArchivoEvidencia($archivo, $idDenuncia) {
    $evidenciaDir = __DIR__ . '/../../../public/IMG/evidencias/';
    
    // Crear directorio si no existe
    if (!is_dir($evidenciaDir)) {
        mkdir($evidenciaDir, 0777, true);
    }
    
    // Generar nombre único
    $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
    $newFileName = 'img_' . time() . '_' . uniqid() . '.' . $extension;
    $targetPath = $evidenciaDir . $newFileName;
    
    // Mover archivo
    if (!move_uploaded_file($archivo['tmp_name'], $targetPath)) {
        throw new Exception('Error al guardar el archivo');
    }
    
    return '/Integrador/public/IMG/evidencias/' . $newFileName;
}
