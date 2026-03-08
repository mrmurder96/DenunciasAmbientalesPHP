<?php
require_once __DIR__ . '/../utils/db.php';
class Menu {
    private $db;
    public function __construct() {
        $this->db = getDB();
    }
    public function getAll() { 
        return $this->db->select('menu', '*'); 
    }
    
    /**
     * Obtiene menús con paginación
     */
    public function getAllPaginated($limit = 10, $offset = 0, $search = null) {
        $where = [];
        
        if (!empty($search)) {
            $where['nombreMenu[~]'] = $search;
        }
        
        if (empty($where)) {
            return $this->db->select('menu', '*', [
                'ORDER' => ['ordenVisualizacion' => 'ASC'],
                'LIMIT' => [$offset, $limit]
            ]);
        } else {
            return $this->db->select('menu', '*', [
                'AND' => $where,
                'ORDER' => ['ordenVisualizacion' => 'ASC'],
                'LIMIT' => [$offset, $limit]
            ]);
        }
    }
    
    /**
     * Cuenta total de menús
     */
    public function getTotalCount($search = null) {
        if (empty($search)) {
            return $this->db->count('menu');
        } else {
            return $this->db->count('menu', [
                'nombreMenu[~]' => $search
            ]);
        }
    }
    public function getById($id) { return $this->db->get('menu', '*', ['idMenu' => $id]); }
    public function create($data) { return $this->db->insert('menu', $data); }
    public function update($id, $data) { return $this->db->update('menu', $data, ['idMenu' => $id]); }
    public function delete($id) { return $this->db->delete('menu', ['idMenu' => $id]); }
}
