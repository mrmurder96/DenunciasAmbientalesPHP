<?php
require_once __DIR__ . '/../utils/db.php';

class SubcategoriasDenuncias {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    public function getAll() { 
        return $this->db->select('subcategoriasdenuncias', [
            '[>]categoriasdenuncias' => ['idCategoria' => 'idCategoria']
        ], [
            'subcategoriasdenuncias.idSubcategoria',
            'subcategoriasdenuncias.idCategoria', 
            'subcategoriasdenuncias.nombreSubcategoria',
            'subcategoriasdenuncias.estado',
            'categoriasdenuncias.nombreCategoria'
        ], [
            'subcategoriasdenuncias.estado[!]' => 'D'
        ]);
    }
    
    /**
     * Obtiene subcategorías con paginación
     */
    public function getAllPaginated($limit = 10, $offset = 0, $search = null) {
        $where = ['subcategoriasdenuncias.estado[!]' => 'D'];
        
        if (!empty($search)) {
            $where['OR'] = [
                'subcategoriasdenuncias.nombreSubcategoria[~]' => $search,
                'categoriasdenuncias.nombreCategoria[~]' => $search
            ];
        }
        
        return $this->db->select('subcategoriasdenuncias', [
            '[>]categoriasdenuncias' => ['idCategoria' => 'idCategoria']
        ], [
            'subcategoriasdenuncias.idSubcategoria',
            'subcategoriasdenuncias.idCategoria', 
            'subcategoriasdenuncias.nombreSubcategoria',
            'subcategoriasdenuncias.estado',
            'categoriasdenuncias.nombreCategoria'
        ], [
            'AND' => $where,
            'ORDER' => ['subcategoriasdenuncias.nombreSubcategoria' => 'ASC'],
            'LIMIT' => [$offset, $limit]
        ]);
    }
    
    /**
     * Cuenta total de subcategorías
     */
    public function getTotalCount($search = null) {
        $where = ['subcategoriasdenuncias.estado[!]' => 'D'];
        
        if (!empty($search)) {
            $where['OR'] = [
                'subcategoriasdenuncias.nombreSubcategoria[~]' => $search,
                'categoriasdenuncias.nombreCategoria[~]' => $search
            ];
        }
        
        return $this->db->count('subcategoriasdenuncias', [
            '[>]categoriasdenuncias' => ['idCategoria' => 'idCategoria']
        ], 'subcategoriasdenuncias.idSubcategoria', [
            'AND' => $where
        ]);
    }
    
    public function getById($id) { 
        if (empty($id)) return false;
        return $this->db->get('subcategoriasdenuncias', [
            '[>]categoriasdenuncias' => ['idCategoria' => 'idCategoria']
        ], [
            'subcategoriasdenuncias.idSubcategoria',
            'subcategoriasdenuncias.idCategoria', 
            'subcategoriasdenuncias.nombreSubcategoria',
            'subcategoriasdenuncias.estado',
            'categoriasdenuncias.nombreCategoria'
        ], [
            'subcategoriasdenuncias.idSubcategoria' => $id,
            'subcategoriasdenuncias.estado[!]' => 'D'
        ]); 
    }
    
    public function getByNameAndCategory($nombre, $idCategoria) {
        if (empty($nombre) || empty($idCategoria)) return false;
        return $this->db->get('subcategoriasdenuncias', '*', [
            'nombreSubcategoria' => $nombre,
            'idCategoria' => $idCategoria,
            'estado[!]' => 'D'
        ]);
    }
    
    public function create($data) { 
        // Validaciones básicas
        if (empty($data['nombreSubcategoria']) || empty($data['idCategoria'])) {
            return false;
        }
        
        // Verificar que la categoría padre existe
        $categoria = $this->db->get('categoriasdenuncias', '*', [
            'idCategoria' => $data['idCategoria'],
            'estado[!]' => 'D'
        ]);
        if (!$categoria) {
            return false;
        }
        
        // Verificar duplicados
        if ($this->getByNameAndCategory($data['nombreSubcategoria'], $data['idCategoria'])) {
            return false;
        }
        
        // Valores por defecto
        $data['estado'] = $data['estado'] ?? 'A';
        
        try {
            return $this->db->insert('subcategoriasdenuncias', $data);
        } catch (Exception $e) {
            error_log("Error creating subcategoria: " . $e->getMessage());
            return false;
        }
    }
    
    public function update($id, $data) { 
        if (empty($id)) return false;
        
        // No permitir actualizar ciertos campos críticos
        unset($data['idSubcategoria']);
        
        // Verificar categoría padre si se cambia
        if (!empty($data['idCategoria'])) {
            $categoria = $this->db->get('categoriasdenuncias', '*', [
                'idCategoria' => $data['idCategoria'],
                'estado[!]' => 'D'
            ]);
            if (!$categoria) {
                return false;
            }
        }
        
        try {
            return $this->db->update('subcategoriasdenuncias', $data, ['idSubcategoria' => $id]);
        } catch (Exception $e) {
            error_log("Error updating subcategoria: " . $e->getMessage());
            return false;
        }
    }
    
    public function delete($id) { 
        if (empty($id)) return false;
        
        // Soft delete
        return $this->db->update('subcategoriasdenuncias', ['estado' => 'D'], ['idSubcategoria' => $id]);
    }
    
    public function activate($id) {
        if (empty($id)) return false;
        return $this->db->update('subcategoriasdenuncias', ['estado' => 'A'], ['idSubcategoria' => $id]);
    }
    
    public function deactivate($id) {
        if (empty($id)) return false;
        return $this->db->update('subcategoriasdenuncias', ['estado' => 'I'], ['idSubcategoria' => $id]);
    }

    // Método para obtener subcategorías por id de categoría
    public function listarPorCategoria($catId) {
        if (empty($catId)) return [];
        
        try {
            return $this->db->select('subcategoriasdenuncias', [
                'idSubcategoria',
                'idCategoria',
                'nombreSubcategoria',
                'estado'
            ], [
                'idCategoria' => $catId,
                'estado' => 'A'
            ]);
        } catch (Exception $e) {
            error_log("Error getting subcategorias por categoria: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    // Método para obtener todas las subcategorías por estado
    public function listarPorEstado($estado) {
        if (empty($estado)) return [];
        
        return $this->db->select('subcategoriasdenuncias', [
            '[>]categoriasdenuncias' => ['idCategoria' => 'idCategoria']
        ], [
            'subcategoriasdenuncias.idSubcategoria',
            'subcategoriasdenuncias.idCategoria', 
            'subcategoriasdenuncias.nombreSubcategoria',
            'subcategoriasdenuncias.estado',
            'categoriasdenuncias.nombreCategoria'
        ], [
            'subcategoriasdenuncias.estado' => $estado
        ]);
    }
    
    public function getActive() {
        return $this->db->select('subcategoriasdenuncias', [
            '[>]categoriasdenuncias' => ['idCategoria' => 'idCategoria']
        ], [
            'subcategoriasdenuncias.idSubcategoria',
            'subcategoriasdenuncias.idCategoria', 
            'subcategoriasdenuncias.nombreSubcategoria',
            'subcategoriasdenuncias.estado',
            'categoriasdenuncias.nombreCategoria'
        ], [
            'subcategoriasdenuncias.estado' => 'A',
            'categoriasdenuncias.estado' => 'A'
        ]);
    }
    
    public function getDenuncias($id) {
        if (empty($id)) return [];
        return $this->db->select('denuncias', [
            'idDenuncia',
            'titulo',
            'codigoSeguimiento',
            'estadoDenuncia'
        ], [
            'idSubcategoria' => $id,
            'estado[!]' => 'D'
        ]);
    }
    
    public function getStats() {
        return [
            'total' => $this->db->count('subcategoriasdenuncias', ['estado[!]' => 'D']),
            'activas' => $this->db->count('subcategoriasdenuncias', ['estado' => 'A']),
            'inactivas' => $this->db->count('subcategoriasdenuncias', ['estado' => 'I'])
        ];
    }
    
    public function getByCategory($idCategoria) {
        if (empty($idCategoria)) return [];
        return $this->db->select('subcategoriasdenuncias', '*', [
            'idCategoria' => $idCategoria,
            'estado[!]' => 'D'
        ]);
    }
    
    public function searchByName($nombre) {
        if (empty($nombre)) return [];
        return $this->db->select('subcategoriasdenuncias', [
            '[>]categoriasdenuncias' => ['idCategoria' => 'idCategoria']
        ], [
            'subcategoriasdenuncias.*',
            'categoriasdenuncias.nombreCategoria'
        ], [
            'subcategoriasdenuncias.nombreSubcategoria[~]' => $nombre,
            'subcategoriasdenuncias.estado[!]' => 'D'
        ]);
    }
}
