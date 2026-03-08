<?php
/**
 * API pública para registrar denuncias desde aplicación móvil
 * POST /api/v1/public/denuncia
 * 
 * Soporta dos tipos de contenido:
 * 1. application/json - Solo datos (sin archivos)
 * 2. multipart/form-data - Datos + fotos + videos
 */

require_once __DIR__ . '/../../ApiResponse.php';
require_once __DIR__ . '/../../../controllers/DenunciasController.php';
require_once __DIR__ . '/../../../controllers/CategoriasDenunciasController.php';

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
    $isMultipart = strpos($_SERVER['CONTENT_TYPE'] ?? '', 'multipart/form-data') !== false;
    
    if ($isMultipart) {
        // Procesar multipart/form-data (con archivos)
        $input = $_POST;
        
        // Si el denunciante viene como JSON string, decodificarlo
        if (isset($input['denunciante']) && is_string($input['denunciante'])) {
            $input['denunciante'] = json_decode($input['denunciante'], true);
        }
        
    } else {
        // Procesar application/json (solo datos)
        $input = ApiResponse::getJsonInput();
    }
    
    // Debug: ver qué está llegando
    error_log('Input recibido: ' . print_r($input, true));
    
    // Validar campos requeridos para denuncia
    ApiResponse::validateRequired($input, [
        'titulo', 
        'descripcion', 
        'idSubcategoria',
        'denunciante'
    ]);
    
    // Validar campos requeridos del denunciante
    if (!is_array($input['denunciante'])) {
        ApiResponse::error('Datos del denunciante inválidos', 400);
    }
    
    $denunciante = $input['denunciante'];
    $camposRequeridos = ['nombreCompleto', 'cedula', 'numeroCelular'];
    $camposFaltantes = [];
    
    foreach ($camposRequeridos as $campo) {
        if (!isset($denunciante[$campo]) || empty(trim($denunciante[$campo]))) {
            $camposFaltantes[] = $campo;
        }
    }
    
    if (!empty($camposFaltantes)) {
        ApiResponse::error('Campos faltantes en denunciante: ' . implode(', ', $camposFaltantes), 400);
    }
    
    // Preparar datos para el controlador (aplanar estructura)
    $denunciaData = [
        'titulo' => trim($input['titulo']),
        'descripcion' => trim($input['descripcion']),
        'idSubcategoria' => intval($input['idSubcategoria']),
        'latitud' => $input['latitud'] ?? null,
        'longitud' => $input['longitud'] ?? null,
        'lugarDescripcion' => $input['lugarDescripcion'] ?? null,
        // Aplanar datos del denunciante
        'nombreCompleto' => trim($input['denunciante']['nombreCompleto']),
        'cedula' => trim($input['denunciante']['cedula']),
        'correo' => trim($input['denunciante']['correo'] ?? ''),
        'numeroCelular' => trim($input['denunciante']['numeroCelular']),
        'direccion' => trim($input['denunciante']['direccion'] ?? '')
    ];
    
    // Validar archivos si se están enviando
    $evidenciasInfo = [];
    if ($isMultipart && !empty($_FILES)) {
        $evidenciasInfo = validarArchivosEvidencia($_FILES);
        if (!empty($evidenciasInfo['errores'])) {
            ApiResponse::error('Errores en archivos de evidencia', 400, $evidenciasInfo['errores']);
        }
    }
    
    // Crear la denuncia
    $denunciasController = new DenunciasController();
    $result = $denunciasController->store($denunciaData);
    
    if (isset($result['success']) && $result['success']) {
        $response = [
            'codigoSeguimiento' => $result['codigoSeguimiento'],
            'idDenuncia' => $result['idDenuncia']
        ];
        
        // Agregar información de evidencias si se procesaron
        if (!empty($result['evidencias'])) {
            $response['evidencias'] = [
                'guardadas' => $result['evidencias']['guardadas'],
                'errores' => $result['evidencias']['errores']
            ];
        }
        
        // Agregar información de correo
        if (isset($result['emailEnviado'])) {
            $response['emailEnviado'] = $result['emailEnviado'];
            $response['emailError'] = $result['emailError'] ?? null;
        }
        
        $mensaje = 'Denuncia registrada exitosamente';
        if (!empty($result['evidencias']['guardadas'])) {
            $mensaje .= ' con ' . $result['evidencias']['guardadas'] . ' evidencia(s)';
        }
        
        ApiResponse::success($response, $mensaje, 201);
    } else {
        ApiResponse::error($result['error'] ?? 'Error al registrar la denuncia', 400);
    }
    
} catch (Exception $e) {
    error_log('Error en registro de denuncia API: ' . $e->getMessage());
    ApiResponse::error('Error interno del servidor', 500);
}

/**
 * Validar archivos de evidencia antes del procesamiento
 */
function validarArchivosEvidencia($files) {
    $errores = [];
    $info = ['imagenes' => 0, 'videos' => 0];
    
    // Límites de archivo
    $maxImageSize = 5 * 1024 * 1024; // 5MB
    $maxVideoSize = 50 * 1024 * 1024; // 50MB
    $allowedImageTypes = ['image/jpeg', 'image/png', 'image/gif'];
    $allowedVideoTypes = ['video/mp4', 'video/avi', 'video/mov', 'video/quicktime'];
    
    // Validar imágenes
    if (!empty($files['imageInput']['name'])) {
        if (is_array($files['imageInput']['name'])) {
            // Múltiples imágenes
            $imageCount = count($files['imageInput']['name']);
            if ($imageCount > 3) {
                $errores[] = 'Máximo 3 imágenes permitidas';
            }
            
            for ($i = 0; $i < min($imageCount, 3); $i++) {
                if (!empty($files['imageInput']['tmp_name'][$i])) {
                    $validacion = validarArchivoIndividual(
                        $files['imageInput']['tmp_name'][$i],
                        $files['imageInput']['name'][$i],
                        $files['imageInput']['size'][$i],
                        $maxImageSize,
                        $allowedImageTypes
                    );
                    
                    if ($validacion['valido']) {
                        $info['imagenes']++;
                    } else {
                        $errores[] = $validacion['error'];
                    }
                }
            }
        } else {
            // Una sola imagen
            $validacion = validarArchivoIndividual(
                $files['imageInput']['tmp_name'],
                $files['imageInput']['name'],
                $files['imageInput']['size'],
                $maxImageSize,
                $allowedImageTypes
            );
            
            if ($validacion['valido']) {
                $info['imagenes']++;
            } else {
                $errores[] = $validacion['error'];
            }
        }
    }
    
    // Validar video
    if (!empty($files['videoInput']['name'])) {
        $validacion = validarArchivoIndividual(
            $files['videoInput']['tmp_name'],
            $files['videoInput']['name'],
            $files['videoInput']['size'],
            $maxVideoSize,
            $allowedVideoTypes
        );
        
        if ($validacion['valido']) {
            $info['videos']++;
        } else {
            $errores[] = $validacion['error'];
        }
    }
    
    return [
        'errores' => $errores,
        'info' => $info
    ];
}

/**
 * Validar un archivo individual
 */
function validarArchivoIndividual($tmpName, $fileName, $fileSize, $maxSize, $allowedTypes) {
    // Verificar que el archivo se subió correctamente
    if (!is_uploaded_file($tmpName)) {
        return ['valido' => false, 'error' => "Archivo $fileName no se subió correctamente"];
    }
    
    // Validar tamaño
    if ($fileSize > $maxSize) {
        $maxSizeMB = round($maxSize / (1024 * 1024), 1);
        return ['valido' => false, 'error' => "Archivo $fileName supera el tamaño máximo de {$maxSizeMB}MB"];
    }
    
    // Validar tipo de archivo usando finfo
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $tmpName);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        return ['valido' => false, 'error' => "Tipo de archivo no permitido para $fileName: $mimeType"];
    }
    
    return ['valido' => true];
}
?>