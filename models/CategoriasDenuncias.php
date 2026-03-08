<?php
require_once __DIR__ . '/../utils/db.php';

class CategoriasDenuncias {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    public function getAll() { 
        return $this->db->select('categoriasdenuncias', '*', ['estado[!]' => 'D']); 
    }
    
    public function getById($id) { 
        if (empty($id)) return false;
        return $this->db->get('categoriasdenuncias', '*', [
            'idCategoria' => $id,
            'estado[!]' => 'D'
        ]); 
    }
    
    public function getByName($nombre) {
        if (empty($nombre)) return false;
        return $this->db->get('categoriasdenuncias', '*', [
            'nombreCategoria' => $nombre,
            'estado[!]' => 'D'
        ]);
    }
    
    public function crear($data) {
        // Validaciones básicas
        if (empty($data['nombreCategoria'])) {
            return false;
        }
        
        // Verificar duplicados
        if ($this->getByName($data['nombreCategoria'])) {
            return false;
        }
        
        // Asegurar que idEntidadEncargada esté presente
        if (!isset($data['idEntidadEncargada'])) {
            $data['idEntidadEncargada'] = null;
        }
        
        // Valores por defecto
        $data['estado'] = $data['estado'] ?? 'A';
        
        try {
            return $this->db->insert('categoriasdenuncias', $data);
        } catch (Exception $e) {
            error_log("Error creating categoria: " . $e->getMessage());
            return false;
        }
    }
    
    public function update($id, $data) { 
        if (empty($id)) return false;
        
        // No permitir actualizar ciertos campos críticos
        unset($data['idCategoria']);
        
        try {
            return $this->db->update('categoriasdenuncias', $data, ['idCategoria' => $id]);
        } catch (Exception $e) {
            error_log("Error updating categoria: " . $e->getMessage());
            return false;
        }
    }
    
    public function delete($id) { 
        if (empty($id)) return false;
        
        // Soft delete
        return $this->db->update('categoriasdenuncias', ['estado' => 'D'], ['idCategoria' => $id]);
    }
    
    public function activate($id) {
        if (empty($id)) return false;
        return $this->db->update('categoriasdenuncias', ['estado' => 'A'], ['idCategoria' => $id]);
    }
    
    public function deactivate($id) {
        if (empty($id)) return false;
        return $this->db->update('categoriasdenuncias', ['estado' => 'I'], ['idCategoria' => $id]);
    }
    
    // Listar categorías con la entidad encargada (join)
    public function listarConEntidad() {
        return $this->db->select('categoriasdenuncias', [
            '[>]usuarios' => ['idEntidadEncargada' => 'idUsuario']
        ], [
            'categoriasdenuncias.idCategoria',
            'categoriasdenuncias.nombreCategoria',
            'categoriasdenuncias.estado',
            'categoriasdenuncias.idEntidadEncargada',
            'usuarios.nombres(usuarioNombres)',
            'usuarios.apellidos(usuarioApellidos)',
            'usuarios.institucion(usuarioInstitucion)'
        ], [
            'categoriasdenuncias.estado[!]' => 'D'
        ]);
    }
    
    public function getWithSubcategorias($id) {
        if (empty($id)) return false;
        
        $categoria = $this->getById($id);
        if (!$categoria) return false;
        
        $categoria['subcategorias'] = $this->db->select('subcategoriasdenuncias', '*', [
            'idCategoria' => $id,
            'estado[!]' => 'D'
        ]);
        
        return $categoria;
    }
    
    public function getSubcategorias($id) {
        if (empty($id)) return [];
        return $this->db->select('subcategoriasdenuncias', '*', [
            'idCategoria' => $id,
            'estado[!]' => 'D'
        ]);
    }
    
    public function getDenuncias($id) {
        if (empty($id)) return [];
        return $this->db->select('denuncias', [
            '[>]subcategoriasdenuncias' => ['idSubcategoria' => 'idSubcategoria']
        ], [
            'denuncias.idDenuncia',
            'denuncias.titulo',
            'denuncias.codigoSeguimiento'
        ], [
            'subcategoriasdenuncias.idCategoria' => $id,
            'denuncias.estado[!]' => 'D'
        ]);
    }
    
    public function getActive() {
        return $this->db->select('categoriasdenuncias', '*', ['estado' => 'A']);
    }
    
    public function getStats() {
        return [
            'total' => $this->db->count('categoriasdenuncias', ['estado[!]' => 'D']),
            'activas' => $this->db->count('categoriasdenuncias', ['estado' => 'A']),
            'inactivas' => $this->db->count('categoriasdenuncias', ['estado' => 'I'])
        ];
    }
    
    public function searchByName($nombre) {
        if (empty($nombre)) return [];
        return $this->db->select('categoriasdenuncias', '*', [
            'nombreCategoria[~]' => $nombre,
            'estado[!]' => 'D'
        ]);
    }
    
    // Método legacy para compatibilidad
    public function editar($id, $data) { 
        return $this->update($id, $data);
    }
}
