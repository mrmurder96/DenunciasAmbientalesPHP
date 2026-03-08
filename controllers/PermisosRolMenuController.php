<?php
require_once __DIR__ . '/../models/PermisosRolMenu.php';
class PermisosRolMenuController {
    private $model;
    
    public function __construct() { 
        $this->model = new PermisosRolMenu(); 
    }
    
    public function index() { 
        return $this->model->getAll(); 
    }
    
    public function show($id) { 
        return $this->model->getById($id); 
    }
    
    public function store($data) { 
        return $this->model->create($data); 
    }
    
    public function crear($data) {
        return $this->model->create($data);
    }
    
    public function update($id, $data) { 
        return $this->model->update($id, $data); 
    }
    
    public function destroy($id) { 
        return $this->model->delete($id); 
    }
    
    public function getByRol($idRol) {
        return $this->model->getByRol($idRol);
    }
    
    public function obtenerPorRol($idRol) {
        return $this->model->getByRol($idRol);
    }
    
    public function deleteByRol($idRol) {
        return $this->model->deleteByRol($idRol);
    }
    
    public function eliminarPorRol($idRol) {
        return $this->model->deleteByRol($idRol);
    }
    
    public function checkPermission($idRol, $idMenu, $tipoPermiso) {
        return $this->model->checkPermission($idRol, $idMenu, $tipoPermiso);
    }
    
    public function getUserPermissions($idRol) {
        return $this->model->getUserPermissions($idRol);
    }
    
    public function verificarPermiso($idRol, $idMenu, $accion) {
        $campo = '';
        switch($accion) {
            case 'crear': $campo = 'puedeCrear'; break;
            case 'leer': $campo = 'puedeLeer'; break;
            case 'actualizar': $campo = 'puedeActualizar'; break;
            case 'eliminar': $campo = 'puedeEliminar'; break;
            default: return false;
        }
        
        return $this->model->checkPermission($idRol, $idMenu, $campo);
    }
}
