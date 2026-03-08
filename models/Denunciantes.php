<?php
require_once __DIR__ . '/../utils/db.php';

class Denunciantes {
    private $db;
    
    public function __construct() {
        $this->db = getDB();
    }
    
    public function getAll() { 
        return $this->db->select('denunciantes', '*', ['estado[!]' => 'D']); 
    }
    
    /**
     * Obtiene denunciantes con paginación
     */
    public function getAllPaginated($limit = 10, $offset = 0, $search = null) {
        $where = ['estado[!]' => 'D'];
        
        if (!empty($search)) {
            $where['OR'] = [
                'nombreCompleto[~]' => $search,
                'cedula[~]' => $search,
                'correo[~]' => $search,
                'numeroCelular[~]' => $search
            ];
        }
        
        return $this->db->select('denunciantes', '*', [
            'AND' => $where,
            'ORDER' => ['fechaRegistro' => 'DESC'],
            'LIMIT' => [$offset, $limit]
        ]);
    }
    
    /**
     * Cuenta total de denunciantes
     */
    public function getTotalCount($search = null) {
        $where = ['estado[!]' => 'D'];
        
        if (!empty($search)) {
            $where['OR'] = [
                'nombreCompleto[~]' => $search,
                'cedula[~]' => $search,
                'correo[~]' => $search,
                'numeroCelular[~]' => $search
            ];
        }
        
        return $this->db->count('denunciantes', ['AND' => $where]);
    }
    
    public function getById($id) { 
        if (empty($id)) return false;
        return $this->db->get('denunciantes', '*', [
            'idDenunciante' => $id,
            'estado[!]' => 'D'
        ]); 
    }
    
    public function getByCedula($cedula) {
        if (empty($cedula)) return false;
        return $this->db->get('denunciantes', '*', [
            'cedula' => $cedula,
            'estado[!]' => 'D'
        ]);
    }
    
    public function getByEmail($correo) {
        if (empty($correo)) return false;
        return $this->db->get('denunciantes', '*', [
            'correo' => $correo,
            'estado[!]' => 'D'
        ]);
    }
    
    public function create($data) { 
        // Validaciones básicas
        if (empty($data['nombreCompleto']) || empty($data['cedula'])) {
            error_log("Faltan campos requeridos para crear denunciante");
            return false;
        }
        // Validar formato de cédula (10 dígitos)
        if (!preg_match('/^\d{10}$/', $data['cedula'])) {
            error_log("Cédula inválida: " . $data['cedula']);
            return false;
        }
        // Validar correo si se proporciona
        if (!empty($data['correo']) && !filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
            error_log("Correo inválido: " . $data['correo']);
            return false;
        }
        // Validar teléfono si se proporciona
        if (!empty($data['numeroCelular']) && !preg_match('/^\d{10}$/', $data['numeroCelular'])) {
            error_log("Celular inválido: " . $data['numeroCelular']);
            return false;
        }
        // Verificar que no exista denunciante con la misma cédula
        if ($this->getByCedula($data['cedula'])) {
            error_log("Ya existe denunciante con cédula: " . $data['cedula']);
            return false;
        }
        // Valores por defecto
        if (empty($data['fechaRegistro']) || $data['fechaRegistro'] === '0000-00-00 00:00:00') {
            $data['fechaRegistro'] = date('Y-m-d H:i:s');
        }
        $data['estado'] = $data['estado'] ?? 'A';
        try {
            $result = $this->db->insert('denunciantes', $data);
            if ($result) {
                return $this->db->id();
            }
            error_log("Error al insertar denunciante en la base de datos");
            return false;
        } catch (Exception $e) {
            error_log("Error creando denunciante: " . $e->getMessage());
            return false;
        }
    }
    
    public function update($id, $data) { 
        if (empty($id)) return false;
        // Permitir actualizar por ID o por cédula
        if (isset($data['cedula']) && !empty($data['cedula'])) {
            $where = ['cedula' => $data['cedula'], 'estado[!]' => 'D'];
            $denunciante = $this->db->get('denunciantes', '*', $where);
            if ($denunciante && isset($denunciante['idDenunciante'])) {
                $id = $denunciante['idDenunciante'];
            }
        }
        // Validar correo si se actualiza
        if (!empty($data['correo']) && !filter_var($data['correo'], FILTER_VALIDATE_EMAIL)) {
            error_log("Correo inválido al actualizar: " . $data['correo']);
            return false;
        }
        // Validar teléfono si se actualiza
        if (!empty($data['numeroCelular']) && !preg_match('/^\d{10}$/', $data['numeroCelular'])) {
            error_log("Celular inválido al actualizar: " . $data['numeroCelular']);
            return false;
        }
        // No permitir actualizar ciertos campos críticos
        unset($data['idDenunciante'], $data['fechaRegistro']);
        try {
            $result = $this->db->update('denunciantes', $data, ['idDenunciante' => $id]);
            if ($result && $result->rowCount() > 0) {
                error_log("Denunciante actualizado correctamente (ID: $id)");
                return true;
            }
            // Verificar si el ID existe
            $existe = $this->getById($id);
            if (!$existe) {
                error_log("No existe denunciante con ID: $id");
            } else {
                error_log("No se modificó ningún dato para el denunciante (ID: $id)");
            }
            return false;
        } catch (Exception $e) {
            error_log("Error actualizando denunciante: " . $e->getMessage());
            return false;
        }
    }
    
    public function delete($id) { 
        if (empty($id)) return false;
        
        // Soft delete
        return $this->db->update('denunciantes', ['estado' => 'D'], ['idDenunciante' => $id]);
    }
    
    public function activate($id) {
        if (empty($id)) return false;
        return $this->db->update('denunciantes', ['estado' => 'A'], ['idDenunciante' => $id]);
    }
    
    public function deactivate($id) {
        if (empty($id)) return false;
        return $this->db->update('denunciantes', ['estado' => 'I'], ['idDenunciante' => $id]);
    }
    
    public function getLastId() { 
        return $this->db->id(); 
    }
    
    public function getWithDenuncias($id) {
        if (empty($id)) return false;
        
        $denunciante = $this->getById($id);
        if (!$denunciante) return false;
        
        $denunciante['denuncias'] = $this->db->select('denuncias', [
            'idDenuncia',
            'codigoSeguimiento',
            'titulo',
            'fechaPresentacion',
            'estadoDenuncia'
        ], [
            'idDenunciante' => $id,
            'estado[!]' => 'D'
        ]);
        
        return $denunciante;
    }
    
    public function searchByName($nombre) {
        if (empty($nombre)) return [];
        return $this->db->select('denunciantes', '*', [
            'nombreCompleto[~]' => $nombre,
            'estado[!]' => 'D'
        ]);
    }
    
    public function getStats() {
        return [
            'total' => $this->db->count('denunciantes', ['estado[!]' => 'D']),
            'activos' => $this->db->count('denunciantes', ['estado' => 'A']),
            'inactivos' => $this->db->count('denunciantes', ['estado' => 'I'])
        ];
    }
    
    public function validateCedula($cedula) {
        if (empty($cedula) || !preg_match('/^\d{10}$/', $cedula)) {
            return false;
        }
        
        // Validación algoritmo cédula ecuatoriana
        $digits = str_split($cedula);
        $province = intval(substr($cedula, 0, 2));
        
        // Verificar provincia válida (01-24)
        if ($province < 1 || $province > 24) {
            return false;
        }
        
        // Algoritmo de validación
        $sum = 0;
        for ($i = 0; $i < 9; $i++) {
            $digit = intval($digits[$i]);
            if ($i % 2 === 0) {
                $digit *= 2;
                if ($digit > 9) {
                    $digit -= 9;
                }
            }
            $sum += $digit;
        }
        
        $verifier = (10 - ($sum % 10)) % 10;
        return $verifier === intval($digits[9]);
    }
}
