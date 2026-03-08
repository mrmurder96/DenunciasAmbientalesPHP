<?php
/**
 * Configuración de la API para aplicaciones móviles
 */

// Configuración de la base de datos (heredada de utils/db.php)
define('API_VERSION', '1.0');
define('API_BASE_URL', 'http://localhost:8080/Integrador/api/v1');

// Configuración de archivos
define('UPLOAD_MAX_SIZE', 10 * 1024 * 1024); // 10MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif']);
define('ALLOWED_DOCUMENT_TYPES', ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']);

// Configuración de paginación
define('DEFAULT_PAGE_SIZE', 10);
define('MAX_PAGE_SIZE', 50);

// Configuración de tokens
define('TOKEN_PREFIX', 'MOB_');
define('TOKEN_EXPIRY_HOURS', 24 * 7); // 7 días

// Estados válidos de denuncias
define('ESTADOS_DENUNCIA', [
    'Pendiente',
    'En Proceso', 
    'En Revisión',
    'Resuelto',
    'Cerrado'
]);

// Roles que pueden usar la API móvil
define('ROLES_API_MOVIL', [
    'EntidadEncargada',
    'Administrador'
]);

// Configuración de logging
define('API_LOG_ERRORS', true);
define('API_LOG_PATH', __DIR__ . '/../logs/api_errors.log');

/**
 * Función para logging de errores de API
 */
function logApiError($message, $context = []) {
    if (!API_LOG_ERRORS) return;
    
    $logDir = dirname(API_LOG_PATH);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }
    
    $timestamp = date('Y-m-d H:i:s');
    $logEntry = "[$timestamp] API ERROR: $message";
    
    if (!empty($context)) {
        $logEntry .= " | Context: " . json_encode($context);
    }
    
    $logEntry .= PHP_EOL;
    
    file_put_contents(API_LOG_PATH, $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * Configuración de CORS para desarrollo
 */
function setCorsHeaders() {
    // En producción, cambiar * por el dominio específico
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
    header('Access-Control-Max-Age: 3600');
}

/**
 * Validar configuración del entorno
 */
function validateApiEnvironment() {
    $errors = [];
    
    // Verificar extensiones PHP necesarias
    if (!extension_loaded('curl')) {
        $errors[] = 'Extensión cURL no está habilitada';
    }
    
    if (!extension_loaded('json')) {
        $errors[] = 'Extensión JSON no está habilitada';
    }
    
    if (!extension_loaded('mbstring')) {
        $errors[] = 'Extensión mbstring no está habilitada';
    }
    
    // Verificar permisos de escritura
    $uploadDir = dirname(__DIR__) . '/public/IMG/evidencias/';
    if (!is_writable($uploadDir)) {
        $errors[] = 'Directorio de evidencias no tiene permisos de escritura: ' . $uploadDir;
    }
    
    // Verificar configuración de upload
    $maxFileSize = ini_get('upload_max_filesize');
    $maxPostSize = ini_get('post_max_size');
    
    if (parse_size($maxFileSize) < UPLOAD_MAX_SIZE) {
        $errors[] = 'upload_max_filesize (' . $maxFileSize . ') es menor que el requerido';
    }
    
    if (parse_size($maxPostSize) < UPLOAD_MAX_SIZE) {
        $errors[] = 'post_max_size (' . $maxPostSize . ') es menor que el requerido';
    }
    
    return $errors;
}

/**
 * Convertir tamaño de archivo a bytes
 */
function parse_size($size) {
    $unit = preg_replace('/[^bkmgtpezy]/i', '', $size);
    $size = preg_replace('/[^0-9\.]/', '', $size);
    
    if ($unit) {
        return round($size * pow(1024, stripos('bkmgtpezy', $unit[0])));
    } else {
        return round($size);
    }
}

// Configuración de zona horaria
date_default_timezone_set('America/Guayaquil');

// Configuración de errores en desarrollo
if (strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false) {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
}
?>
