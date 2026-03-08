<?php
require_once __DIR__ . '/../utils/db.php';

class Denuncias {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    public function getAllIncludingInactive() { 
        return $this->db->select('denuncias', [
            '[>]denunciantes' => ['idDenunciante' => 'idDenunciante'],
            '[>]subcategoriasdenuncias' => ['idSubcategoria' => 'idSubcategoria'],
            '[>]categoriasdenuncias' => ['subcategoriasdenuncias.idCategoria' => 'idCategoria']
        ], [
            'denuncias.idDenuncia',
            'denuncias.codigoSeguimiento',
            'denuncias.titulo', 
            'denuncias.descripcion',
            'denuncias.fechaPresentacion',
            'denuncias.estadoDenuncia',
            'denuncias.estado',  // Incluir el campo estado para mostrar en interface
            'denuncias.lugarDescripcion',
            'denuncias.latitud',
            'denuncias.longitud',
            'denunciantes.nombreCompleto',
            'subcategoriasdenuncias.nombreSubcategoria',
            'categoriasdenuncias.nombreCategoria'
        ], [
            'denuncias.estado[!]' => 'D'  // Solo excluir las eliminadas permanentemente
        ]);
    }
    
    public function getAll() { 
        return $this->db->select('denuncias', [
            '[>]denunciantes' => ['idDenunciante' => 'idDenunciante'],
            '[>]subcategoriasdenuncias' => ['idSubcategoria' => 'idSubcategoria'],
            '[>]categoriasdenuncias' => ['subcategoriasdenuncias.idCategoria' => 'idCategoria']
        ], [
            'denuncias.idDenuncia',
            'denuncias.codigoSeguimiento',
            'denuncias.titulo', 
            'denuncias.descripcion',
            'denuncias.fechaPresentacion',
            'denuncias.estadoDenuncia',
            'denuncias.estado',  // Incluir el campo estado para filtros
            'denuncias.lugarDescripcion',
            'denuncias.latitud',
            'denuncias.longitud',
            'denunciantes.nombreCompleto',
            'subcategoriasdenuncias.nombreSubcategoria',
            'categoriasdenuncias.nombreCategoria'
        ], [
            'denuncias.estado' => 'A'
        ]);
    }
    
    /**
     * Obtiene denuncias con paginación
     */
    public function getAllPaginated($limit = 10, $offset = 0, $search = null) {
        $where = ['denuncias.estado' => 'A'];
        
        if (!empty($search)) {
            $where['OR'] = [
                'denuncias.titulo[~]' => $search,
                'denuncias.descripcion[~]' => $search,
                'denuncias.codigoSeguimiento[~]' => $search,
                'denuncias.lugarDescripcion[~]' => $search,
                'denunciantes.nombreCompleto[~]' => $search,
                'subcategoriasdenuncias.nombreSubcategoria[~]' => $search,
                'categoriasdenuncias.nombreCategoria[~]' => $search
            ];
        }
        
        return $this->db->select('denuncias', [
            '[>]denunciantes' => ['idDenunciante' => 'idDenunciante'],
            '[>]subcategoriasdenuncias' => ['idSubcategoria' => 'idSubcategoria'],
            '[>]categoriasdenuncias' => ['subcategoriasdenuncias.idCategoria' => 'idCategoria']
        ], [
            'denuncias.idDenuncia',
            'denuncias.codigoSeguimiento',
            'denuncias.titulo', 
            'denuncias.descripcion',
            'denuncias.fechaPresentacion',
            'denuncias.estadoDenuncia',
            'denuncias.estado',  // Incluir el campo estado para filtros
            'denuncias.lugarDescripcion',
            'denuncias.latitud',
            'denuncias.longitud',
            'denunciantes.nombreCompleto',
            'subcategoriasdenuncias.nombreSubcategoria',
            'categoriasdenuncias.nombreCategoria'
        ], [
            'AND' => $where,
            'ORDER' => ['denuncias.fechaPresentacion' => 'DESC'],
            'LIMIT' => [$offset, $limit]
        ]);
    }
    
    /**
     * Cuenta total de denuncias
     */
    public function getTotalCount($search = null) {
        $where = ['denuncias.estado' => 'A'];
        
        if (!empty($search)) {
            $where['OR'] = [
                'denuncias.titulo[~]' => $search,
                'denuncias.descripcion[~]' => $search,
                'denuncias.codigoSeguimiento[~]' => $search,
                'denuncias.lugarDescripcion[~]' => $search,
                'denunciantes.nombreCompleto[~]' => $search,
                'subcategoriasdenuncias.nombreSubcategoria[~]' => $search,
                'categoriasdenuncias.nombreCategoria[~]' => $search
            ];
        }
        
        return $this->db->count('denuncias', [
            '[>]denunciantes' => ['idDenunciante' => 'idDenunciante'],
            '[>]subcategoriasdenuncias' => ['idSubcategoria' => 'idSubcategoria'],
            '[>]categoriasdenuncias' => ['subcategoriasdenuncias.idCategoria' => 'idCategoria']
        ], 'denuncias.idDenuncia', [
            'AND' => $where
        ]);
    }
    
    public function getById($id) { 
        if (empty($id)) return false;
        return $this->db->get('denuncias', [
            '[>]denunciantes' => ['idDenunciante' => 'idDenunciante'],
            '[>]subcategoriasdenuncias' => ['idSubcategoria' => 'idSubcategoria'],
            '[>]categoriasdenuncias' => ['subcategoriasdenuncias.idCategoria' => 'idCategoria'],
            '[>]usuarios' => ['asignadoA' => 'idUsuario']
        ], [
            'denuncias.idDenuncia',
            'denuncias.codigoSeguimiento',
            'denuncias.titulo',
            'denuncias.descripcion',
            'denuncias.fechaPresentacion',
            'denuncias.estadoDenuncia',
            'denuncias.estado',
            'denuncias.lugarDescripcion',
            'denuncias.latitud',
            'denuncias.longitud',
            'denuncias.idDenunciante',
            'denuncias.idSubcategoria',
            'denuncias.asignadoA',
            'denunciantes.nombreCompleto',
            'denunciantes.correo',
            'denunciantes.numeroCelular',
            'subcategoriasdenuncias.nombreSubcategoria',
            'subcategoriasdenuncias.idCategoria',
            'categoriasdenuncias.nombreCategoria',
            'usuarios.nombres(asignadoNombres)',
            'usuarios.apellidos(asignadoApellidos)'
        ], [
            'denuncias.idDenuncia' => $id,
            'denuncias.estado' => 'A'  // Solo denuncias activas
        ]);
    }
    
    public function getByTrackingCode($code) {
        if (empty($code)) return false;
        return $this->db->get('denuncias', [
            '[>]denunciantes' => ['idDenunciante' => 'idDenunciante'],
            '[>]subcategoriasdenuncias' => ['idSubcategoria' => 'idSubcategoria'],
            '[>]categoriasdenuncias' => ['subcategoriasdenuncias.idCategoria' => 'idCategoria'],
            '[>]usuarios' => ['asignadoA' => 'idUsuario']
        ], [
            'denuncias.idDenuncia',
            'denuncias.codigoSeguimiento',
            'denuncias.titulo',
            'denuncias.descripcion',
            'denuncias.fechaPresentacion',
            'denuncias.estadoDenuncia',
            'denuncias.estado',
            'denuncias.lugarDescripcion',
            'denuncias.latitud',
            'denuncias.longitud',
            'denuncias.idDenunciante',
            'denuncias.idSubcategoria',
            'denuncias.asignadoA',
            'denunciantes.nombreCompleto',
            'denunciantes.correo',
            'denunciantes.numeroCelular',
            'subcategoriasdenuncias.nombreSubcategoria',
            'subcategoriasdenuncias.idCategoria',
            'categoriasdenuncias.nombreCategoria',
            'usuarios.nombres(responsableNombres)',
            'usuarios.apellidos(responsableApellidos)',
            'usuarios.institucion(entidadEncargada)',
            'usuarios.correo(responsableCorreo)'
        ], [
            'denuncias.codigoSeguimiento' => $code,
            'denuncias.estado' => 'A'  // Solo denuncias activas
        ]);
    }
    
    public function create($data) {
        // Validaciones básicas
        if (empty($data['titulo']) || empty($data['descripcion']) || empty($data['idDenunciante'])) {
            return false;
        }
        
        // Corregir campo fechaRegistro -> fechaPresentacion si existe
        if (isset($data['fechaRegistro'])) {
            $data['fechaPresentacion'] = $data['fechaRegistro'];
            unset($data['fechaRegistro']);
        }
        
        // Valores por defecto
        $data['fechaPresentacion'] = $data['fechaPresentacion'] ?? date('Y-m-d H:i:s');
        $data['estadoDenuncia'] = $data['estadoDenuncia'] ?? 'Pendiente';
        $data['estado'] = $data['estado'] ?? 'A';
        
        // Usar MySQLi directamente en lugar de Medoo
        try {
            $mysqli = new mysqli('localhost', 'root', '', 'basedatosdenunciasambientales');
            if ($mysqli->connect_error) {
                throw new Exception('Error de conexión: ' . $mysqli->connect_error);
            }
            
            // Preparar la consulta SQL
            $sql = "INSERT INTO denuncias (codigoSeguimiento, titulo, descripcion, idDenunciante, idSubcategoria, lugarDescripcion, latitud, longitud, fechaPresentacion, asignadoA, estadoDenuncia, estado) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $mysqli->prepare($sql);
            if (!$stmt) {
                throw new Exception('Error preparando consulta: ' . $mysqli->error);
            }
            
            $stmt->bind_param('sssiisddssss', 
                $data['codigoSeguimiento'],
                $data['titulo'],
                $data['descripcion'],
                $data['idDenunciante'],
                $data['idSubcategoria'],
                $data['lugarDescripcion'],
                $data['latitud'],
                $data['longitud'],
                $data['fechaPresentacion'],
                $data['asignadoA'],
                $data['estadoDenuncia'],
                $data['estado']
            );
            
            if ($stmt->execute()) {
                $insertId = $mysqli->insert_id;
                $stmt->close();
                $mysqli->close();
                return $insertId;
            } else {
                throw new Exception('Error ejecutando consulta: ' . $stmt->error);
            }
            
        } catch (Exception $e) {
            error_log("Error creating denuncia: " . $e->getMessage());
            return false;
        }
    }
    
    public function update($id, $data) { 
        if (empty($id)) return false;
        
        // No permitir actualizar ciertos campos críticos
        unset($data['idDenuncia'], $data['fechaPresentacion']);
        
        try {
            return $this->db->update('denuncias', $data, ['idDenuncia' => $id]);
        } catch (Exception $e) {
            error_log("Error updating denuncia: " . $e->getMessage());
            return false;
        }
    }
    
    public function delete($id) { 
        if (empty($id)) return false;
        
        // Soft delete - cambiar a inactivo
        return $this->db->update('denuncias', ['estado' => 'I'], ['idDenuncia' => $id]);
    }
    
    public function getLastId() {
        return $this->db->id();
    }
    
    public function getByDenunciante($idDenunciante) {
        if (empty($idDenunciante)) return [];
        return $this->db->select('denuncias', '*', [
            'idDenunciante' => $idDenunciante,
            'estado' => 'A'  // Solo denuncias activas
        ]);
    }
    
    public function getByStatus($status) {
        if (empty($status)) return [];
        return $this->db->select('denuncias', [
            '[>]denunciantes' => ['idDenunciante' => 'idDenunciante'],
            '[>]subcategoriasdenuncias' => ['idSubcategoria' => 'idSubcategoria']
        ], [
            'denuncias.*',
            'denunciantes.nombreCompleto',
            'subcategoriasdenuncias.nombreSubcategoria'
        ], [
            'denuncias.estadoDenuncia' => $status,
            'denuncias.estado' => 'A'  // Solo denuncias activas
        ]);
    }
    
    public function getAssignedTo($idUsuario) {
        if (empty($idUsuario)) return [];
        return $this->db->select('denuncias', [
            '[>]denunciantes' => ['idDenunciante' => 'idDenunciante'],
            '[>]subcategoriasdenuncias' => ['idSubcategoria' => 'idSubcategoria']
        ], [
            'denuncias.*',
            'denunciantes.nombreCompleto',
            'subcategoriasdenuncias.nombreSubcategoria'
        ], [
            'denuncias.asignadoA' => $idUsuario,
            'denuncias.estado' => 'A'  // Solo denuncias activas
        ]);
    }
    
    public function getStats() {
        return [
            'total' => $this->db->count('denuncias', ['estado' => 'A']),  // Solo activas
            'pendientes' => $this->db->count('denuncias', ['estadoDenuncia' => 'Pendiente', 'estado' => 'A']),
            'enProceso' => $this->db->count('denuncias', ['estadoDenuncia' => 'En Proceso', 'estado' => 'A']),
            'resueltas' => $this->db->count('denuncias', ['estadoDenuncia' => 'Resuelto', 'estado' => 'A']),
            'cerradas' => $this->db->count('denuncias', ['estadoDenuncia' => 'Cerrado', 'estado' => 'A'])
        ];
    }
    
    public function searchByKeyword($keyword) {
        if (empty($keyword)) return [];
        return $this->db->select('denuncias', [
            '[>]denunciantes' => ['idDenunciante' => 'idDenunciante'],
            '[>]subcategoriasdenuncias' => ['idSubcategoria' => 'idSubcategoria']
        ], [
            'denuncias.*',
            'denunciantes.nombreCompleto',
            'subcategoriasdenuncias.nombreSubcategoria'
        ], [
            'OR' => [
                'denuncias.titulo[~]' => $keyword,
                'denuncias.descripcion[~]' => $keyword,
                'denuncias.codigoSeguimiento[~]' => $keyword
            ],
            'denuncias.estado' => 'A'  // Solo denuncias activas
        ]);
    }
}
