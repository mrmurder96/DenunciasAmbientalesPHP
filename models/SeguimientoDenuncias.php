<?php
require_once __DIR__ . '/../utils/db.php';
class SeguimientoDenuncias {
    private $db;
    public function __construct() {
        $this->db = getDB();
    }
    public function getAll() { return $this->db->select('seguimientodenuncias', '*'); }
    public function getById($id) { return $this->db->get('seguimientodenuncias', '*', ['idSeguimiento' => $id]); }
    public function getByDenuncia($idDenuncia) { 
        return $this->db->select('seguimientodenuncias', [
            '[>]usuarios' => ['actualizadoPor' => 'idUsuario']
        ], [
            'seguimientodenuncias.idSeguimiento',
            'seguimientodenuncias.idDenuncia',
            'seguimientodenuncias.comentario',
            'seguimientodenuncias.fechaActualizacion',
            'seguimientodenuncias.actualizadoPor',
            'seguimientodenuncias.nuevoEstado',
            'seguimientodenuncias.estado',
            'usuarios.nombres(nombreUsuario)',
            'usuarios.apellidos(apellidoUsuario)'
        ], [
            'seguimientodenuncias.idDenuncia' => $idDenuncia,
            'ORDER' => ['seguimientodenuncias.fechaActualizacion' => 'DESC']
        ]); 
    }
    public function create($data) { 
        $result = $this->db->insert('seguimientodenuncias', $data); 
        return $result ? $this->db->id() : false;
    }
    public function update($id, $data) { return $this->db->update('seguimientodenuncias', $data, ['idSeguimiento' => $id]); }
    public function delete($id) { return $this->db->delete('seguimientodenuncias', ['idSeguimiento' => $id]); }
    
    /**
     * Actualizar el estado de una denuncia
     */
    public function actualizarEstadoDenuncia($idDenuncia, $nuevoEstado) {
        return $this->db->update('denuncias', [
            'estadoDenuncia' => $nuevoEstado
        ], ['idDenuncia' => $idDenuncia]);
    }
}
