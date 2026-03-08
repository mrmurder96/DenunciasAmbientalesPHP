<?php
require_once __DIR__ . '/../models/SubcategoriasDenuncias.php';

class SubcategoriasDenunciasController {
    private $model;
    
    public function __construct() { 
        $this->model = new SubcategoriasDenuncias(); 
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
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        return $this->model->getById($id); 
    }
    
    public function store($data) { 
        // Validaciones básicas
        if (empty($data['nombreSubcategoria'])) {
            return ['error' => 'El nombre de la subcategoría es requerido'];
        }
        
        if (empty($data['idCategoria']) || !is_numeric($data['idCategoria'])) {
            return ['error' => 'Categoría inválida'];
        }
        
        if (strlen($data['nombreSubcategoria']) > 100) {
            return ['error' => 'El nombre no puede exceder 100 caracteres'];
        }
        
        // Verificar que no exista subcategoría con el mismo nombre en la misma categoría
        $existing = $this->model->getByNameAndCategory($data['nombreSubcategoria'], $data['idCategoria']);
        if ($existing) {
            return ['error' => 'Ya existe una subcategoría con ese nombre en esta categoría'];
        }
        
        // Filtrar datos válidos
        $filteredData = [
            'nombreSubcategoria' => $data['nombreSubcategoria'],
            'idCategoria' => $data['idCategoria'],
            'estado' => $data['estado'] ?? 'A'
        ];
        
        $result = $this->model->create($filteredData);
        return $result ? ['success' => true, 'id' => $result] : ['error' => 'Error al crear subcategoría'];
    }
    
    public function update($id, $data) {
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        // Verificar que la subcategoría existe
        $subcategoria = $this->model->getById($id);
        if (!$subcategoria) {
            return ['error' => 'Subcategoría no encontrada'];
        }
        
        // Validar nombre si se proporciona
        if (!empty($data['nombreSubcategoria'])) {
            if (strlen($data['nombreSubcategoria']) > 100) {
                return ['error' => 'El nombre no puede exceder 100 caracteres'];
            }
            
            // Verificar duplicados en la misma categoría
            $idCategoria = $data['idCategoria'] ?? $subcategoria['idCategoria'];
            $existing = $this->model->getByNameAndCategory($data['nombreSubcategoria'], $idCategoria);
            if ($existing && $existing['idSubcategoria'] != $id) {
                return ['error' => 'Ya existe otra subcategoría con ese nombre en esta categoría'];
            }
        }
        
        // Filtrar datos válidos
        $filteredData = [];
        if (isset($data['nombreSubcategoria'])) {
            $filteredData['nombreSubcategoria'] = $data['nombreSubcategoria'];
        }
        if (isset($data['idCategoria'])) {
            $filteredData['idCategoria'] = $data['idCategoria'];
        }
        if (isset($data['estado'])) {
            $filteredData['estado'] = $data['estado'];
        }
        
        $result = $this->model->update($id, $filteredData);
        return $result ? ['success' => true] : ['error' => 'Error al actualizar subcategoría'];
    }

    public function crear($data) {
        return $this->store($data);
    }
    
    public function editar($id, $data) {
        return $this->update($id, $data);
    }
    
    public function actualizar($id, $data) {
        return $this->update($id, $data);
    }
    
    public function eliminar($id) { 
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        // Verificar que la subcategoría existe
        $subcategoria = $this->model->getById($id);
        if (!$subcategoria) {
            return ['error' => 'Subcategoría no encontrada'];
        }
        
        // Verificar si tiene denuncias asociadas
        $denuncias = $this->model->getDenuncias($id);
        if (!empty($denuncias)) {
            // Soft delete en lugar de eliminación física
            $result = $this->model->update($id, ['estado' => 'I']);
            return $result ? ['success' => true, 'message' => 'Subcategoría desactivada'] : ['error' => 'Error al desactivar subcategoría'];
        }
        
        $result = $this->model->delete($id);
        return $result ? ['success' => true] : ['error' => 'Error al eliminar subcategoría'];
    }
    
    public function listarPorCategoria() {
        $catId = isset($_GET['catId']) ? intval($_GET['catId']) : 0;
        if ($catId <= 0) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'ID de categoría inválido']);
            exit;
        }
        
        $subcategorias = $this->model->listarPorCategoria($catId);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($subcategorias);
        exit;
    }

    public function listarTodasActivas() {
        $subcategorias = $this->model->listarPorEstado('A');
        header('Content-Type: application/json');
        echo json_encode($subcategorias);
        exit;
    }

    public function listarPorCategoriaActiva($catId) {
        $subcategorias = $this->model->listarPorCategoria($catId);
        header('Content-Type: application/json');
        echo json_encode($subcategorias);
        exit;
    }
    
    public function obtenerPorCategoria($idCategoria) {
        if (empty($idCategoria) || !is_numeric($idCategoria)) {
            return ['error' => 'ID de categoría inválido'];
        }
        
        return $this->model->listarPorCategoria($idCategoria);
    }
    
    public function activar($id) {
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        $result = $this->model->update($id, ['estado' => 'A']);
        return $result ? ['success' => true] : ['error' => 'Error al activar subcategoría'];
    }
    
    public function desactivar($id) {
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        $result = $this->model->update($id, ['estado' => 'I']);
        return $result ? ['success' => true] : ['error' => 'Error al desactivar subcategoría'];
    }
    
    public function obtenerEstadisticas() {
        return $this->model->getStats();
    }
    
    // Método para procesar peticiones AJAX
    public function handleAjaxRequest() {
        header('Content-Type: application/json; charset=utf-8');
        
        if (!isset($_POST['action'])) {
            echo json_encode(['error' => 'Acción no especificada']);
            return;
        }
        
        switch ($_POST['action']) {
            case 'crear':
                $result = $this->crear($_POST);
                echo json_encode($result);
                break;
                
            case 'editar':
                if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                    echo json_encode(['error' => 'ID inválido']);
                    return;
                }
                $result = $this->editar($_POST['id'], $_POST);
                echo json_encode($result);
                break;
                
            case 'eliminar':
                if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                    echo json_encode(['error' => 'ID inválido']);
                    return;
                }
                $result = $this->eliminar($_POST['id']);
                echo json_encode($result);
                break;
                
            default:
                echo json_encode(['error' => 'Acción no válida']);
        }
    }
}

// Procesar solicitudes AJAX si se reciben
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $controller = new SubcategoriasDenunciasController();
    $controller->handleAjaxRequest();
    exit;
}

// Procesar solicitudes AJAX directas
$controller = new SubcategoriasDenunciasController();

if (isset($_GET['catId'])) {
    $controller->listarPorCategoria();
}

if (isset($_GET['estado'])) {
    $subcategorias = $controller->model->listarPorEstado($_GET['estado']);
    header('Content-Type: application/json');
    echo json_encode($subcategorias);
    exit;
}
