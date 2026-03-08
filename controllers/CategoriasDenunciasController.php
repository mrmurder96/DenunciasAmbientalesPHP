<?php
require_once __DIR__ . '/../models/CategoriasDenuncias.php';

if (isset($_GET['action']) && $_GET['action'] === 'listar') {
    require_once __DIR__ . '/../models/CategoriasDenuncias.php';
    $model = new CategoriasDenuncias();
    header('Content-Type: application/json');
    echo json_encode($model->getAll());
    exit;
}

class CategoriasDenunciasController {
    private $model;
    
    public function __construct() { 
        $this->model = new CategoriasDenuncias(); 
    }
    
    public function index() { 
        return $this->model->getAll(); 
    }
    
    public function show($id) { 
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        return $this->model->getById($id); 
    }
    
    public function crear($data) {
        // Validaciones básicas
        if (empty($data['nombreCategoria'])) {
            return ['error' => 'El nombre de la categoría es requerido'];
        }
        
        if (strlen($data['nombreCategoria']) > 100) {
            return ['error' => 'El nombre no puede exceder 100 caracteres'];
        }
        
        // Verificar que no exista categoría con el mismo nombre
        $existing = $this->model->getByName($data['nombreCategoria']);
        if ($existing) {
            return ['error' => 'Ya existe una categoría con ese nombre'];
        }
        
        // Asegurar que idEntidadEncargada esté presente
        if (!isset($data['idEntidadEncargada'])) {
            $data['idEntidadEncargada'] = null;
        }
        
        // Filtrar solo los campos válidos para la base de datos
        $filteredData = [
            'nombreCategoria' => $data['nombreCategoria'],
            'estado' => $data['estado'] ?? 'A',
            'idEntidadEncargada' => $data['idEntidadEncargada']
        ];
        
        $result = $this->model->crear($filteredData);
        return $result ? ['success' => true, 'id' => $result] : ['error' => 'Error al crear categoría'];
    }
    
    public function editar($id, $data) { 
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        // Verificar que la categoría existe
        $categoria = $this->model->getById($id);
        if (!$categoria) {
            return ['error' => 'Categoría no encontrada'];
        }
        
        // Validar nombre si se proporciona
        if (!empty($data['nombreCategoria'])) {
            if (strlen($data['nombreCategoria']) > 100) {
                return ['error' => 'El nombre no puede exceder 100 caracteres'];
            }
            
            // Verificar duplicados (excluyendo la categoría actual)
            $existing = $this->model->getByName($data['nombreCategoria']);
            if ($existing && $existing['idCategoria'] != $id) {
                return ['error' => 'Ya existe otra categoría con ese nombre'];
            }
        }
        
        // Filtrar solo los campos válidos para la base de datos
        $filteredData = array_filter([
            'nombreCategoria' => $data['nombreCategoria'] ?? null,
            'idEntidadEncargada' => $data['idEntidadEncargada'] ?? null,
            'estado' => $data['estado'] ?? null
        ], function($value) { return $value !== null; });
        
        $result = $this->model->update($id, $filteredData);
        return $result ? ['success' => true] : ['error' => 'Error al actualizar categoría'];
    }
    
    public function actualizar($id, $data) {
        return $this->editar($id, $data);
    }
    
    public function eliminar($id) { 
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        // Verificar que la categoría existe
        $categoria = $this->model->getById($id);
        if (!$categoria) {
            return ['error' => 'Categoría no encontrada'];
        }
        
        // Verificar si tiene subcategorías asociadas
        $subcategorias = $this->model->getSubcategorias($id);
        if (!empty($subcategorias)) {
            return ['error' => 'No se puede eliminar la categoría porque tiene subcategorías asociadas'];
        }
        
        // Verificar si tiene denuncias asociadas
        $denuncias = $this->model->getDenuncias($id);
        if (!empty($denuncias)) {
            // Soft delete en lugar de eliminación física
            $result = $this->model->update($id, ['estado' => 'I']);
            return $result ? ['success' => true, 'message' => 'Categoría desactivada'] : ['error' => 'Error al desactivar categoría'];
        }
        
        $result = $this->model->delete($id);
        return $result ? ['success' => true] : ['error' => 'Error al eliminar categoría'];
    }
    
    public function activar($id) {
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        $result = $this->model->update($id, ['estado' => 'A']);
        return $result ? ['success' => true] : ['error' => 'Error al activar categoría'];
    }
    
    public function desactivar($id) {
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        $result = $this->model->update($id, ['estado' => 'I']);
        return $result ? ['success' => true] : ['error' => 'Error al desactivar categoría'];
    }
    
    public function obtenerConSubcategorias($id) {
        if (empty($id) || !is_numeric($id)) {
            return ['error' => 'ID inválido'];
        }
        
        return $this->model->getWithSubcategorias($id);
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
                
            case 'activar':
                if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                    echo json_encode(['error' => 'ID inválido']);
                    return;
                }
                $result = $this->activar($_POST['id']);
                echo json_encode($result);
                break;
                
            case 'desactivar':
                if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                    echo json_encode(['error' => 'ID inválido']);
                    return;
                }
                $result = $this->desactivar($_POST['id']);
                echo json_encode($result);
                break;
                
            default:
                echo json_encode(['error' => 'Acción no válida']);
        }
    }
}

// Procesar solicitudes AJAX si se reciben
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $controller = new CategoriasDenunciasController();
    $controller->handleAjaxRequest();
    exit;
}
