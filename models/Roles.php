<?php
require_once __DIR__ . '/../utils/db.php';
class Roles {
    private $db;
    public function __construct() {
        $this->db = getDB();
    }
    
    public function getAll() { 
        return $this->db->select('roles', '*', ['ORDER' => 'idRol']); 
    }
    
    /**
     * Obtiene roles con paginación
     */
    public function getAllPaginated($limit = 10, $offset = 0, $search = null) {
        $where = [];
        
        if (!empty($search)) {
            $where['OR'] = [
                'nombreRol[~]' => $search,
                'descripcionRol[~]' => $search
            ];
        }
        
        $conditions = ['ORDER' => ['idRol' => 'ASC'], 'LIMIT' => [$offset, $limit]];
        if (!empty($where)) {
            $conditions = array_merge(['AND' => $where], $conditions);
        }
        
        return $this->db->select('roles', '*', $conditions);
    }
    
    /**
     * Cuenta total de roles
     */
    public function getTotalCount($search = null) {
        $where = [];
        
        if (!empty($search)) {
            $where['OR'] = [
                'nombreRol[~]' => $search,
                'descripcionRol[~]' => $search
            ];
        }
        
        return $this->db->count('roles', empty($where) ? [] : ['AND' => $where]);
    }
    
    public function getById($id) { 
        return $this->db->get('roles', '*', ['idRol' => $id]); 
    }
    
    public function getByName($nombre) { 
        return $this->db->get('roles', '*', ['nombreRol' => $nombre]); 
    }
    
    public function create($data) { 
        return $this->db->insert('roles', $data); 
    }
    
    public function update($id, $data) { 
        return $this->db->update('roles', $data, ['idRol' => $id]); 
    }
    
    public function delete($id) { 
        return $this->db->delete('roles', ['idRol' => $id]); 
    }
    
    public function getUsuarios($idRol) {
        return $this->db->select('usuarios', '*', ['idRol' => $idRol, 'estado' => 'A']);
    }
    
    public function getStats() {
        $total = $this->db->count('roles');
        $activos = $this->db->count('roles', ['estado' => 'A']);
        $inactivos = $this->db->count('roles', ['estado' => 'I']);
        
        return [
            'total' => $total,
            'activos' => $activos,
            'inactivos' => $inactivos
        ];
    }
}
