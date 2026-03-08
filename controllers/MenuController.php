<?php
require_once __DIR__ . '/../models/Menu.php';

class MenuController {
    private $model;
    
    public function __construct() { 
        $this->model = new Menu(); 
    }
    
    public function index() { 
        return $this->model->getAll(); 
    }
    
    public function getPaginated($limit = 10, $offset = 0, $search = null) {
        return $this->model->getAllPaginated($limit, $offset, $search);
    }
    
    public function getTotalCount($search = null) {
        return $this->model->getTotalCount($search);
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
    
    public function editar($id, $data) {
        return $this->model->update($id, $data);
    }
    
    public function update($id, $data) { 
        return $this->model->update($id, $data); 
    }
    
    public function destroy($id) { 
        return $this->model->delete($id); 
    }
    
    public function eliminar($id) {
        return $this->model->delete($id);
    }
    
    public function obtenerTodos() {
        return $this->model->getAll();
    }
    
    public function obtenerPorId($id) {
        return $this->model->getById($id);
    }
    
    // Método para obtener menús padre (sin submenús)
    public function obtenerMenusPadre() {
        return $this->model->getMenusPadre();
    }
    
    // Método para obtener estructura de menús en árbol
    public function obtenerEstructuraMenu() {
        $menus = $this->model->getAll();
        return $this->construirArbolMenus($menus);
    }
    
    private function construirArbolMenus($menus, $idPadre = null) {
        $arbol = [];
        foreach ($menus as $menu) {
            if ($menu['idMenuPadre'] == $idPadre) {
                $menu['hijos'] = $this->construirArbolMenus($menus, $menu['idMenu']);
                $arbol[] = $menu;
            }
        }
        return $arbol;
    }
}
?>
