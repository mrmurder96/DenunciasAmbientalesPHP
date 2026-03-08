<?php
require_once __DIR__ . '/../ApiResponse.php';
require_once __DIR__ . '/../../utils/db.php';

/**
 * Middleware de autenticación para APIs
 */
class AuthMiddleware {
    
    /**
     * Valida el token de autenticación
     */
    public static function authenticate() {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;
        
        if (!$authHeader) {
            ApiResponse::error('Token de autorización requerido', 401);
        }
        
        // Verificar formato Bearer token
        if (!preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            ApiResponse::error('Formato de token inválido', 401);
        }
        
        $token = $matches[1];
        
        // Validar token permanente (no depende de sesión)
        if (!self::validateTokenPermanente($token)) {
            ApiResponse::error('Token inválido', 401);
        }
        
        // Extraer ID de usuario del token
        $userId = self::extractUserIdFromToken($token);
        if (!$userId) {
            ApiResponse::error('Token malformado', 401);
        }
        
        // Obtener datos completos del usuario de la base de datos
        $db = getDB();
        $user = $db->get('usuarios', [
            '[>]roles' => ['idRol' => 'idRol']
        ], [
            'usuarios.idUsuario',
            'usuarios.nombreUsuario',
            'usuarios.nombres',
            'usuarios.apellidos',
            'usuarios.correo',
            'usuarios.estado',
            'usuarios.idRol',
            'usuarios.institucion',
            'roles.nombreRol'
        ], [
            'usuarios.idUsuario' => $userId,
            'usuarios.estado' => 'A'
        ]);
        
        if (!$user) {
            ApiResponse::error('Usuario no encontrado o inactivo', 401);
        }
        
        // Guardar datos del usuario en la sesión global
        $GLOBALS['current_user'] = $user;
        
        return $user;
    }
    
    /**
     * Verifica si el usuario tiene un rol específico
     */
    public static function requireRole($allowedRoles) {
        $user = $GLOBALS['current_user'] ?? null;
        
        if (!$user) {
            ApiResponse::error('Usuario no autenticado', 401);
        }
        
        if (!in_array($user['nombreRol'], $allowedRoles)) {
            ApiResponse::error('Permisos insuficientes', 403);
        }
        
        return $user;
    }
    
    /**
     * Obtiene el usuario actual
     */
    public static function getCurrentUser() {
        return $GLOBALS['current_user'] ?? null;
    }
    
    /**
     * Middleware opcional para APIs públicas
     */
    public static function optionalAuth() {
        $headers = getallheaders();
        $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? null;
        
        if ($authHeader && preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
            $token = $matches[1];
            
            // Validar token permanente
            if (self::validateTokenPermanente($token)) {
                $userId = self::extractUserIdFromToken($token);
                
                if ($userId) {
                    $db = getDB();
                    $user = $db->get('usuarios', [
                        '[>]roles' => ['idRol' => 'idRol']
                    ], [
                        'usuarios.idUsuario',
                        'usuarios.nombreUsuario',
                        'usuarios.nombres',
                        'usuarios.apellidos',
                        'usuarios.correo',
                        'usuarios.estado',
                        'usuarios.idRol',
                        'usuarios.institucion',
                        'roles.nombreRol'
                    ], [
                        'usuarios.idUsuario' => $userId,
                        'usuarios.estado' => 'A'
                    ]);
                    
                    if ($user) {
                        $GLOBALS['current_user'] = $user;
                    }
                }
            }
        }
        
        return $GLOBALS['current_user'] ?? null;
    }
    
    /**
     * Valida un token permanente sin depender de sesión
     */
    private static function validateTokenPermanente($token) {
        // Verificar formato del token
        if (!preg_match('/^SIGMAEC_TOKEN_(\d+)_PERMANENTE_([a-f0-9]{64})$/', $token, $matches)) {
            return false;
        }
        
        $userId = $matches[1];
        $expectedHash = $matches[2];
        
        // Verificar hash
        $calculatedHash = hash('sha256', $userId . 'SIGMAEC_SECRET_KEY_2025');
        
        return hash_equals($calculatedHash, $expectedHash);
    }
    
    /**
     * Extrae el ID de usuario de un token permanente
     */
    private static function extractUserIdFromToken($token) {
        if (!preg_match('/^SIGMAEC_TOKEN_(\d+)_PERMANENTE_([a-f0-9]{64})$/', $token, $matches)) {
            return false;
        }
        
        return intval($matches[1]);
    }
}
