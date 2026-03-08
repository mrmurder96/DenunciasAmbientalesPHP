<?php
require_once __DIR__ . '/../utils/db.php';

class Usuarios {
    public $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    public function getAll() { 
        return $this->db->select('usuarios', '*', ['estado[!]' => 'D']); 
    }
    
    /**
     * Obtiene usuarios con paginación
     */
    public function getAllPaginated($limit = 10, $offset = 0, $search = null) {
        $where = ['usuarios.estado[!]' => 'D'];
        
        if (!empty($search)) {
            $where['OR'] = [
                'usuarios.nombreUsuario[~]' => $search,
                'usuarios.nombres[~]' => $search,
                'usuarios.apellidos[~]' => $search,
                'usuarios.correo[~]' => $search
            ];
        }
        
        return $this->db->select('usuarios', [
            '[>]roles' => ['idRol' => 'idRol']
        ], [
            'usuarios.idUsuario',
            'usuarios.nombreUsuario', 
            'usuarios.nombres',
            'usuarios.apellidos',
            'usuarios.correo',
            'usuarios.estado',
            'usuarios.fechaCreacion',
            'usuarios.idRol',
            'usuarios.cedula',
            'usuarios.telefonoCelular',
            'usuarios.telefonoFijo',
            'usuarios.direccion',
            'usuarios.provincia',
            'usuarios.canton',
            'usuarios.parroquia',
            'usuarios.genero',
            'usuarios.fechaNacimiento',
            'usuarios.estadoCivil',
            'usuarios.nacionalidad',
            'usuarios.cargo',
            'usuarios.institucion',
            'usuarios.ultimoAcceso',
            'usuarios.fotoPerfil',
            'roles.nombreRol'
        ], [
            'AND' => $where,
            'ORDER' => ['usuarios.fechaCreacion' => 'DESC'],
            'LIMIT' => [$offset, $limit]
        ]);
    }
    
    /**
     * Cuenta total de usuarios
     */
    public function getTotalCount($search = null) {
        $where = ['usuarios.estado[!]' => 'D'];
        
        if (!empty($search)) {
            $where['OR'] = [
                'usuarios.nombreUsuario[~]' => $search,
                'usuarios.nombres[~]' => $search,
                'usuarios.apellidos[~]' => $search,
                'usuarios.correo[~]' => $search
            ];
        }
        
        return $this->db->count('usuarios', ['AND' => $where]);
    }
    
    public function getById($id) { 
        if (empty($id)) return false;
        return $this->db->get('usuarios', '*', ['idUsuario' => $id, 'estado[!]' => 'D']); 
    }
    
    public function getByUsername($username) {
        if (empty($username)) return false;
        return $this->db->get('usuarios', '*', ['nombreUsuario' => $username, 'estado[!]' => 'D']);
    }
    
    public function getByEmail($email) {
        if (empty($email)) return false;
        return $this->db->get('usuarios', '*', ['correo' => $email, 'estado[!]' => 'D']);
    }
    
    // Obtener usuario con datos de rol (join)
    public function getWithRole($idUsuario) {
        if (empty($idUsuario)) return false;
        return $this->db->get('usuarios', [
            '[>]roles' => ['idRol' => 'idRol']
        ], [
            'usuarios.idUsuario',
            'usuarios.nombreUsuario',
            'usuarios.nombres',
            'usuarios.apellidos',
            'usuarios.correo',
            'usuarios.fotoPerfil',
            'usuarios.estado',
            'roles.nombreRol(rolNombre)'
        ], [
            'usuarios.idUsuario' => $idUsuario,
            'usuarios.estado[!]' => 'D'
        ]);
    }
    
    public function create($data) { 
        $logDir = __DIR__ . '/../logs';
        $logFile = $logDir . '/user_create_error.log';
        $log = function($msg, $extra = []) use ($logDir, $logFile) {
            try {
                if (!is_dir($logDir)) mkdir($logDir, 0777, true);
                $entry = '[' . date('Y-m-d H:i:s') . "] USER CREATE ERROR: $msg\n";
                if (!empty($extra)) $entry .= 'Data: ' . print_r($extra, true) . "\n";
                file_put_contents($logFile, $entry, FILE_APPEND);
            } catch (\Throwable $e) {}
        };
        // Validaciones básicas
        if (empty($data['nombreUsuario']) || empty($data['correo'])) {
            $log('Faltan campos requeridos', $data);
            return false;
        }
        // Verificar duplicados
        if ($this->getByUsername($data['nombreUsuario'])) {
            $log('Usuario duplicado', $data);
            return false;
        }
        if ($this->getByEmail($data['correo'])) {
            $log('Email duplicado', $data);
            return false;
        }
        // Valores por defecto
        $data['fechaCreacion'] = $data['fechaCreacion'] ?? date('Y-m-d H:i:s');
        $data['estado'] = $data['estado'] ?? 'A';
        try {
            $result = $this->db->insert('usuarios', $data);
            if (!$result) {
                $log('Medoo insert devolvió false', $data);
            }
            return $result;
        } catch (Exception $e) {
            $log($e->getMessage(), $data);
            return false;
        }
    }
    
    public function update($id, $data) { 
        if (empty($id)) return false;
        
        // No permitir actualizar ciertos campos críticos directamente
        unset($data['idUsuario'], $data['fechaCreacion']);
        
        try {
            return $this->db->update('usuarios', $data, ['idUsuario' => $id]);
        } catch (Exception $e) {
            error_log("Error updating user: " . $e->getMessage());
            return false;
        }
    }
    
    public function delete($id) { 
        if (empty($id)) return false;
        
        // Soft delete - marcar como eliminado en lugar de borrar
        return $this->db->update('usuarios', ['estado' => 'D'], ['idUsuario' => $id]);
    }
    
    public function activate($id) {
        if (empty($id)) return false;
        return $this->db->update('usuarios', ['estado' => 'A'], ['idUsuario' => $id]);
    }
    
    public function deactivate($id) {
        if (empty($id)) return false;
        return $this->db->update('usuarios', ['estado' => 'I'], ['idUsuario' => $id]);
    }
    
    public function block($id) {
        if (empty($id)) return false;
        return $this->db->update('usuarios', ['estado' => 'B'], ['idUsuario' => $id]);
    }
    
    // Listar entidades encargadas (usuarios con rol EntidadEncargada)
    public function listarEntidadesEncargadas() {
        return $this->db->select('usuarios', [
            '[>]roles' => ['idRol' => 'idRol']
        ], [
            'usuarios.idUsuario',
            'usuarios.nombres',
            'usuarios.apellidos',
            'usuarios.institucion'
        ], [
            'roles.nombreRol' => 'EntidadEncargada',
            'usuarios.estado' => 'A'
        ]);
    }
    
    public function changePassword($id, $newPassword) {
        if (empty($id) || empty($newPassword)) return false;
        
        $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);
        return $this->db->update('usuarios', [
            'contrasena' => $hashedPassword,
            'primerInicioSesion' => 0,
            'fechaUltimoCambioPass' => date('Y-m-d H:i:s')
        ], ['idUsuario' => $id]);
    }
    
    public function resetPassword($id) {
        if (empty($id)) return false;
        
        // Generar contraseña temporal
        $tempPassword = bin2hex(random_bytes(4)); // 8 caracteres
        $hashedPassword = password_hash($tempPassword, PASSWORD_BCRYPT);
        
        $result = $this->db->update('usuarios', [
            'contrasena' => $hashedPassword,
            'primerInicioSesion' => 1
        ], ['idUsuario' => $id]);
        
        return $result ? $tempPassword : false;
    }
    
    public function getUserStats() {
        return [
            'total' => $this->db->count('usuarios', ['estado[!]' => 'D']),
            'activos' => $this->db->count('usuarios', ['estado' => 'A']),
            'inactivos' => $this->db->count('usuarios', ['estado' => 'I']),
            'bloqueados' => $this->db->count('usuarios', ['estado' => 'B'])
        ];
    }
}
