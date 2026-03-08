<?php
require_once __DIR__ . '/../utils/db.php';
class PermisosRolMenu {
    private $db;
    public function __construct() {
        $this->db = getDB();
    }
    
    public function getAll() { 
        return $this->db->select('permisosrolmenu', '*'); 
    }
    
    public function getById($id) { 
        return $this->db->get('permisosrolmenu', '*', ['idPermiso' => $id]); 
    }
    
    public function getByRol($idRol) {
        return $this->db->select('permisosrolmenu', '*', ['idRol' => $idRol]);
    }
    
    public function getByMenu($idMenu) {
        return $this->db->select('permisosrolmenu', '*', ['idMenu' => $idMenu]);
    }
    
    public function create($data) { 
        return $this->db->insert('permisosrolmenu', $data); 
    }
    
    public function update($id, $data) { 
        return $this->db->update('permisosrolmenu', $data, ['idPermiso' => $id]); 
    }
    
    public function delete($id) { 
        return $this->db->delete('permisosrolmenu', ['idPermiso' => $id]); 
    }
    
    public function deleteByRol($idRol) {
        return $this->db->delete('permisosrolmenu', ['idRol' => $idRol]);
    }
    
    public function deleteByMenu($idMenu) {
        return $this->db->delete('permisosrolmenu', ['idMenu' => $idMenu]);
    }
    
    public function checkPermission($idRol, $idMenu, $tipoPermiso) {
        $permiso = $this->db->get('permisosrolmenu', $tipoPermiso, [
            'idRol' => $idRol,
            'idMenu' => $idMenu,
            'estado' => 'A'
        ]);
        return $permiso == 1;
    }
    
    public function getUserPermissions($idRol) {
        return $this->db->select('permisosrolmenu', [
            '[>]menu' => ['idMenu' => 'idMenu']
        ], [
            'permisosrolmenu.idMenu',
            'permisosrolmenu.puedeCrear',
            'permisosrolmenu.puedeLeer', 
            'permisosrolmenu.puedeActualizar',
            'permisosrolmenu.puedeEliminar',
            'menu.nombreMenu'
        ], [
            'permisosrolmenu.idRol' => $idRol,
            'permisosrolmenu.estado' => 'A',
            'menu.estado' => 'A'
        ]);
    }
}
